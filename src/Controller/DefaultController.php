<?php

declare(strict_types=1);

/*
 * This file is part of the Novo SGA project.
 *
 * (c) Rogerio Lino <rogeriolino@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Novosga\ReportsBundle\Controller;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use Novosga\Entity\UnidadeInterface;
use Novosga\Entity\UsuarioInterface;
use Novosga\Http\Envelope;
use Novosga\ReportsBundle\Dto\GenerateChartDto;
use Novosga\ReportsBundle\Dto\GenerateReportDto;
use Novosga\ReportsBundle\Event\ProductivityReport;
use Novosga\ReportsBundle\Form\ChartType;
use Novosga\ReportsBundle\Form\ReportType;
use Novosga\ReportsBundle\Service\ChartService;
use Novosga\ReportsBundle\Service\ProductivityService;
use Novosga\ReportsBundle\Service\ReportService;
use Novosga\Service\AtendimentoServiceInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 *
 * @author Rogerio Lino <rogeriolino@gmail.com>
 */
#[Route("/", name: "novosga_reports_")]
class DefaultController extends AbstractController
{
    #[Route("/", name: "index", methods: ['GET'])]
    public function index(): Response
    {
        $unidade = $this->getUnidade();
        $chartForm = $this->createForm(ChartType::class);
        $reportForm = $this->createForm(ReportType::class);

        return $this->render('@NovosgaReports/default/index.html.twig', [
            'unidade' => $unidade,
            'chartForm' => $chartForm,
            'reportForm' => $reportForm,
        ]);
    }

    #[Route("chart", name: "chart", methods: ['POST'])]
    public function chart(
        Request $request,
        ClockInterface $clock,
        AtendimentoServiceInterface $atendimentoService,
        ChartService $chartService,
    ): Response {
        $data = new GenerateChartDto();
        $form = $this
            ->createForm(ChartType::class, $data)
            ->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            throw new Exception('Formulário inválido');
        }

        $unidade = $this->getUnidade();
        // convert local date time (unit timezone) to UTC
        $now = $clock->now();
        $startDate = $this->localDateToUTC($unidade, $data->startDate ?? $now, '00:00:00');
        $endDate = $this->localDateToUTC($unidade, $data->endDate ?? $now, '23:59:59');

        switch ($data->chart->id) {
            case 1:
                $data->chart->legendas = $atendimentoService->getSituacoes();
                $data->chart->dados = $chartService->getTotalAtendimentosStatus(
                    $data->chart->legendas,
                    $startDate,
                    $endDate,
                    $unidade,
                    $data->usuario
                );
                break;
            case 2:
                $data->chart->dados = $chartService->getTotalAtendimentosServico(
                    $startDate,
                    $endDate,
                    $unidade,
                    $data->usuario
                );
                break;
            case 3:
                $data->chart->dados = $chartService->getTempoMedioAtendimentos(
                    $startDate,
                    $endDate,
                    $unidade,
                    $data->usuario
                );
                break;
        }

        return $this->json(new Envelope(
            timezone: $unidade->getDateTimeZone(),
            data: $data->chart->jsonSerialize(),
        ));
    }

    #[Route("/report", name: "report", methods: ['GET'])]
    public function report(
        Request $request,
        ClockInterface $clock,
        ReportService $reportService,
        ProductivityService $productivityService,
        EventDispatcherInterface $events,
        #[MapQueryParameter] int $page = 1,
    ): Response {
        $data = new GenerateReportDto();
        $form = $this
            ->createForm(ReportType::class, $data)
            ->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            throw new BadRequestHttpException('Formulário inválido.');
        }

        $unidade = $this->getUnidade();
        // convert local date time (unit timezone) to UTC
        $now = $clock->now();
        $startDate = $this->localDateToUTC($unidade, $data->startDate ?? $now, '00:00:00');
        $endDate = $this->localDateToUTC($unidade, $data->endDate ?? $now, '23:59:59');


        $endExclusive = null;
        if (in_array($data->report->id, [4, 9], true)) {
            $localNow = $now->setTimezone($unidade->getDateTimeZone());
            $startDate = $this->localDateToUTC($unidade, $data->startDate ?? $localNow, '00:00:00');
            $endExclusive = $this->localDateToUTC($unidade, $data->endDate ?? $localNow, '00:00:00')
                ->setTimezone($unidade->getDateTimeZone())
                ->modify('+1 day')
                ->setTime(0, 0)
                ->setTimezone(new DateTimeZone('UTC'));

            if ($startDate >= $endExclusive) {
                throw new BadRequestHttpException('A data inicial deve ser anterior ou igual à data final.');
            }
        }

        $data->report->dados = match ($data->report->id) {
            1 => $reportService->getServicosDisponiveisGlobal(),
            2 => $reportService->getServicosDisponiveisUnidade($unidade),
            3 => $reportService->getServicosRealizados(
                $startDate,
                $endDate,
                $unidade,
                $data->usuario,
                $page
            ),
            4 => $reportService->getAtendimentosConcluidos(
                $startDate,
                $endExclusive ?? $endDate,
                $unidade,
                $data->usuario,
                $page,
                $data->servico,
            ),
            5 => $reportService->getAtendimentosStatus(
                $startDate,
                $endDate,
                $unidade,
                $data->usuario,
                $page
            ),
            6 => $reportService->getTempoMedioAtendentes($startDate, $endDate, $unidade, $page),
            7 => $reportService->getLotacoes($unidade, $page),
            8 => $reportService->getPerfis(),
            9 => $productivityService->report(
                $unidade,
                $data->usuario,
                $startDate,
                $endExclusive ?? $endDate,
                $page,
            ),
            default => []
        };

        if ($data->report->id === 9) {
            $event = new ProductivityReport($unidade, $data->usuario, $startDate, $endExclusive ?? $endDate);
            $events->dispatch($event);
            $data->report->dados['pretriage'] = $event->pretriageRows === null
                ? null
                : ProductivityService::operatorSummary($event->pretriageRows);
        }

        return $this->render("@NovosgaReports/default/relatorio.html.twig", [
            'dataInicial' => $data->startDate ?? $localNow ?? $now,
            'dataFinal' => $data->endDate ?? $localNow ?? $now,
            'relatorio' => $data->report,
            'page' => $page,
            'reportQuery' => array_intersect_key($request->query->all(), array_flip([
                'report', 'startDate', 'endDate', 'usuario', 'servico',
            ])),
            'template' => "@NovosgaReports/relatorios/{$data->report->arquivo}.html.twig",
        ]);
    }

    private function getUnidade(): UnidadeInterface
    {
        /** @var UsuarioInterface */
        $usuario = $this->getUser();
        $unidade = $usuario->getLotacao()->getUnidade();

        return $unidade;
    }

    private function localDateToUTC(UnidadeInterface $unidade, DateTimeInterface $dt, string $time): DateTimeImmutable
    {
        $str = $dt->format('Y-m-d ' . $time);
        $newDt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $str, $unidade->getDateTimeZone());

        return $newDt->setTimezone(new DateTimeZone('UTC'));
    }
}
