<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class EquipeModel extends Model
{
    // Le verrou du projet évite une modification simultanée à la soumission.
    public function mettreAJour(int $projet, int $porteur, string $operation, int $id, array $data): void
    {
        if (!in_array($operation, ['ajouter', 'retirer', 'partenaire', 'role'], true)) {
            throw new InvalidArgumentException('Opération inconnue.');
        }
        $this->db->beginTransaction();
        try {
            $autorise = $this->fetchScalar("SELECT p.id_projet FROM projet p
                JOIN statut_projet s ON s.id_statut=p.id_statut
                WHERE p.id_projet=:projet AND p.id_porteur=:porteur AND p.archived_at IS NULL
                  AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
                  AND (s.ordre_pipeline<4 OR s.code='revision_demandee') FOR UPDATE",
                ['projet' => $projet, 'porteur' => $porteur]);
            if (!$autorise) throw new InvalidArgumentException('Ce dossier ne peut pas être modifié.');
            $params = ['projet' => $projet, 'id' => $id];
            if ($operation === 'ajouter') {
                $doublon = $this->fetchScalar('SELECT id_membre FROM membre_projet WHERE id_projet=:projet
                    AND LOWER(nom_complet)=LOWER(:nom) AND LOWER(etablissement_origine)=LOWER(:etab) AND archived_at IS NULL',
                    ['projet' => $projet, 'nom' => $data['nom'], 'etab' => $data['etab']]);
                if ($doublon) throw new InvalidArgumentException('Ce membre figure déjà dans l’équipe.');
                $this->executeStatement('INSERT INTO membre_projet
                    (id_projet,nom_complet,grade,role_projet,etablissement_origine,ordre_affichage)
                    VALUES (:projet,:nom,:grade,:role,:etab,2)', $data + ['projet' => $projet]);
            } elseif ($operation === 'partenaire') {
                $ok = $this->executeStatement('UPDATE projet_partenaire SET archived_at=NOW()
                    WHERE id_projet=:projet AND id_partenaire=:id AND archived_at IS NULL', $params);
                if (!$ok) throw new InvalidArgumentException('Partenaire déjà retiré.');
            } else {
                $modif = $operation === 'role' ? 'role_projet=:role' : 'archived_at=NOW()';
                $ok = $this->executeStatement("UPDATE membre_projet SET $modif
                    WHERE id_projet=:projet AND id_membre=:id AND archived_at IS NULL
                      AND (id_utilisateur IS NULL OR id_utilisateur<>:porteur)",
                    $params + $data + ['porteur' => $porteur]);
                if (!$ok) throw new InvalidArgumentException('Aucune modification de l’équipe.');
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
