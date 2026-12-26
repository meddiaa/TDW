<?php
if (!defined('TDW_APP')) { http_response_code(403); exit('Accès direct interdit.'); }

class SauvegardeModel extends Model
{
    public function tables(): array
    {
        return array_column($this->fetchAll("SELECT table_name AS nom FROM information_schema.tables
            WHERE table_schema=DATABASE() AND table_type='BASE TABLE' ORDER BY table_name"), 'nom');
    }

    public function copie(): array
    {
        $tables = $this->tables();
        $this->db->beginTransaction();
        try {
            $donnees = [];
            foreach ($tables as $table) {
                $donnees[$table] = $this->fetchAll("SELECT * FROM `$table`");
            }
            $this->db->commit();
            return $donnees;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function structure(string $table): string
    {
        return $this->fetchOne("SHOW CREATE TABLE `$table`")['Create Table'];
    }

    public function exportSql(): string
    {
        $sql = "-- Importer dans une base vide.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n";
        foreach ($this->copie() as $table => $lignes) {
            $sql .= $this->structure($table) . ";\n";
            foreach ($lignes as $ligne) {
                $valeurs = [];
                foreach ($ligne as $valeur) {
                    $valeurs[] = $valeur === null ? 'NULL' : $this->db->quote((string) $valeur);
                }
                $sql .= "INSERT INTO `$table` VALUES (" . implode(',', $valeurs) . ");\n";
            }
        }
        return $sql . "SET FOREIGN_KEY_CHECKS=1;\n";
    }

    public function restaurer(array $donnees): string
    {
        $tables = $this->tables();
        if (array_keys($donnees) !== $tables) throw new InvalidArgumentException('Liste de tables incompatible.');
        $colonnes = [];
        foreach ($tables as $table) {
            $colonnes[$table] = array_column($this->fetchAll("SHOW COLUMNS FROM `$table`"), 'Field');
            if (!is_array($donnees[$table])) throw new InvalidArgumentException('Table invalide.');
            foreach ($donnees[$table] as $ligne) {
                if (!is_array($ligne) || array_keys($ligne) !== $colonnes[$table]) {
                    throw new InvalidArgumentException('Colonnes incompatibles.');
                }
                foreach ($ligne as $v) {
                    if (!is_null($v) && !is_scalar($v)) throw new InvalidArgumentException('Valeur incorrecte.');
                }
            }
        }

        // Seul le schéma local fournit les identifiants et les instructions de création.
        $base = 'tdw_copie_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3));
        $this->executeStatement("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_bin");
        $this->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($tables as $table) {
                $ddl = $this->structure($table);
                $this->executeStatement(str_replace("CREATE TABLE `$table`", "CREATE TABLE `$base`.`$table`", $ddl));
            }
            $this->db->beginTransaction();
            foreach ($tables as $table) {
                $params = implode(',', array_fill(0, count($colonnes[$table]), '?'));
                $stmt = $this->db->prepare("INSERT INTO `$base`.`$table` VALUES ($params)");
                foreach ($donnees[$table] as $ligne) $stmt->execute(array_values($ligne));
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        } finally {
            $this->executeStatement('SET FOREIGN_KEY_CHECKS=1');
        }
        return $base;
    }
}
