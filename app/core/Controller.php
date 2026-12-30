<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Contrôleur de base MVC : vérifications d'accès, protection CSRF, redirections et réponses JSON Ajax.
 */
abstract class Controller
{
    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    protected function isAjax(): bool
    {
        $header = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
        return strtolower($header) === 'xmlhttprequest';
    }

    protected function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    protected function jsonResponse(bool $success, mixed $data = null, string $message = '', int $httpCode = 200): never
    {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => $success,
            'data' => $data,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function requireCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!Csrf::validate(is_string($token) ? $token : null)) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, null, 'Jeton de sécurité CSRF invalide ou expiré. Rechargez la page.', 403);
            }
            Session::flash('error', 'Jeton de sécurité invalide ou session expirée. Veuillez réessayer.');
            $this->redirect('index.php');
        }
    }

    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            if ($this->isAjax()) {
                $this->jsonResponse(false, null, 'Authentification requise.', 401);
            }
            Session::flash('warning', 'Veuillez vous connecter pour accéder à cet espace.');
            $this->redirect(View::url('auth', 'login'));
        }
    }

    protected function requireRole(string|array $roles): void
    {
        $this->requireAuth();
        if (!Auth::hasRole($roles)) {
            $roleTexte = is_array($roles) ? implode(',', $roles) : $roles;
            $this->journalAudit('action_refusee', 'Accès refusé. Rôle requis : ' . $roleTexte . '.', 'controle', null);
            if ($this->isAjax()) {
                $this->jsonResponse(false, null, 'Droits insuffisants pour cette action.', 403);
            }
            Session::flash('error', 'Votre profil ne dispose pas des droits requis pour consulter cette section.');
            $this->redirect(Auth::dashboardUrl());
        }
    }

    protected function buildPublicContext(): array
    {
        $contenuModel = new ContenuModel();
        return [
            'parametres' => $contenuModel->getParametresSite(),
            'notifications_non_lues' => Auth::hasRole('porteur') ? (new ProjetModel())->nonLues(Auth::id()) : 0,
            'pages' => $contenuModel->pagesPubliques(),
            'menu' => $contenuModel->getArbreMenuPublic(),
        ];
    }

    protected function journalAudit(string $action, string $description, ?string $type = null, ?int $target = null): void
    {
        (new AuditModel())->record($action, $description, $type, $target);
    }
}
