<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class AdminModel extends Model
{
    // Chaque entrée fixe le libellé, la clé, les colonnes du formulaire et celles de la liste.
    public const SECTIONS = [
        'actualite' => ['Actualités', 'id_actualite',
            ['titre','resume','contenu','chemin_image','date_publication','publie','archived_at'], ['titre','date_publication','publie']],
        'page_publique' => ['Pages', 'id_page',
            ['titre','contenu','chemin_image','ordre','publie','archived_at'], ['titre','ordre','publie']],
        'diapositive' => ['Diaporama', 'id_diapo',
            ['titre','sous_titre','chemin_image','lien_cible','ordre','actif'], ['titre','ordre','actif']],
        'menu_navigation' => ['Menus', 'id_menu',
            ['titre','url','id_parent','ordre','actif'], ['titre','id_parent','ordre','actif']],
        'domaine_email' => ['Domaines de courriel', 'id_domaine',
            ['domaine','type_regle','id_etablissement','actif'], ['domaine','type_regle','id_etablissement','actif']],
        'portee_projet' => ['Portées', 'id_portee',
            ['code','libelle','description','actif'], ['libelle','code','actif']],
        'nature_projet' => ['Natures', 'id_nature',
            ['code','libelle','budget_requis','actif'], ['libelle','budget_requis','actif']],
        'programme_financement' => ['Programmes', 'id_programme',
            ['code','nom','organisme','id_portee','budget_requis','description','archived_at'], ['nom','organisme','id_portee']],
        'appel_projet' => ['Appels', 'id_appel',
            ['code','intitule','id_programme','annee','date_ouverture','date_cloture','description','archived_at'], ['intitule','id_programme','date_cloture']],
        'region' => ['Régions', 'id_region', ['code','nom'], ['nom','code']],
        'wilaya' => ['Wilayas', 'id_wilaya', ['code','nom','id_region'], ['nom','code','id_region']],
        'etablissement' => ['Établissements', 'id_etablissement',
            ['nom','sigle','type_etab','id_wilaya','logo','archived_at'], ['nom','sigle','id_wilaya']],
        'partenaire' => ['Partenaires', 'id_partenaire',
            ['nom','id_pays','ville','etablissement_associe','type_partenaire','site_web','logo','archived_at'], ['logo','nom','id_pays','site_web']],
        'continent' => ['Continents', 'id_continent', ['code','nom'], ['nom','code']],
        'pays' => ['Pays', 'id_pays', ['nom','code_iso3','code_iso2','id_continent','latitude','longitude'], ['nom','code_iso3','id_continent']],
        'cause_echec' => ['Causes d’échec', 'id_cause', ['code','libelle','categorie','description'], ['libelle','categorie']],
        'type_besoin' => ['Besoins', 'id_type_besoin', ['code','libelle','description'], ['libelle','code']],
    ];
    public const PUBLICATIONS = ['actualite','diapositive','partenaire','menu_navigation','page_publique'];

    public function lignes(string $table): array
    {
        [, $cle, $champs] = self::SECTIONS[$table];
        $ordre = match ($table) {
            'actualite' => 'date_publication DESC',
            'menu_navigation', 'diapositive' => 'ordre',
            default => $cle . ' DESC'
        };
        $where = $table === 'menu_navigation' ? " WHERE espace='public'" : '';
        $rows = $this->fetchAll("SELECT $cle, " . implode(',', $champs) . " FROM $table$where ORDER BY $ordre, $cle");
        return array_column($rows, null, $cle);
    }

    public function choix(string $table, int $id): array
    {
        $options = [
            'type_regle' => ['autorise' => 'Autorisé', 'interdit' => 'Interdit'],
            'categorie' => ['non_soumission' => 'Non-soumission', 'refus' => 'Refus', 'les_deux' => 'Les deux'],
            'actif' => [1 => 'Oui', 0 => 'Non'], 'budget_requis' => [1 => 'Oui', 0 => 'Non'],
            'publie' => [0 => 'Brouillon', 1 => 'Publié'], 'archived_at' => [0 => 'En service', 1 => 'Archivé'],
        ];
        $sources = [
            'id_etablissement' => 'SELECT id_etablissement AS id, sigle AS nom FROM etablissement WHERE archived_at IS NULL',
            'id_parent' => "SELECT id_menu AS id, titre AS nom FROM menu_navigation WHERE espace='public' AND id_parent IS NULL",
            'id_programme' => 'SELECT id_programme AS id, nom FROM programme_financement',
            'id_portee' => 'SELECT id_portee AS id, libelle AS nom FROM portee_projet',
            'id_wilaya' => 'SELECT id_wilaya AS id, nom FROM wilaya',
            'id_continent' => 'SELECT id_continent AS id, nom FROM continent',
            'id_pays' => 'SELECT id_pays AS id, nom FROM pays',
            'id_region' => 'SELECT id_region AS id, nom FROM region',
        ];
        foreach (self::SECTIONS[$table][2] as $champ) {
            if (!isset($sources[$champ])) continue;
            $liste = array_column($this->fetchAll($sources[$champ] . ' ORDER BY nom'), 'nom', 'id');
            if ($champ === 'id_parent') {
                unset($liste[$id]);
                $liste = ['' => 'Menu principal'] + $liste;
            }
            if ($champ === 'id_etablissement') $liste = ['' => 'Tous'] + $liste;
            $options[$champ] = $liste;
        }
        return $options;
    }

    public function enregistrer(string $table, int $id, array $data): void
    {
        [, $cle, $champs] = self::SECTIONS[$table];
        if ($table === 'partenaire') {
            $champs[] = 'nom_normalise';
            $data['nom_normalise'] = FormatHelper::normaliserTexte((string) ($data['nom'] ?? ''));
        }
        if ($table === 'menu_navigation') {
            $champs[] = 'espace';
            $data['espace'] = 'public';
        }
        if ($id) {
            $affectations = [];
            foreach ($champs as $champ) $affectations[] = "$champ=:$champ";
            $this->executeStatement("UPDATE $table SET " . implode(',', $affectations) . " WHERE $cle=:id", $data + ['id' => $id]);
        } else {
            $sql = "INSERT INTO $table (" . implode(',', $champs) . ') VALUES (:' . implode(',:', $champs) . ')';
            $this->executeStatement($sql, $data);
        }
    }

    public function basculerArchivage(string $table, int $id, bool $archiver): void
    {
        [, $cle, $champs] = self::SECTIONS[$table];
        if (!in_array('archived_at', $champs, true)) {
            return;
        }
        $etat = $archiver ? date('Y-m-d H:i:s') : null;
        $this->executeStatement("UPDATE $table SET archived_at = :etat WHERE $cle = :id", [
            'etat' => $etat,
            'id' => $id,
        ]);
    }

    public function parametres(array $values): void
    {
        $this->db->beginTransaction();
        try {
            foreach ($values as $cle => $valeur) {
                $this->executeStatement("INSERT INTO parametre_site (cle,valeur,description)
                    VALUES (:cle,:valeur,:description) ON DUPLICATE KEY UPDATE valeur=:maj",
                    ['cle' => $cle, 'valeur' => $valeur, 'description' => str_replace('_',' ', $cle), 'maj' => $valeur]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
