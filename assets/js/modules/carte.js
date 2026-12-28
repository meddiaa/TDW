$(function () {
    var en = document.documentElement.lang === 'en';
    var text = function (fr, anglais) { return en ? anglais : fr; };
    var element = document.getElementById('carte');
    if (!element || !window.L) return;
    var pays = JSON.parse(element.dataset.pays);
    var iso = element.dataset.iso;
    var points = Object.values(pays);
    var etat = $('#etat-carte').text(text('Chargement de la carte\u2026', 'Loading the map\u2026'));
    element.hidden = false;
    $('.atlas-legende').prop('hidden', false);
    var carte = L.map(element, {
        zoomSnap: 0.25, minZoom: 0, maxZoom: 16, scrollWheelZoom: false,
        maxBounds: [[-85, -190], [85, 190]], maxBoundsViscosity: 1
    });
    carte.attributionControl.setPrefix(false);
    carte.attributionControl.addAttribution('Natural Earth');
    $('.leaflet-control-zoom-in').attr({ title: text('Zoom avant', 'Zoom in'), 'aria-label': text('Zoom avant', 'Zoom in') });
    $('.leaflet-control-zoom-out').attr({ title: text('Zoom arri\\u00e8re', 'Zoom out'), 'aria-label': text('Zoom arri\\u00e8re', 'Zoom out') });

    function position(p) {
        return [Number(p.latitude), Number(p.longitude)];
    }

    var cadrePays;
    function recentrer() {
        if (cadrePays) {
            carte.fitBounds(cadrePays, { padding: [25, 25], maxZoom: 7, animate: false });
        } else if (iso) {
            carte.setView(position(pays[iso]), 4.5, { animate: false });
        } else if (element.dataset.zone && points.length) {
            carte.fitBounds(points.map(position), { padding: [55, 55], maxZoom: 5, animate: false });
        } else {
            carte.fitBounds([[-57, -179], [82, 179]], { animate: false });
        }
    }
    recentrer();
    $('#recentrer').on('click', recentrer);

    // Le fond local reste utilisable en salle de soutenance sans Internet.
    var tuiles = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        noWrap: true, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    });
    $('#fond-osm').on('change', function () {
        if (this.checked) tuiles.addTo(carte);
        else carte.removeLayer(tuiles);
    });
    tuiles.on('tileerror', function () {
        if (carte.hasLayer(tuiles)) {
            carte.removeLayer(tuiles);
            $('#fond-osm').prop('checked', false);
            etat.text(text('Fond OpenStreetMap indisponible. Carte locale affich\u00e9e.', 'OpenStreetMap layer unavailable. Local map displayed.'));
        }
    });

    function couleur(p) {
        return p.partenaires > 1 ? '#086044' : '#57b99b';
    }

    function relier(layer, p) {
        var info = document.createElement('span');
        info.textContent = p.nom + ' · ' + p.partenaires + (p.partenaires > 1 ? ' partenaires' : ' partenaire')
            + ' · ' + p.projets + (p.projets > 1 ? ' projets' : ' projet');
        layer.bindTooltip(info, { direction: 'top' });
        layer.on('click', function () { window.location.assign(p.url); });
    }

    points.forEach(function (p) {
        var marqueur = L.circleMarker(position(p), {
            radius: 5, color: '#fff', weight: 1.5, fillColor: '#0f2336', fillOpacity: 1
        }).addTo(carte);
        relier(marqueur, p);
        if (iso === p.iso) {
            var nom = document.createElement('strong');
            nom.textContent = p.nom;
            marqueur.unbindTooltip().bindTooltip(nom, { permanent: true, direction: 'right', offset: [6, 0] });
        }
        var lien = $('.atlas-ligne [data-code]').filter(function () { return this.dataset.code === p.iso; });
        lien.on('mouseenter focus', function () { marqueur.openTooltip(); });
        lien.on('mouseleave blur', function () { marqueur.closeTooltip(); });
    });

    function partenaire(feature) {
        var codes = feature.properties;
        return pays[codes.ADM0_A3] || pays[codes.ISO_A3];
    }

    function style(feature) {
        var p = partenaire(feature);
        var detail = carte.hasLayer(tuiles);
        return {
            color: p ? '#07533f' : '#fff', weight: p ? 1.3 : 0.7,
            fillColor: p ? couleur(p) : '#c1d0da',
            fillOpacity: detail ? (p ? 0.26 : 0) : 1,
            opacity: detail && !p ? 0 : 1
        };
    }

    $.getJSON('assets/data/ne_110m_admin_0_countries.geojson')
        .done(function (geo) {
            // La couche Natural Earth contient les deux entités. On retire le polygone ISR et conserve PSE, identifié comme Palestine.
            geo.features = geo.features.filter(function (feature) {
                var props = feature.properties || {};
                return props.ADM0_A3 !== 'ISR' && props.ISO_A3 !== 'ISR';
            });
            var limites = L.geoJSON(geo, {
                style: style,
                onEachFeature: function (feature, layer) {
                    var p = partenaire(feature);
                    var props = feature.properties || {};
                    if (props.ADM0_A3 === 'PSX' || props.ISO_A3 === 'PSE') {
                        layer.bindTooltip('Palestine', { permanent: true, direction: 'right', offset: [4, 0] });
                    }
                    if (!p) {
                        layer.options.interactive = false;
                        return;
                    }
                    relier(layer, p);
                    if (p.iso === iso) {
                        // Cadrer le territoire du repère, sans englober les territoires éloignés.
                        cadrePays = layer.getBounds();
                        if (feature.geometry.type === 'MultiPolygon') {
                            layer.getLatLngs().forEach(function (polygone) {
                                var cadre = L.latLngBounds(polygone[0]);
                                if (cadre.contains(position(p))) cadrePays = cadre;
                            });
                        }
                    }
                }
            }).addTo(carte).bringToBack();
            recentrer();
            tuiles.on('add remove', function () { limites.setStyle(style); });
            etat.text('');
        })
        .fail(function () {
            etat.text(text('Contours indisponibles. Utilisez les rep\u00e8res ou la liste des pays.', 'Boundaries unavailable. Use the markers or the country list.'));
        });
});
