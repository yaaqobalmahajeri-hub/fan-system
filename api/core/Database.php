<?php
/**
 * FAS System - Database Connection Class
 * 
 * هذه الفئة تدير الاتصال بقاعدة البيانات وتنفيذ الاستعلامات
 */

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    private static $instance = null;
    private $connection;
    
    private function __construct()
    {
        $this->connect();
    }
    
    /**
     * Get database instance (Singleton pattern)
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Establish database connection
     */
    private function connect()
    {
        try {
            $host = $_ENV['DB_HOST'] ?? 'mysql';
            $port = $_ENV['DB_PORT'] ?? 3306;
            $database = $_ENV['DB_NAME'] ?? 'fas_system';
            $username = $_ENV['DB_USERNAME'] ?? 'fas_user';
            $password = $_ENV['DB_PASSWORD'] ?? 'fas_password_123';
            
            $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => true,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];
            
            $this->connection = new PDO($dsn, $username, $password, $options);
            
        } catch (PDOException $e) {
            throw new \Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * Get PDO connection
     */
    public function getConnection(): PDO
    {
        // Check if connection is still alive
        if (!$this->connection) {
            $this->connect();
        }
        
        try {
            $this->connection->query("SELECT 1");
        } catch (PDOException $e) {
            // Reconnect if connection is lost
            $this->connect();
        }
        
        return $this->connection;
    }
    
    /**
     * Execute a query and return the statement
     */
    public function query(string $sql, array $params = [])
    {
        try {
            $stmt = $this->getConnection()->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new \Exception("Query execution failed: " . $e->getMessage());
        }
    }
    
    /**
     * Execute a query and return all results
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Execute a query and return single result
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    /**
     * Execute a query and return single value
     */
    public function fetchValue(string $sql, array $params = [])
    {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchColumn();
    }
    
    /**
     * Insert a record and return the last insert ID
     */
    public function insert(string $table, array $data): int
    {
        $columns = array_keys($data);
        $placeholders = array_map(function($col) { return ":$col"; }, $columns);
        
        $sql = "INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->query($sql, $data);
        return $this->getConnection()->lastInsertId();
    }
    
    /**
     * Update records and return affected rows count
     */
    public function update(string $table, array $data, array $where): int
    {
        $setParts = array_map(function($col) { return "$col = :set_$col"; }, array_keys($data));
        $whereParts = array_map(function($col) { return "$col = :where_$col"; }, array_keys($where));
        
        $sql = "UPDATE $table SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);
        
        // Prepare parameters
        $params = [];
        foreach ($data as $key => $value) {
            $params["set_$key"] = $value;
        }
        foreach ($where as $key => $value) {
            $params["where_$key"] = $value;
        }
        
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * Delete records and return affected rows count
     */
    public function delete(string $table, array $where): int
    {
        $whereParts = array_map(function($col) { return "$col = :$col"; }, array_keys($where));
        $sql = "DELETE FROM $table WHERE " . implode(' AND ', $whereParts);
        
        $stmt = $this->query($sql, $where);
        return $stmt->rowCount();
    }
    
    /**
     * Begin a transaction
     */
    public function beginTransaction()
    {
        $this->getConnection()->beginTransaction();
    }
    
    /**
     * Commit a transaction
     */
    public function commit()
    {
        $this->getConnection()->commit();
    }
    
    /**
     * Rollback a transaction
     */
    public function rollback()
    {
        $this->getConnection()->rollBack();
    }
    
    /**
     * Get the last insert ID
     */
    public function lastInsertId(): int
    {
        return $this->getConnection()->lastInsertId();
    }
    
    /**
     * Get affected rows count
     */
    public function affectedRows(): int
    {
        return $this->getConnection()->rowCount();
    }
}