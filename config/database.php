<?php
/**
 * Data-Hub - Configuration de la base de données
 * Pattern Singleton pour la connexion PDO
 */

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'data_hub');
define('DB_USER', 'root');
define('DB_PASS', '');

class Database {
    /**
     * Instance unique de la connexion PDO
     */
    private static $instance = null;
    
    /**
     * Connexion PDO
     */
    private $pdo;
    
    /**
     * Constructeur privé pour le pattern Singleton
     */
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données : " . $e->getMessage());
        }
    }
    
    /**
     * Empêcher le clonage de l'instance
     */
    private function __clone() {}
    
    /**
     * Empêcher la désérialisation de l'instance
     */
    public function __wakeup() {
        throw new Exception("Impossible de désérialiser un singleton");
    }
    
    /**
     * Obtenir l'instance unique de la connexion PDO
     * 
     * @return PDO Instance de la connexion
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }
    
    /**
     * Obtenir l'instance de la classe Database (pour compatibilité)
     * 
     * @return Database Instance de la classe
     */
    public static function getDatabase() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtenir l'objet PDO
     * 
     * @return PDO Instance PDO
     */
    public function getConnection() {
        return $this->pdo;
    }
}
