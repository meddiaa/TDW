<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class CarteView extends View
{
    public function render(array $context, array $continents, string $zone, string $iso,
        array $partenaires, array $projets, int $id): void
    {
        $pays = $context['paysCarte'];
        $html = '<section class="container-fluid tdw-section atlas atlas-page">'
            . (isset($context['retourReseau'])
                ? EnteteEspaceView::render('Fiche partenaire', GestionView::bouton($context['retourReseau'], 'Retour aux partenaires'))
                : EnteteEspaceView::avecRetour('Carte mondiale des collaborations'))
            . $this->filtres($pays, $continents, $zone, $iso, (string) ($context['carteRecherche'] ?? ''));
        $selection = [];
        foreach ($pays as $code => $ligne) {
            if (!$zone || $zone === $ligne['continent']) {
                $ligne['url'] = self::url('carte', 'index', ['pays' => $code]);
                $selection[$code] = $ligne;
            }
        }
        $html .= '<div class="atlas-grille' . ($iso ? ' atlas-detail' : '') . '">';
        $carte = '<div class="atlas-cadre">'
            . '<div id="carte" aria-label="Carte des pays partenaires" data-iso="' . self::e($iso)
            . '" data-zone="' . self::e($zone) . '" data-pays="' . self::e(json_encode($selection)) . '" hidden></div>'
            . '<div class="atlas-legende" hidden><span>1 partenaire</span><span>2 ou plus</span>'
            . '<label><input type="checkbox" id="fond-osm"> Fond OpenStreetMap</label>'
            . '<button class="btn btn-sm tdw-btn-outline" id="recentrer" type="button">Recentrer</button></div>'
            . '<p id="etat-carte" role="status">La liste des pays est accessible sans carte.</p></div>';
        $liste = '<section id="collaborations" class="atlas-liste" aria-label="Collaborations">';
        if ($iso === '') {
            $liste .= $this->listePays($selection);
        } else {
            $liste .= $this->detail($pays[$iso], $partenaires, $projets, $id, $context['filtresReseau'] ?? null);
        }
        $liste .= '</section>';
        $html .= ($id ? $liste . $carte : ($iso ? $carte . $liste : $carte)) . '</div></section>';
        (new EspaceLayoutView($context))->render('Carte mondiale des collaborations', $html);
    }

    private function filtres(array $pays, array $continents, string $zone, string $iso, string $recherche): string
    {
        $html = '<form class="atlas-filtres" method="get" action="index.php">'
            . '<input type="hidden" name="c" value="carte"><input type="hidden" name="a" value="index">'
            . '<label><span>Rechercher un pays</span><input type="search" name="q" value="' . self::e($recherche) . '" placeholder="Nom du pays"></label>'
            . '<label><span>Continent</span><select name="continent"><option value="">Monde</option>';
        foreach ($continents as $code => $nom) {
            $html .= '<option value="' . self::e($code) . '"' . ($zone === $code ? ' selected' : '') . '>' . self::e($nom) . '</option>';
        }
        $html .= '</select></label><label><span>Pays sélectionné</span><select name="pays"><option value="">Tous les pays</option>';
        foreach ($pays as $code => $country) {
            $html .= '<option value="' . self::e($code) . '"' . ($iso === $code ? ' selected' : '') . '>' . self::e($country['nom']) . '</option>';
        }
        return $html . '</select></label><button class="btn tdw-btn-primary" type="submit">Afficher</button>'
            . '<a class="btn tdw-btn-outline" href="' . self::e(self::url('carte')) . '">Réinitialiser</a></form>';
    }

    private function listePays(array $pays): string
    {
        if (!$pays) {
            return '<p>Aucun partenaire enregistré.</p>';
        }
        $html = '<h2>Pays partenaires</h2>';
        foreach ($pays as $p) {
            $html .= '<div class="atlas-ligne"><div><strong>' . self::e($p['nom']) . '</strong>'
                . '<small>Partenaires · ' . (int) $p['partenaires'] . ' &nbsp; Projets · ' . (int) $p['projets'] . '</small></div>'
                . '<a class="btn btn-sm tdw-btn-outline" href="' . self::e($p['url']) . '" data-code="' . self::e($p['iso'])
                . '" aria-label="Détails du pays ' . self::e($p['nom']) . '">Détails</a></div>';
        }
        return $html;
    }

    private function detail(array $pays, array $partenaires, array $projets, int $id, ?array $reseau): string
    {
        $iso = $pays['iso'];
        $retour = $id ? ['pays' => $iso] : ['continent' => $pays['continent']];
        $html = '<a class="btn btn-sm tdw-btn-outline mb-3" href="' . self::e(self::url('carte', 'index', $retour))
            . '">Retour ' . ($id ? 'au pays' : 'aux pays') . '</a>';
        if ($id) {
            $a = $partenaires[$id];
            $html .= '<h2>' . self::e($a['nom']) . '</h2><p>' . self::e($a['type_partenaire'])
                . ' · ' . self::e($a['ville']) . ', ' . self::e($pays['nom']) . '</p>';
            if ($a['etablissement_associe']) {
                $html .= '<p>Établissement associé · ' . self::e($a['etablissement_associe']) . '</p>';
            }
        } else {
            $html .= '<h2>' . self::e($pays['nom']) . '</h2><h3>Partenaires (' . count($partenaires) . ')</h3>';
            foreach ($partenaires as $cle => $a) {
                $url = self::url('carte', 'index', ['pays' => $iso, 'partenaire' => $cle]);
                $html .= '<div class="atlas-item"><strong>' . self::e($a['nom']) . '</strong><span>'
                    . self::e($a['ville']) . '</span><a class="btn btn-sm tdw-btn-outline" href="' . self::e($url)
                    . '" aria-label="Fiche de ' . self::e($a['nom']) . '">Voir la fiche</a></div>';
            }
        }
        $filtre = !empty($reseau['partenaire_programme']) || !empty($reseau['partenaire_etablissement'])
            || !empty($reseau['partenaire_annee']) || !empty($reseau['partenaire_du']) || !empty($reseau['partenaire_au']);
        $html .= '<h3>' . ($filtre ? 'Projets de la sélection' : 'Projets communs') . ' (' . count($projets) . ')</h3>';
        if (!$projets) {
            $html .= '<p>Aucun projet non archivé pour cette sélection.</p>';
        }
        foreach ($projets as $p) {
            $params = ['id' => $p['id_projet'], 'carte' => $iso];
            if ($id) {
                $params['partenaire'] = $id;
                if ($reseau !== null) $params['reseau'] = $reseau;
            }
            $html .= '<div class="atlas-item"><strong>' . self::e($p['titre']) . '</strong><span>'
                . self::e($p['sigle']) . ' · ' . self::e($p['statut']) . '</span>';
            if ($id) {
                $html .= '<span>' . self::e($p['etablissement']) . '</span><span>' . self::e($p['role_partenaire']) . '</span>';
            }
            $html .= '<a class="btn btn-sm tdw-btn-outline" href="' . self::e(self::url('projet', 'detail', $params))
                . '" aria-label="Ouvrir ' . self::e($p['titre']) . '">Ouvrir le projet</a></div>';
        }
        return $html;
    }
}
