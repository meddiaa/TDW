<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

/** Gestion des messages envoyés depuis la page publique Contact. */
class ContactModel extends Model
{
    public function envoyer(string $nom, string $email, string $sujet, string $message): int
    {
        $this->executeStatement(
            'INSERT INTO message_contact (nom, email, sujet, message, lu, created_at)
             VALUES (:nom, :email, :sujet, :message, 0, NOW())',
            [':nom' => $nom, ':email' => $email, ':sujet' => $sujet, ':message' => $message]
        );
        return $this->lastInsertId();
    }

    public function lister(): array
    {
        return $this->fetchAll(
            'SELECT id_message, nom, email, sujet, message, lu, created_at
             FROM message_contact
             ORDER BY lu ASC, created_at DESC, id_message DESC'
        );
    }

    public function marquerLu(int $id, bool $lu = true): void
    {
        $this->executeStatement(
            'UPDATE message_contact SET lu = :lu WHERE id_message = :id',
            [':lu' => $lu ? 1 : 0, ':id' => $id]
        );
    }

    public function nonLus(): int
    {
        return (int) $this->fetchScalar('SELECT COUNT(*) FROM message_contact WHERE lu = 0');
    }
}
