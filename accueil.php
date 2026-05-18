<?php
// ============================================
// accueil.php (Partie Logique & POO)
// ============================================

require_once 'connexion.php';

class DashboardManager {
    private $db;

    // Le constructeur reçoit la connexion existante et vérifie la session
    public function __construct($connexionDb) {
        $this->db = $connexionDb;
        $this->secourirSession();
    }

    // Gestion de la sécurité d'accès
    private function secourirSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['connecte']) || !$_SESSION['connecte']) {
            header('Location: index.php');
            exit;
        }
    }

    // Récupère le nom de l'utilisateur connecté
    public function getNomUtilisateur() {
        return htmlspecialchars($_SESSION['utilisateur'] ?? 'Utilisateur');
    }

    // Récupère toutes les statistiques d'un coup sous forme de tableau
    public function getStats() {
        return [
            'total'    => $this->executerCompte("SELECT COUNT(*) AS n FROM etudiants"),
            'actifs'   => $this->executerCompte("SELECT COUNT(*) AS n FROM etudiants WHERE statut='Actif'"),
            'filieres' => $this->executerCompte("SELECT COUNT(DISTINCT filiere) AS n FROM etudiants WHERE filiere != ''")
        ];
    }

    // Centralisation de l'exécution des requêtes de comptage
    private function executerCompte($sql) {
        $resultat = $this->db->query($sql);
        if ($resultat) {
            $ligne = $resultat->fetch_assoc();
            return $ligne['n'] ?? 0;
        }
        return 0;
    }
}

// Initialisation de l'objet
$dashboard = new DashboardManager($conn);
$stats = $dashboard->getStats();
?>

<style>
    /* ============================================
   VARIABLES ET CONFIGURATION GLOBALE
   ============================================ */
    :root {
      --bg-principal: #f8fafc;
      --bg-carte: #ffffff;
      --texte-principal: #0f172a;
      --texte-secondaire: #64748b;
    
      /* Couleurs thématiques */
      --primaire: #4f46e5;
      --primaire-hover: #4338ca;
      --succes: #10b981;
      --danger: #ef4444;
    
      /* Accents pour les cartes */
      --accent-bleu: #e0f2fe;
      --texte-bleu: #0369a1;
      --accent-vert: #dcfce7;
      --texte-vert: #15803d;
      --accent-violet: #f3e8ff;
      --texte-violet: #6b21a8;

      --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
      --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
      --radius: 16px;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: var(--bg-principal);
      color: var(--texte-principal);
      line-height: 1.5;
      -webkit-font-smoothing: antialiased;
    }

    /* ============================================
       BARRE DE NAVIGATION (NAVBAR)
      ============================================ */
  nav {
      background-color: rgba(255, 255, 255, 0.8) !important;
      backdrop-filter: blur(12px);
      border-bottom: 1px solid #e2e8f0;
      position: sticky;
      top: 0;
      z-index: 100;

      /* On force le container parent à s'aligner en ligne */
      display: flex !important;
      flex-direction: row !important;
      justify-content: space-between !important;
      align-items: center !important;
      padding: 1.25rem 2rem !important;
      box-sizing: border-box;
    }

    nav .nav-logo {
      font-size: 1.25rem;
      font-weight: 700;
      color: #0f172a !important;
      text-decoration: none;
      display: inline-block;
    }

    /* C'est cette classe qui règle votre problème de descente */
    nav .nav-liens {
      display: flex !important;          /* Active le mode Flexbox */
      flex-direction: row !important;    /* FORCE l'alignement horizontal (gauche à droite) */
      align-items: center !important;    /* Centre verticalement les liens */
      gap: 1.5rem !important;            /* Espace de 24px entre chaque lien */
      margin: 0 !important;
      padding: 0 !important;
    }

    nav .nav-liens a {
      text-decoration: none !important;
      color: #64748b !important;
      font-weight: 500 !important;
      font-size: 0.95rem !important;
      transition: all 0.2s ease;
      padding: 0.5rem 0.75rem !important;
      border-radius: 8px;
      display: inline-flex !important;  /* Empêche le lien de prendre toute la largeur */
    }

    nav .nav-liens a:hover, 
    nav .nav-liens a.active {
      color: #4f46e5 !important;        /* Couleur indigo comme sur l'inscription */
      background-color: #f1f5f9 !important;
    }

    nav .btn-deconnexion {
      color: #ef4444 !important;
      background-color: #fef2f2 !important;
      font-weight: 600 !important;
    }
    nav .btn-deconnexion:hover {
      background-color: #ef4444 !important;
      color: white !important;
    }
    /* ============================================
     CONTENU PRINCIPAL
     ============================================ */
    .dashboard-container {
      max-width: 1200px;
      margin: 3rem auto;
      padding: 0 2rem;
    }

    .bienvenue-section h2 {
      font-size: 2rem;
      font-weight: 700;
      letter-spacing: -0.02em;
      margin-bottom: 0.25rem;
    }

    .bienvenue-section .username {
      color: var(--primaire);
    }

    .bienvenue-section p {
      color: var(--texte-secondaire);
      font-size: 1.05rem;
    }

    /* ============================================
       GRILLE DES STATISTIQUES
       ============================================ */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
      margin-top: 2.5rem;
    }

    .stat-carte {
      background: var(--bg-carte);
      border-radius: var(--radius);
      padding: 1.75rem;
      display: flex;
      align-items: center;
      gap: 1.5rem;
      box-shadow: var(--shadow-md);
      border: 1px solid #f1f5f9;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .stat-carte:hover {
      transform: translateY(-4px);
      box-shadow: var(--shadow-lg);
    }

    .stat-icone {
      font-size: 2rem;
      width: 60px;
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 12px;
    }

    /* Variations de couleurs des icônes de stats */
    .bleu .stat-icone { background-color: var(--accent-bleu); }
    .vert .stat-icone { background-color: var(--accent-vert); }
    .violet .stat-icone { background-color: var(--accent-violet); }

    .stat-infos {
      display: flex;
      flex-direction: column;
    }

    .stat-label {
      color: var(--texte-secondaire);
      font-size: 0.9rem;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .stat-nombre {
      font-size: 2.25rem;
      font-weight: 700;
      color: var(--texte-principal);
      line-height: 1.1;
      margin-top: 0.25rem;
    }

    /* ============================================
       ACTIONS RAPIDES
       ============================================ */
    .actions-section {
      margin-top: 4rem;
    }

    .section-titre {
      font-size: 1.25rem;
      font-weight: 700;
      margin-bottom: 1.5rem;
      color: var(--texte-principal);
    }

    .navigation-rapide {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
      gap: 1.5rem;
    }

    .action-carte {
      background: var(--bg-carte);
      border: 1px solid #e2e8f0;
      border-radius: var(--radius);
      padding: 2rem;
      text-decoration: none;
      color: var(--texte-principal);
      position: relative;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      transition: all 0.2s ease;
      box-shadow: var(--shadow-sm);
    }

    .action-carte:hover {
      border-color: var(--primaire);
      box-shadow: var(--shadow-lg);
      transform: translateY(-2px);
    }

    .action-header {
      display: flex;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .icone-box {
      width: 44px;
      height: 44px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 10px;
      font-size: 1.25rem;
    }

    .icone-box.bleu { background-color: var(--accent-bleu); }
    .icone-box.violet { background-color: var(--accent-violet); }

    .action-carte h3 {
      font-size: 1.2rem;
      font-weight: 600;
    }

    .action-carte p {
      color: var(--texte-secondaire);
      font-size: 0.95rem;
      margin-bottom: 1.5rem;
      max-width: 90%;
    }

    .action-fleche {
      position: absolute;
      right: 2rem;
      bottom: 2rem;
      font-size: 1.25rem;
      color: var(--texte-secondaire);
      transition: transform 0.2s ease, color 0.2s ease;
    }

    .action-carte:hover .action-fleche {
      transform: translateX(6px);
      color: var(--primaire);
    }

    /* Responsive portable */
    @media (max-width: 768px) {
      .nav-container {
        flex-direction: column;
        gap: 1rem;
      }
      .navigation-rapide {
        grid-template-columns: 1fr;
      }
      .dashboard-container {
        margin: 1.5rem auto;
      }
    }
</style>



<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GestUniv – Tableau de Bord</title>
  <!-- Liens Google Fonts & Lucide Icons pour des icônes ultra-modernes -->
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="accueil.css" />
</head>
<body class="page-accueil">

  <nav>
    <a href="accueil.php" class="nav-logo">🎓 GestUniv</a>
    <div class="nav-liens">
      <a href="accueil.php" class="active">Accueil</a>
      <a href="inscription.php">Inscription</a>
      <a href="reinscription.php">Réinscription</a>
      <a href="listing.php">Étudiants</a>
      <a href="deconnexion.php" class="btn-deconnexion">Déconnexion</a>
    </div>
  </nav>

  <main class="dashboard-container">

    <header class="bienvenue-section">
      <h2>👋 Bienvenue, <span class="username"><?= $dashboard->getNomUtilisateur() ?></span> !</h2>
      <p>Voici l'état actuel de votre établissement aujourd'hui.</p>
    </header>

    <!-- Cartes de statistiques -->
    <section class="stats-grid">
      <div class="stat-carte bleu">
        <div class="stat-icone">👥</div>
        <div class="stat-infos">
          <span class="stat-label">Étudiants inscrits</span>
          <h3 class="stat-nombre"><?= $stats['total'] ?></h3>
        </div>
      </div>
      
      <div class="stat-carte vert">
        <div class="stat-icone">✅</div>
        <div class="stat-infos">
          <span class="stat-label">Étudiants actifs</span>
          <h3 class="stat-nombre"><?= $stats['actifs'] ?></h3>
        </div>
      </div>
      
      <div class="stat-carte violet">
        <div class="stat-icone">📚</div>
        <div class="stat-infos">
          <span class="stat-label">Filières actives</span>
          <h3 class="stat-nombre"><?= $stats['filieres'] ?></h3>
        </div>
      </div>
    </section>

    <!-- Actions rapides -->
    <section class="actions-section">
      <h3 class="section-titre">Actions rapides</h3>
      <div class="navigation-rapide">
        <a href="inscription.php" class="action-carte">
          <div class="action-header">
            <span class="icone-box bleu">📝</span>
            <h3>Inscrire un étudiant</h3>
          </div>
          <p>Formulaire d'admission intuitif pour enregistrer un nouveau dossier étudiant.</p>
          <span class="action-fleche">→</span>
        </a>
        
        <a href="listing.php" class="action-carte">
          <div class="action-header">
            <span class="icone-box violet">📋</span>
            <h3>Liste des étudiants</h3>
          </div>
          <p>Consulter, filtrer, modifier ou exporter les dossiers des étudiants existants.</p>
          <span class="action-fleche">→</span>
        </a>
      </div>
    </section>

  </main>

</body>
</html>