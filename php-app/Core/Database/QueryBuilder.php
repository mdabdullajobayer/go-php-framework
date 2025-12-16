<?php
namespace Core\Database;

use PDO;

/**
 * QueryBuilder - Fluent SQL query builder
 * 
 * Features:
 * - SELECT, INSERT, UPDATE, DELETE operations
 * - WHERE clauses with multiple operators
 * - JOIN support
 * - ORDER BY, GROUP BY, LIMIT, OFFSET
 * - Aggregates (COUNT, SUM, AVG, etc.)
 */
class QueryBuilder
{
    private PDO $pdo;
    private string $table;
    private array $select = ['*'];
    private array $where = [];
    private array $bindings = [];
    private array $joins = [];
    private array $orderBy = [];
    private array $groupBy = [];
    private ?int $limit = null;
    private ?int $offset = null;

    public function __construct(PDO $pdo, string $table)
    {
        $this->pdo = $pdo;
        $this->table = $table;
    }

    /**
     * Set SELECT columns
     */
    public function select(...$columns): self
    {
        $this->select = $columns;
        return $this;
    }

    /**
     * Add WHERE clause
     */
    public function where(string $column, $operator, $value = null): self
    {
        // If only 2 parameters, assume operator is '='
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->where[] = ['type' => 'AND', 'column' => $column, 'operator' => $operator, 'value' => $value];
        $this->bindings[] = $value;

        return $this;
    }

    /**
     * Add OR WHERE clause
     */
    public function orWhere(string $column, $operator, $value = null): self
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->where[] = ['type' => 'OR', 'column' => $column, 'operator' => $operator, 'value' => $value];
        $this->bindings[] = $value;

        return $this;
    }

    /**
     * Add WHERE IN clause
     */
    public function whereIn(string $column, array $values): self
    {
        $placeholders = implode(',', array_fill(0, count($values), '?'));
        $this->where[] = ['type' => 'AND', 'raw' => "{$column} IN ({$placeholders})"];
        $this->bindings = array_merge($this->bindings, $values);

        return $this;
    }

    /**
     * Add WHERE NULL clause
     */
    public function whereNull(string $column): self
    {
        $this->where[] = ['type' => 'AND', 'raw' => "{$column} IS NULL"];
        return $this;
    }

    /**
     * Add WHERE NOT NULL clause
     */
    public function whereNotNull(string $column): self
    {
        $this->where[] = ['type' => 'AND', 'raw' => "{$column} IS NOT NULL"];
        return $this;
    }

    /**
     * Add JOIN clause
     */
    public function join(string $table, string $first, string $operator, string $second): self
    {
        $this->joins[] = "INNER JOIN {$table} ON {$first} {$operator} {$second}";
        return $this;
    }

    /**
     * Add LEFT JOIN clause
     */
    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        $this->joins[] = "LEFT JOIN {$table} ON {$first} {$operator} {$second}";
        return $this;
    }

    /**
     * Add ORDER BY clause
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy[] = "{$column} {$direction}";
        return $this;
    }

    /**
     * Add GROUP BY clause
     */
    public function groupBy(...$columns): self
    {
        $this->groupBy = array_merge($this->groupBy, $columns);
        return $this;
    }

    /**
     * Set LIMIT
     */
    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    /**
     * Set OFFSET
     */
    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    /**
     * Execute SELECT query and get all results
     */
    public function get(): array
    {
        $sql = $this->buildSelectQuery();
        $statement = $this->pdo->prepare($sql);
        $statement->execute($this->bindings);

        return $statement->fetchAll();
    }

    /**
     * Execute SELECT query and get first result
     */
    public function first(): ?array
    {
        $this->limit(1);
        $results = $this->get();

        return $results[0] ?? null;
    }

    /**
     * Find a record by ID
     */
    public function find($id): ?array
    {
        return $this->where('id', $id)->first();
    }

    /**
     * Get count of records
     */
    public function count(): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $sql .= $this->buildJoins();
        $sql .= $this->buildWhere();

        $statement = $this->pdo->prepare($sql);
        $statement->execute($this->bindings);
        $result = $statement->fetch();

        return (int) $result['count'];
    }

    /**
     * Insert a record
     */
    public function insert(array $data): bool
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})";
        $statement = $this->pdo->prepare($sql);

        return $statement->execute(array_values($data));
    }

    /**
     * Update records
     */
    public function update(array $data): int
    {
        $set = [];
        $bindings = [];

        foreach ($data as $column => $value) {
            $set[] = "{$column} = ?";
            $bindings[] = $value;
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $set);
        $sql .= $this->buildWhere();

        $bindings = array_merge($bindings, $this->bindings);
        $statement = $this->pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->rowCount();
    }

    /**
     * Delete records
     */
    public function delete(): int
    {
        $sql = "DELETE FROM {$this->table}";
        $sql .= $this->buildWhere();

        $statement = $this->pdo->prepare($sql);
        $statement->execute($this->bindings);

        return $statement->rowCount();
    }

    /**
     * Build SELECT query
     */
    private function buildSelectQuery(): string
    {
        $sql = "SELECT " . implode(', ', $this->select) . " FROM {$this->table}";
        $sql .= $this->buildJoins();
        $sql .= $this->buildWhere();
        $sql .= $this->buildGroupBy();
        $sql .= $this->buildOrderBy();
        $sql .= $this->buildLimit();

        return $sql;
    }

    /**
     * Build JOIN clauses
     */
    private function buildJoins(): string
    {
        return empty($this->joins) ? '' : ' ' . implode(' ', $this->joins);
    }

    /**
     * Build WHERE clause
     */
    private function buildWhere(): string
    {
        if (empty($this->where)) {
            return '';
        }

        $conditions = [];
        foreach ($this->where as $index => $condition) {
            if (isset($condition['raw'])) {
                $prefix = $index === 0 ? '' : ' ' . $condition['type'];
                $conditions[] = $prefix . ' ' . $condition['raw'];
            } else {
                $prefix = $index === 0 ? '' : ' ' . $condition['type'];
                $conditions[] = $prefix . " {$condition['column']} {$condition['operator']} ?";
            }
        }

        return ' WHERE' . implode('', $conditions);
    }

    /**
     * Build GROUP BY clause
     */
    private function buildGroupBy(): string
    {
        return empty($this->groupBy) ? '' : ' GROUP BY ' . implode(', ', $this->groupBy);
    }

    /**
     * Build ORDER BY clause
     */
    private function buildOrderBy(): string
    {
        return empty($this->orderBy) ? '' : ' ORDER BY ' . implode(', ', $this->orderBy);
    }

    /**
     * Build LIMIT clause
     */
    private function buildLimit(): string
    {
        $sql = '';

        if ($this->limit !== null) {
            $sql .= " LIMIT {$this->limit}";
        }

        if ($this->offset !== null) {
            $sql .= " OFFSET {$this->offset}";
        }

        return $sql;
    }
}
