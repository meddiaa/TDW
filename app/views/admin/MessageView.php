<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class MessageView extends GestionView
{
    public function render(array $context, array $rows): void
    {
        $url = self::url('admin', 'messages');
        $html = '<p class="text-muted mb-3">Consultez les messages envoyés depuis la page publique Contact.</p>';
        if (!$rows) {
            $html .= '<p class="tdw-ledger-empty">Aucun message reçu.</p>';
        } else {
            $lignes = [];
            foreach ($rows as $row) {
                $statut = $row['lu'] ? 'Lu' : 'Nouveau';
                $action = '<form method="post" action="' . self::e($url) . '" class="d-inline">'
                    . Csrf::field()
                    . '<input type="hidden" name="id_message" value="' . (int) $row['id_message'] . '">'
                    . '<button class="btn btn-sm tdw-btn-outline" name="lu" value="' . ($row['lu'] ? '0' : '1') . '">'
                    . ($row['lu'] ? 'Marquer non lu' : 'Marquer lu') . '</button></form>';
                $lignes[] = [
                    'date' => FormatHelper::dateTimeFr($row['created_at']),
                    'expediteur' => '<strong>' . self::e($row['nom']) . '</strong><small>' . self::e($row['email']) . '</small>',
                    'sujet' => self::e($row['sujet']),
                    'message' => self::e($row['message']),
                    'statut' => $statut,
                    'action' => $action,
                ];
            }
            $html .= (new TableView('messages-contact', [
                ['key' => 'date', 'label' => 'Date'],
                ['key' => 'expediteur', 'label' => 'Expéditeur', 'is_safe_html' => true],
                ['key' => 'sujet', 'label' => 'Sujet'],
                ['key' => 'message', 'label' => 'Message'],
                ['key' => 'statut', 'label' => 'État'],
                ['key' => 'action', 'label' => 'Action', 'is_safe_html' => true, 'sortable' => false, 'searchable' => false],
            ], $lignes, true, 'Aucun message reçu.'))->render();
        }
        self::page($context, 'messages', 'Messages de contact', $html, self::bouton(self::url('admin'), 'Retour à l’administration'));
    }
}
