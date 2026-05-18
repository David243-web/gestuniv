<?php
// ============================================
// inscription.php (Logique Métier POO & Vue)
// ============================================

require_once 'connexion.php';

class EnrollmentManager {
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

    // Récupère les données d'un étudiant par son ID
    public function chargerEtudiant($id) {
        $id = (int)$id;
        $stmt = $this->db->prepare("SELECT * FROM etudiants WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Gère la création d'un étudiant
    public function enregistrer($donnees) {
        $prenom  = trim($donnees['prenom'] ?? '');
        $nom     = trim($donnees['nom'] ?? '');
        $email   = trim($donnees['email'] ?? '');
        $filiere = $donnees['filiere'] ?? '';

        if (empty($prenom) || empty($nom) || empty($email) || empty($filiere)) {
            $this->definirMessage('Remplissez les champs obligatoires : Prénom, Nom, Email, Filière.', 'erreur');
            return false;
        }

        $matricule = trim($donnees['matricule'] ?? '');
        $telephone = trim($donnees['telephone'] ?? '');
        $naissance = !empty($donnees['naissance']) ? $donnees['naissance'] : null;
        $genre     = $donnees['genre'] ?? '';
        $niveau    = $donnees['niveau'] ?? '';
        $annee     = trim($donnees['annee'] ?? '');
        $statut    = $donnees['statut'] ?? 'Actif';

        // Génération automatique du matricule si non fourni
        if (empty($matricule)) {
            $resultat = $this->db->query("SELECT COUNT(*) AS n FROM etudiants");
            $nb = $resultat->fetch_assoc()['n'] ?? 0;
            $matricule = 'ET-' . date('Y') . '-' . str_pad($nb + 1, 3, '0', STR_PAD_LEFT);
        }

        $stmt = $this->db->prepare(
            "INSERT INTO etudiants (matricule, prenom, nom, email, telephone, naissance, genre, filiere, niveau, annee, statut)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssssssss", $matricule, $prenom, $nom, $email, $telephone, $naissance, $genre, $filiere, $niveau, $annee, $statut);
        
        if ($stmt->execute()) {
            $this->definirMessage('🎉 Étudiant enregistré avec succès ! Matricule : ' . $matricule, 'succes');
            return true;
        }

        $this->definirMessage('Une erreur est survenue lors de l\'enregistrement.', 'erreur');
        return false;
    }

    // Gère la mise à jour d'un étudiant existant
    public function modifier($id, $donnees) {
        $id = (int)$id;
        if ($id === 0) {
            $this->definirMessage('Recherchez d\'abord un étudiant pour le modifier.', 'erreur');
            return false;
        }

        $prenom    = trim($donnees['prenom'] ?? '');
        $nom       = trim($donnees['nom'] ?? '');
        $email     = trim($donnees['email'] ?? '');
        $telephone = trim($donnees['telephone'] ?? '');
        $filiere   = $donnees['filiere'] ?? '';
        $niveau    = $donnees['niveau'] ?? '';
        $statut    = $donnees['statut'] ?? 'Actif';

        $stmt = $this->db->prepare(
            "UPDATE etudiants SET prenom=?, nom=?, email=?, telephone=?, filiere=?, niveau=?, statut=? WHERE id=?"
        );
        $stmt->bind_param("sssssssi", $prenom, $nom, $email, $telephone, $filiere, $niveau, $statut, $id);
        
        if ($stmt->execute()) {
            $this->definirMessage('✏️ Dossier étudiant mis à jour avec succès.', 'succes');
            return true;
        }
        return false;
    }

    // Gère la suppression d'un étudiant
    public function supprimer($id) {
        $id = (int)$id;
        if ($id === 0) {
            $this->definirMessage('Recherchez d\'abord un étudiant pour le supprimer.', 'erreur');
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM etudiants WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $this->definirMessage('🗑️ Étudiant supprimé du système avec succès.', 'succes');
            return true;
        }
        return false;
    }

    private function definirMessage($msg, $type) {
        $this->message = $msg;
        $this->type_msg = $type;
    }

    public function getMessage() { return $this->message; }
    public function getTypeMsg() { return $this->type_msg; }
}

// Initialisation de l'objet
$enrollment = new EnrollmentManager($conn);
$message = '';
$type_msg = '';
$etudiant = null;

// Chargement initial depuis une redirection GET
if (isset($_GET['charger'])) {
    $etudiant = $enrollment->chargerEtudiant($_GET['charger']);
}

// Traitement du formulaire POST (Boutons d'actions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'enregistrer') {
        $enrollment->enregistrer($_POST);
    } elseif ($action === 'modifier') {
        if ($enrollment->modifier($id, $_POST)) {
            $etudiant = $enrollment->chargerEtudiant($id); // Rechargement
        }
    } elseif ($action === 'supprimer') {
        $enrollment->supprimer($id);
    }

    $message = $enrollment->getMessage();
    $type_msg = $enrollment->getTypeMsg();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EduGest – Inscription</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  
  <style>
    /* ============================================
       VARIABLES & DESIGN SYSTEM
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
      --attention-bg: #fef9c3;
      --attention-texte: #a16207;

      --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
      --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
      --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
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
      max-width: 800px;
      margin: 2.5rem auto;
      padding: 0 1.5rem;
    }

    /* ============================================
       NAVBAR BARRE DE NAVIGATION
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
       EN-TÊTE ET ZONE DE RECHERCHE
       ============================================ */
    .titre-page {
      margin-bottom: 2rem;
    }

    .titre-page h2 {
      font-size: 1.75rem;
      font-weight: 700;
      letter-spacing: -0.02em;
    }

    .titre-page p {
      color: var(--texte-secondaire);
      font-size: 0.95rem;
    }

    .zone-recherche {
      background: var(--bg-carte);
      padding: 1.25rem;
      border-radius: var(--radius);
      box-shadow: var(--shadow-sm);
      border: 1px solid #e2e8f0;
      margin-bottom: 2rem;
      position: relative;
    }

    .zone-recherche label {
      display: block;
      font-size: 0.85rem;
      font-weight: 600;
      color: #334155;
      margin-bottom: 0.5rem;
    }

    .zone-recherche input[type="text"] {
      width: 100%;
      padding: 0.75rem 1rem;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-family: inherit;
      font-size: 0.95rem;
      background-color: #f8fafc;
      outline: none;
      transition: all 0.2s;
    }

    .zone-recherche input[type="text"]:focus {
      border-color: var(--primaire);
      background-color: white;
      box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .resultats-recherche {
      position: absolute;
      top: 102%;
      left: 1.25rem;
      right: 1.25rem;
      background: white;
      border-radius: 8px;
      box-shadow: var(--shadow-lg);
      border: 1px solid #e2e8f0;
      z-index: 10;
      max-height: 250px;
      overflow-y: auto;
    }

    /* ============================================
       FORMULAIRE ET BLOCS DE GRILLE
       ============================================ */
    .formulaire {
      background: var(--bg-carte);
      padding: 2.5rem;
      border-radius: var(--radius);
      box-shadow: var(--shadow-md);
      border: 1px solid #e2e8f0;
    }

    .deux-colonnes {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.25rem;
    }

    .champ {
      display: flex;
      flex-direction: column;
      gap: 0.4rem;
      margin-bottom: 1.25rem;
    }

    .champ label {
      font-size: 0.85rem;
      font-weight: 600;
      color: #334155;
    }

    .champ input, .champ select {
      padding: 0.75rem 1rem;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-family: inherit;
      font-size: 0.95rem;
      background-color: #ffffff;
      color: var(--texte-principal);
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s;
    }

    .champ input:focus, .champ select:focus {
      border-color: var(--primaire);
      box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .separateur {
      border: 0;
      border-top: 1px dashed #e2e8f0;
      margin: 1.5rem 0 2rem 0;
    }

    /* ============================================
       ALERTES ET NOTIFICATIONS
       ============================================ */
    .message {
      padding: 1rem;
      border-radius: 8px;
      font-size: 0.9rem;
      font-weight: 500;
      margin-bottom: 1.5rem;
    }

    .message.erreur {
      background-color: var(--danger-bg);
      color: var(--danger);
      border: 1px solid #fee2e2;
    }

    .message.succes {
      background-color: var(--succes-bg);
      color: var(--succes-texte);
      border: 1px solid #bbf7d0;
    }

    .indication {
      background-color: var(--attention-bg);
      color: var(--attention-texte);
      padding: 0.85rem 1rem;
      border-radius: 8px;
      font-size: 0.85rem;
      font-weight: 500;
      border: 1px solid #fef08a;
      margin-bottom: 1.5rem;
    }

    /* ============================================
       BOUTONS D'ACTION
       ============================================ */
    .boutons {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 0.75rem;
    }

    .boutons button, .boutons a {
      padding: 0.85rem;
      border: none;
      border-radius: 8px;
      font-family: inherit;
      font-size: 0.9rem;
      font-weight: 600;
      cursor: pointer;
      text-align: center;
      text-decoration: none;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      transition: all 0.2s;
    }

    .btn-enregistrer { background-color: var(--primaire); color: white; }
    .btn-enregistrer:hover { background-color: var(--primaire-hover); }

    .btn-modifier { background-color: #e0f2fe; color: #0369a1; }
    .btn-modifier:hover { background-color: #0369a1; color: white; }

    .btn-supprimer { background-color: var(--danger-bg); color: var(--danger); }
    .btn-supprimer:hover { background-color: var(--danger); color: white; }

    .btn-reinitialiser { background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1 !important; }
    .btn-reinitialiser:hover { background-color: #e2e8f0; }

    @media (max-width: 600px) {
      .deux-colonnes { grid-template-columns: 1fr; gap: 0; }
      .boutons { grid-template-columns: 1fr; }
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

    <div class="titre-page">
      <h2>📝 Inscription & Édition dossier</h2>
      <p>Remplissez les fiches d'admission ou recherchez un profil existant à corriger.</p>
    </div>

    <!-- Moteur de recherche prédictif -->
    <div class="zone-recherche">
      <label>🔍 Recherche instantanée (Modification ou Suppression)</label>
      <input
        type="text"
        id="champ-recherche"
        placeholder="Saisissez un nom, prénom ou n° matricule..."
        oninput="rechercherEtudiant()"
        autocomplete="off"
      />
      <div class="resultats-recherche" id="resultats"></div>
    </div>

    <!-- Formulaire principal -->
    <div class="formulaire">

      <?php if ($message): ?>
        <div class="message <?= $type_msg ?>"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <?php if ($etudiant): ?>
        <div class="indication">
          💡 <strong>Mode Édition activé :</strong> Les données de l'étudiant ont été importées. Effectuez vos corrections puis validez avec <strong>Modifier</strong> ou <strong>Supprimer</strong>.
        </div>
      <?php endif; ?>

      <form method="POST" action="inscription.php">

        <input type="hidden" name="id" id="id-etudiant" value="<?= $etudiant['id'] ?? '' ?>" />

        <div class="deux-colonnes">
          <div class="champ">
            <label>Numéro de Matricule</label>
            <input type="text" name="matricule" id="matricule"
                   value="<?= htmlspecialchars($etudiant['matricule'] ?? '') ?>"
                   placeholder="Laisser vide pour calcul automatique" />
          </div>
          <div class="champ">
            <label>Statut de scolarité</label>
            <select name="statut" id="statut">
              <option value="Actif"   <?= ($etudiant['statut'] ?? '') === 'Actif'   ? 'selected' : '' ?>>Actif</option>
              <option value="Inactif" <?= ($etudiant['statut'] ?? '') === 'Inactif' ? 'selected' : '' ?>>Inactif</option>
            </select>
          </div>
        </div>

        <div class="deux-colonnes">
          <div class="champ">
            <label>Prénom <span style="color:var(--danger)">*</span></label>
            <input type="text" name="prenom" id="prenom"
                   value="<?= htmlspecialchars($etudiant['prenom'] ?? '') ?>"
                   placeholder="Ex: Jean" required />
          </div>
          <div class="champ">
            <label>Nom <span style="color:var(--danger)">*</span></label>
            <input type="text" name="nom" id="nom"
                   value="<?= htmlspecialchars($etudiant['nom'] ?? '') ?>"
                   placeholder="Ex: Dupont" required />
          </div>
        </div>

        <div class="deux-colonnes">
          <div class="champ">
            <label>Date de naissance</label>
            <input type="date" name="naissance" id="naissance"
                   value="<?= htmlspecialchars($etudiant['naissance'] ?? '') ?>" />
          </div>
          <div class="champ">
            <label>Genre biologique</label>
            <select name="genre" id="genre">
              <option value="">Sélectionner</option>
              <option value="Masculin" <?= ($etudiant['genre'] ?? '') === 'Masculin' ? 'selected' : '' ?>>Masculin</option>
              <option value="Féminin"  <?= ($etudiant['genre'] ?? '') === 'Féminin'  ? 'selected' : '' ?>>Féminin</option>
            </select>
          </div>
        </div>

        <div class="champ">
          <label>Adresse Électronique (Email) <span style="color:var(--danger)">*</span></label>
          <input type="email" name="email" id="email"
                 value="<?= htmlspecialchars($etudiant['email'] ?? '') ?>"
                 placeholder="adresse@domaine.com" required />
        </div>

        <div class="champ">
          <label>Téléphone de contact</label>
          <input type="tel" name="telephone" id="telephone"
                 value="<?= htmlspecialchars($etudiant['telephone'] ?? '') ?>"
                 placeholder="Ex: +243 810 000 000" />
        </div>

        <div class="deux-colonnes">
          <div class="champ">
            <label>Filière d'étude <span style="color:var(--danger)">*</span></label>
            <select name="filiere" id="filiere" required>
              <option value="">Sélectionner</option>
              <?php foreach (['Informatique','Économie','Médecine','Droit'] as $f): ?>
                <option value="<?= $f ?>" <?= ($etudiant['filiere'] ?? '') === $f ? 'selected' : '' ?>><?= $f ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="champ">
            <label>Niveau universitaire</label>
            <select name="niveau" id="niveau">
              <option value="">Sélectionner</option>
              <?php foreach (['Licence 1','Licence 2','Licence 3','Master 1','Master 2','Doctorat'] as $n): ?>
                <option value="<?= $n ?>" <?= ($etudiant['niveau'] ?? '') === $n ? 'selected' : '' ?>><?= $n ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="champ">
          <label>Année académique</label>
          <input type="text" name="annee" id="annee"
                 value="<?= htmlspecialchars($etudiant['annee'] ?? '') ?>"
                 placeholder="Ex: 2025-2026" />
        </div>

        <hr class="separateur" />

        <div class="boutons">
          <button type="submit" name="action" value="enregistrer" class="btn-enregistrer">💾 Enregistrer</button>
          <button type="submit" name="action" value="modifier"    class="btn-modifier">✏️ Modifier</button>
          <button type="submit" name="action" value="supprimer"   class="btn-supprimer" onclick="return confirm('Voulez-vous vraiment écarter définitivement ce profil ?')">🗑️ Supprimer</button>
          <a href="inscription.php" class="btn-reinitialiser">↺ Vider</a>
        </div>

      </form>
    </div>
  </main>

  <script src="inscription.js"></script>
</body>
</html>