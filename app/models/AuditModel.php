<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

/** Journal persistant des opérations sensibles. */
class AuditModel extends Model
{
    public function record(string $action, string $description, ?string $type = null, ?int $target = null): void
    {
        try {
            $user = Auth::user();
            $role = (string) ($user['role_code'] ?? 'inconnu');
            $etablissement = trim((string) ($user['etablissement_sigle'] ?? ''));
            $contexte = '[role=' . $role . ($etablissement !== '' ? '; etablissement=' . $etablissement : '') . '] ';
            $this->executeStatement(
                'INSERT INTO journal_audit (id_utilisateur, action, description, cible_type, cible_id, adresse_ip, agent, created_at)
                 VALUES (:utilisateur, :action, :description, :type, :cible, :ip, :agent, NOW())',
                [':utilisateur' => Auth::id(), ':action' => $action, ':description' => mb_substr($contexte . $description, 0, 255),
                 ':type' => $type, ':cible' => $target, ':ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                 ':agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]
            );
        } catch (Throwable) {
            // Le journal ne doit jamais empêcher l'opération principale.
        }
    }

    public function latest(int $limit = 200): array
    {
        $limit = max(1, min($limit, 500));
        return $this->fetchAll('SELECT j.*, u.login, u.prenom, u.nom FROM journal_audit j LEFT JOIN utilisateur u ON u.id_utilisateur = j.id_utilisateur ORDER BY j.created_at DESC, j.id_audit DESC LIMIT ' . $limit);
    }
}
