<?php
// ============================================================
// Database Configuration - Hospital Management System
// XAMPP MySQL is configured on port 3307
// ============================================================

// Database credentials
define('DB_HOST', 'localhost');
define('DB_PORT', '3307');
define('DB_NAME', 'hospital_management_system');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application constants
define('APP_NAME', 'Hospital Management System');
define('APP_SHORT', 'HMS');

// Auto-detect base URL from the web server document root so the
// project works regardless of the folder name used inside htdocs.
$projectRoot = str_replace('\\', '/', dirname(__DIR__));
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']) : '';
if ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0) {
    define('BASE_URL', rtrim(substr($projectRoot, strlen($docRoot)), '/'));
} else {
    define('BASE_URL', '/hospital-management-system');
}

/**
 * Singleton PDO database wrapper.
 */
class Database
{
    private $host      = DB_HOST;
    private $port      = DB_PORT;
    private $dbname    = DB_NAME;
    private $username  = DB_USER;
    private $password  = DB_PASS;
    private static $instance = null;
    private $conn;

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die("<div style='font-family:sans-serif;padding:30px;max-width:720px;margin:40px auto;border:1px solid #e0e0e0;border-radius:10px;'>
                    <h2 style='color:#dc3545;'>Database Connection Failed</h2>
                    <p>Could not connect to MySQL. Please make sure XAMPP (Apache &amp; MySQL) is running and that MySQL is configured on <strong>port 3307</strong>.</p>
                    <p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
                    <p>Check your credentials in <code>config/database.php</code>.</p>
                 </div>");
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }
}

/**
 * Convenience accessor for the shared PDO connection.
 */
function db()
{
    return Database::getInstance()->getConnection();
}
