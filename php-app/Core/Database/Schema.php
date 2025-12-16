<?php

namespace Core\Database;

class Schema
{
    private Database $db;
    
    public function __construct(Database $db)
    {
        $this->db = $db;
    }
    
    public function create(string $table, callable $callback): void
    {
        $blueprint = new Blueprint($table);
        $callback($blueprint);
        
        $sql = $blueprint->toSQL();
        $this->db->execute($sql);
    }
    
    public function drop(string $table): void
    {
        $this->db->execute("DROP TABLE IF EXISTS $table");
    }
}