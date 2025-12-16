<?php
namespace Core\Database;

use PDO;
use PDOException;

/**
 * Database - Database connection and query management
 * 
 * Features:
 * - Connection pooling for persistent workers
 * - Multiple database connections
 * - Query builder integration
 * - Transaction support
 */
class Database
{
    private static ?Database $instance = null;
    private array $connections = [];
    private array $config = [];
    private ?string $defaultConnection = null;

    private function __construct()
    {
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    /**
     * Configure database connections
     */
    public function configure(array $config): void
    {
        $this->config = $config;
        $this->defaultConnection = $config['default'] ?? 'mysql';
    }

    /**
     * Get a database connection
     */
    public function connection(?string $name = null): PDO
    {
        $name = $name ?? $this->defaultConnection;

        // Return existing connection if available
        if (isset($this->connections[$name])) {
            return $this->connections[$name];
        }

        // Create new connection
        if (!isset($this->config['connections'][$name])) {
            throw new \Exception("Database connection '{$name}' not configured");
        }

        $config = $this->config['connections'][$name];
        $this->connections[$name] = $this->createConnection($config);

        return $this->connections[$name];
    }

    /**
     * Create a PDO connection
     */
    private function createConnection(array $config): PDO
    {
        $driver = $config['driver'] ?? 'mysql';

        try {
            $dsn = $this->buildDsn($driver, $config);
            
            $pdo = new PDO(
                $dsn,
                $config['username'] ?? '',
                $config['password'] ?? '',
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            return $pdo;
        } catch (PDOException $e) {
            throw new \Exception("Database connection failed: " . $e->getMessage());
        }
    }

    /**
     * Build DSN string
     */
    private function buildDsn(string $driver, array $config): string
    {
        switch ($driver) {
            case 'mysql':
                return sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                    $config['host'] ?? 'localhost',
                    $config['port'] ?? '3306',
                    $config['database'] ?? '',
                    $config['charset'] ?? 'utf8mb4'
                );

            case 'pgsql':
                return sprintf(
                    'pgsql:host=%s;port=%s;dbname=%s',
                    $config['host'] ?? 'localhost',
                    $config['port'] ?? '5432',
                    $config['database'] ?? ''
                );

            case 'sqlite':
                return 'sqlite:' . ($config['database'] ?? ':memory:');

            default:
                throw new \Exception("Unsupported database driver: {$driver}");
        }
    }

    /**
     * Create a query builder instance
     */
    public function table(string $table, ?string $connection = null): QueryBuilder
    {
        return new QueryBuilder($this->connection($connection), $table);
    }

    /**
     * Execute a raw query
     */
    public function query(string $sql, array $bindings = [], ?string $connection = null): array
    {
        $pdo = $this->connection($connection);
        $statement = $pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->fetchAll();
    }

    /**
     * Execute a raw statement (INSERT, UPDATE, DELETE)
     */
    public function statement(string $sql, array $bindings = [], ?string $connection = null): int
    {
        $pdo = $this->connection($connection);
        $statement = $pdo->prepare($sql);
        $statement->execute($bindings);

        return $statement->rowCount();
    }

    /**
     * Begin a transaction
     */
    public function beginTransaction(?string $connection = null): void
    {
        $this->connection($connection)->beginTransaction();
    }

    /**
     * Commit a transaction
     */
    public function commit(?string $connection = null): void
    {
        $this->connection($connection)->commit();
    }

    /**
     * Rollback a transaction
     */
    public function rollback(?string $connection = null): void
    {
        $this->connection($connection)->rollBack();
    }

    /**
     * Execute a callback within a transaction
     */
    public function transaction(callable $callback, ?string $connection = null)
    {
        $this->beginTransaction($connection);

        try {
            $result = $callback($this);
            $this->commit($connection);
            return $result;
        } catch (\Throwable $e) {
            $this->rollback($connection);
            throw $e;
        }
    }

    /**
     * Close all connections (for worker reset)
     */
    public function closeAll(): void
    {
        $this->connections = [];
    }

    /**
     * Get last insert ID
     */
    public function lastInsertId(?string $connection = null): string
    {
        return $this->connection($connection)->lastInsertId();
    }
}
