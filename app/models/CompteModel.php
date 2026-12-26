<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class CompteModel extends UtilisateurModel
{
    public function liste(): array
    {
        return $this->fetchAll("SELECT u.id_utilisateur, u.login, u.prenom, u.nom, u.email, u.grade,
                u.actif, u.archived_at, u.email_confirme_le, u.statut_adhesion, u.photo,
                r.code AS role_code, r.libelle AS role_libelle, e.sigle
            FROM utilisateur u JOIN role r ON u.id_role = r.id_role
            LEFT JOIN etablissement e ON e.id_etablissement = u.id_etablissement
            ORDER BY u.id_utilisateur DESC");
    }

    public function creer(array $data, string $role, int $auteur): void
    {
        $this->executeStatement("INSERT INTO utilisateur
            (login, email, nom, prenom, grade, id_role, id_etablissement, mot_de_passe, photo,
             email_confirme_le, statut_adhesion, approuve_par, approuve_le)
            VALUES (:login,:email,:nom,:prenom,:grade,(SELECT id_role FROM role WHERE code = :role),
                :id_etablissement,:mot_de_passe,:photo,NOW(),'approuvee',:auteur,NOW())",
            $data + ['role' => $role, 'auteur' => $auteur]);
    }

    public function modifier(int $id, array $data): void
    {
        $sql = 'UPDATE utilisateur SET nom=:nom, prenom=:prenom, grade=:grade, login=:login,
                photo=:photo, version_session=version_session+1';
        if (isset($data['role'])) {
            $sql .= ', email=:email, id_etablissement=:id_etablissement, id_role=(SELECT id_role FROM role WHERE code=:role)';
        }
        if (isset($data['mot_de_passe'])) {
            $sql .= ', mot_de_passe=:mot_de_passe';
        }
        $this->executeStatement($sql . ' WHERE id_utilisateur=:id AND archived_at IS NULL', $data + ['id' => $id]);
    }

    public function changerEtat(int $id, string $operation, int $auteur): bool
    {
        $transition = match ($operation) {
            'suspendre' => 'actif=0 WHERE actif=1 AND archived_at IS NULL',
            'reactiver' => 'actif=1 WHERE actif=0 AND archived_at IS NULL',
            'archiver' => 'actif=0, archived_at=NOW() WHERE archived_at IS NULL',
            'restaurer' => 'actif=0, archived_at=NULL WHERE archived_at IS NOT NULL',
            default => null,
        };
        if (!$transition) return false;
        return $this->executeStatement("UPDATE utilisateur SET version_session=version_session+1, " . $transition
            . " AND id_utilisateur=:id AND id_utilisateur<>:auteur AND login NOT IN ('admin','user')",
            ['id' => $id, 'auteur' => $auteur]) === 1;
    }
}
