<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AuditView extends GestionView
{
    public function render(array $context, array $rows): void
    {
        $html = '<div class="audit-intro">Les opérations sensibles sont conservées avec leur auteur, leur cible et leur date.</div>';
        $lignes = [];
        foreach ($rows as $row) {
            $auteur = trim(($row['prenom'] ?? '') . ' ' . ($row['nom'] ?? '')) ?: ($row['login'] ?: 'Système');
            $lignes[] = ['date' => FormatHelper::dateTimeFr($row['created_at']), 'auteur' => $auteur,
                'action' => $row['action'], 'description' => $row['description'],
                'cible' => trim(($row['cible_type'] ?? '') . ($row['cible_id'] ? ' #' . $row['cible_id'] : '')),
                'adresse' => $row['adresse_ip']];
        }
        $html .= (new TableView('journal-audit', [
            ['key' => 'date', 'label' => 'Date'], ['key' => 'auteur', 'label' => 'Auteur'],
            ['key' => 'action', 'label' => 'Action'], ['key' => 'description', 'label' => 'Description'],
            ['key' => 'cible', 'label' => 'Cible'], ['key' => 'adresse', 'label' => 'Adresse IP'],
        ], $lignes, true, 'Aucune action enregistrée.'))->render();
        self::page($context, 'audit', 'Journal des actions', $html, self::bouton(self::url('admin'), 'Retour à l’administration'));
    }
}
