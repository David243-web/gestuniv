<?php
// ============================================
// reinscription.php (Réinscription des étudiants)
// Logique Métier POO & Vue intégrée
// ============================================

require_once 'connexion.php';

class ReenrollmentManager {
    private $db;
    private $message = '';
    private $type_msg = '';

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

    // Charge un étudiant actif pour sa réinscription
    public function chargerAncienEtudiant($id) {
        $id = (int)$id;
        $stmt = $this->db->prepare("SELECT id, matricule, prenom, nom, filiere, niveau, annee FROM etudiants WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Valide la réinscription en mettant à jour le niveau, l'année et en basculant le statut à 'Actif'
    public function réinscrire($id, $donnees) {
        $id = (int)$id;
        $nouveauNiveau = $donnees['niveau'] ?? '';
        $nouvelleAnnee  = trim($donnees['annee'] ?? '');

        if (empty($nouveauNiveau) || empty($nouvelleAnnee)) {
            $this->definirMessage('Veuillez sélectionner le nouveau niveau et la nouvelle année académique.', 'erreur');
            return false;
        }

        // Mise à jour du dossier de l'étudiant pour sa nouvelle année
        $stmt = $this->db->prepare(
            "UPDATE etudiants 
             SET niveau = ?, annee = ?, statut = 'Actif' 
             WHERE id = ?"
        );
        $stmt->bind_param("ssi", $nouveauNiveau, $nouvelleAnnee, $id);

        if ($stmt->execute()) {
            $this->definirMessage('🔄 Réinscription validée avec succès pour la nouvelle année !', 'succes');
            return true;
        }

        $this->definirMessage('Erreur lors de la réinscription technique.', 'erreur');
        return false;
    }

    private function definirMessage($msg, $type) {
        $this->message = $msg;
        $this->type_msg = $type;
    }

    public function getMessage() { return $this->message; }
    public function getTypeMsg() { return $this->type_msg; }
}

// Initialisation
$reenrollManager = new ReenrollmentManager($conn);
$message = '';
$type_msg = '';
$etudiant = null;

// Si on clique sur un étudiant depuis les résultats de recherche (via URL ?charger=ID)
if (isset($_GET['charger'])) {
    $etudiant = $reenrollManager->chargerAncienEtudiant($_GET['charger']);
}

// Traitement de la réinscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reinscrire') {
    $id = (int)($_POST['id'] ?? 0);
    if ($reenrollManager->réinscrire($id, $_POST)) {
        // Optionnel : on peut vider l'étudiant pour nettoyer le formulaire après succès
        $etudiant = null; 
    }
    $message = $reenrollManager->getMessage();
    $type_msg = $reenrollManager->getTypeMsg();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EduGest – Réinscription</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  
  <style>
    :root {
      --bg-principal: #f8fafc;
      --bg-carte: #ffffff;
      --texte-principal: #0f172a;
      --texte-secondaire: #64748b;
      --primaire: #0ea5e9; /* Teinte Cyan/Bleu moderne pour différencier de l'inscription */
      --primaire-hover: #0284c7;
      --danger: #ef4444;
      --danger-bg: #fef2f2;
      --succes-bg: #dcfce7;
      --succes-texte: #15803d;
      --info-bg: #f0fdfa;
      --info-texte: #0f766e;
      --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
      --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
      --radius: 12px;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-principal); color: var(--texte-principal); }
    main { max-width: 750px; margin: 2.5rem auto; padding: 0 1.5rem; }

    /* BARRE DE NAVIGATION */
    nav { background-color: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 100; display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 2rem; }
    .nav-logo { font-size: 1.25rem; font-weight: 700; color: var(--texte-principal); text-decoration: none; }
    .nav-liens { display: flex; align-items: center; gap: 1.5rem; }
    .nav-liens a { text-decoration: none; color: var(--texte-secondaire); font-weight: 500; font-size: 0.95rem; padding: 0.5rem 0.75rem; border-radius: 8px; transition: all 0.2s; }
    .nav-liens a:hover, .nav-liens a.active { color: var(--primaire); background-color: #f1f5f9; }
    .btn-deconnexion { color: var(--danger) !important; background-color: var(--danger-bg) !important; font-weight: 600 !important; }

    /* DESIGN DU FORMULAIRE */
    .titre-page { margin-bottom: 2rem; }
    .titre-page h2 { font-size: 1.75rem; font-weight: 700; }
    .titre-page p { color: var(--texte-secondaire); font-size: 0.95rem; }

    .zone-recherche { background: var(--bg-carte); padding: 1.25rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border: 1px solid #e2e8f0; margin-bottom: 2rem; position: relative; }
    .zone-recherche label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem; }
    .zone-recherche input { width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; outline: none; background-color: #f8fafc; font-size: 0.95rem; transition: all 0.2s; }
    .zone-recherche input:focus { border-color: var(--primaire); background-color: white; box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15); }
    .resultats-recherche { position: absolute; top: 102%; left: 1.25rem; right: 1.25rem; background: white; border-radius: 8px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; z-index: 10; max-height: 200px; overflow-y: auto; }

    .formulaire { background: var(--bg-carte); padding: 2.5rem; border-radius: var(--radius); box-shadow: var(--shadow-md); border: 1px solid #e2e8f0; }
    .deux-colonnes { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
    .champ { display: flex; flex-direction: column; gap: 0.4rem; margin-bottom: 1.25rem; }
    .champ label { font-size: 0.85rem; font-weight: 600; color: #334155; }
    .champ input, .champ select { padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; }
    .champ input:disabled { background-color: #f1f5f9; color: var(--texte-secondaire); cursor: not-allowed; }
    
    .champ select:focus { border-color: var(--primaire); box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15); }

    /* NOTIFICATIONS */
    .message { padding: 1rem; border-radius: 8px; font-size: 0.9rem; font-weight: 500; margin-bottom: 1.5rem; }
    .message.erreur { background-color: var(--danger-bg); color: var(--danger); border: 1px solid #fee2e2; }
    .message.succes { background-color: var(--succes-bg); color: var(--succes-texte); border: 1px solid #bbf7d0; }
    .bloc-info { background-color: var(--info-bg); color: var(--info-texte); border: 1px solid #ccfbf1; padding: 1rem; border-radius: 8px; font-size: 0.9rem; margin-bottom: 1.5rem; }

    /* BOUTON */
    .btn-valider { width: 100%; padding: 0.9rem; border: none; background-color: var(--primaire); color: white; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: background 0.2s; display: flex; align-items: center; justify-content: center; gap: 0.5rem; }
    .btn-valider:hover { background-color: var(--primaire-hover); }
    .btn-valider:disabled { background-color: #cbd5e1; cursor: not-allowed; }

    @media (max-width: 600px) { .deux-colonnes { grid-template-columns: 1fr; } }
  </style>
</head>
<body>

  <nav>
    <a href="accueil.php" class="nav-logo">🎓 GestUniv</a>
    <div class="nav-liens">
      <a href="accueil.php">Accueil</a>
      <a href="inscription.php">Inscription</a>
      <a href="reinscription.php" class="active">Réinscription</a>
      <a href="listing.php">Étudiants</a>
      <a href="deconnexion.php" class="btn-deconnexion">Déconnexion</a>
    </div>
  </nav>

  <main>
    <div class="titre-page">
      <h2>🔄 Réinscription Annuelle</h2>
      <p>Recherchez un ancien étudiant pour renouveler son parcours académique.</p>
    </div>

    <!-- Moteur de recherche lié à inscription.js -->
    <div class="zone-recherche">
      <label>🔍 Trouver l'étudiant à réinscrire</label>
      <input
        type="text"
        id="champ-recherche"
        placeholder="Tapez le matricule, le nom ou le prénom..."
        oninput="rechercherEtudiant()"
        autocomplete="off"
      />
      <div class="resultats-recherche" id="resultats"></div>
    </div>

    <div class="formulaire">
      <?php if ($message): ?>
        <div class="message <?= $type_msg ?>"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <?php if ($etudiant): ?>
        <div class="bloc-info">
          🎯 <strong>Étudiant sélectionné :</strong> <?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?> (Matricule : <?= htmlspecialchars($etudiant['matricule']) ?>) — Filière actuelle : <strong><?= htmlspecialchars($etudiant['filiere']) ?></strong>.
        </div>
      <?php else: ?>
        <div class="message" style="background-color: #f1f5f9; color: #475569; text-align: center;">
          Veuillez rechercher et sélectionner un étudiant ci-dessus pour ouvrir son dossier de réinscription.
        </div>
      <?php endif; ?>

      <form method="POST" action="reinscription.php">
        <!-- ID caché envoyé pour la modification -->
        <input type="hidden" name="id" value="<?= $etudiant['id'] ?? '' ?>" />

        <div class="deux-colonnes">
          <div class="champ">
            <label>Prénom & Nom</label>
            <input type="text" disabled value="<?= $etudiant ? htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) : '' ?>" placeholder="En attente..." />
          </div>
          <div class="champ">
            <label>Filière d'affectation</label>
            <input type="text" disabled value="<?= $etudiant ? htmlspecialchars($etudiant['filiere']) : '' ?>" placeholder="En attente..." />
          </div>
        </div>

        <div class="deux-colonnes">
          <div class="champ">
            <label>Nouveau Niveau Universitaire <span style="color:var(--danger)">*</span></label>
            <select name="niveau" id="niveau" <?= !$etudiant ? 'disabled' : '' ?> required>
              <option value="">Sélectionner le niveau</option>
              <?php 
              $niveaux = ['Licence 1','Licence 2','Licence 3','Master 1','Master 2','Doctorat'];
              foreach ($niveaux as $n): 
              ?>
                <option value="<?= $n ?>" <?= ($etudiant['niveau'] ?? '') === $n ? 'selected' : '' ?>><?= $n ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          
          <div class="champ">
            <label>Nouvelle Année Académique <span style="color:var(--danger)">*</span></label>
            <input 
              type="text" 
              name="annee" 
              placeholder="Ex: 2026-2027" 
              value="<?= $etudiant ? '2026-2027' : '' ?>" 
              <?= !$etudiant ? 'disabled' : '' ?> 
              required 
            />
          </div>
        </div>

        <button type="submit" name="action" value="reinscrire" class="btn-valider" <?= !$etudiant ? 'disabled' : '' ?>>
          🔄 Valider la réinscription
        </button>
      </form>
    </div>
  </main>

  <script src="inscription.js"></script>
</body>
</html>