/**
 * Module jQuery réutilisable (Cours 4 Objectif 6 & Cours 5 Objectif 8) :
 * 1. Tri dynamique ascendant/descendant sur chaque colonne des tableaux .tdw-js-table
 * 2. Recherche et filtrage instantané par colonne (inputs .tdw-col-search)
 * 3. Gestion de la Bascule « Projet confidentiel » et actualisation Ajax du tableau des soumissions
 */
$(document).ready(function () {
    var en = document.documentElement.lang === 'en';
    var text = function (fr, anglais) { return en ? anglais : fr; };

    $(document).on('click', '[data-consultation-tab]', function () {
        var selected = $(this).attr('data-consultation-tab');
        $('[data-consultation-tab]').attr('aria-selected', 'false');
        $(this).attr('aria-selected', 'true');
        $('[data-consultation-panel]').prop('hidden', true);
        $('[data-consultation-panel="' + selected + '"]').prop('hidden', false);
        var consultationUrl = new URL(window.location.href);
        consultationUrl.searchParams.set('tab', selected);
        consultationUrl.hash = selected === 'partners' ? 'consultation-partners' : 'consultation-projects';
        history.replaceState(null, '', consultationUrl.pathname + '?' + consultationUrl.searchParams.toString() + consultationUrl.hash);
    });
    $('.tdw-diaporama-cadre').each(function () {
        var $cadre = $(this);
        var $piste = $cadre.find('.tdw-diaporama-piste');
        var $slides = $piste.children('.tdw-diapo-slide');
        var $dots = $cadre.find('.tdw-diapo-dots button');
        var $progress = $cadre.find('.tdw-diapo-progress-bar');
        var total = $slides.length;
        if (!total) {
            return;
        }

        // Pré-décodage asynchrone des images hors cadre pour éviter toute latence au premier clic
        $slides.find('img').each(function () {
            if (typeof this.decode === 'function') {
                this.decode().catch(function () {});
            }
        });

        var diapoIndex = 0;
        var intervalMs = 5500;
        var autoTimer = null;
        var isPaused = false;
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        $cadre.addClass('is-js-ready');

        function restartProgress() {
            if (!$progress.length || reduceMotion || total <= 1) {
                return;
            }
            $cadre.removeClass('is-playing');
            // Lecture isolée sur la barre de progression uniquement (sans forcer le recalcul du rail)
            void $progress[0].offsetWidth;
            $cadre.addClass('is-playing');
        }

        function scheduleNext() {
            clearTimeout(autoTimer);
            if (reduceMotion || isPaused || total <= 1 || document.hidden) {
                return;
            }
            autoTimer = setTimeout(function () {
                selectDiapo(diapoIndex + 1);
            }, intervalMs);
        }

        function selectDiapo(index) {
            diapoIndex = ((index % total) + total) % total;
            // Chaque diapositive occupe 100 % du cadre + 2 % d'espacement noir = pas exact de 102 %
            var offsetPercent = -(diapoIndex * 102);
            $piste[0].style.transform = 'translate3d(' + offsetPercent + '%, 0, 0)';

            $slides.removeClass('is-active').attr('aria-hidden', 'true')
                .eq(diapoIndex).addClass('is-active').removeAttr('aria-hidden');

            $dots.removeClass('is-active').removeAttr('aria-current')
                .eq(diapoIndex).addClass('is-active').attr('aria-current', 'true');

            restartProgress();
            scheduleNext();
        }

        function setPaused(paused) {
            isPaused = paused;
            $cadre.toggleClass('is-paused', paused);
            if (paused) {
                clearTimeout(autoTimer);
            } else {
                restartProgress();
                scheduleNext();
            }
        }

        $cadre.on('click', '[data-diapo-prev], .tdw-diapo-prev', function (e) {
            e.preventDefault();
            selectDiapo(diapoIndex - 1);
        });

        $cadre.on('click', '[data-diapo-next], .tdw-diapo-next', function (e) {
            e.preventDefault();
            selectDiapo(diapoIndex + 1);
        });

        $cadre.on('click', '[data-diapo-dot]', function (e) {
            e.preventDefault();
            selectDiapo(Number($(this).attr('data-diapo-dot')) || 0);
        });

        $cadre.on('mouseenter focusin', function () {
            setPaused(true);
        });

        $cadre.on('mouseleave focusout', function (e) {
            if (e.type === 'focusout' && e.relatedTarget && $cadre[0].contains(e.relatedTarget)) {
                return;
            }
            setPaused(false);
        });

        $cadre.on('keydown', function (e) {
            if (e.key === 'ArrowLeft') {
                e.preventDefault();
                selectDiapo(diapoIndex - 1);
            } else if (e.key === 'ArrowRight') {
                e.preventDefault();
                selectDiapo(diapoIndex + 1);
            }
        });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                clearTimeout(autoTimer);
                $cadre.addClass('is-paused');
            } else if (!isPaused) {
                $cadre.removeClass('is-paused');
                restartProgress();
                scheduleNext();
            }
        });

        selectDiapo(0);
    });

    $('[data-home-calls-carousel]').each(function () {
        var $carousel = $(this);
        var $track = $carousel.find('.tdw-home-call-track');
        var $cards = $track.children('.tdw-home-call-card');
        var $dots = $carousel.next('.tdw-home-call-dots').find('button');
        var total = $cards.length;
        var activeIndex = 0;
        if (!total) return;

        function signedDistance(index) {
            var diff = ((index - activeIndex) % total + total) % total;
            if (diff > total / 2) {
                diff -= total;
            }
            return diff;
        }

        function renderRing() {
            $cards.each(function (index) {
                var $card = $(this);
                var d = signedDistance(index);
                var state = d === 0 ? 'is-active' : (d === -1 ? 'is-prev' : (d === 1 ? 'is-next' : 'is-back'));
                $card.removeClass('is-active is-prev is-next is-back').addClass(state);
                if (d === 0) {
                    $card.removeAttr('aria-hidden').find('a,button').removeAttr('tabindex');
                } else {
                    $card.attr('aria-hidden', 'true').find('a,button').attr('tabindex', '-1');
                }
            });
            $dots.removeClass('is-active').removeAttr('aria-current')
                .eq(activeIndex).addClass('is-active').attr('aria-current', 'true');
        }

        function move(delta) {
            activeIndex = ((activeIndex + delta) % total + total) % total;
            renderRing();
        }

        $carousel.find('[data-calls-prev]').on('click', function () { move(-1); });
        $carousel.find('[data-calls-next]').on('click', function () { move(1); });
        $dots.on('click', function () {
            activeIndex = Number($(this).attr('data-calls-dot')) || 0;
            renderRing();
        });
        $cards.on('click', function (e) {
            var $card = $(this);
            if ($card.hasClass('is-prev')) {
                e.preventDefault();
                move(-1);
            } else if ($card.hasClass('is-next')) {
                e.preventDefault();
                move(1);
            }
        });
        renderRing();
    });

    // --- Vitrine des partenaires façon Apple Watch (ruche de logos ronds à agrandissement radial) ---
    $('[data-watch-dock]').each(function () {
        var box = this;
        var $box = $(box);
        var $bubbles = $box.find('.tdw-watch-bubble');
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!$bubbles.length || reduceMotion) {
            return;
        }

        var centers = [];
        var activeEl = null;

        function mesurerCentresAuRepos() {
            centers = [];
            $bubbles.each(function () {
                var el = this;
                var x = el.offsetWidth / 2;
                var y = el.offsetHeight / 2;
                var node = el;
                while (node && node !== box) {
                    x += node.offsetLeft;
                    y += node.offsetTop;
                    node = node.offsetParent;
                }
                centers.push({ el: el, x: x, y: y });
            });
        }

        function reinitialiserRuche() {
            activeEl = null;
            for (var i = 0; i < centers.length; i++) {
                var item = centers[i].el;
                item.classList.remove('is-popped');
                item.style.transform = '';
                item.style.zIndex = '';
            }
        }

        function activerBulle(cible, pointerX, pointerY) {
            if (!centers.length) {
                mesurerCentresAuRepos();
            }
            var source = null;
            for (var i = 0; i < centers.length; i++) {
                if (centers[i].el === cible) {
                    source = centers[i];
                    break;
                }
            }
            if (!source) {
                return;
            }
            activeEl = cible;
            var rayon = 235;

            for (var j = 0; j < centers.length; j++) {
                var b = centers[j];
                if (b.el === cible) {
                    var pullX = typeof pointerX === 'number' ? Math.max(-5, Math.min(5, (pointerX - source.x) * 0.12)) : 0;
                    var pullY = typeof pointerY === 'number' ? Math.max(-5, Math.min(5, (pointerY - source.y) * 0.12)) : 0;
                    b.el.classList.add('is-popped');
                    b.el.style.zIndex = '20';
                    b.el.style.transform = 'translate3d(' + pullX.toFixed(1) + 'px, ' + pullY.toFixed(1) + 'px, 0) scale(1.5)';
                    continue;
                }

                b.el.classList.remove('is-popped');
                var dx = b.x - source.x;
                var dy = b.y - source.y;
                var dist = Math.sqrt(dx * dx + dy * dy) || 1;

                if (dist < rayon) {
                    var onde = 0.5 * (1 + Math.cos(Math.PI * dist / rayon));
                    var echelle = 1 + (0.16 * onde);
                    var pousse = 34 * onde;
                    var tx = (dx / dist) * pousse;
                    var ty = (dy / dist) * pousse;
                    b.el.style.zIndex = '5';
                    b.el.style.transform = 'translate3d(' + tx.toFixed(1) + 'px, ' + ty.toFixed(1) + 'px, 0) scale(' + echelle.toFixed(3) + ')';
                } else {
                    var recul = 6;
                    b.el.style.zIndex = '1';
                    b.el.style.transform = 'translate3d(' + ((dx / dist) * recul).toFixed(1) + 'px, ' + ((dy / dist) * recul).toFixed(1) + 'px, 0) scale(0.93)';
                }
            }
        }

        mesurerCentresAuRepos();
        $(window).on('resize', function () {
            reinitialiserRuche();
            mesurerCentresAuRepos();
        });

        $bubbles.on('mouseenter', function (e) {
            var rect = box.getBoundingClientRect();
            activerBulle(this, e.clientX - rect.left, e.clientY - rect.top);
        });

        $bubbles.on('mousemove', function (e) {
            if (activeEl === this) {
                var rect = box.getBoundingClientRect();
                activerBulle(this, e.clientX - rect.left, e.clientY - rect.top);
            }
        });

        $bubbles.on('focusin', function () {
            activerBulle(this);
        });

        $bubbles.on('mouseleave', function (e) {
            if (e.relatedTarget && $(e.relatedTarget).closest('.tdw-watch-bubble').length) {
                return;
            }
            reinitialiserRuche();
        });

        $box.on('mouseleave focusout', function (e) {
            if (e.type === 'focusout' && e.relatedTarget && box.contains(e.relatedTarget)) {
                return;
            }
            reinitialiserRuche();
        });
    });

    /**
     * Aplatit temporairement les cellules fusionnées (rowspan) d'un tableau en lignes atomiques
     * afin que le tri et la recherche par colonne avec jQuery fonctionnent sans décaler les colonnes.
     */
    function preparerLignesAtomiques($table) {
        if ($table.data('atomicReady') || !$table.find('tbody [rowspan]').length) {
            return;
        }

        var $tbody = $table.find('tbody');
        var rows = $tbody.find('tr').toArray();
        var grid = [];

        for (var r = 0; r < rows.length; r++) {
            grid[r] = grid[r] || [];
            var colIndex = 0;
            $(rows[r]).children('td, th').each(function () {
                while (grid[r][colIndex] !== undefined) {
                    colIndex++;
                }
                var $cell = $(this);
                var rowspan = parseInt($cell.attr('rowspan') || '1', 10);
                var colspan = parseInt($cell.attr('colspan') || '1', 10);
                var cleanHtml = $cell.html();
                var cleanClass = ($cell.attr('class') || '').replace('tdw-merged-cell', '').trim();

                for (var dr = 0; dr < rowspan; dr++) {
                    grid[r + dr] = grid[r + dr] || [];
                    for (var dc = 0; dc < colspan; dc++) {
                        grid[r + dr][colIndex + dc] = {
                            html: cleanHtml,
                            className: cleanClass,
                            tag: this.tagName.toLowerCase()
                        };
                    }
                }
                colIndex += colspan;
            });
        }

        $tbody.empty();
        for (var i = 0; i < grid.length; i++) {
            var $tr = $('<tr></tr>');
            for (var j = 0; j < grid[i].length; j++) {
                var cellInfo = grid[i][j];
                var $td = $('<' + cellInfo.tag + '></' + cellInfo.tag + '>').html(cellInfo.html);
                if (cellInfo.className) {
                    $td.attr('class', cellInfo.className);
                }
                $tr.append($td);
            }
            $tbody.append($tr);
        }

        $table.data('atomicReady', true);
    }

    function actualiserPagination($table, page) {
        var size = parseInt($table.attr('data-page-size') || '0', 10);
        if (!size) return;
        var $rows = $table.find('tbody tr').not('.tdw-empty-filter-row');
        var $matches = $rows.filter(function () { return $(this).attr('data-filtered-out') !== 'true'; });
        var totalPages = Math.max(1, Math.ceil($matches.length / size));
        var current = Math.min(Math.max(parseInt(page || $table.data('page') || 1, 10), 1), totalPages);
        $table.data('page', current);
        $rows.hide();
        $matches.slice((current - 1) * size, current * size).show();
        var $nav = $table.closest('.tdw-table-wrapper').find('[data-pagination-for="' + $table.attr('id') + '"]');
        if (!$nav.length) return;
        if ($matches.length <= size) { $nav.empty().hide(); return; }
        var html = '<span class="tdw-pagination-count">' + current + ' / ' + totalPages + '</span>';
        html += '<button type="button" class="btn btn-sm tdw-btn-outline" data-page-prev' + (current === 1 ? ' disabled' : '') + '>‹</button>';
        for (var i = 1; i <= totalPages; i++) {
            html += '<button type="button" class="btn btn-sm ' + (i === current ? 'tdw-btn-primary' : 'tdw-btn-outline') + '" data-page-number="' + i + '" aria-label="' + text('Page ', 'Page ') + i + '"' + (i === current ? ' aria-current="page"' : '') + '>' + i + '</button>';
        }
        html += '<button type="button" class="btn btn-sm tdw-btn-outline" data-page-next' + (current === totalPages ? ' disabled' : '') + '>›</button>';
        $nav.html(html).show();
    }

    $('table.tdw-js-table[data-page-size]').each(function () { actualiserPagination($(this), 1); });
    $(document).on('click', '[data-page-number], [data-page-prev], [data-page-next]', function () {
        var $button = $(this);
        var $nav = $button.closest('.tdw-table-pagination');
        var $table = $('#' + $nav.attr('data-pagination-for'));
        if (!$table.length || $button.prop('disabled')) return;
        var page = parseInt($table.data('page') || 1, 10);
        if ($button.is('[data-page-number]')) page = parseInt($button.attr('data-page-number'), 10);
        if ($button.is('[data-page-prev]')) page--;
        if ($button.is('[data-page-next]')) page++;
        actualiserPagination($table, page);
    });

    // --- 1. Filtrage par colonne avec jQuery (Objectif 6) ---
    $(document).on('input', '.tdw-col-search', function () {
        var $input = $(this);
        var $table = $input.closest('table.tdw-js-table');
        preparerLignesAtomiques($table);

        var activeFilters = [];
        $table.find('.tdw-col-search').each(function () {
            var colIdx = parseInt($(this).attr('data-col-index'), 10);
            var needle = $.trim($(this).val()).toLowerCase();
            if (needle !== '') {
                activeFilters.push({ col: colIdx, query: needle });
            }
        });

        var visibleCount = 0;
        $table.find('tbody tr').not('.tdw-empty-filter-row').each(function () {
            var $row = $(this);
            var match = true;

            for (var k = 0; k < activeFilters.length; k++) {
                var cellText = $row.children('td, th').eq(activeFilters[k].col).text().toLowerCase();
                if (cellText.indexOf(activeFilters[k].query) === -1) {
                    match = false;
                    break;
                }
            }

            if (match) {
                $row.attr('data-filtered-out', 'false');
                visibleCount++;
            } else {
                $row.attr('data-filtered-out', 'true').hide();
            }
        });

        $table.find('tbody tr.tdw-empty-filter-row').remove();
        if (visibleCount === 0) {
            var colCount = $table.find('thead tr:first th').length || 1;
            $table.find('tbody').append(
                '<tr class="tdw-empty-filter-row"><td colspan="' + colCount + '" class="text-center text-muted py-3">' +
                'Aucun enregistrement ne correspond aux filtres saisis. Effacez un champ de recherche pour réafficher les lignes.' +
                '</td></tr>'
            );
        }
        actualiserPagination($table, 1);
    });

    // --- 2. Tri par colonne avec jQuery (Objectif 6) ---
    $(document).on('click', 'table.tdw-js-table th.tdw-sortable', function () {
        var $th = $(this);
        var $table = $th.closest('table.tdw-js-table');
        preparerLignesAtomiques($table);

        var colIndex = parseInt($th.attr('data-col-index'), 10);
        var currentDir = $th.attr('data-sort-dir') || 'none';
        var nextDir = (currentDir === 'asc') ? 'desc' : 'asc';

        $table.find('th.tdw-sortable').attr('data-sort-dir', 'none')
            .removeAttr('aria-sort');
        $th.attr('data-sort-dir', nextDir)
            .attr('aria-sort', nextDir === 'asc' ? 'ascending' : 'descending');

        var $tbody = $table.find('tbody');
        var rows = $tbody.find('tr').not('.tdw-empty-filter-row').toArray();

        rows.sort(function (a, b) {
            var valA = $.trim($(a).children('td, th').eq(colIndex).text());
            var valB = $.trim($(b).children('td, th').eq(colIndex).text());

            if (/^\d{2}\/\d{2}\/\d{4}$/.test(valA)) {
                valA = valA.split('/').reverse().join('');
                valB = valB.split('/').reverse().join('');
            }
            var numA = parseFloat(valA.replace(/\s+/g, '').replace(',', '.'));
            var numB = parseFloat(valB.replace(/\s+/g, '').replace(',', '.'));

            var cmp = 0;
            if (!isNaN(numA) && !isNaN(numB) && /^[\d\s,.-]+/.test(valA) && /^[\d\s,.-]+/.test(valB)) {
                cmp = numA - numB;
            } else {
                cmp = valA.localeCompare(valB, 'fr', { sensitivity: 'base' });
            }
            return nextDir === 'asc' ? cmp : -cmp;
        });

        $.each(rows, function (_, row) {
            $tbody.append(row);
        });
        actualiserPagination($table, 1);
    });

    // --- 3. Bascule de mode « Projet confidentiel » dans le formulaire de proposition ---
    function actualiserChampsConfidentiels() {
        var $chk = $('#chk_est_confidentiel');
        if ($chk.length === 0) {
            return;
        }
        var isConf = $chk.is(':checked');
        $('#bloc-details-non-confidentiels').toggleClass('d-none', isConf).find(':input').prop('disabled', isConf);
        $('#btn-soumettre-direct, #hint-budget-nature').toggleClass('d-none', isConf);
        $('#btn-soumettre-direct').prop('disabled', isConf);
        $('#note-confidentiel-active').toggleClass('d-none', !isConf);
    }

    $(document).on('change', '#chk_est_confidentiel', actualiserChampsConfidentiels);
    actualiserChampsConfidentiels();

    $('#id_type_besoin').on('change', function () {
        $('#besoin_description').prop('required', !!this.value).parent().toggleClass('d-none', !this.value);
    }).trigger('change');
    $('#decision').on('change', function () {
        var refus = this.value === 'refus';
        $(this.form).find('#motif_refus, [name=id_cause]').prop('required', refus).prop('disabled', !refus);
        $('#motif_refus').parent().toggleClass('d-none', !refus);
    }).trigger('change');

    function actualiserFinancement() {
        var portee = $('#id_portee').val();
        $('#id_programme option[data-portee]').each(function () {
            this.hidden = this.dataset.portee !== portee;
            if (this.hidden && this.selected) $('#id_programme').val('');
        });
        var programme = $('#id_programme').val();
        $('#id_appel option[data-programme]').each(function () {
            this.hidden = this.dataset.programme !== programme;
            if (this.hidden && this.selected) $('#id_appel').val('');
        });
        var facultatif = $('[name=id_nature] option:selected, #id_programme option:selected').is('[data-budget-requis="0"]');
        $('#hint-budget-nature').text(facultatif ? text('Budget facultatif.', 'Budget is optional.') : text('Budget estim\u00e9 requis au d\u00e9p\u00f4t.', 'An estimated budget is required for submission.'));
    }
    if ($('#budget_estime').length) {
        $('#id_portee, #id_programme, [name=id_nature]').on('change', actualiserFinancement);
        actualiserFinancement();
    }

    // --- 5. Actualisation Ajax du tableau des projets/équipes sans recharger la page (Objectif 8) ---
    $(document).on('click', '#btn-ajax-refresh-equipes', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var url = $btn.attr('data-ajax-url');
        var $status = $('#ajax-equipes-status');

        $btn.prop('disabled', true);
        $status.text(text('Actualisation en cours...', 'Refreshing...'));

        $.getJSON(url, function (resp) {
            if (resp && resp.success && resp.data && resp.data.html) {
                $('#conteneur-table-equipes').html(resp.data.html);
                $status.text(en ? 'Table synchronised (' + resp.data.count + ' rows).' : 'Tableau synchronis\u00e9 (' + resp.data.count + ' lignes).');
            } else {
                $status.text(en ? 'The table could not be refreshed.' : "Impossible d\'actualiser le tableau.");
            }
        }).fail(function () {
            $status.text(en ? 'Network error during the Ajax request.' : 'Erreur r?seau lors de la requ?te Ajax.');
        }).always(function () {
            $btn.prop('disabled', false);
        });
    });

    // --- 6. Consultation nationale : filtres combinables sans rechargement ---
    $('#consultation-filters').on('submit', function (event) {
        event.preventDefault();
        var $button = $('#btn-consultation-ajax');
        var search = $(this).serialize();
        var url = $button.attr('data-url');
        var query = $.param($('#consultation-filters').serializeArray().filter(function (field) {
            return field.name !== 'c' && field.name !== 'a';
        }));
        $button.prop('disabled', true).text(text('Actualisation...', 'Refreshing...'));
        $.getJSON(url + '&' + query, function (resp) {
            if (resp && resp.success && resp.data) {
                var $fields = $('#project-fields').empty();
                new URLSearchParams(search).forEach(function (value, key) {
                    if (value && key !== 'c' && key !== 'a' && !key.startsWith('partenaire_')) {
                        $('<input>', {type: 'hidden', name: key, value: value}).appendTo($fields);
                    }
                });
                history.replaceState(null, '', '?' + search);
                $('#export-csv').attr('href', 'index.php?c=consultation&a=csv&' + query);
                $('#consultation-table').html(resp.data.html);
                actualiserPagination($('#dossiers'), 1);
                $('#consultation-count').text(resp.data.count + (resp.data.count === 1 ? (en ? ' result' : ' r?sultat') : (en ? ' results' : ' r?sultats')));
            }
        }).fail(function (xhr) {
            $('#consultation-count').text((xhr.responseJSON && xhr.responseJSON.message) || text('Erreur lors de la recherche', 'Search failed'));
        }).always(function () {
            $button.prop('disabled', false).text(text('Filtrer', 'Filter'));
        });
    });


    $('.tdw-toast.alert-success, .tdw-toast.alert-info').each(function () {
        var toast = this;
        var timer = setTimeout(function () {
            bootstrap.Alert.getOrCreateInstance(toast).close();
        }, 4500);
        $(toast).on('mouseenter focusin close.bs.alert', function () { clearTimeout(timer); });
    });

    var $menu = $('.tdw-menu-toggle');
    var $rubriques = $('.espace-toggle').prop('hidden', false);
    var panneau = document.querySelector('.espace-menu');
    if (panneau && window.ResizeObserver) {
        // Le logo et les libellés configurables peuvent modifier la hauteur du bandeau.
        var bandeau = document.querySelector('.tdw-navbar-sticky');
        function ajusterMenu() {
            var haut = bandeau.getBoundingClientRect().height;
            var tient = haut + panneau.offsetHeight <= window.innerHeight;
            panneau.style.setProperty('--hauteur-bandeau', tient ? haut + 'px' : 'auto');
        }
        var dimensions = new ResizeObserver(ajusterMenu);
        dimensions.observe(bandeau);
        dimensions.observe(panneau);
        $(window).on('resize', ajusterMenu);
    }
    function fermerMenu() {
        $menu.attr('aria-expanded', 'false');
    }
    $menu.on('click', function () {
        $rubriques.attr('aria-expanded', 'false');
        $menu.attr('aria-expanded', $menu.attr('aria-expanded') !== 'true' ? 'true' : 'false');
    });
    $('#navigation a').on('click', fermerMenu);
    $(document).on('keydown', function (event) {
        if (event.key === 'Escape' && $menu.attr('aria-expanded') === 'true') {
            fermerMenu();
            $menu.trigger('focus');
        } else if (event.key === 'Escape' && $rubriques.is(':visible') && $rubriques.attr('aria-expanded') === 'true') {
            $rubriques.attr('aria-expanded', 'false').trigger('focus');
        }
    });
    var $confirmModal = $('#tdw-confirm-modal');
    var $confirmDialog = $confirmModal.find('.tdw-confirm-dialog');
    var $confirmMessage = $('#tdw-confirm-message');
    var $confirmTitle = $('#tdw-confirm-title');
    var $confirmCancel = $('#tdw-confirm-cancel');
    var $confirmAccept = $('#tdw-confirm-accept');
    var confirmState = null;

    function fermerConfirmation(restaurerFocus) {
        if (!$confirmModal.length || $confirmModal.prop('hidden')) {
            return;
        }
        $confirmModal.prop('hidden', true);
        var precedent = confirmState ? confirmState.bouton : null;
        confirmState = null;
        if (restaurerFocus && precedent && typeof precedent.focus === 'function') {
            precedent.focus();
        }
    }

    if ($confirmModal.length) {
        var estAnglais = document.documentElement.lang === 'en';
        $confirmTitle.text(estAnglais ? 'Confirmation required' : 'Confirmation requise');
        $confirmCancel.text(estAnglais ? 'Cancel' : 'Annuler');
        $confirmAccept.text(estAnglais ? 'Confirm' : 'Confirmer');

        $confirmCancel.on('click', function () {
            fermerConfirmation(true);
        });
        $confirmModal.on('click', function (event) {
            if (event.target === this) {
                fermerConfirmation(true);
            }
        });
        $confirmAccept.on('click', function () {
            var state = confirmState;
            fermerConfirmation(false);
            if (!state) {
                return;
            }
            state.form.dataset.confirmBypass = '1';
            if (typeof state.form.requestSubmit === 'function') {
                state.form.requestSubmit(state.bouton);
            } else {
                state.form.submit();
            }
        });
        $(document).on('keydown', function (event) {
            if (event.key === 'Escape' && !$confirmModal.prop('hidden')) {
                event.preventDefault();
                fermerConfirmation(true);
            }
        });
    }

    $(document).on('submit', 'form', function (event) {
        var form = this;
        if (form.dataset.confirmBypass === '1') {
            delete form.dataset.confirmBypass;
            return;
        }
        var bouton = event.originalEvent ? event.originalEvent.submitter : null;
        if (!bouton || !bouton.dataset.confirm) {
            return;
        }
        if (!$confirmModal.length) {
            if (!window.confirm(bouton.dataset.confirm)) {
                event.preventDefault();
            }
            return;
        }
        event.preventDefault();
        confirmState = { form: form, bouton: bouton };
        var danger = $(bouton).hasClass('btn-outline-danger') || $(bouton).hasClass('btn-danger');
        $confirmDialog.toggleClass('is-danger', danger);
        $confirmAccept
            .toggleClass('tdw-confirm-btn-danger', danger)
            .toggleClass('tdw-btn-primary', !danger);
        $confirmMessage.text(bouton.dataset.confirm);
        $confirmModal.prop('hidden', false);
        $confirmAccept.trigger('focus');
    });
    $('[data-imprimer]').on('click', function () { window.print(); });

    // --- Filtrage interactif du registre des appels à projets ---
    $('[data-calls-ledger]').each(function () {
        var $ledger = $(this);
        var activeProgramme = String($ledger.attr('data-active-programme') || '');
        var $pills = $ledger.find('[data-call-filter]');
        var $toggleClosed = $ledger.find('#toggle-closed-calls');
        var $openList = $ledger.find('#calls-open-list');
        var $closedSection = $ledger.find('#calls-closed-section');
        var $emptyMsg = $ledger.find('#calls-filter-empty');
        var $openCount = $ledger.find('[data-ledger-open-count]');

        function appliquerFiltreAppels() {
            var showClosed = $toggleClosed.is(':checked');
            var visibleOpen = 0;
            var visibleClosed = 0;

            $ledger.find('[data-call-row]').each(function () {
                var $row = $(this);
                var prog = String($row.attr('data-programme') || '');
                var isOpen = $row.attr('data-ouvert') === '1';
                var matches = activeProgramme === '' || prog.toLowerCase() === activeProgramme.toLowerCase();
                $row.toggle(matches);
                if (matches) {
                    if (isOpen) visibleOpen++;
                    else visibleClosed++;
                }
            });

            $openList.toggle(visibleOpen > 0);
            $openCount.text(visibleOpen);
            $closedSection.prop('hidden', !showClosed || visibleClosed === 0);
            $emptyMsg.prop('hidden', (visibleOpen + (showClosed ? visibleClosed : 0)) > 0);
        }

        $pills.on('click', function () {
            activeProgramme = String($(this).attr('data-call-filter') || '');
            $pills.removeClass('is-active');
            $(this).addClass('is-active');
            appliquerFiltreAppels();
        });
        $toggleClosed.on('change', appliquerFiltreAppels);
        appliquerFiltreAppels();
    });

    // --- Filtrage interactif et bascule Grille/Tableau des projets suivis ---
    $('[data-projets-showcase]').each(function () {
        var $wrap = $(this);
        var activeProg = String($wrap.attr('data-active-prog') || '');
        var activePortee = String($wrap.attr('data-active-portee') || '');
        var activeNature = String($wrap.attr('data-active-nature') || '');
        var $pills = $wrap.find('[data-proj-filter-type]');
        var $cards = $wrap.find('[data-proj-card]');
        var $empty = $wrap.find('#projets-filter-empty');

        function appliquerFiltreProjets() {
            var visible = 0;
            $cards.each(function () {
                var $c = $(this);
                var okProg = activeProg === '' || String($c.attr('data-prog') || '').toLowerCase() === activeProg.toLowerCase();
                var okPortee = activePortee === '' || String($c.attr('data-portee') || '').toLowerCase() === activePortee.toLowerCase();
                var okNature = activeNature === '' || String($c.attr('data-nature') || '').toLowerCase() === activeNature.toLowerCase();
                var match = okProg && okPortee && okNature;
                $c.toggle(match);
                if (match) visible++;
            });
            $empty.prop('hidden', visible > 0);
        }

        $pills.on('click', function () {
            var type = String($(this).attr('data-proj-filter-type') || '');
            var val = String($(this).attr('data-proj-filter-val') || '');
            activeProg = type === 'prog' ? val : '';
            activePortee = type === 'portee' ? val : '';
            activeNature = type === 'nature' ? val : '';
            $pills.removeClass('is-active');
            $(this).addClass('is-active');
            appliquerFiltreProjets();
        });

        $wrap.find('[data-proj-view]').on('click', function () {
            var view = $(this).attr('data-proj-view');
            $wrap.find('[data-proj-view]').removeClass('is-active');
            $(this).addClass('is-active');
            $('#projets-grid-view').prop('hidden', view !== 'grid');
            $('#projets-table-view').prop('hidden', view !== 'table');
        });

        appliquerFiltreProjets();
    });
    $rubriques.on('click', function () {
        fermerMenu();
        var open = this.getAttribute('aria-expanded') === 'true';
        this.setAttribute('aria-expanded', String(!open));
    });
    $('[data-cancel]').on('click', function () {
        this.form.reset();
        $('#id_type_besoin, #select_id_nature').trigger('change');
        actualiserChampsConfidentiels();
        $(this).closest('details').prop('open', false).find('summary').trigger('focus');
    });
});
