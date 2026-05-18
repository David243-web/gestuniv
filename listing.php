<?php
// ============================================
// listing.php (Logique Métier POO & Vue)
// ============================================

require_once 'connexion.php';

class StudentManager {
    private $db;

    public function __construct($connexionDb) {
        $this->db = $connexionDb;
        $this->verifierSession();
    }

    private function verifierSession() {
        if (!isset($_SESSION['connecte']) || !$_SESSION['connecte']) {
            header('Location: index.php');
            exit;
        }
    }

    // Supprime un étudiant de manière sécurisée via une requête préparée
    public function supprimerEtudiant($id) {
        $id = (int)$id;
        $stmt = $this->db->prepare("DELETE FROM etudiants WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header('Location: listing.php');
        exit;
    }

    // Récupère la liste filtrée des étudiants
    public function getEtudiantsFilitres($recherche, $filiere, $statut) {
        $sql = "SELECT * FROM etudiants WHERE 1=1";
        $params = [];
        $types = '';

        if (!empty($recherche)) {
            $like = '%' . $recherche . '%';
            $sql .= " AND (prenom LIKE ? OR nom LIKE ? OR matricule LIKE ?)";
            $params = array_merge($params, [$like, $like, $like]);
            $types .= 'sss';
        }
        if (!empty($filiere)) {
            $sql .= " AND filiere = ?";
            $params[] = $filiere; 
            $types .= 's';
        }
        if (!empty($statut)) {
            $sql .= " AND statut = ?";
            $params[] = $statut; 
            $types .= 's';
        }
        $sql .= " ORDER BY id DESC";

        $stmt = $this->db->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

// Initialisation du manager
$manager = new StudentManager($conn);

// Gestion de la suppression
if (isset($_GET['supprimer'])) {
    $manager->supprimerEtudiant($_GET['supprimer']);
}

// Récupération des filtres depuis l'URL (GET)
$recherche = trim($_GET['recherche'] ?? '');
$filiere   = $_GET['filiere']  ?? '';
$statut    = $_GET['statut']   ?? '';

// Chargement des données
$etudiants = $manager->getEtudiantsFilitres($recherche, $filiere, $statut);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>GestUniv – Liste des Étudiants</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  
  <style>
    /* ============================================
       VARIABLES & STYLE GLOBAL
       ============================================ */
    :root {
      --bg-principal: #f8fafc;
      --bg-carte: #ffffff;
      --texte-principal: #0f172a;
      --texte-secondaire: #64748b;
      
      --primaire: #4f46e5;
      --primaire-hover: #4338ca;
      --danger: #ef4444;
      --danger-hover: #dc2626;
      --danger-bg: #fef2f2;
      --succes: #10b981;
      --succes-bg: #dcfce7;
      --succes-texte: #15803d;

      --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
      --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
      --radius: 12px;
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

    main {
      max-width: 1200px;
      margin: 2.5rem auto;
      padding: 0 2rem;
    }

    /* ============================================
       BARRE DE NAVIGATION (NAVBAR)
       ============================================ */
    nav {
      background-color: rgba(255, 255, 255, 0.8);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid #e2e8f0;
      position: sticky;
      top: 0;
      z-index: 100;
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1.25rem 2rem;
    }

    .nav-logo {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--texte-principal);
      text-decoration: none;
    }

    .nav-liens {
      display: flex;
      align-items: center;
      gap: 1.5rem;
    }

    .nav-liens a {
      text-decoration: none;
      color: var(--texte-secondaire);
      font-weight: 500;
      font-size: 0.95rem;
      transition: color 0.2s ease;
      padding: 0.5rem 0.75rem;
      border-radius: 8px;
    }

    .nav-liens a:hover, .nav-liens a.active {
      color: var(--primaire);
      background-color: #f1f5f9;
    }

    .btn-deconnexion {
      color: var(--danger) !important;
      background-color: var(--danger-bg) !important;
      font-weight: 600 !important;
    }

    .btn-deconnexion:hover {
      background-color: var(--danger) !important;
      color: white !important;
    }

    /* ============================================
       EN-TÊTE DE LA PAGE
       ============================================ */
    .page-entete {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
    }

    .page-entete h2 {
      font-size: 1.75rem;
      font-weight: 700;
      letter-spacing: -0.02em;
    }

    .page-entete p {
      color: var(--texte-secondaire);
      font-size: 0.95rem;
    }

    .btn-inscrire {
      background-color: var(--primaire);
      color: white;
      text-decoration: none;
      padding: 0.75rem 1.25rem;
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.9rem;
      transition: background-color 0.2s;
    }

    .btn-inscrire:hover {
      background-color: var(--primaire-hover);
    }

    /* ============================================
       BARRE DES FILTRES
       ============================================ */
    .filtres {
      background: var(--bg-carte);
      padding: 1.25rem;
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      border: 1px solid #e2e8f0;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 1rem;
      margin-bottom: 2rem;
    }

    .filtres input[type="text"], .filtres select {
      padding: 0.65rem 1rem;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-family: inherit;
      font-size: 0.9rem;
      background-color: #f8fafc;
      color: var(--texte-principal);
      outline: none;
      transition: all 0.2s;
    }

    .filtres input[type="text"] {
      flex: 1;
      min-width: 200px;
    }

    .filtres input[type="text"]:focus, .filtres select:focus {
      border-color: var(--primaire);
      background-color: white;
      box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .btn-filtrer {
      background-color: #334155;
      color: white;
      border: none;
      padding: 0.65rem 1.25rem;
      border-radius: 8px;
      font-weight: 600;
      cursor: pointer;
      font-size: 0.9rem;
      transition: background-color 0.2s;
    }

    .btn-filtrer:hover {
      background-color: #1e293b;
    }

    .btn-reset {
      color: var(--texte-secondaire);
      text-decoration: none;
      font-size: 0.9rem;
      font-weight: 500;
      padding: 0.5rem 0.75rem;
      border-radius: 8px;
      transition: background-color 0.2s;
    }

    .btn-reset:hover {
      background-color: #f1f5f9;
      color: var(--texte-principal);
    }

    .compteur {
      margin-left: auto;
      font-size: 0.9rem;
      font-weight: 600;
      background-color: #e2e8f0;
      color: #334155;
      padding: 0.35rem 0.75rem;
      border-radius: 20px;
    }

    /* ============================================
       TABLEAU DESIGN MODERNE
       ============================================ */
    .conteneur-tableau {
      background: var(--bg-carte);
      border-radius: var(--radius);
      box-shadow: var(--shadow-md);
      border: 1px solid #e2e8f0;
      overflow: hidden;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      text-align: left;
      font-size: 0.95rem;
    }

    th {
      background-color: #f8fafc;
      color: var(--texte-secondaire);
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.75rem;
      letter-spacing: 0.05em;
      padding: 1rem 1.5rem;
      border-bottom: 1px solid #e2e8f0;
    }

    td {
      padding: 1rem 1.5rem;
      border-bottom: 1px solid #f1f5f9;
      color: #334155;
    }

    tr:last-child td {
      border-bottom: none;
    }

    tr:hover td {
      background-color: #f8fafc;
    }

    /* Badges de statut */
    .badge {
      display: inline-flex;
      align-items: center;
      padding: 0.25rem 0.65rem;
      border-radius: 6px;
      font-size: 0.8rem;
      font-weight: 600;
    }

    .badge-actif {
      background-color: var(--succes-bg);
      color: var(--succes-texte);
    }

    .badge-inactif {
      background-color: #f1f5f9;
      color: var(--texte-secondaire);
    }

    /* Boutons d'actions sur la ligne */
    .btn-ligne {
      text-decoration: none;
      font-size: 0.85rem;
      font-weight: 600;
      padding: 0.4rem 0.75rem;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
      transition: all 0.2s;
    }

    .btn-modifier-ligne {
      color: var(--primaire);
      background-color: #eeebff;
      margin-right: 0.5rem;
    }

    .btn-modifier-ligne:hover {
      background-color: var(--primaire);
      color: white;
    }

    .btn-supprimer-ligne {
      color: var(--danger);
      background-color: var(--danger-bg);
    }

    .btn-supprimer-ligne:hover {
      background-color: var(--danger);
      color: white;
    }

    /* Vue vide */
    .tableau-vide {
      padding: 4rem 2rem;
      text-align: center;
      color: var(--texte-secondaire);
    }

    .tableau-vide p {
      margin-bottom: 1.5rem;
      font-size: 1.1rem;
    }

    @media (max-width: 768px) {
      .page-entete { flex-direction: column; align-items: flex-start; gap: 1rem; }
      .filtres { flex-direction: column; align-items: stretch; }
      .compteur { margin-left: 0; text-align: center; }
      .conteneur-tableau { overflow-x: auto; }
    }
  </style>
</head>
<body>

  <nav>
    <a href="accueil.php" class="nav-logo">🎓 GestUniv</a>
    <div class="nav-liens">
      <a href="accueil.php" class="<?= ($page == 'accueil') ? 'active' : '' ?>">Accueil</a>
      <a href="inscription.php" class="<?= ($page == 'inscription') ? 'active' : '' ?>">Inscription</a>
      <a href="reinscription.php" class="<?= ($page == 'reinscription') ? 'active' : '' ?>">Réinscription</a>
      <a href="listing.php" class="<?= ($page == 'listing') ? 'active' : '' ?>">Étudiants</a>
      <a href="deconnexion.php" class="btn-deconnexion">Déconnexion</a>
    </div>
  </nav>

  <main>

    <div class="page-entete">
      <div>
        <h2>📋 Liste des étudiants</h2>
        <p>Tous les étudiants inscrits dans le système</p>
      </div>
      <a href="inscription.php" class="btn-inscrire">➕ Inscrire un étudiant</a>
    </div>

    <!-- Barre des filtres -->
    <form method="GET" action="listing.php">
      <div class="filtres">

        <input type="text" name="recherche"
               placeholder="🔍  Rechercher par nom, prénom ou matricule..."
               value="<?= htmlspecialchars($recherche) ?>" />

        <select name="filiere">
          <option value="">Toutes les filières</option>
          <?php foreach (['Informatique','Économie','Médecine','Droit'] as $f): ?>
            <option value="<?= $f ?>" <?= $filiere === $f ? 'selected' : '' ?>><?= $f ?></option>
          <?php endforeach; ?>
        </select>

        <select name="statut">
          <option value="">Tous les statuts</option>
          <option value="Actif"   <?= $statut === 'Actif'   ? 'selected' : '' ?>>Actif</option>
          <option value="Inactif" <?= $statut === 'Inactif' ? 'selected' : '' ?>>Inactif</option>
        </select>

        <button type="submit" class="btn-filtrer">Filtrer</button>
        <a href="listing.php" class="btn-reset">Réinitialiser</a>
        <span class="compteur"><?= count($etudiants) ?> étudiant(s)</span>
      </div>
    </form>

    <!-- Rendu du tableau -->
    <div class="conteneur-tableau">

      <?php if (empty($etudiants)): ?>

        <div class="tableau-vide">
          <p>Aucun dossier ne correspond à vos critères de recherche.</p>
          <a href="inscription.php" class="btn-inscrire">➕ Inscrire un nouvel étudiant</a>
        </div>

      <?php else: ?>

        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>Prénom & Nom</th>
              <th>Matricule</th>
              <th>Filière</th>
              <th>Niveau</th>
              <th>Email</th>
              <th>Statut</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($etudiants as $i => $e): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><strong><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom']) ?></strong></td>
              <td><code><?= htmlspecialchars($e['matricule']) ?></code></td>
              <td><?= htmlspecialchars($e['filiere'] ?: '—') ?></td>
              <td><?= htmlspecialchars($e['niveau']  ?: '—') ?></td>
              <td><?= htmlspecialchars($e['email']   ?: '—') ?></td>
              <td>
                <span class="badge <?= $e['statut'] === 'Actif' ? 'badge-actif' : 'badge-inactif' ?>">
                  <?= $e['statut'] ?>
                </span>
              </td>
              <td>
                <a href="inscription.php?charger=<?= $e['id'] ?>"
                   class="btn-ligne btn-modifier-ligne">✏️ Modifier</a>
                
                <a href="listing.php?supprimer=<?= $e['id'] ?>"
                   class="btn-ligne btn-supprimer-ligne"
                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer définitivement l\'étudiant <?= htmlspecialchars($e['prenom'].' '.$e['nom']) ?> ?')">
                  🗑️ Supprimer
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

      <?php endif; ?>

    </div>
  </main>

  <script src="listing.js"></script>

</body>
</html>