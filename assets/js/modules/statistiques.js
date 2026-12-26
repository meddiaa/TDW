$(function () {
    var $form = $('#filtres-bilan');
    var $results = $('#resultats-bilan');
    var charts = [];
    var colors = ['#284d6c', '#966300', '#0b6e4f', '#a7363d', '#715487'];

    // Les effectifs restent visibles sans survol, y compris sur écran tactile.
    var effectifs = {
        id: 'effectifs',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx;
            ctx.save();
            ctx.fillStyle = '#0f2336';
            ctx.font = '600 12px Segoe UI, sans-serif';
            ctx.textBaseline = 'middle';
            if (chart.config.type === 'doughnut') {
                var centre = chart.getDatasetMeta(0).data[0];
                var total = chart.data.datasets[0].data.reduce(function (sum, value, i) {
                    return sum + (chart.getDataVisibility(i) ? value : 0);
                }, 0);
                ctx.textAlign = 'center';
                ctx.font = 'bold 26px Segoe UI, sans-serif';
                ctx.fillText(total, centre.x, centre.y);
            } else if (chart.config.type === 'bar') {
                chart.getSortedVisibleDatasetMetas().forEach(function (meta) {
                    meta.data.forEach(function (bar, i) {
                        var value = chart.data.datasets[meta.index].data[i];
                        if (value || chart.canvas.closest('.bilan-comparaison')) ctx.fillText(value, bar.x + 5, bar.y);
                    });
                });
            }
            ctx.restore();
        }
    };

    var mesure = 0;
    $results.on('change', '.bilan-mesure select', function () {
        mesure = this.selectedIndex;
        charts.forEach(function (chart) {
            if (!chart.canvas.closest('.bilan-comparaison')) return;
            chart.data.datasets.forEach(function (series, i) {
                chart.setDatasetVisibility(i, i === mesure);
            });
            chart.update();
        });
    });

    function draw() {
        if (!window.Chart) return;
        $results.find('.bilan-mesure').prop('hidden', false).find('select').prop('selectedIndex', mesure);
        $results.find('canvas').each(function () {
            var type = this.dataset.type;
            var data = JSON.parse(this.dataset.chart);
            var ring = type === 'doughnut';
            if (ring) {
                data.labels = data.labels.map(function (label, index) {
                    return label + ' (' + data.datasets[0].data[index] + ')';
                });
            }
            var horizontal = type === 'bar';
            var comparaison = this.closest('.bilan-comparaison') !== null;
            if (comparaison) {
                var spacing = this.closest('section').querySelector('#programmes') ? 62 : 46;
                this.parentElement.style.height = (40 + spacing * data.labels.length) + 'px';
            }
            data.datasets.forEach(function (series, i) {
                series.backgroundColor = ring ? [colors[2], colors[3], colors[1]] : colors[i];
                series.borderColor = ring ? '#ffffff' : colors[i];
                series.borderWidth = type === 'bar' ? 0 : 2;
                if (comparaison) series.hidden = i !== mesure;
                series.maxBarThickness = comparaison ? 16 : 22;
            });
            this.parentElement.hidden = false;
            var options = {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                layout: { padding: { right: horizontal ? 36 : 0 } },
                indexAxis: horizontal ? 'y' : 'x',
                plugins: {
                    legend: { position: 'bottom', display: !comparaison && (ring || data.datasets.length > 1),
                        labels: { boxWidth: 12, color: '#0f2336' } }
                }
            };
            if (!ring) {
                var count = { beginAtZero: true, ticks: { precision: 0 } };
                var category = { grid: { display: false } };
                if (horizontal) {
                    category.ticks = {
                        autoSkip: false,
                        callback: function (index) {
                            var text = this.getLabelForValue(index);
                            var limit = this.chart.width < 420 ? 18 : 29;
                            var lines = [''];
                            text.split(' ').forEach(function (word) {
                                var last = lines.length - 1;
                                if (lines[last] && lines[last].length + word.length >= limit) {
                                    lines.push(word);
                                } else {
                                    lines[last] = (lines[last] + ' ' + word).trim();
                                }
                            });
                            return lines;
                        }
                    };
                }
                options.scales = horizontal ? { x: count, y: category } : { x: category, y: count };
            }
            charts.push(new Chart(this, { type: type, data: data, options: options, plugins: [effectifs] }));
            this.closest('section').querySelector('details').open = false;
        });
    }

    $form.on('submit', function (event) {
        event.preventDefault();
        var values = $form.serializeArray();
        var query = values.filter(function (item) {
            return item.name !== 'a' && item.name !== 'c';
        });
        var $state = $('#etat-bilan').text('Calcul en cours…');
        $form.find('button, select').prop('disabled', true);
        $results.attr('aria-busy', 'true');
        $.ajax({ url: $form.attr('data-url'), data: query, dataType: 'json', timeout: 15000 })
            .done(function (response) {
                charts.forEach(function (chart) { chart.destroy(); });
                charts = [];
                $results.html(response.data.html);
                history.replaceState(null, '', '?' + $.param(values));
                $('#espace-nav a[href*="c=statistique"]').each(function () {
                    var url = new URL(this.href);
                    query.forEach(function (item) {
                        if (item.name !== 'vue') url.searchParams.set(item.name, item.value);
                    });
                    this.href = url.href;
                });
                var total = response.data.total;
                $state.text(total + (total === 1 ? ' dossier' : ' dossiers'));
                draw();
            })
            .fail(function (xhr) {
                $state.text((xhr.responseJSON && xhr.responseJSON.message) ||
                    'Mise à jour impossible. Les résultats précédents restent affichés. Réessayez.');
            })
            .always(function () {
                $form.find('button, select').prop('disabled', false);
                $results.removeAttr('aria-busy');
            });
    });
    draw();
});
