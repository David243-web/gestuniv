-- ============================================
-- edugest.sql
-- Configuration globale et création des tables
-- Coller dans phpMyAdmin > onglet SQL > Exécuter
-- ============================================

-- 1. Création de la base avec l'encodage moderne utf8mb4 (indispensable pour l'interface SaaS)
CREATE DATABASE IF NOT EXISTS edugest 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE edugest;

-- ============================================
-- 2. TABLE : UTILISATEURS (Gestion de l'accès)
-- ============================================
CREATE TABLE IF NOT EXISTS utilisateurs (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  identifiant     VARCHAR(50) NOT NULL UNIQUE, -- UNIQUE évite les doublons d'identifiants
  motdepasse      VARCHAR(255) NOT NULL,       -- Augmenté à 255 pour accueillir des mots de passe hachés sécurisés
  nom_utilisateur VARCHAR(100) NOT NULL        -- Ajouté pour correspondre à $_SESSION['utilisateur'] de login.php
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion du compte de démo mis à jour (Identifiant : Musanke | Mot de passe : 0000)
-- Note : En production, remplacez '0000' par un hash généré avec password_hash() en PHP
INSERT INTO utilisateurs (identifiant, motdepasse, nom_utilisateur) 
VALUES ('David', '0000', 'David')
ON DUPLICATE KEY UPDATE identifiant=identifiant;


-- ============================================
-- 3. TABLE : ÉTUDIANTS (Gestion des dossiers)
-- ============================================
CREATE TABLE IF NOT EXISTS etudiants (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  matricule VARCHAR(30) NOT NULL UNIQUE,       -- Un matricule doit obligatoirement être unique et renseigné
  prenom    VARCHAR(50) NOT NULL,
  nom       VARCHAR(50) NOT NULL,
  email     VARCHAR(100) DEFAULT NULL,
  telephone VARCHAR(20) DEFAULT NULL,
  naissance DATE DEFAULT NULL,
  genre     VARCHAR(10) DEFAULT NULL,
  filiere   VARCHAR(50) NOT NULL,              -- Requis pour éviter les filières vides dans les filtres de listing.php
  niveau    VARCHAR(20) DEFAULT NULL,
  annee     VARCHAR(20) DEFAULT NULL,
  statut    VARCHAR(15) DEFAULT 'Actif'        -- Augmenté légèrement la taille par sécurité
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- indexation optionnelle pour accélérer les recherches de l'API de recherche et du listing
ALTER TABLE etudiants ADD INDEX idx_recherche (prenom, nom, matricule);