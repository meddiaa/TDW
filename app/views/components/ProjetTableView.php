<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class ProjetTableView extends View
{
    public static function render(array $projets, ?array $filters = null, string $liste = ''): string
    {
        $national = $filters !== null;
        $rows = [];
        foreach ($projets as $p) {
            $params = ['id' => (int) $p['id_projet']];
            if ($liste !== '') {
                $params['liste'] = $liste;
            }
            if ($national) {
                $params['consultation'] = array_filter($filters, static fn ($v) => $v !== '' && $v !== false) ?: ['q' => ''];
            }
            $url = self::e(self::url('projet', 'detail', $params));
            $code = self::e($p['code_interne']);
            $info = $p['portee_libelle'] . ' · ' . $p['nature_libelle'];
            if (!empty($p['est_confidentiel']) && !$p['officiellement_assigne']) {
                $info .= ' · En attente d’assignation';
            }
            if (!empty($p['archived_at'])) {
                $info .= ' · Archivé';
            }
            $row = [
                'projet' => '<strong>' . self::e($p['titre'])
                    . '</strong><small>' . $code . ' · ' . self::e($info) . '</small>',
                'etablissement' => self::e($p['etablissement_sigle']),
                'date' => FormatHelper::dateFr($p['date_intention']),
                'statut' => '<span class="' . self::e(FormatHelper::badgeClass($p['couleur_badge'])) . '">' . self::e($p['statut_libelle']) . '</span>',
                'action' => '<a class="btn btn-sm tdw-btn-outline" aria-label="Détails du dossier ' . $code . '" href="' . $url . '">Détails</a>',
            ];
            if ($national) {
                $row['etablissement'] .= '<small>' . self::e($p['region_nom']) . '</small>' . self::e($p['porteur_nom']);
                $etat = $p['appel_ouvert'] === null ? '' : ($p['appel_ouvert'] ? 'Ouvert · ' : 'Clos · ');
                $row['appel'] = self::e($p['programme_nom']) . '<small>' . $etat . self::e($p['appel_intitule']) . '</small>';
            }
            if (isset($p['jours_restants']) && $p['jours_restants'] <= 7) {
                $jours = $p['jours_restants'];
                $label = $jours < 0 ? 'Relais gestionnaire' : ($jours === 0 ? 'Retour aujourd’hui' : 'Retour dans ' . $jours . ($jours > 1 ? ' jours' : ' jour'));
                $row['statut'] .= '<br><span class="tdw-badge tdw-badge-amber">' . self::e($label) . '</span>';
            }
            $rows[] = $row;
        }
        $columns = [
            ['key' => 'projet', 'label' => 'Projet', 'is_safe_html' => true],
            ['key' => 'etablissement', 'label' => $national ? 'Établissement et porteur' : 'Établissement', 'is_safe_html' => true],
            $national ? ['key' => 'appel', 'label' => 'Programme et appel', 'is_safe_html' => true]
                      : ['key' => 'date', 'label' => 'Intention', 'searchable' => false],
            ['key' => 'statut', 'label' => 'Statut', 'is_safe_html' => true],
            ['key' => 'action', 'label' => 'Action', 'is_safe_html' => true, 'sortable' => false, 'searchable' => false],
        ];
        $vide = match ($liste) {
            'assignation' => 'Aucune idée confidentielle en attente d’assignation.',
            'archives' => 'Vous n’avez aucun dossier archivé.',
            'soumis' => 'Aucune soumission enregistrée.',
            'clotures' => 'Aucun dossier clos sans dépôt.',
            'retard' => 'Aucun retour en retard.',
            'preparation' => 'Aucun dossier en préparation.',
            default => 'Aucun dossier à afficher.',
        };
        return (new TableView('dossiers', $columns, $rows, !$national,
            $national ? 'Aucun projet trouvé. Modifiez les filtres.' : $vide))->render();
    }
}
