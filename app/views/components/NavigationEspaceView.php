<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class NavigationEspaceView extends View
{
    private string $actif;

    public function __construct(private array $context)
    {
        $this->actif = $context['rubrique'] ?? 'dossiers';
    }

    public function render(): string
    {
        $porteur = Auth::hasRole('porteur');
        $menu = '';
        if ($porteur || Auth::hasRole('gestionnaire')) {
            $menu .= $this->lien('dossiers', Language::t($porteur ? 'my_files' : 'files_list'), Auth::dashboardUrl());
        }
        if ($porteur) {
            $nombre = (int) ($this->context['notifications_non_lues'] ?? 0);
            $menu .= $this->lien('nouveau', 'Déclarer un dossier', self::url('espace', 'nouveau'));
            $menu .= $this->lien('notifications', $nombre ? "Notifications ($nombre)" : 'Notifications', self::url('espace', 'notifications'));
            $menu .= $this->lien('archives', Language::t('archives'), self::url('espace', 'index', ['liste' => 'archives']));
        }
        if (Auth::hasRole(['ministere', 'admin'])) {
            $menu .= $this->lien('consultation', Language::t('national_consultation'), self::url('consultation'));
            $menu .= $this->analyses();
        }
        if (Auth::hasRole('admin')) {
            $menu .= $this->groupe('acces', 'Comptes et accès', [
                'comptes' => ['Utilisateurs', self::url('compte', 'liste')],
                'adhesions' => ['Adhésions chercheurs', self::url('auth', 'adhesions')],
            ]);
            $menu .= $this->groupe('reglages', Language::t('administration'), [
                'site' => ['Accueil et apparence', self::url('admin')],
                'references' => ['Référentiels', self::url('admin', 'gestion')],
                'sauvegarde' => [Language::t('backups'), self::url('sauvegarde')],
                'messages' => ['Messages', self::url('admin', 'messages')],
                'audit' => ['Journal des actions', self::url('admin', 'journal')],
            ]);
        }
        $menu .= $this->lien('profil', Language::t('my_account'), self::url('compte'));

        return '<aside class="espace-aside"><div class="espace-menu">'
            . $this->profil()
            . '<button type="button" class="espace-toggle" aria-expanded="false" aria-controls="espace-nav" hidden>Rubriques</button>'
            . '<nav id="espace-nav" aria-label="' . self::e(Language::t('space')) . '">' . $menu . '</nav></div></aside>';
    }

    private function profil(): string
    {
        $user = Auth::user();
        $nom = trim($user['prenom'] . ' ' . $user['nom']);
        $initiales = mb_substr($user['prenom'], 0, 1) . mb_substr($user['nom'], 0, 1);
        $avatar = empty($user['photo'])
            ? '<span class="espace-initiales" aria-hidden="true">' . self::e(mb_strtoupper($initiales)) . '</span>'
            : '<img alt="" src="' . self::e($user['photo']) . '">';
        $zone = $user['etablissement_sigle'] ? ' · ' . self::e($user['etablissement_sigle']) : '';
        return '<div class="espace-profil">' . $avatar . '<div><strong>' . self::e($nom)
            . '</strong>' . self::e($user['role_libelle']) . $zone . '</div></div>';
    }

    private function analyses(): string
    {
        $liens = [];
        foreach (['suivi' => Language::t('dashboard'), 'comparaison' => Language::t('distributions'), 'analyse' => Language::t('needs'), 'qualite' => Language::t('data_quality')] as $code => $label) {
            $params = ['vue' => $code] + ($this->context['filtresBilan'] ?? []);
            $liens[$code] = [$label, self::url('statistique', 'index', $params)];
        }
        $liens['carte'] = [Language::t('world_map'), self::url('carte')];
        return $this->groupe('analyses', Language::t('national_analysis'), $liens);
    }

    private function groupe(string $code, string $titre, array $liens): string
    {
        $ouvert = isset($liens[$this->actif]) ? ' open' : '';
        $html = '<details name="rubriques"' . $ouvert . '><summary>' . $this->icone($code) . self::e($titre) . '</summary>';
        foreach ($liens as $cle => [$label, $url]) {
            $html .= $this->lien($cle, $label, $url, false);
        }
        return $html . '</details>';
    }

    private function lien(string $code, string $label, string $url, bool $avecIcone = true): string
    {
        $courant = $this->actif === $code ? ' aria-current="page"' : '';
        return '<a href="' . self::e($url) . '"' . $courant . '>' . ($avecIcone ? $this->icone($code) : '') . self::e($label) . '</a>';
    }

    private function icone(string $code): string
    {
        $traces = [
            'dossiers' => 'M3 19V5h7l2 3h9v11z M3 10h18',
            'nouveau' => 'M5 3h10l4 4v14H5z M12 9v8 M8 13h8',
            'notifications' => 'M5 16h14l-2-4V9a5 5 0 0 0-10 0v3z M10 19q2 3 4 0',
            'archives' => 'M3 4h18v4H3z M5 8v12h14V8 M10 12h4',
            'consultation' => 'M17 10a7 7 0 1 1-14 0a7 7 0 0 1 14 0 M15 15l6 6',
            'analyses' => 'M3 4v16h18 M8 16v-5 M13 16V5 M18 16V8',
            'acces' => 'M3 20v-2a6 5 0 0 1 12 0v2 M12 7a3 3 0 1 1-6 0a3 3 0 1 1 6 0 M16 4a3 3 0 0 1 0 6 M17 13q4 1 4 6',
            'reglages' => 'M3 6h5m4 0h9 M8 4h4v4H8z M3 17h11m4 0h3 M14 15h4v4h-4z',
            'profil' => 'M5 20a7 6 0 0 1 14 0 M16 7a4 4 0 1 1-8 0a4 4 0 1 1 8 0',
            'adhesions' => 'M3 13l5 5L21 5',
        ];
        if (!isset($traces[$code])) return '';
        return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
            . ' stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="' . self::e($traces[$code]) . '"/></svg>';
    }
}
