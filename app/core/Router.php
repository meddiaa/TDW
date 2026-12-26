<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Routeur frontal (Cours 6 — Simulation du programme principal main).
 * Résout ?c=<controleur>&a=<action> sans recourir à un fichier .htaccess.
 */
class Router
{
    private const CONTROLLERS = [
        'accueil' => 'AccueilController',
        'compte' => 'CompteController',
        'admin' => 'AdminController',
        'sauvegarde' => 'SauvegardeController',
        'auth' => 'AuthController',
        'espace' => 'EspaceController',
        'projet' => 'ProjetController',
        'consultation' => 'ConsultationController',
        'carte' => 'CarteController',
        'statistique' => 'StatistiqueController',
    ];

    public function dispatch(): void
    {
        // Purge paresseuse des comptes dont le courriel n'a pas été confirmé sous 24 heures
        $utilisateurModel = new UtilisateurModel();
        $utilisateurModel->purgerComptesNonConfirmesExpirant();

        if (Auth::check()) {
            $user = $utilisateurModel->trouverParId(Auth::id());
            Auth::verifierSession($user);
        }

        $controllerKey = strtolower(trim((string) ($_GET['c'] ?? Config::APP_DEFAULT_CONTROLLER)));
        $actionName = trim((string) ($_GET['a'] ?? Config::APP_DEFAULT_ACTION));

        if (!isset(self::CONTROLLERS[$controllerKey]) || !preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $actionName)) {
            $this->renderNotFound('La ressource demandée est introuvable.');
            return;
        }

        $controllerClass = self::CONTROLLERS[$controllerKey];
        if (!class_exists($controllerClass)) {
            $this->renderNotFound('Contrôleur indisponible.');
            return;
        }

        $controller = new $controllerClass();
        if (!method_exists($controller, $actionName)) {
            $this->renderNotFound('Action introuvable sur ce module.');
            return;
        }

        $reflection = new ReflectionMethod($controller, $actionName);
        if (!$reflection->isPublic() || $reflection->getDeclaringClass()->getName() !== $controllerClass) {
            $this->renderNotFound('Action non autorisée.');
            return;
        }

        $controller->$actionName();
    }

    private function renderNotFound(string $message): void
    {
        http_response_code(404);
        $contenuModel = new ContenuModel();
        $layout = new PublicLayoutView([
            'parametres' => $contenuModel->getParametresSite(),
            'pages' => $contenuModel->pagesPubliques(),
            'menu' => $contenuModel->getArbreMenuPublic(),
            'nb_courriels_non_lus' => $contenuModel->compterCourrielsNonLus(),
        ]);
        $safeMsg = View::e($message);
        $homeUrl = View::e(View::url('accueil', 'index'));
        $content = <<<HTML
        <section class="tdw-section container py-5">
            <div class="tdw-panel p-4 p-md-5">
                <h1 class="h3 mb-3">Page introuvable (Erreur 404)</h1>
                <p class="text-muted mb-4">{$safeMsg}</p>
                <a href="{$homeUrl}" class="btn tdw-btn-primary">Retourner à l'accueil national</a>
            </div>
        </section>
        HTML;
        $layout->render('Page introuvable', $content);
    }
}
