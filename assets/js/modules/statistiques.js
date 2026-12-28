$(function () {
    var en = document.documentElement.lang === 'en';
    var text = function (fr, anglais) { return en ? anglais : fr; };
    var $form = $('#filtres-bilan');
    var $results = $('#resultats-bilan');
    var charts = [];
    var $toggle = $('.bilan-toggle').prop('hidden', false);
    var $reset = $form.find('a');
    var fragment = location.hash;

    function libelleFiltres() {
        var choix = $form.find('select option:selected').filter(function () {
            return this.value !== '';
        }).map(function () { return this.text; }).get();
        $toggle.text(choix.length ? text('Filtres \u00b7 ', 'Filters \u00b7 ') + choix.join(' \u00b7 ') : text('Filtres', 'Filters'));
    }

    $toggle.on('click', function () {
        this.setAttribute('aria-expanded', String(this.getAttribute('aria-expanded') !== 'true'));
    });
    libelleFiltres();
    // Palette complémentaire harmonisée avec la charte marine (#0f2336) et émeraude (#0b6e4f)
    var colors = ['#1d6f8a', '#d4962a', '#128a65', '#c24148', '#4e6e8a'];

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

    function afficherOnglet(bouton) {
        var panneau = document.getElementById(bouton.getAttribute('aria-controls'));
        fragment = '#' + bouton.id;
        history.replaceState(null, '', location.search + fragment);
        draw($(panneau));
    }

    function initialiser() {
        var $tabs = $results.find('[role="tab"]');
        if (!$tabs.length || !window.bootstrap) {
            draw($results);
            return;
        }
        $results.find('.bilan-panneau').addClass('tab-pane').attr('tabindex', 0);
        $results.find('.bilan-onglets').prop('hidden', false);
        var selection = $tabs.filter(function () { return '#' + this.id === fragment; });
        var bouton = selection[0] || $tabs[0];
        $tabs.on('shown.bs.tab', function () { afficherOnglet(this); });
        bootstrap.Tab.getOrCreateInstance(bouton).show();
    }

    // Chart.js réserve au maximum la moitié du tracé aux libellés de l’axe vertical.
    function libelleAxe(index) {
        var ctx = this.chart.ctx;
        var largeur = Math.min(220, (this.chart.width - 36) / 2 - 12);
        var lignes = [''];
        ctx.save();
        ctx.font = Chart.defaults.font.size + 'px ' + Chart.defaults.font.family;
        this.getLabelForValue(index).split(' ').forEach(function (mot) {
            var i = lignes.length - 1;
            var texte = (lignes[i] + ' ' + mot).trim();
            if (lignes[i] && ctx.measureText(texte).width > largeur) {
                lignes.push(mot);
            } else {
                lignes[i] = texte;
            }
        });
        ctx.restore();
        return lignes;
    }

    // Chart.js doit mesurer un panneau visible pour dimensionner le canevas.
    function draw($zone) {
        if (!window.Chart) return;
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.font.size = 13;
        Chart.defaults.color = '#334e68';
        $results.find('.bilan-mesure').prop('hidden', !$zone.find('.bilan-comparaison').length)
            .find('select').prop('selectedIndex', mesure);
        $zone.find('canvas').each(function () {
            if (Chart.getChart(this)) return;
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
            if (horizontal) this.parentElement.style.setProperty('--lignes', data.labels.length);
            if (comparaison) {
                var spacing = this.closest('section').querySelector('#programmes') ? 54 : 46;
                this.parentElement.style.height = (40 + spacing * data.labels.length) + 'px';
            }
            data.datasets.forEach(function (series, i) {
                var c = colors[i % colors.length];
                series.backgroundColor = ring ? [colors[2], colors[3], colors[1]] : c;
                series.borderColor = ring ? '#ffffff' : c;
                series.borderWidth = type === 'bar' ? 0 : 2;
                if (horizontal) {
                    series.borderRadius = 6;
                    series.borderSkipped = false;
                }
                if (ring) {
                    series.hoverOffset = 6;
                }
                if (comparaison) series.hidden = i !== mesure;
                series.maxBarThickness = comparaison ? 18 : 24;
            });
            this.parentElement.hidden = false;
            var options = {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                layout: { padding: { right: horizontal ? 40 : 0 } },
                indexAxis: horizontal ? 'y' : 'x',
                plugins: {
                    legend: { position: 'top', display: !comparaison && (ring || data.datasets.length > 1),
                        labels: { boxWidth: 12, usePointStyle: true, pointStyle: 'circle', color: '#0f2336' } }
                }
            };
            if (!ring) {
                var count = { beginAtZero: true, grid: { color: '#e6edf3' }, border: { display: false }, ticks: { precision: 0, color: '#496177' } };
                var category = { grid: { display: false }, border: { display: false }, ticks: { color: '#0f2336' } };
                if (horizontal) {
                    category.ticks = { autoSkip: false, color: '#0f2336', callback: libelleAxe };
                }
                options.scales = horizontal ? { x: count, y: category } : { x: category, y: count };
            }
            charts.push(new Chart(this, { type: type, data: data, options: options, plugins: [effectifs] }));
            this.closest('section').querySelector('details').open = false;
        });
    }

    $reset.on('click', function (event) {
        event.preventDefault();
        if ($results.attr('aria-busy')) return;
        $form.find('select').val('');
        $form[0].requestSubmit();
    });

    var filtresAppliques = $form.serialize();

    // Au retour d'un autre onglet, garder les filtres en cours de saisie.
    $(document).on('visibilitychange', function () {
        if (!document.hidden && $form.serialize() === filtresAppliques) actualiser(true);
    });

    $form.on('submit', function (event) {
        event.preventDefault();
        actualiser(false);
    });

    function actualiser(automatique) {
        if ($results.attr('aria-busy')) return;
        var values = $form.serializeArray();
        var query = values.filter(function (item) {
            return item.name !== 'a' && item.name !== 'c';
        });
        var $state = $('#etat-bilan').removeClass('visually-hidden').text(text('Calcul en cours\u2026', 'Calculating\u2026'));
        $form.find('button, select').prop('disabled', true);
        $results.attr('aria-busy', 'true');
        $.ajax({ url: $form.attr('data-url'), data: query, dataType: 'json', timeout: 15000 })
            .done(function (response) {
                $results.find('[role="tab"]').each(function () {
                    var tab = window.bootstrap && bootstrap.Tab.getInstance(this);
                    if (tab) tab.dispose();
                });
                charts.forEach(function (chart) { chart.destroy(); });
                charts = [];
                // Une déclaration peut introduire une année ou un programme absent à l'ouverture.
                $form.find('select').each(function () {
                    $(this).html(response.data.options[this.name]);
                });
                filtresAppliques = $.param(values);
                $results.html(response.data.html);
                history.replaceState(null, '', '?' + $.param(values) + fragment);
                libelleFiltres();
                if (!automatique && $toggle.is(':visible')) $toggle.attr('aria-expanded', 'false').trigger('focus');
                $('#espace-nav a[href*="c=statistique"]').each(function () {
                    var url = new URL(this.href);
                    query.forEach(function (item) {
                        if (item.name !== 'vue') url.searchParams.set(item.name, item.value);
                    });
                    this.href = url.href;
                });
                var total = response.data.total;
                $state.addClass('visually-hidden').text(total + (total === 1 ? text(' dossier', ' file') : text(' dossiers', ' files')));
                initialiser();
            })
            .fail(function (xhr) {
                $state.text((xhr.responseJSON && xhr.responseJSON.message) ||
                    'Mise à jour impossible. Les résultats précédents restent affichés. Réessayez.');
            })
            .always(function () {
                $form.find('button, select').prop('disabled', false);
                $results.removeAttr('aria-busy');
            });
    }
    initialiser();
});
