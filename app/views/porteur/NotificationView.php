<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class NotificationView extends GestionView
{
    public function render(array $context, array $rows): void
    {
        $nonLues = count(array_filter($rows, static fn ($n) => !$n['lu_porteur_le']));
        $html = '<div class="gestion-barre"><strong>' . $nonLues . ($nonLues > 1 ? ' non lues' : ' non lue')
            . '</strong>' . ($rows ? $this->actions(0, $nonLues > 0) : '') . '</div>';
        if (!$rows) $html .= '<p>Aucun changement de statut à afficher.</p>';
        foreach ($rows as $n) {
            $url = self::url('projet', 'detail', ['id' => $n['id_projet'], 'origine' => 'notifications']);
            $html .= '<article class="tdw-news-item"><p>' . self::e(FormatHelper::dateTimeFr($n['created_at']))
                . ' · ' . self::e($n['libelle']) . (!$n['lu_porteur_le'] ? ' · <strong>Non lue</strong>' : '') . '</p>'
                . '<h2>' . self::e($n['titre']) . '</h2><div class="gestion-actions">'
                . self::bouton($url, 'Ouvrir le projet') . $this->actions((int) $n['id_historique'], !$n['lu_porteur_le'])
                . '</div></article>';
        }
        self::page($context, 'notifications', 'Notifications de suivi', $html);
    }

    private function actions(int $id, bool $nonLue): string
    {
        $html = '<form class="gestion-actions" method="post" action="' . self::e(self::url('espace', 'notifications')) . '">'
            . Csrf::field() . '<input type="hidden" name="id" value="' . $id . '">';
        if ($nonLue) $html .= '<button class="btn tdw-btn-outline" name="action" value="lire">'
            . ($id ? 'Marquer comme lue' : 'Tout marquer comme lu') . '</button>';
        return $html . '<button class="btn tdw-btn-outline" name="action" value="masquer">'
            . ($id ? 'Masquer' : 'Masquer les notifications lues') . '</button></form>';
    }
}
