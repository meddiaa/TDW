<?php
if (!defined('TDW_APP')) {
    http_response_code(403);
    exit('Accès direct interdit.');
}

/**
 * Classe de base pour tous les modèles MVC.
 * Centralise l'exécution des requêtes préparées PDO (prepare + bindValue + execute).
 */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    protected function prepareAndExecute(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            $paramName = is_int($key) ? $key + 1 : $key;
            if ($value === null) {
                $stmt->bindValue($paramName, null, PDO::PARAM_NULL);
            } elseif (is_int($value)) {
                $stmt->bindValue($paramName, $value, PDO::PARAM_INT);
            } elseif (is_bool($value)) {
                $stmt->bindValue($paramName, $value ? 1 : 0, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($paramName, (string) $value, PDO::PARAM_STR);
            }
        }

        $stmt->execute();
        return $stmt;
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->prepareAndExecute($sql, $params)->fetchAll();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->prepareAndExecute($sql, $params)->fetch();
        return $row !== false ? $row : null;
    }

    protected function fetchScalar(string $sql, array $params = []): mixed
    {
        return $this->prepareAndExecute($sql, $params)->fetchColumn();
    }

    protected function executeStatement(string $sql, array $params = []): int
    {
        return $this->prepareAndExecute($sql, $params)->rowCount();
    }

    protected function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }
}
