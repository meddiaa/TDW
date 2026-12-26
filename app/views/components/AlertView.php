<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Composant Vue orienté objet pour l'affichage des notifications flash de session.
 */
class AlertView extends View
{
    public function renderFlashes(array $flashes): string
    {
        if (empty($flashes)) {
            return '';
        }

        $bsClassMap = [
            'success' => 'alert-success',
            'error' => 'alert-danger',
            'warning' => 'alert-warning',
            'info' => 'alert-info',
        ];

        $html = '<div class="tdw-toast-stack">';
        foreach ($flashes as $flash) {
            $type = (string) ($flash['type'] ?? 'info');
            $bsClass = $bsClassMap[$type] ?? 'alert-info';
            $role = $type === 'error' ? 'alert' : 'status';
            $msg = self::e($flash['message'] ?? '');
            $html .= '<div class="alert ' . $bsClass . ' alert-dismissible fade show tdw-toast" role="' . $role . '" >';
            $html .= $msg;
            $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>';
            $html .= '</div>';
        }
        $html .= '</div>';

        return $html;
    }
}
