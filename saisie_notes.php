<?php
// ============================================================================
// saisie_notes.php (Gestion complète des notes par Faculté / Filière)
// Architecture unifiée en POO & Design UI SaaS
// ============================================================================

require_once 'connexion.php';

class GradesManager {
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

    // Récupère les données d'identité et d'orientation de l'étudiant
    public function chargerEtudiant($id) {
        $id = (int)$id;
        $stmt = $this->db->prepare("SELECT id, matricule, prenom, nom, filiere, niveau FROM etudiants WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Récupère uniquement les cours liés à la faculté/filière de l'étudiant
    public function recupererCoursParFiliere($filiere) {
        $stmt = $this->db->prepare("SELECT id, intitule FROM cours WHERE filiere = ? ORDER BY intitule ASC");
        $stmt->bind_param("s", $filiere);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Enregistre la note après validation stricte des plafonds de notation
    public function ajouterCote($id_etudiant, $donnees) {
        $id_etudiant = (int)$id_etudiant;
        $cours       = trim($donnees['cours'] ?? '');
        $semestre    = $donnees['semestre'] ?? '';
        $cote        = filter_var($donnees['cote'] ?? null, FILTER_VALIDATE_FLOAT);
        $cote_max    = filter_var($donnees['cote_max'] ?? null, FILTER_VALIDATE_INT);

        if (empty($cours) || empty($semestre) || $cote === false || $cote_max === false) {
            $this->definirMessage('Veuillez remplir tous les champs obligatoires. La note doit être numérique.', 'erreur');
            return false;
        }

        if ($cote < 0 || $cote > $cote_max) {
            $this->definirMessage("Erreur : La note obtenue ($cote) ne peut pas excéder la note maximale autorisée ($cote_max) ni être négative.", 'erreur');
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO notes (id_etudiant, cours, cote, cote_max, semestre) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("isdis", $id_etudiant, $cours, $cote, $cote_max, $semestre);

        if ($stmt->execute()) {
            $this->definirMessage("🎯 Note de $cote/$cote_max validée avec succès pour le cours de \"$cours\" !", 'succes');
            return true;
        }

        $this->definirMessage('Une défaillance technique est survenue lors de la sauvegarde.', 'erreur');
        return false;
    }

    private function definirMessage($msg, $type) {
        $this->message = $msg;
        $this->type_msg = $type;
    }

    public function getMessage() { return $this->message; }
    public function getTypeMsg() { return $this->type_msg; }
}

// Initialisation du gestionnaire de notes
$gradesManager = new GradesManager($conn);
$message = '';
$type_msg = '';
$etudiant = null;
$liste_cours = [];

// Interception du rechargement JS suite à la sélection d'un étudiant
if (isset($_GET['charger'])) {
    $etudiant = $gradesManager->chargerEtudiant($_GET['charger']);
    if ($etudiant) {
        // Filtrage automatique des cours selon la faculté de l'étudiant chargé
        $liste_cours = $gradesManager->recupererCoursParFiliere($etudiant['filiere']);
    }
}

// Traitement du formulaire d'envoi des notes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'noter') {
    $id_etudiant = (int)($_POST['id_etudiant'] ?? 0);
    if ($gradesManager->ajouterCote($id_etudiant, $_POST)) {
        // Maintien du profil étudiant actif à l'écran pour des encadrements successifs
        $etudiant = $gradesManager->chargerEtudiant($id_etudiant);
        if ($etudiant) {
            $liste_cours = $gradesManager->recupererCoursParFiliere($etudiant['filiere']);
        }
    }
    $message = $gradesManager->getMessage();
    $type_msg = $gradesManager->getTypeMsg();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EduGest – Saisie des Côtes</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  
  <style>
    /* ============================================
       VARIABLES & DESIGN SYSTEM STANDARD UNIFIÉ
       ============================================ */
    :root {
      --bg-principal: #f8fafc;
      --bg-carte: #ffffff;
      --texte-principal: #0f172a;
      --texte-secondaire: #64748b;
      --primaire: #10b981; /* Vert émeraude pour l'évaluation et les notes */
      --primaire-hover: #059669;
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

    /* MENU DE NAVIGATION FLEXBOX SÉCURISÉ */
    nav { background-color: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 100; display: flex !important; flex-direction: row !important; justify-content: space-between !important; align-items: center !important; padding: 1.25rem 2rem !important; }
    .nav-logo { font-size: 1.25rem; font-weight: 700; color: var(--texte-principal); text-decoration: none; }
    .nav-liens { display: flex !important; flex-direction: row !important; align-items: center !important; gap: 1.5rem !important; margin: 0 !important; padding: 0 !important; }
    .nav-liens a { text-decoration: none !important; color: var(--texte-secondaire) !important; font-weight: 500 !important; font-size: 0.95rem !important; padding: 0.5rem 0.75rem !important; border-radius: 8px; transition: all 0.2s; display: inline-flex !important; }
    .nav-liens a:hover, .nav-liens a.active { color: var(--primaire) !important; background-color: #f1f5f9 !important; }
    .btn-deconnexion { color: var(--danger) !important; background-color: var(--danger-bg) !important; font-weight: 600 !important; }
    .btn-deconnexion:hover { background-color: var(--danger) !important; color: white !important; }

    /* CONTENUS & EN-TÊTE */
    .titre-page { margin-bottom: 2rem; }
    .titre-page h2 { font-size: 1.75rem; font-weight: 700; }
    .titre-page p { color: var(--texte-secondaire); font-size: 0.95rem; }

    /* BOÎTE DE RECHERCHE AJAX */
    .zone-recherche { background: var(--bg-carte); padding: 1.25rem; border-radius: var(--radius); box-shadow: var(--shadow-sm); border: 1px solid #e2e8f0; margin-bottom: 2rem; position: relative; }
    .zone-recherche label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem; }
    .zone-recherche input { width: 100%; padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; outline: none; background-color: #f8fafc; font-size: 0.95rem; transition: all 0.2s; }
    .zone-recherche input:focus { border-color: var(--primaire); background-color: white; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15); }
    .resultats-recherche { position: absolute; top: 102%; left: 1.25rem; right: 1.25rem; background: white; border-radius: 8px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; z-index: 10; max-height: 200px; overflow-y: auto; }

    /* FORMULAIRE DESIGN SAAS */
    .formulaire { background: var(--bg-carte); padding: 2.5rem; border-radius: var(--radius); box-shadow: var(--shadow-md); border: 1px solid #e2e8f0; }
    .deux-colonnes { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; }
    .champ { display: flex; flex-direction: column; gap: 0.4rem; margin-bottom: 1.25rem; }
    .champ label { font-size: 0.85rem; font-weight: 600; color: #334155; }
    .champ input, .champ select { padding: 0.75rem 1rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.95rem; outline: none; background-color: white; color: var(--texte-principal); transition: all 0.2s; }
    .champ input:disabled, .champ select:disabled { background-color: #f1f5f9; color: var(--texte-secondaire); cursor: not-allowed; }
    .champ input:focus, .champ select:focus { border-color: var(--primaire); box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15); }

    /* MESSAGES ET COMPOSANTS D'ALERTE */
    .message { padding: 1rem; border-radius: 8px; font-size: 0.9rem; font-weight: 500; margin-bottom: 1.5rem; }
    .message.erreur { background-color: var(--danger-bg); color: var(--danger); border: 1px solid #fee2e2; }
    .message.succes { background-color: var(--succes-bg); color: var(--succes-texte); border: 1px solid #bbf7d0; }
    .bloc-info { background-color: var(--info-bg); color: var(--info-texte); border: 1px solid #ccfbf1; padding: 1rem; border-radius: 8px; font-size: 0.9rem; margin-bottom: 1.5rem; }

    /* ACTION PRINCIPALE */
    .btn-valider { width: 100%; padding: 0.9rem; border: none; background-color: var(--primaire); color: white; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: background 0.2s; display: flex; align-items: center; justify-content: center; gap: 0.5rem; }
    .btn-valider:hover { background-color: var(--primaire-hover); }
    .btn-valider:disabled { background-color: #cbd5e1; cursor: not-allowed; }

    @media (max-width: 600px) { .deux-colonnes { grid-template-columns: 1fr; gap: 0; } }
  </style>
</head>
<body>

  <nav>
    <a href="accueil.php" class="nav-logo">🎓 EduGest</a>
    <div class="nav-liens">
      <a href="accueil.php">Accueil</a>
      <a href="inscription.php">Inscription</a>
      <a href="reinscription.php">Réinscription</a>
      <a href="saisie_notes.php" class="active">Côtes</a>
      <a href="listing.php">Étudiants</a>
      <a href="deconnexion.php" class="btn-deconnexion">Déconnexion</a>
    </div>
  </nav>

  <main>
    <div class="titre-page">
      <h2>📊 Enregistrement des Côtes par Faculté</h2>
      <p>Sélectionnez un étudiant. Le système filtrera automatiquement les matières de sa faculté.</p>
    </div>

    <!-- Moteur de recherche prédictif lié à inscription.js -->
    <div class="zone-recherche">
      <label>🔍 Rechercher l'étudiant à évaluer</label>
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
          🎯 <strong>Étudiant chargé :</strong> <?= htmlspecialchars($etudiant['prenom'] . ' ' . $etudiant['nom']) ?> (<?= htmlspecialchars($etudiant['matricule']) ?>)<br>
          Orientation active : Faculté d'<strong><?= htmlspecialchars($etudiant['filiere']) ?></strong> — Niveau : <strong><?= htmlspecialchars($etudiant['niveau']) ?></strong>
        </div>
      <?php else: ?>
        <div class="message" style="background-color: #f1f5f9; color: #475569; text-align: center;">
          Veuillez effectuer une recherche ci-dessus pour ouvrir une session de notation.
        </div>
      <?php endif; ?>

      <form method="POST" action="saisie_notes.php">
        <input type="hidden" name="id_etudiant" value="<?= $etudiant['id'] ?? '' ?>" />

        <!-- Liste déroulante des matières (Filtrée dynamiquement par Faculté en PHP) -->
        <div class="champ">
          <label>Matière / Cours de la Faculté <span style="color:var(--danger)">*</span></label>
          <select name="cours" <?= !$etudiant ? 'disabled' : '' ?> required>
            <?php if (!$etudiant): ?>
              <option value="">En attente de la sélection d'un étudiant...</option>
            <?php elseif (empty($liste_cours)): ?>
              <option value="">⚠️ Aucun cours enregistré pour la filière <?= htmlspecialchars($etudiant['filiere']) ?></option>
            <?php else: ?>
              <option value="">-- Choisir la matière --</option>
              <?php foreach ($liste_cours as $c): ?>
                <option value="<?= htmlspecialchars($c['intitule']) ?>"><?= htmlspecialchars($c['intitule']) ?></option>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>

        <div class="deux-colonnes">
          <div class="champ">
            <label>Période d'évaluation <span style="color:var(--danger)">*</span></label>
            <select name="semestre" <?= !$etudiant ? 'disabled' : '' ?> required>
              <option value="">Sélectionner</option>
              <option value="Semestre 1">Semestre 1</option>
              <option value="Semestre 2">Semestre 2</option>
              <option value="Session Annuelle">Session Annuelle</option>
            </select>
          </div>

          <div class="deux-colonnes" style="gap: 0.75rem;">
            <div class="champ">
              <label>Côte obtenue <span style="color:var(--danger)">*</span></label>
              <input 
                type="number" 
                step="0.1" 
                name="cote" 
                placeholder="Ex: 15.5" 
                min="0" 
                <?= !$etudiant ? 'disabled' : '' ?> 
                required 
              />
            </div>
            <div class="champ">
              <label>Plafond (Max) <span style="color:var(--danger)">*</span></label>
              <input 
                type="number" 
                name="cote_max" 
                value="20" 
                placeholder="20" 
                min="1" 
                <?= !$etudiant ? 'disabled' : '' ?> 
                required 
              />
            </div>
          </div>
        </div>

        <button type="submit" name="action" value="noter" class="btn-valider" <?= !$etudiant ? 'disabled' : '' ?>>
          💾 Enregistrer la Note sur le Bulletin
        </button>
      </form>
    </div>
  </main>

  <script src="inscription.js"></script>
</body>
</html>