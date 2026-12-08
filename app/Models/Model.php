<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;
use PDOStatement;

/**
 * Base class for every model. A model is the ONLY place that talks to the database:
 * it owns the SQL for one table (or one area of data) and returns plain arrays.
 *
 * Child classes set $table / $primaryKey / $fillable and add their own query methods.
 * Every value reaches SQL through bound parameters.
 */
abstract class Model
{
    protected PDO $db;
    protected string $table = '';
    protected string $primaryKey = 'id';
    /** Columns that create() / update() may write (a whitelist). */
    protected array $fillable = [];

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    // ---------- generic CRUD ----------

    public function find(int $id): ?array
    {
        return $this->fetchOne("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?", [$id]);
    }

    public function all(string $orderBy = ''): array
    {
        $sql = "SELECT * FROM {$this->table}" . ($orderBy !== '' ? " ORDER BY $orderBy" : '');
        return $this->fetchAll($sql);
    }

    /** Inserts the whitelisted columns of $data and returns the new id. */
    public function create(array $data): int
    {
        $data = $this->onlyFillable($data);
        $cols = implode(', ', array_keys($data));
        $marks = implode(', ', array_fill(0, count($data), '?'));
        $this->run("INSERT INTO {$this->table} ($cols) VALUES ($marks)", array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->onlyFillable($data);
        if (!$data) {
            return false;
        }
        $set = implode(', ', array_map(static fn($c) => "$c = ?", array_keys($data)));
        $this->run("UPDATE {$this->table} SET $set WHERE {$this->primaryKey} = ?", [...array_values($data), $id]);
        return true;
    }

    public function delete(int $id): bool
    {
        return $this->run("DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?", [$id])->rowCount() > 0;
    }

    public function count(string $where = '1=1', array $params = []): int
    {
        return (int) $this->scalar("SELECT COUNT(*) FROM {$this->table} WHERE $where", $params);
    }

    // ---------- query helpers for child classes ----------

    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    protected function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    protected function scalar(string $sql, array $params = [])
    {
        $v = $this->run($sql, $params)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** Runs $work inside a transaction; rolls back and rethrows on any error. */
    public function transaction(callable $work)
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function lastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    private function onlyFillable(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }
}
