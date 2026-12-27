<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class DocumentModel extends Model
{
    public function lister(int $projet): array
    {
        return $this->fetchAll('SELECT id_document, nom_original, taille_octets FROM document_projet
            WHERE id_projet=:projet ORDER BY id_document DESC', [':projet' => $projet]);
    }

    public function trouver(int $id): ?array
    {
        return $this->fetchOne('SELECT id_projet, nom_original, nom_stocke, chemin FROM document_projet
            WHERE id_document=:id', [':id' => $id]);
    }

    public function joindre(int $projet, int $porteur, array $fichier): void
    {
        $ok = $this->executeStatement("INSERT INTO document_projet
            (id_projet, nom_original, nom_stocke, chemin, mime_type, taille_octets, uploaded_by)
            SELECT p.id_projet, :nom, :stocke, :chemin, :mime, :taille, p.id_porteur
            FROM projet p JOIN statut_projet s ON s.id_statut=p.id_statut
            WHERE p.id_projet=:id AND p.id_porteur=:porteur AND p.archived_at IS NULL
              AND (p.est_confidentiel=0 OR p.officiellement_assigne=1)
              AND (s.ordre_pipeline < 4 OR s.code='revision_demandee')",
            [':id' => $projet, ':porteur' => $porteur, ':nom' => $fichier['nom_original'],
             ':stocke' => $fichier['nom_stocke'], ':chemin' => $fichier['chemin'],
             ':mime' => $fichier['mime_type'], ':taille' => $fichier['taille_octets']]);
        if ($ok !== 1) throw new InvalidArgumentException('Dossier verrouillé ou inaccessible.');
    }
}
