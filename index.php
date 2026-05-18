<?php
// ============================================
// login.php (Logique Métier POO & Vue)
// ============================================

require_once 'connexion.php';

class AuthManager {
    private $db;
    private $erreur = '';

    // Le constructeur prend la connexion de base de données en paramètre
    public function __construct($connexionDb) {
        $this->db = $connexionDb;
        $this->redirigerSiConnecte();
    }

    // Sécurité : évite qu'un utilisateur déjà connecté revienne sur le login
    private function redirigerSiConnecte() {
        if (isset($_SESSION['connecte']) && $_SESSION['connecte'] === true) {
            header('Location: accueil.php');
            exit;
        }
    }

    // Gère la tentative de connexion
    public function authentifier($identifiant, $motdepasse) {
        $identifiant = trim($identifiant);
        $motdepasse  = trim($motdepasse);

        if (empty($identifiant) || empty($motdepasse)) {
            $this->erreur = 'Veuillez remplir tous les champs.';
            return false;
        }

        // Requête préparée pour éviter les injections SQL
        $stmt = $this->db->prepare(
            "SELECT id, identifiant, motdepasse FROM utilisateurs WHERE identifiant = ? LIMIT 1"
        );
        
        if (!$stmt) {
            $this->erreur = 'Une erreur technique est survenue.';
            return false;
        }

        $stmt->bind_param("s", $identifiant);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // NOTE : Pour une sécurité maximale en production, utilisez :
            // password_verify($motdepasse, $user['motdepasse'])
            if ($motdepasse === $user['motdepasse']) {
                // Régénération de session pour contrer la fixation de session
                session_regenerate_id(true);
                
                $_SESSION['connecte']    = true;
                $_SESSION['utilisateur'] = $user['identifiant'];
                
                header('Location: accueil.php');
                exit;
            }
        }

        $this->erreur = 'Identifiant ou mot de passe incorrect.';
        return false;
    }

    // Getter pour afficher l'erreur dans le HTML
    public function getErreur() {
        return $this->erreur;
    }
}

// Initialisation et traitement du formulaire
$auth = new AuthManager($conn);
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = $_POST['identifiant'] ?? '';
    $motdepasse  = $_POST['motdepasse'] ?? '';
    
    $auth->authentifier($identifiant, $motdepasse);
    $erreur = $auth->getErreur();
}
?>

    <style>
        /* ============================================
       VARIABLES & DESIGN SYSTEM
       ============================================ */
    :root {
      --bg-page: #f8fafc;
      --bg-carte: #ffffff;
      --texte-principal: #0f172a;
      --texte-secondaire: #64748b;
    
      --primaire: #4f46e5;
      --primaire-hover: #4338ca;
      --danger: #ef4444;
      --danger-bg: #fef2f2;
      --danger-bordure: #fee2e2;
    
      --shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 10px 10px -5px rgba(0, 0, 0, 0.02);
      --radius-lg: 16px;
      --radius-md: 10px;
    }
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.5rem;
      -webkit-font-smoothing: antialiased;
    }
    
    .connexion-container {
      width: 100%;
      max-width: 440px;
    }
    
    /* ============================================
       LA CARTE DE CONNEXION
       ============================================ */
    .carte {
      background: var(--bg-carte);
      border-radius: var(--radius-lg);
      padding: 2.5rem 2.25rem;
      box-shadow: var(--shadow);
      border: 1px solid rgba(255, 255, 255, 0.8);
    }
    
    .carte-entete {
      text-align: center;
      margin-bottom: 2rem;
    }
    
    .logo-icone {
      font-size: 2.5rem;
      display: inline-block;
      margin-bottom: 0.5rem;
    }
    
    .carte-entete h1 {
      font-size: 1.75rem;
      font-weight: 700;
      color: var(--texte-principal);
      letter-spacing: -0.02em;
      margin-bottom: 0.25rem;
    }
    
    .carte-entete p {
      color: var(--texte-secondaire);
      font-size: 0.95rem;
    }
    
    /* ============================================
       CHAMPS DE FORMULAIRE
       ============================================ */
    .formulaire-connexion {
      display: flex;
      flex-direction: column;
      gap: 1.25rem;
    }
    
    .champ {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }
    
    .champ label {
      font-size: 0.85rem;
      font-weight: 600;
      color: #334155;
    }
    
    /* Conteneur d'input pour l'icône */
    .input-wrapper {
      position: relative;
      display: flex;
      align-items: center;
    }
    
    .input-icone {
      position: absolute;
      left: 1rem;
      font-size: 1.1rem;
      color: var(--texte-secondaire);
      pointer-events: none;
    }
    
    .input-wrapper input {
      width: 100%;
      padding: 0.85rem 1rem 0.85rem 2.75rem;
      font-family: inherit;
      font-size: 0.95rem;
      border: 1px solid #cbd5e1;
      border-radius: var(--radius-md);
      background-color: #f8fafc;
      color: var(--texte-principal);
      transition: all 0.2s ease;
    }
    
    .input-wrapper input:focus {
      outline: none;
      border-color: var(--primaire);
      background-color: #ffffff;
      box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }
    
    /* ============================================
       BOUTON SOUMETTRE
       ============================================ */
    .btn-connexion {
      background-color: var(--primaire);
      color: #ffffff;
      border: none;
      padding: 0.9rem;
      border-radius: var(--radius-md);
      font-family: inherit;
      font-size: 0.95rem;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 0.5rem;
      transition: all 0.2s ease;
      margin-top: 0.5rem;
    }
    
    .btn-connexion:hover {
      background-color: var(--primaire-hover);
      box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25);
    }
    
    .btn-connexion:hover .fleche {
      transform: translateX(4px);
    }
    
    .btn-connexion .fleche {
      transition: transform 0.2s ease;
    }
    
    /* ============================================
       ALERTES ET ERREURS
       ============================================ */
    .message.erreur {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      background-color: var(--danger-bg);
      border: 1px solid var(--danger-bordure);
      padding: 0.85rem 1rem;
      border-radius: var(--radius-md);
      margin-bottom: 1.25rem;
      color: var(--danger);
      font-size: 0.9rem;
      font-weight: 500;
      animation: secousse 0.4s ease-in-out;
    }
    
    /* ============================================
       ZONE INFOS / DÉMO
       ============================================ */
    .aide {
      margin-top: 2rem;
      background-color: #f1f5f9;
      border-radius: var(--radius-md);
      padding: 1rem;
      border: 1px dashed #cbd5e1;
    }
    
    .aide-titre {
      font-size: 0.85rem;
      font-weight: 600;
      color: #475569;
      margin-bottom: 0.5rem;
    }
    
    .aide-details {
      display: flex;
      flex-direction: column;
      gap: 0.25rem;
      font-size: 0.85rem;
      color: var(--texte-secondaire);
    }
    
    .badge {
      background-color: #ffffff;
      padding: 0.1rem 0.4rem;
      border-radius: 4px;
      border: 1px solid #e2e8f0;
      color: var(--texte-principal);
      font-family: monospace;
    }
    
    /* Animation en cas de mauvaise saisie */
    @keyframes secousse {
      0%, 100% { transform: translateX(0); }
      25% { transform: translateX(-4px); }
      75% { transform: translateX(4px); }
    }
</style>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GestUniv – Connexion</title>
  <!-- Remplacement par "Plus Jakarta Sans", une police plus moderne et épurée -->
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="login.css" />
</head>
<body class="page-login">

  <div class="connexion-container">
    <div class="carte">

      <div class="carte-entete">
        <span class="logo-icone">🎓</span>
        <h1>GestUniv</h1>
        <p>Gestion transparente de votre établissement</p>
      </div>

      <!-- Alerte d'erreur stylisée -->
      <?php if ($erreur): ?>
        <div class="message erreur" id="msg-erreur">
          <span class="alerte-icone">⚠️</span>
          <span class="alerte-texte"><?= htmlspecialchars($erreur) ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="index.php" class="formulaire-connexion">

        <div class="champ">
          <label for="identifiant">Identifiant</label>
          <div class="input-wrapper">
            <span class="input-icone">👤</span>
            <input type="text" id="identifiant" name="identifiant"
                   placeholder="Entrez votre identifiant" 
                   value="<?= htmlspecialchars($_POST['identifiant'] ?? '') ?>" required />
          </div>
        </div>

        <div class="champ">
          <label for="motdepasse">Mot de passe</label>
          <div class="input-wrapper">
            <span class="input-icone">🔒</span>
            <input type="password" id="motdepasse" name="motdepasse"
                   placeholder="Entrez votre mot de passe" required />
          </div>
        </div>

        <button type="submit" class="btn-connexion">
          <span>Se connecter</span>
          <span class="fleche">→</span>
        </button>

      </form>



    </div>
  </div>

  <script src="login.js"></script>
</body>
</html>