<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Modèle gérant le contenu public 100 % dynamique (paramètres, menu à 2 niveaux, diaporama, actualités)
 * ainsi que la boîte de courriels simulés pour la démonstration locale sous WampServer.
 */
class ContenuModel extends Model
{
    public function getParametresSite(): array
    {
        $rows = $this->fetchAll('SELECT cle, valeur FROM parametre_site');
        $params = [];
        foreach ($rows as $row) {
            $params[$row['cle']] = $row['valeur'];
        }
        return $params;
    }

    public function getParametre(string $cle, string $defaut = ''): string
    {
        $val = $this->fetchScalar(
            'SELECT valeur FROM parametre_site WHERE cle = :cle LIMIT 1',
            [':cle' => $cle]
        );
        return ($val !== false && $val !== null) ? (string) $val : $defaut;
    }

    /**
     * Construit l'arbre du menu horizontal public (Niveau 1 + Sous-menus de Niveau 2 au survol).
     */
    public function getArbreMenuPublic(): array
    {
        $rows = $this->fetchAll(
            'SELECT id_menu, id_parent, titre, url, ordre
             FROM menu_navigation
             WHERE actif = 1 AND espace = :espace
             ORDER BY COALESCE(id_parent, 0) ASC, ordre ASC, id_menu ASC',
            [':espace' => 'public']
        );

        $parents = [];
        $childrenByParent = [];

        foreach ($rows as $row) {
            $id = (int) $row['id_menu'];
            $parentId = $row['id_parent'] !== null ? (int) $row['id_parent'] : null;

            if ($parentId === null) {
                $parents[$id] = [
                    'id_menu' => $id,
                    'titre' => $row['titre'],
                    'url' => $row['url'],
                    'enfants' => [],
                ];
            } else {
                $childrenByParent[$parentId][] = [
                    'id_menu' => $id,
                    'titre' => $row['titre'],
                    'url' => $row['url'],
                ];
            }
        }

        foreach ($childrenByParent as $parentId => $enfants) {
            if (isset($parents[$parentId])) {
                $parents[$parentId]['enfants'] = $enfants;
            }
        }

        return array_values($parents);
    }

    public function pagesPubliques(): array
    {
        return $this->fetchAll('SELECT id_page, titre FROM page_publique
            WHERE publie=1 AND archived_at IS NULL ORDER BY ordre, id_page');
    }

    public function page(int $id): ?array
    {
        return $this->fetchOne('SELECT titre, contenu, chemin_image FROM page_publique
            WHERE id_page=:id AND publie=1 AND archived_at IS NULL', ['id' => $id]);
    }

    public function getDiapositivesActives(): array
    {
        return $this->fetchAll(
            'SELECT id_diapo, titre, sous_titre, chemin_image, lien_cible, ordre
             FROM diapositive
             WHERE actif = 1
             ORDER BY ordre ASC, id_diapo ASC LIMIT 4'
        );
    }

    public function getActualitesPubliees(int $limite = 3): array
    {
        return $this->fetchAll(
            'SELECT id_actualite, titre, resume, contenu, chemin_image, date_publication
             FROM actualite
             WHERE publie = 1 AND archived_at IS NULL AND date_publication <= CURDATE()
             ORDER BY date_publication DESC, id_actualite DESC
             LIMIT :limite',
            [':limite' => $limite]
        );
    }

    /**
     * Enregistre un courriel dans la boîte de simulation locale (et tente mail() si configuré).
     */
    public function envoyerCourriel(
        string $destinataire,
        string $sujet,
        string $corpsHtml,
        ?string $lienAction = null,
        string $type = 'confirmation'
    ): int {
        $this->executeStatement(
            'INSERT INTO courriel_simulation (destinataire, sujet, corps_html, lien_action, type_courriel, lu)
             VALUES (:dest, :sujet, :corps, :lien, :type, 0)',
            [
                ':dest' => $destinataire,
                ':sujet' => $sujet,
                ':corps' => $corpsHtml,
                ':lien' => $lienAction,
                ':type' => $type,
            ]
        );

        return $this->lastInsertId();
    }

    public function listerCourrielsSimulation(int $limite = 20): array
    {
        return $this->fetchAll(
            'SELECT id_courriel, destinataire, sujet, corps_html, lien_action, type_courriel, lu, created_at
             FROM courriel_simulation
             ORDER BY created_at DESC, id_courriel DESC
             LIMIT :limite',
            [':limite' => $limite]
        );
    }

    public function marquerCourrielLu(int $idCourriel): void
    {
        $this->executeStatement(
            'UPDATE courriel_simulation SET lu = 1 WHERE id_courriel = :id',
            [':id' => $idCourriel]
        );
    }

    public function compterCourrielsNonLus(): int
    {
        return (int) $this->fetchScalar('SELECT COUNT(*) FROM courriel_simulation WHERE lu = 0');
    }
}
