<?php
// ============================================
// connexion.php — Version Orientée Objet (POO)
// Inclus dans chaque page PHP du site
// ============================================

class Database {
    // Configuration de la base de données (privée pour la sécurité)
    private $host     = 'localhost';
    private $username = 'root';
    private $password = '';
    private $database = 'edugest';
    
    // Contient l'instance active de la connexion
    private $connexion = null;

    // Le constructeur initialise la session et lance la connexion
    public function __construct() {
        $this->demarrerSession();
        $this->connecter();
    }

    // Gestion propre du démarrage de la session
    private function demarrerSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Établit la connexion avec MySQLi en mode POO
    private function connecter() {
        // Activation du rapport d'erreurs interne de MySQLi pour capturer les exceptions
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            // Instanciation de l'objet MySQLi
            $this->connexion = new mysqli($this->host, $this->username, $this->password, $this->database);
            
            // Définition du jeu de caractères
            $this->connexion->set_charset('utf8mb4'); // utf8mb4 est plus complet que utf8 (gère les émojis et caractères spéciaux)
            
        } catch (mysqli_sql_exception $e) {
            // En production, on évite de divulguer les détails de l'erreur SQL à l'écran
            // On affiche un message propre et on peut journaliser l'erreur en arrière-plan
            die('Désolé, une erreur technique est survenue lors de la connexion à la base de données.');
        }
    }

    // Getter public pour récupérer l'objet de connexion utilisable dans les autres classes
    public function getConnexion() {
        return $this->connexion;
    }
}

// Initialisation unique de la base de données
$dbInstance = new Database();
$conn = $dbInstance->getConnexion(); 
// La variable $conn reste disponible pour vos autres managers ($auth, $manager, etc.) !
?>