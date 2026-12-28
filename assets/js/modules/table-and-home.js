/**
 * Module jQuery réutilisable (Cours 4 Objectif 6 & Cours 5 Objectif 8) :
 * 1. Tri dynamique ascendant/descendant sur chaque colonne des tableaux .tdw-js-table
 * 2. Recherche et filtrage instantané par colonne (inputs .tdw-col-search)
 * 3. Gestion de la Bascule « Projet confidentiel » et actualisation Ajax du tableau des soumissions
 */
$(document).ready(function () {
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
        var $originalCards = $track.children('.tdw-home-call-card');
        var total = $originalCards.length;
        var physicalIndex = total;
        var logicalIndex = 0;
        var animationTimer = null;
        if (!total) return;

        $originalCards.each(function () {
            var $clone = $(this).clone().removeAttr('id').attr({'data-carousel-clone': 'true', 'aria-hidden': 'true'});
            $clone.find('a,button').attr('tabindex', '-1');
            $track.append($clone);
        });
        $originalCards.each(function () {
            var $clone = $(this).clone().removeAttr('id').attr({'data-carousel-clone': 'true', 'aria-hidden': 'true'});
            $clone.find('a,button').attr('tabindex', '-1');
            $track.prepend($clone);
        });
        var $cards = $track.find('.tdw-home-call-card');

        function render(animate) {
            var cardWidth = $cards.first().outerWidth(true);
            var viewportWidth = $carousel.find('.tdw-home-call-viewport').innerWidth();
            var offset = (physicalIndex * cardWidth) - ((viewportWidth - cardWidth) / 2);
            if (!animate) $track.css('transition', 'none');
            $track.css('transform', 'translateX(-' + offset + 'px)');
            $cards.removeClass('is-active').attr('aria-hidden', function () { return $(this).is('[data-carousel-clone]') ? 'true' : null; }).find('a,button').attr('tabindex', function () { return $(this).closest('[data-carousel-clone]').length ? '-1' : null; });
            var $activeCard = $cards.eq(physicalIndex).addClass('is-active').removeAttr('aria-hidden');
            $activeCard.find('a,button').removeAttr('tabindex');
            $carousel.next('.tdw-home-call-dots').find('button').removeClass('is-active').removeAttr('aria-current').eq(logicalIndex).addClass('is-active').attr('aria-current', 'true');
            if (!animate) {
                window.requestAnimationFrame(function () { $track.css('transition', 'transform 320ms cubic-bezier(.2,.75,.25,1)'); });
            }
        }

        function move(delta) {
            logicalIndex = (logicalIndex + delta + total) % total;
            physicalIndex += delta;
            render(true);
            clearTimeout(animationTimer);
            animationTimer = setTimeout(function () {
                if (physicalIndex < total || physicalIndex >= total * 2) {
                    physicalIndex = total + logicalIndex;
                    render(false);
                }
            }, 340);
        }

        $carousel.find('[data-calls-prev]').on('click', function () { move(-1); });
        $carousel.find('[data-calls-next]').on('click', function () { move(1); });
        $carousel.next('.tdw-home-call-dots').find('[data-calls-dot]').on('click', function () {
            var target = Number($(this).attr('data-calls-dot')) || 0;
            logicalIndex = target;
            physicalIndex = total + target;
            render(true);
        });
        $(window).on('resize', function () { render(false); });
        render(false);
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
                $row.show();
                visibleCount++;
            } else {
                $row.hide();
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
        $('#hint-budget-nature').text(facultatif ? 'Budget facultatif.' : 'Budget estimé requis au dépôt.');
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
        $status.text('Actualisation en cours...');

        $.getJSON(url, function (resp) {
            if (resp && resp.success && resp.data && resp.data.html) {
                $('#conteneur-table-equipes').html(resp.data.html);
                $status.text('Tableau synchronisé (' + resp.data.count + ' lignes).');
            } else {
                $status.text('Impossible d\'actualiser le tableau.');
            }
        }).fail(function () {
            $status.text('Erreur réseau lors de la requête Ajax.');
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
        $button.prop('disabled', true).text('Actualisation...');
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
                $('#consultation-count').text(resp.data.count + (resp.data.count === 1 ? ' résultat' : ' résultats'));
            }
        }).fail(function (xhr) {
            $('#consultation-count').text((xhr.responseJSON && xhr.responseJSON.message) || 'Erreur lors de la recherche');
        }).always(function () {
            $button.prop('disabled', false).text('Filtrer');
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
    $('form').on('submit', function (event) {
        var bouton = event.originalEvent.submitter;
        if (bouton && bouton.dataset.confirm && !window.confirm(bouton.dataset.confirm)) {
            event.preventDefault();
        }
    });
    $('[data-imprimer]').on('click', function () { window.print(); });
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
