<?php

namespace Core\Database;

abstract class Migration
{
    protected Database $db;
    
    public function __construct(Database $db)
    {
        $this->db = $db;
    }
    
    abstract public function up(): void;
    abstract public function down(): void;
}