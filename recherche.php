<?php
// ============================================
// recherche.php (API Rest - Format JSON)
// Appelé par inscription.js via fetch()
// ============================================

require_once 'connexion.php';

// On indique au navigateur que la page renvoie exclusivement du JSON
header('Content-Type: application/json; charset=utf-8');

class SearchManager {
    private $db;

    public function __construct($connexionDb) {
        $this->db = $connexionDb;
        $this->verifierSecurite();
    }

    // Sécurité : Bloque l'accès aux données JSON si l'utilisateur n'est pas connecté
    private function verifierSecurite() {
        if (!isset($_SESSION['connecte']) || !$_SESSION['connecte']) {
            // Renvoie une erreur 401 (Non autorisé) au format JSON
            http_response_code(401);
            echo json_encode(['erreur' => 'Accès non autorisé. Veuillez vous connecter.']);
            exit;
        }
    }

    // Effectue la recherche textuelle
    public function rechercherEtudiants($terme) {
        $terme = trim($terme);
        
        // Si la recherche est vide, on retourne un tableau vide sans requêter la BDD
        if (empty($terme)) {
            return [];
        }

        $rechercheLike = '%' . $terme . '%';
        
        $stmt = $this->db->prepare(
            "SELECT id, matricule, prenom, nom, filiere, niveau, statut 
             FROM etudiants
             WHERE prenom LIKE ? OR nom LIKE ? OR matricule LIKE ?
             LIMIT 6"
        );

        if (!$stmt) {
            return ['erreur' => 'Erreur lors de la préparation de la recherche.'];
        }

        $stmt->bind_param("sss", $rechercheLike, $rechercheLike, $rechercheLike);
        $stmt->execute();
        
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// Initialisation du gestionnaire de recherche
$searchApi = new SearchManager($conn);

// Récupération de la variable GET 'q' (terme recherché)
$query = $_GET['q'] ?? '';

// Exécution de la recherche
$resultats = $searchApi->rechercherEtudiants($query);

// Envoi de la réponse encodée en JSON
echo json_encode($resultats);
exit;