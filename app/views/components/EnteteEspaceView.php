<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class EnteteEspaceView extends View
{
    // L’action est un bouton déjà rendu par la vue appelante.
    public static function render(string $titre, string $actionHtml = ''): string
    {
        return '<div class="tdw-heading espace-entete"><h1>' . self::e($titre) . '</h1>' . $actionHtml . '</div>';
    }

    public static function avecRetour(string $titre): string
    {
        $retour = '<a class="btn tdw-btn-outline" href="' . self::e(Auth::dashboardUrl()) . '">Retour à mon espace</a>';
        return self::render($titre, $retour);
    }
}
