<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Squelette de mise en page des espaces authentifiés (Porteur, Gestionnaire, Ministère, Administrateur).
 */
class EspaceLayoutView extends View
{
    private array $context;

    public function __construct(array $context)
    {
        $this->context = $context;
    }

    public function render(string $pageTitle, string $workspaceHtml): void
    {
        $user = Auth::user();
        $nom = self::e(trim($user['prenom'] . ' ' . $user['nom']));
        $role = self::e($user['role_libelle']);
        $zone = self::e($user['etablissement_sigle'] ?: 'National (MESRS)');
        $actif = $this->context['rubrique'] ?? 'dossiers';
        $porteur = Auth::hasRole('porteur');
        $photo = empty($user['photo']) ? '' : '<img class="profil-photo" alt="" src="' . self::e($user['photo']) . '">';
        $menu = $this->lien($actif, 'profil', 'Mon compte', self::url('compte'));
        if (Auth::hasRole('admin')) {
            $menu .= '<h2>Administration</h2>';
            $menu .= $this->lien($actif, 'comptes', 'Utilisateurs', self::url('compte', 'liste'));
            $menu .= $this->lien($actif, 'site', 'Accueil et apparence', self::url('admin'));
            $menu .= $this->lien($actif, 'references', 'Référentiels', self::url('admin', 'gestion'));
            $menu .= $this->lien($actif, 'sauvegarde', 'Sauvegardes', self::url('sauvegarde'));
        }
        $menu .= '<h2>Projets</h2>';
        $menu .= $this->lien($actif, 'dossiers', $porteur ? 'Mes dossiers' : 'Liste des dossiers', Auth::dashboardUrl());
        if ($porteur) {
            $menu .= $this->lien($actif, 'nouveau', 'Déclarer un dossier', self::url('espace', 'nouveau'));
            $nonLues = (int) ($this->context['notifications_non_lues'] ?? 0);
            $menu .= $this->lien($actif, 'notifications', $nonLues ? "Notifications ($nonLues)" : 'Notifications', self::url('espace', 'notifications'));
            $menu .= $this->lien($actif, 'archives', 'Archives', self::url('espace', 'index', ['liste' => 'archives']));
        }
        if (Auth::hasRole(['ministere', 'admin'])) {
            $menu .= $this->lien($actif, 'consultation', 'Consultation nationale', self::url('consultation'));
            $menu .= '<h2>Analyse nationale</h2>';
            foreach (['suivi' => 'Tableau de bord', 'comparaison' => 'Répartitions', 'analyse' => 'Échecs et besoins'] as $code => $label) {
                $url = self::url('statistique', 'index', ['vue' => $code] + ($this->context['filtresBilan'] ?? []));
                $menu .= $this->lien($actif, $code, $label, $url);
            }
            $menu .= $this->lien($actif, 'carte', 'Carte mondiale', self::url('carte'));
        }
        if (Auth::hasRole(['gestionnaire', 'admin'])) {
            $menu .= '<h2>Accès</h2>' . $this->lien($actif, 'adhesions', 'Adhésions chercheurs', self::url('auth', 'adhesions'));
        }

        $html = <<<HTML
        <div class="espace">
            <aside class="espace-aside">
                <div class="espace-menu">
                    <div class="espace-profil">{$photo}<strong>{$nom}</strong><span>{$role}</span><span>{$zone}</span></div>
                    <button class="espace-toggle" aria-expanded="false" aria-controls="espace-nav" hidden>Rubriques</button>
                    <nav id="espace-nav" aria-label="Mon espace">{$menu}</nav>
                </div>
            </aside>
            <div class="espace-page">{$workspaceHtml}</div>
        </div>
        HTML;
        (new PublicLayoutView($this->context))->render($pageTitle, $html);
    }

    private function lien(string $actif, string $code, string $label, string $url): string
    {
        $current = $actif === $code ? ' aria-current="page"' : '';
        return '<a href="' . self::e($url) . '"' . $current . '>' . self::e($label) . '</a>';
    }
}
