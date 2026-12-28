<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AdminView extends GestionView
{
    private const LABELS = [
        'titre' => 'Titre', 'resume' => 'Résumé', 'contenu' => 'Texte intégral', 'chemin_image' => 'Illustration',
        'date_publication' => 'Date de publication', 'publie' => 'Publication', 'archived_at' => 'État',
        'sous_titre' => 'Légende', 'lien_cible' => 'Lien de destination', 'ordre' => 'Ordre', 'actif' => 'Actif',
        'url' => 'Lien', 'id_parent' => 'Niveau', 'domaine' => 'Domaine', 'type_regle' => 'Règle',
        'id_etablissement' => 'Établissement', 'id_pays' => 'Pays', 'code' => 'Code', 'libelle' => 'Libellé', 'description' => 'Description',
        'budget_requis' => 'Budget requis', 'nom' => 'Nom', 'organisme' => 'Organisme', 'id_portee' => 'Portée',
        'intitule' => 'Intitulé', 'id_programme' => 'Programme', 'annee' => 'Année', 'date_ouverture' => 'Ouverture',
        'date_cloture' => 'Clôture', 'id_region' => 'Région', 'sigle' => 'Sigle', 'type_etab' => 'Type',
        'id_wilaya' => 'Wilaya', 'ville' => 'Ville', 'etablissement_associe' => 'Établissement associé', 'type_partenaire' => 'Type de partenaire', 'site_web' => 'Site web', 'logo' => 'Logo', 'code_iso3' => 'ISO alpha-3', 'code_iso2' => 'ISO alpha-2',
        'id_continent' => 'Continent', 'latitude' => 'Latitude', 'longitude' => 'Longitude', 'categorie' => 'Catégorie',
    ];

    private const REFERENTIELS = [
        'Établissements et accès' => ['etablissement', 'domaine_email'],
        'Partenaires internationaux' => ['partenaire'],
        'Projets et financement' => ['portee_projet', 'nature_projet', 'programme_financement', 'appel_projet'],
        'Territoires' => ['region', 'wilaya', 'continent', 'pays'],
        'Accompagnement' => ['cause_echec', 'type_besoin'],
    ];

    private function lienSection(string $cle, string $table): string
    {
        $url = self::url('admin', 'gestion', ['section' => $cle]);
        $actif = $cle === $table ? ' aria-current="page"' : '';
        return '<a href="' . self::e($url) . '"' . $actif . '>' . self::e(AdminModel::SECTIONS[$cle][0]) . '</a>';
    }

    private function publications(string $table): string
    {
        $html = '<nav class="espace-tabs" aria-label="Paramètres">';
        $html .= '<a href="' . self::e(self::url('admin')) . '"' . (!$table ? ' aria-current="page"' : '') . '>Identité du site</a>';
        foreach (AdminModel::PUBLICATIONS as $cle) {
            $html .= $this->lienSection($cle, $table);
        }
        return $html . '</nav>';
    }

    private function referentiels(string $table): string
    {
        $html = '<details class="gestion-referentiels"><summary>Changer de référentiel</summary>'
            . '<nav aria-label="Référentiels">';
        foreach (self::REFERENTIELS as $titre => $cles) {
            $html .= '<div><h2>' . self::e($titre) . '</h2>';
            foreach ($cles as $cle) {
                $html .= $this->lienSection($cle, $table);
            }
            $html .= '</div>';
        }
        return $html . '</nav></details>';
    }

    public function site(array $context): void
    {
        $p = $context['parametres'] + [
            'nom_court' => 'Projets Universitaires DZ', 'texte_pied' => 'Ministère de l’Enseignement Supérieur et de la Recherche Scientifique',
            'couleur_principale' => '#0f2336', 'couleur_action' => '#0b6e4f', 'limite_actualites' => 3, 'logo_site' => '',
        ];
        $libelles = '';
        foreach (ContenuModel::LIBELLES as $cle => $defaut) {
            $label = str_starts_with($cle, 'lib_col_') ? 'Colonne · ' . $defaut : $defaut;
            $libelles .= self::champ($cle, $label, $p[$cle]);
        }
        $html = $this->publications('') . self::debut(self::url('admin'))
            . '<h2>Identité visuelle</h2><div class="gestion-exemple">Aperçu de la navigation <span>Mon espace</span></div>'
            . self::champ('couleur_principale', 'Navigation et titres', $p['couleur_principale'], 'color')
            . self::champ('couleur_action', 'Boutons', $p['couleur_action'], 'color')
            . '<div class="gestion-large"><button type="button" class="btn tdw-btn-outline" id="palette-defaut">Couleurs d’origine</button></div>'
            . self::champ('nom_court', 'Nom dans la navigation', $p['nom_court'])
            . self::champ('langue_defaut', 'Langue par défaut du site', $p['langue_defaut'] ?? 'fr', 'select', true, ['fr' => 'Français', 'en' => 'English'])
            . self::champ('logo_site', 'Logo', $p['logo_site'], 'image', false);
        if ($p['logo_site']) $html .= '<label><input type="checkbox" name="retirer_logo"> Rétablir le sigle MESRS</label>';
        $html .= '<h2>Page d’accueil</h2>'
            . self::champ('titre_site', 'Titre principal', $p['titre_site'])
            . self::champ('sous_titre_site', 'Description pour les moteurs de recherche', $p['sous_titre_site'])
            . self::champ('description_site', 'Présentation', $p['description_site'], 'textarea')
            . self::champ('limite_actualites', 'Nombre d’actualités (1 à 20)', $p['limite_actualites'], 'number')
            . self::champ('titre_appels', 'Titre des appels', $p['titre_appels'])
            . self::champ('titre_equipes', 'Titre du tableau des équipes', $p['titre_equipes'])
            . self::champ('titre_actualites', 'Titre des actualités', $p['titre_actualites'])
            . self::champ('bouton_depot', 'Bouton de déclaration', $p['bouton_depot'])
            . self::champ('poster_video_accueil', 'Affiche de la vidéo', $p['poster_video_accueil'], 'image', false)
            . self::champ('video_accueil', 'Vidéo MP4', $p['video_accueil'], 'video', false)
            . '<p class="gestion-large">Images PNG, JPEG ou WebP. Taille maximale de 5 Mo par fichier.</p>'
            . '<details class="gestion-large"><summary>Libellés de l’accueil, du menu et du tableau</summary>'
            . '<div class="gestion-form px-0">' . $libelles . '</div></details>'
            . '<h2>Coordonnées et délais</h2>'
            . self::champ('email_contact', 'Courriel de contact', $p['email_contact'], 'email')
            . self::champ('telephone_contact', 'Téléphone', $p['telephone_contact'])
            . self::champ('texte_pied', 'Pied de page', $p['texte_pied'], 'textarea')
            . self::champ('delai_retour_jours', 'Délai de retour avant relais (1 à 365 jours)', $p['delai_retour_jours'], 'number')
            . self::fin(Auth::dashboardUrl());
        self::page($context, 'site', 'Accueil et apparence', $html, self::bouton(self::url('accueil'), 'Voir l’accueil'));
    }

    public function gestion(array $context, string $table, array $rows, array $options, ?int $id): void
    {
        [$titre, $cle, $champs, $colonnes] = AdminModel::SECTIONS[$table];
        $site = in_array($table, AdminModel::PUBLICATIONS, true);
        $url = self::url('admin', 'gestion', ['section' => $table]);
        $html = $site ? $this->publications($table) : $this->referentiels($table);
        if ($id === null) {
            $action = '<a class="btn tdw-btn-primary" href="' . self::e($url . '&id=0') . '">Ajouter</a>';
            $defs = [];
            foreach ($colonnes as $col) {
                $estImage = in_array($col, ['logo', 'chemin_image'], true);
                $defs[] = [
                    'key' => $col,
                    'label' => self::LABELS[$col],
                    'is_safe_html' => $estImage,
                    'sortable' => !$estImage,
                    'searchable' => !$estImage,
                ];
            }
            if (in_array('archived_at', $champs)) $defs[] = ['key' => 'etat', 'label' => 'État'];
            $defs[] = ['key' => 'action', 'label' => 'Action', 'is_safe_html' => true, 'sortable' => false, 'searchable' => false];
            $lignes = [];
            foreach ($rows as $row) {
                $ligne = [];
                foreach ($colonnes as $col) {
                    if (in_array($col, ['logo', 'chemin_image'], true)) {
                        $src = (string) ($row[$col] ?? '');
                        $ligne[$col] = $src !== ''
                            ? '<img class="gestion-logo-rond" src="' . self::e($src) . '" alt="">'
                            : '—';
                    } else {
                        $ligne[$col] = $options[$col][$row[$col] ?? ''] ?? $row[$col];
                    }
                }
                $ligne['etat'] = empty($row['archived_at']) ? 'En service' : 'Archivé';
                $ligne['action'] = self::bouton($url . '&id=' . $row[$cle], 'Modifier');
                if ($table === 'partenaire') {
                    $archive = !empty($row['archived_at']);
                    $op = $archive ? 'restaurer' : 'archiver';
                    $lib = $archive ? 'Restaurer' : 'Retirer';
                    $confirm = $archive ? ' data-confirm="Restaurer ce partenaire dans la vitrine publique ?"' : ' data-confirm="Retirer ce partenaire de la vitrine publique ?"';
                    $ligne['action'] .= ' <form method="post" action="' . self::e($url) . '" class="d-inline">'
                        . Csrf::field()
                        . '<input type="hidden" name="id_cible" value="' . (int) $row[$cle] . '">'
                        . '<button type="submit" name="basculer_etat" value="' . $op . '" class="btn tdw-btn-outline"' . $confirm . '>' . $lib . '</button></form>';
                }
                if ($table === 'page_publique' && $row['publie'] && !$row['archived_at']) {
                    $ligne['action'] .= ' ' . self::bouton(self::url('accueil', 'page', ['id' => $row[$cle]]), 'Voir');
                }
                $lignes[] = $ligne;
            }
            if ($table === 'diapositive') $html .= '<p>Les quatre premières images actives par ordre de diffusion composent le diaporama.</p>';
            if ($table === 'actualite') $html .= '<p>Les articles publiés apparaissent à partir de leur date de publication, du plus récent au plus ancien.</p>';
            if ($table === 'partenaire') $html .= '<p>Les partenaires en service dotés d’un logo s’affichent dynamiquement sous forme de médaillons ronds sur l’accueil.</p>';
            $html .= (new TableView('gestion-liste', $defs, $lignes, count($rows) > 6))->render();
        } else {
            $action = self::bouton($url, 'Retour à la liste');
            $html .= self::debut($url . '&id=' . $id) . '<h2>' . ($id ? 'Modifier' : 'Ajouter') . '</h2>';
            $row = $rows[$id] ?? ['annee' => date('Y'), 'date_publication' => date('Y-m-d'), 'ordre' => count($rows) + 1, 'type_partenaire' => 'Université'];
            foreach ($champs as $champ) {
                $valeur = $champ === 'archived_at' ? (int) !empty($row[$champ]) : ($row[$champ] ?? '');
                $type = match ($champ) {
                    'chemin_image','logo' => 'image',
                    'site_web' => 'url',
                    'date_publication','date_ouverture','date_cloture' => 'date',
                    'latitude','longitude','annee','ordre' => 'number',
                    'description','contenu','resume' => 'textarea',
                    default => isset($options[$champ]) ? 'select' : 'text'
                };
                $requis = !in_array($champ, ['id_parent','id_etablissement','logo','sous_titre','lien_cible','description','chemin_image','etablissement_associe'], true);
                if ($champ === 'logo' && $table === 'partenaire' && empty($row['logo'])) {
                    $requis = true;
                }
                $html .= self::champ($champ, self::LABELS[$champ], $valeur, $type, $requis, $options[$champ] ?? []);
            }
            $html .= self::fin($url);
        }
        self::page($context, $site ? 'site' : 'references', $titre, $html, $action);
    }
}
