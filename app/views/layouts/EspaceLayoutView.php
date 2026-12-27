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
        $navigation = new NavigationEspaceView($this->context);
        (new PublicLayoutView($this->context))->render($pageTitle, $workspaceHtml, $navigation->render());
    }
}
