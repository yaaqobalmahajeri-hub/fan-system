<?php
/**
 * FAS System - Database Migration Script
 * 
 * هذا السكربت يقوم بترحيل قاعدة البيانات وتحديث المخططات
 */

class DatabaseMigration
{
    private $db;
    private $config;
    private $logFile;
    
    public function __construct()
    {
        $this->logFile = '/var/log/fas-migration.log';
        $this->loadConfig();
        $this->connectDatabase();
    }
    
    /**
     * Load configuration from .env file
     */
    private function loadConfig()
    {
        $envFile = __DIR__ . '/../.env';
        
        if (!file_exists($envFile)) {
            $this->log("ERROR: .env file not found");
            exit(1);
        }
        
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            if (strpos($line, '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $this->config[trim($key)] = trim($value);
            }
        }
        
        // Set default values
        $this->config = array_merge([
            'DB_HOST' => 'localhost',
            'DB_PORT' => '3306',
            'DB_NAME' => 'fas_system',
            'DB_USERNAME' => 'fas_user',
            'DB_PASSWORD' => '',
            'MIGRATION_TABLE' => 'migrations'
        ], $this->config);
    }
    
    /**
     * Connect to database
     */
    private function connectDatabase()
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $this->config['DB_HOST'],
                $this->config['DB_PORT'],
                $this->config['DB_NAME']
            );
            
            $this->db = new PDO($dsn, $this->config['DB_USERNAME'], $this->config['DB_PASSWORD'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
            
            $this->log("Connected to database successfully");
            
        } catch (PDOException $e) {
            $this->log("ERROR: Database connection failed: " . $e->getMessage());
            exit(1);
        }
    }
    
    /**
     * Log message
     */
    private function log($message)
    {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[$timestamp] $message\n";
        
        echo $logMessage;
        
        // Write to log file
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Check if migrations table exists
     */
    private function migrationTableExists()
    {
        try {
            $result = $this->db->query("SHOW TABLES LIKE '{$this->config['MIGRATION_TABLE']}'");
            return $result->rowCount() > 0;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Create migrations table
     */
    private function createMigrationTable()
    {
        $this->log("Creating migrations table...");
        
        $sql = "
            CREATE TABLE IF NOT EXISTS {$this->config['MIGRATION_TABLE']} (
                id INT PRIMARY KEY AUTO_INCREMENT,
                migration VARCHAR(255) NOT NULL,
                batch INT NOT NULL,
                executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                execution_time INT DEFAULT 0,
                checksum VARCHAR(64),
                INDEX idx_batch (batch),
                INDEX idx_migration (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        $this->db->exec($sql);
        $this->log("Migrations table created successfully");
    }
    
    /**
     * Get executed migrations
     */
    private function getExecutedMigrations()
    {
        if (!$this->migrationTableExists()) {
            return [];
        }
        
        $stmt = $this->db->query("SELECT migration FROM {$this->config['MIGRATION_TABLE']} ORDER BY id");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Get available migrations
     */
    private function getAvailableMigrations()
    {
        $migrations = [];
        $migrationsDir = __DIR__ . '/../db/migrations';
        
        if (!is_dir($migrationsDir)) {
            $this->log("Migrations directory not found: $migrationsDir");
            return $migrations;
        }
        
        $files = glob($migrationsDir . '/*.php');
        
        foreach ($files as $file) {
            $filename = basename($file, '.php');
            if (preg_match('/^(\d{4}_\d{2}_\d{2}_\d{6})_(.+)$/', $filename, $matches)) {
                $migrations[] = [
                    'filename' => $filename,
                    'timestamp' => $matches[1],
                    'name' => $matches[2],
                    'path' => $file
                ];
            }
        }
        
        // Sort by timestamp
        usort($migrations, function($a, $b) {
            return strcmp($a['timestamp'], $b['timestamp']);
        });
        
        return $migrations;
    }
    
    /**
     * Calculate file checksum
     */
    private function calculateChecksum($filePath)
    {
        return hash_file('sha256', $filePath);
    }
    
    /**
     * Load migration class
     */
    private function loadMigration($migrationPath)
    {
        require_once $migrationPath;
        
        $className = pathinfo($migrationPath, PATHINFO_FILENAME);
        
        if (class_exists($className)) {
            return new $className($this->db);
        }
        
        return null;
    }
    
    /**
     * Execute migration
     */
    private function executeMigration($migration, $batch)
    {
        $startTime = microtime(true);
        
        $this->log("Executing migration: {$migration['filename']}");
        
        try {
            $migrationObj = $this->loadMigration($migration['path']);
            
            if (!$migrationObj) {
                throw new Exception("Could not load migration class");
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Execute up method
            $migrationObj->up();
            
            // Calculate execution time
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Record migration
            $checksum = $this->calculateChecksum($migration['path']);
            
            $stmt = $this->db->prepare("
                INSERT INTO {$this->config['MIGRATION_TABLE']} 
                (migration, batch, execution_time, checksum) 
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $migration['filename'],
                $batch,
                $executionTime,
                $checksum
            ]);
            
            // Commit transaction
            $this->db->commit();
            
            $this->log("Migration executed successfully in {$executionTime}ms");
            
            return true;
            
        } catch (Exception $e) {
            // Rollback transaction
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            
            $this->log("ERROR: Migration failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Rollback migration
     */
    private function rollbackMigration($migration)
    {
        $this->log("Rolling back migration: {$migration['filename']}");
        
        try {
            $migrationObj = $this->loadMigration($migration['path']);
            
            if (!$migrationObj) {
                throw new Exception("Could not load migration class");
            }
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Execute down method
            $migrationObj->down();
            
            // Remove migration record
            $stmt = $this->db->prepare("
                DELETE FROM {$this->config['MIGRATION_TABLE']} 
                WHERE migration = ?
            ");
            
            $stmt->execute([$migration['filename']]);
            
            // Commit transaction
            $this->db->commit();
            
            $this->log("Migration rolled back successfully");
            
            return true;
            
        } catch (Exception $e) {
            // Rollback transaction
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            
            $this->log("ERROR: Rollback failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Run pending migrations
     */
    public function migrate()
    {
        $this->log("Starting migration process...");
        
        // Create migrations table if not exists
        if (!$this->migrationTableExists()) {
            $this->createMigrationTable();
        }
        
        // Get executed and available migrations
        $executed = $this->getExecutedMigrations();
        $available = $this->getAvailableMigrations();
        
        $this->log("Found " . count($available) . " available migrations");
        $this->log("Found " . count($executed) . " executed migrations");
        
        // Find pending migrations
        $pending = array_filter($available, function($migration) use ($executed) {
            return !in_array($migration['filename'], $executed);
        });
        
        if (empty($pending)) {
            $this->log("No pending migrations found");
            return true;
        }
        
        $this->log("Found " . count($pending) . " pending migrations");
        
        // Get next batch number
        $stmt = $this->db->query("SELECT MAX(batch) as max_batch FROM {$this->config['MIGRATION_TABLE']}");
        $result = $stmt->fetch();
        $nextBatch = ($result['max_batch'] ?? 0) + 1;
        
        // Execute pending migrations
        $successCount = 0;
        
        foreach ($pending as $migration) {
            if ($this->executeMigration($migration, $nextBatch)) {
                $successCount++;
            } else {
                $this->log("Migration process stopped due to error");
                return false;
            }
        }
        
        $this->log("Migration process completed. $successCount migrations executed.");
        return true;
    }
    
    /**
     * Rollback last batch of migrations
     */
    public function rollback($steps = 1)
    {
        $this->log("Starting rollback process...");
        
        // Get latest batch number
        $stmt = $this->db->query("SELECT MAX(batch) as max_batch FROM {$this->config['MIGRATION_TABLE']}");
        $result = $stmt->fetch();
        
        if (empty($result['max_batch'])) {
            $this->log("No migrations to rollback");
            return true;
        }
        
        $latestBatch = $result['max_batch'];
        
        // Get migrations to rollback
        $stmt = $this->db->prepare("
            SELECT migration FROM {$this->config['MIGRATION_TABLE']} 
            WHERE batch >= ? 
            ORDER BY batch DESC, id DESC
        ");
        
        $stmt->execute([$latestBatch - $steps + 1]);
        $migrationsToRollback = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($migrationsToRollback)) {
            $this->log("No migrations to rollback");
            return true;
        }
        
        $this->log("Found " . count($migrationsToRollback) . " migrations to rollback");
        
        // Get available migrations
        $available = $this->getAvailableMigrations();
        $availableMap = array_column($available, null, 'filename');
        
        // Rollback migrations
        $successCount = 0;
        
        foreach ($migrationsToRollback as $migrationName) {
            if (isset($availableMap[$migrationName])) {
                if ($this->rollbackMigration($availableMap[$migrationName])) {
                    $successCount++;
                } else {
                    $this->log("Rollback process stopped due to error");
                    return false;
                }
            } else {
                $this->log("WARNING: Migration file not found: $migrationName");
            }
        }
        
        $this->log("Rollback process completed. $successCount migrations rolled back.");
        return true;
    }
    
    /**
     * Reset database (rollback all and migrate)
     */
    public function reset()
    {
        $this->log("Resetting database...");
        
        if ($this->rollback(999)) {
            return $this->migrate();
        }
        
        return false;
    }
    
    /**
     * Show migration status
     */
    public function status()
    {
        $this->log("Migration Status Report");
        $this->log("=======================");
        
        $executed = $this->getExecutedMigrations();
        $available = $this->getAvailableMigrations();
        
        $executedMap = array_flip($executed);
        
        $this->log("\nAvailable Migrations:");
        $this->log("---------------------");
        
        foreach ($available as $migration) {
            $status = isset($executedMap[$migration['filename']]) ? '✓ Executed' : '✗ Pending';
            $this->log(sprintf("%-50s %s", $migration['filename'], $status));
        }
        
        $pendingCount = count($available) - count($executed);
        $this->log("\nSummary:");
        $this->log("--------");
        $this->log("Total migrations: " . count($available));
        $this->log("Executed migrations: " . count($executed));
        $this->log("Pending migrations: $pendingCount");
    }
    
    /**
     * Verify migration checksums
     */
    public function verify()
    {
        $this->log("Verifying migration checksums...");
        
        if (!$this->migrationTableExists()) {
            $this->log("Migrations table does not exist");
            return false;
        }
        
        $stmt = $this->db->query("
            SELECT migration, checksum FROM {$this->config['MIGRATION_TABLE']} 
            WHERE checksum IS NOT NULL
        ");
        
        $executedMigrations = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $available = $this->getAvailableMigrations();
        
        $allValid = true;
        
        foreach ($available as $migration) {
            if (isset($executedMigrations[$migration['filename']])) {
                $currentChecksum = $this->calculateChecksum($migration['path']);
                $storedChecksum = $executedMigrations[$migration['filename']];
                
                if ($currentChecksum !== $storedChecksum) {
                    $this->log("WARNING: Checksum mismatch for migration: {$migration['filename']}");
                    $this->log("  Current: $currentChecksum");
                    $this->log("  Stored:  $storedChecksum");
                    $allValid = false;
                }
            }
        }
        
        if ($allValid) {
            $this->log("All migration checksums are valid");
        }
        
        return $allValid;
    }
}

// Migration base class
abstract class Migration
{
    protected $db;
    
    public function __construct($db)
    {
        $this->db = $db;
    }
    
    abstract public function up();
    abstract public function down();
}

// Command line interface
if (php_sapi_name() === 'cli') {
    $migration = new DatabaseMigration();
    
    $action = $argv[1] ?? 'migrate';
    
    switch ($action) {
        case 'migrate':
            $migration->migrate();
            break;
            
        case 'rollback':
            $steps = intval($argv[2] ?? 1);
            $migration->rollback($steps);
            break;
            
        case 'reset':
            $migration->reset();
            break;
            
        case 'status':
            $migration->status();
            break;
            
        case 'verify':
            $migration->verify();
            break;
            
        default:
            echo "Usage: php migrate.php [migrate|rollback|reset|status|verify]\n";
            echo "  migrate  - Run pending migrations\n";
            echo "  rollback [steps] - Rollback migrations\n";
            echo "  reset    - Reset all migrations\n";
            echo "  status   - Show migration status\n";
            echo "  verify   - Verify migration checksums\n";
            break;
    }
}