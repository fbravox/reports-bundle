/**
 * Novo SGA - Estatisticas
 * @author Rogerio Lino <rogeriolino@gmail.com>
 */
App.Estatisticas = {
    options(group) {
        const elems = [...document.querySelectorAll(group + ' .option')];
        elems.forEach(elem => {
            const items = [...elem.querySelectorAll('input,select,textarea')]
            items.forEach(i => i.disabled = true);
            elem.style.display = 'none';
        });
        // habilitando as opções do gráfico/relatório selecionado
        const selected = document.querySelector(group + ' option:checked');
        const param = selected?.dataset.opcoes ?? '';
        if (param !== '') {
            const opcoes = param.split(',');
            for (var i = 0; i < opcoes.length; i++) {
                const opcaoDivs = [...document.querySelectorAll(group + ' .' + opcoes[i])];
                opcaoDivs.forEach(div => {
                    const opcaoInputs = [...div.querySelectorAll('input,select,textarea')]
                    opcaoInputs.forEach(i => i.disabled = false);
                    div.style.display = 'block';
                });
            }
        }
    },
    Grafico: {  
        backgroundColors: [
            'rgba(255, 99, 132, 0.2)',
            'rgba(54, 162, 235, 0.2)',
            'rgba(255, 206, 86, 0.2)',
            'rgba(75, 192, 192, 0.2)',
            'rgba(153, 102, 255, 0.2)',
            'rgba(255, 159, 64, 0.2)'
        ],
        async gerar(form) {
            const frame = document.getElementById('chart-result');
            this.request?.abort();
            const request = new AbortController();
            this.request = request;
            try {
                const resp = await fetch(App.url('/novosga.reports/chart'), {
                    method: 'post',
                    body: new FormData(form),
                    signal: request.signal,
                });
                const json = await resp.json();
                if (request.signal.aborted) return;
                if (!resp.ok || !json.data) throw new Error(json.message || frame.dataset.error);
                this.chart?.destroy();
                this.chart = null;
                if (json.data.tipo === 'comparison-bar') {
                    this.comparison(frame, json.data.dados, json.data.titulo);
                } else {
                    this.renderLegacy(frame, json.data);
                }
            } catch (err) {
                if (!request.signal.aborted) {
                    this.chart?.destroy();
                    this.chart = null;
                    const message = document.createElement('p');
                    message.className = 'alert alert-warning mt-3';
                    message.textContent = err instanceof SyntaxError ? frame.dataset.error : err.message || frame.dataset.error;
                    frame.replaceChildren(message);
                }
            }
        },

        renderLegacy(frame, data) {
            frame.innerHTML = '<canvas id="chart-result-canvas" width="400"></canvas>';

            var prop = {
                id: 'chart-result-canvas',
                dados: data.dados,
                legendas: data.legendas,
                titulo: data.titulo
            };
            switch (data.tipo) {
                case 'pie':
                    App.Estatisticas.Grafico.pie(prop);
                break;
                case 'bar':
                    App.Estatisticas.Grafico.bar(prop);
                break;
            }
        },
        
        comparison(frame, data, title) {
            const el = (tag, text, parent) => {
                const node = document.createElement(tag);
                if (text !== null) node.textContent = text;
                parent.append(node);
                return node;
            };
            frame.replaceChildren();
            el('h2', title, frame).className = 'h5 mt-3';
            el('p', data.note, frame);
            if (data.unavailable) el('p', data.unavailable, frame).className = 'alert alert-info';
            const scroll = el('div', null, frame);
            scroll.className = 'comparison-scroll';
            const plot = el('div', null, scroll);
            plot.className = 'comparison-canvas';
            plot.style.minWidth = Math.max(300, data.labels.length * 54 + 65) + 'px';
            const canvas = el('canvas', null, plot);
            canvas.setAttribute('aria-hidden', 'true');
            const colors = ['#2368a2', '#a34b0d'];
            this.chart = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: data.datasets.map((series, index) => ({
                        ...series, backgroundColor: colors[index],
                    })),
                },
                options: {
                    maintainAspectRatio: false,
                    scales: {yAxes: [{ticks: {beginAtZero: true, precision: 0}}]},
                    tooltips: {mode: 'index', intersect: false},
                },
            });

            const details = el('details', null, frame);
            details.className = 'mt-3';
            el('summary', data.valuesLabel, details);
            const table = el('table', null, el('div', null, details));
            table.parentElement.className = 'table-responsive';
            table.className = 'table table-sm';
            const head = el('tr', null, el('thead', null, table));
            el('th', data.periodLabel, head).scope = 'col';
            data.datasets.forEach(series => { el('th', series.label, head).scope = 'col'; });
            const body = el('tbody', null, table);
            data.labels.forEach((label, index) => {
                const row = el('tr', null, body);
                el('th', label, row).scope = 'row';
                data.datasets.forEach(series => el('td', series.data[index], row));
            });
            const foot = el('tr', null, el('tfoot', null, table));
            el('th', data.totalLabel, foot).scope = 'row';
            data.datasets.forEach(series => el('td', series.data.reduce((sum, value) => sum + value, 0), foot));
        },

        pie(prop) {
            const labels = [];
            const data = [];
            const colors = [];
            const ctx = document.getElementById(prop.id);
            
            for (let i in prop.dados) {
                const legenda = prop.legendas && prop.legendas[i] ? prop.legendas[i] : i;
                colors.push(this.backgroundColors[data.length % this.backgroundColors.length]);
                data.push(parseInt(prop.dados[i]));
                labels.push(legenda);
            }
            
            this.chart = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    datasets: [
                        {
                            data: data,
                            backgroundColor: colors,
                        }
                    ],
                    labels: labels,
                }
            });
        },

        bar(prop) {
            const labels = [];
            const data = [];
            const colors = [];
            const ctx = document.getElementById(prop.id);

            for (let i in prop.dados) {
                const legenda = prop.legendas && prop.legendas[i] ? prop.legendas[i] : i;
                colors.push(this.backgroundColors[data.length % this.backgroundColors.length]);
                data.push(parseInt(prop.dados[i]));
                labels.push(legenda);
            }
            
            this.chart = new Chart(ctx, {
                type: 'bar',
                options: {
                    scales: {
                        yAxes: [
                            {
                                ticks: {
                                    callback: function(label, index, labels) {
                                        return App.Estatisticas.secToTime(label);
                                    }
                                }
                            }
                        ],
                    },
                    tooltips: {
                        callbacks: {
                            label: function(tooltipItem, data) {
                                return App.Estatisticas.secToTime(tooltipItem.yLabel);
                            }
                        }
                    }
                },
                data: {
                    datasets: [{
                        label: prop.titulo,
                        data: data,
                        backgroundColor: colors,
                    }],
                    labels: labels,
                }
            });
        }
    },
    
    secToTime(seconds) {
        var hours = Math.floor(seconds / 3600);
        var mins = Math.floor((seconds - (hours * 3600)) / 60);
        mins = mins < 10 ? '0' + mins : mins;
        var secs = Math.floor((seconds - (hours * 3600) - (mins * 60)));
        secs = secs < 10 ? '0' + secs : secs;
        return (hours > 0 ? hours + ":" : '') + mins + ":" + secs;
    },
    
    dateToSql(localeDate) {
        if (localeDate && localeDate != "") {
            var datetime = localeDate.split(' ');
            var date = datetime[0].split('/');
            var time = '';
            // date i18n
            var format = App.dateFormat.toLowerCase().split("/");
            var sqlDate = [];
            for (var i = 0; i < format.length; i++) {
                switch (format[i]) {
                    case 'd':
                        sqlDate[2] = date[i];
                    break;
                    case 'm':
                        sqlDate[1] = date[i];
                    break;
                    case 'y':
                        sqlDate[0] = date[i];
                    break;
                }
            }
            if (datetime.length > 1) {
                time = ' ' + datetime[1];
            }
            return sqlDate.join('-') + time;
        }
        return "";
    },  
};
