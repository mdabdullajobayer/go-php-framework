<?php

namespace Core\Database;

abstract class Model
{
    protected Database $db;
    protected string $table;
    protected string $primaryKey = 'id';
    
    public function __construct(Database $db)
    {
        $this->db = $db;
    }
    
    public function find(int $id): ?array
    {
        return $this->db->table($this->table)
            ->where($this->primaryKey, '=', $id)
            ->first();
    }
    
    public function all(): array
    {
        return $this->db->table($this->table)->get();
    }
    
    public function create(array $data): int
    {
        return $this->db->table($this->table)->insert($data);
    }
    
    public function update(int $id, array $data): int
    {
        return $this->db->table($this->table)
            ->where($this->primaryKey, '=', $id)
            ->update($data);
    }
    
    public function delete(int $id): int
    {
        return $this->db->table($this->table)
            ->where($this->primaryKey, '=', $id)
            ->delete();
    }
}