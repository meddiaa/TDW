// QR version 5-L, mode octet, un bloc de 108 octets et 26 octets de correction.
(function () {
    var canvas = document.querySelector('canvas[data-fiche]');
    if (!canvas) return;
    var url = new URL(canvas.dataset.fiche, location.href).href;
    var octets = new TextEncoder().encode(url);
    if (octets.length > 106) {
        canvas.parentElement.textContent = url;
        canvas.parentElement.hidden = false;
        return;
    }

    function bits(valeur, taille) {
        return valeur.toString(2).padStart(taille, '0');
    }

    function donnees() {
        var flux = '0100' + bits(octets.length, 8);
        octets.forEach(function (octet) { flux += bits(octet, 8); });
        flux += '0000';
        var bloc = [];
        for (var i = 0; i < flux.length; i += 8) bloc.push(parseInt(flux.slice(i, i + 8), 2));
        var remplissage = 236;
        while (bloc.length < 108) {
            bloc.push(remplissage);
            remplissage = remplissage === 236 ? 17 : 236;
        }
        return bloc;
    }

    // Multiplication des octets du code correcteur Reed-Solomon.
    function produit(a, b) {
        var resultat = 0;
        while (b) {
            if (b & 1) resultat ^= a;
            b >>= 1;
            a <<= 1;
            if (a & 256) a ^= 0x11d;
        }
        return resultat;
    }

    function correction(bloc) {
        var generateur = [1], racine = 1;
        for (var i = 0; i < 26; i++) {
            generateur.push(0);
            for (var j = i + 1; j > 0; j--) generateur[j] ^= produit(generateur[j - 1], racine);
            racine = produit(racine, 2);
        }
        var reste = bloc.concat(Array(26).fill(0));
        bloc.forEach(function (_, position) {
            var facteur = reste[position];
            generateur.forEach(function (coef, k) { reste[position + k] ^= produit(coef, facteur); });
        });
        return reste.slice(bloc.length);
    }

    var taille = 37;
    var grille = Array.from({ length: taille }, function () { return Array(taille).fill(null); });
    function repere(x, y, rayon) {
        for (var dy = -rayon; dy <= rayon; dy++) {
            for (var dx = -rayon; dx <= rayon; dx++) {
                if (y + dy < 0 || y + dy >= taille || x + dx < 0 || x + dx >= taille) continue;
                var d = Math.max(Math.abs(dx), Math.abs(dy));
                grille[y + dy][x + dx] = rayon === 4 ? d === 3 || d < 2 : d !== 1;
            }
        }
    }
    repere(3, 3, 4);
    repere(33, 3, 4);
    repere(3, 33, 4);
    repere(30, 30, 2);
    for (var i = 8; i < 29; i++) grille[6][i] = grille[i][6] = i % 2 === 0;

    // Informations de format du niveau L et du masque 0, répétées sur les deux axes.
    var format = 0x77c4;
    for (var k = 0; k < 15; k++) {
        var noir = (format >> k) & 1;
        if (k < 8) {
            grille[k < 6 ? k : k + 1][8] = noir;
            grille[8][36 - k] = noir;
        } else {
            grille[8][k === 8 ? 7 : 14 - k] = noir;
            grille[22 + k][8] = noir;
        }
    }
    grille[29][8] = true;

    // Lecture en zigzag par paires de colonnes, en évitant tous les repères.
    var bloc = donnees();
    var flux = bloc.concat(correction(bloc)).map(function (v) { return bits(v, 8); }).join('');
    var index = 0, monter = true;
    for (var droite = 36; droite > 0; droite -= 2) {
        if (droite === 6) droite--;
        for (var ligne = 0; ligne < taille; ligne++) {
            var y = monter ? 36 - ligne : ligne;
            for (var x = droite; x >= droite - 1; x--) {
                if (grille[y][x] !== null) continue;
                grille[y][x] = (flux[index++] === '1') !== ((x + y) % 2 === 0);
            }
        }
        monter = !monter;
    }
    canvas.width = canvas.height = (taille + 8) * 6;
    var dessin = canvas.getContext('2d');
    dessin.fillStyle = 'white';
    dessin.fillRect(0, 0, canvas.width, canvas.height);
    dessin.fillStyle = 'black';
    grille.forEach(function (rangee, y) {
        rangee.forEach(function (pixel, x) {
            if (pixel) dessin.fillRect((x + 4) * 6, (y + 4) * 6, 6, 6);
        });
    });
    canvas.setAttribute('aria-label', 'QR code de la fiche projet');
    canvas.parentElement.hidden = false;
})();
