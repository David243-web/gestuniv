<?php
// ============================================
// deconnexion.php — Version Orientée Objet (POO)
// PHP seulement — Gère la fin de session
// ============================================

require_once 'connexion.php';

class LogoutManager {
    
    public function __construct() {
        $this->demarrerSessionSiNecessaire();
    }

    /**
     * S'assure que la session est active avant de la manipuler
     */
    private function demarrerSessionSiNecessaire() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * Déconnecte l'utilisateur en détruisant toutes les données de session
     */
    public function executer() {
        // 1. Libère toutes les variables de session actives
        $_SESSION = array();

        // 2. Supprime le cookie de session dans le navigateur (Sécurité ++ )
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), 
                '', 
                time() - 42000,
                $params["path"], 
                $params["domain"],
                $params["secure"], 
                $params["httponly"]
            );
        }

        // 3. Détruit complètement la session sur le serveur
        session_destroy();

        // 4. Redirection vers la page de connexion
        header('Location: index.php');
        exit;
    }
}

// Initialisation et exécution immédiate de la déconnexion
$logout = new LogoutManager();
$logout->executer();