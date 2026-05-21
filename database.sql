-- ============================================
-- DATA-HUB - Marketplace B2B d'IA
-- Base de données MySQL/MariaDB
-- ============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- Suppression des tables existantes
DROP TABLE IF EXISTS lignes_commande;
DROP TABLE IF EXISTS commandes;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS datasets;
DROP TABLE IF EXISTS utilisateurs;

-- ============================================
-- TABLE UTILISATEURS
-- ============================================
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('client', 'admin') NOT NULL DEFAULT 'client',
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    avatar VARCHAR(255) DEFAULT 'default-avatar.png',
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE DATASETS
-- ============================================
CREATE TABLE datasets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    prix DECIMAL(10, 2) NOT NULL,
    categorie VARCHAR(100) NOT NULL,
    fichier_csv VARCHAR(255) NOT NULL,
    image_thumbnail VARCHAR(255) NOT NULL,
    taille_mo DECIMAL(10, 2) NOT NULL,
    nb_lignes INT NOT NULL,
    vendeur_id INT NOT NULL,
    date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('actif', 'inactif', 'en_revision') NOT NULL DEFAULT 'actif',
    FOREIGN KEY (vendeur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE COMMANDES
-- ============================================
CREATE TABLE commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('en_attente', 'validée', 'livrée', 'annulée') NOT NULL DEFAULT 'en_attente',
    total_prix DECIMAL(10, 2) NOT NULL,
    adresse_facturation TEXT NOT NULL,
    INDEX idx_statut (statut),
    FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE LIGNES_COMMANDE
-- ============================================
CREATE TABLE lignes_commande (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    dataset_id INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    prix_unitaire DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (dataset_id) REFERENCES datasets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE TICKETS
-- ============================================
CREATE TABLE tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    type_service ENUM('nettoyage', 'annotation', 'enrichissement') NOT NULL,
    statut ENUM('ouvert', 'en_cours', 'résolu', 'fermé') NOT NULL DEFAULT 'ouvert',
    priorite ENUM('basse', 'normale', 'haute') NOT NULL DEFAULT 'normale',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_resolution DATETIME NULL,
    fichier_joint VARCHAR(255) NULL,
    INDEX idx_statut (statut),
    FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- DONNÉES DE TEST - UTILISATEURS
-- ============================================
-- 3 Admins (mot de passe: admin123)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, date_inscription, avatar) VALUES
('Dupont', 'Marie', 'admin1@datahub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2024-01-15 10:00:00', 'admin1-avatar.png'),
('Martin', 'Jean', 'admin2@datahub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2024-02-20 14:30:00', 'admin2-avatar.png'),
('Bernard', 'Sophie', 'admin3@datahub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2024-03-10 09:15:00', 'admin3-avatar.png');

-- 7 Clients (mot de passe: client123)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, date_inscription, avatar) VALUES
('Petit', 'Lucas', 'client1@datahub.com', '$2y$10$J5I/Yq5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q', 'client', '2024-04-05 11:20:00', 'client1-avatar.png'),
('Robert', 'Emma', 'client2@datahub.com', '$2y$10$J5I/Yq5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q', 'client', '2024-04-12 16:45:00', 'client2-avatar.png'),
('Richard', 'Thomas', 'client3@datahub.com', '$2y$10$J5I/Yq5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q', 'client', '2024-04-18 08:30:00', 'client3-avatar.png'),
('Durand', 'Léa', 'client4@datahub.com', '$2y$10$J5I/Yq5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q', 'client', '2024-04-25 13:10:00', 'client4-avatar.png'),
('Moreau', 'Hugo', 'client5@datahub.com', '$2y$10$J5I/Yq5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q', 'client', '2024-05-02 10:55:00', 'client5-avatar.png'),
('Simon', 'Chloé', 'client6@datahub.com', '$2y$10$J5I/Yq5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q', 'client', '2024-05-08 15:40:00', 'client6-avatar.png'),
('Michel', 'Antoine', 'client7@datahub.com', '$2y$10$J5I/Yq5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q5v/q', 'client', '2024-05-15 09:25:00', 'client7-avatar.png');

-- ============================================
-- DONNÉES DE TEST - DATASETS
-- ============================================
INSERT INTO datasets (titre, description, prix, categorie, fichier_csv, image_thumbnail, taille_mo, nb_lignes, vendeur_id, statut) VALUES
('Dataset Images Médicales - Cancer du Sein', '50 000 images mammographiques annotées pour la détection précoce du cancer du sein. Labels: bénin/malin. Format: DICOM converti en PNG.', 299.99, 'Médical', 'medical_breast_cancer.csv', 'medical_thumb1.png', 1250.50, 50000, 4, 'actif'),
('Dataset NLP - Sentiments Tweets Français', '200 000 tweets en français annotés pour l\'analyse de sentiments. Labels: positif/négatif/neutre. Idéal pour entraînement de modèles NLP.', 149.50, 'NLP', 'nlp_tweets_fr.csv', 'nlp_thumb1.png', 450.75, 200000, 5, 'actif'),
('Dataset Vision par Ordinateur - Détection Piétons', '75 000 images urbaines avec annotations bounding box pour la détection de piétons. Scènes: jour/nuit, météo variée.', 399.00, 'Vision', 'vision_pedestrians.csv', 'vision_thumb1.png', 2100.25, 75000, 6, 'actif'),
('Dataset Finance - Prédiction Actions', 'Historique de 10 ans des actions CAC40 avec indicateurs techniques. Données OHLC + volume + 50 indicateurs calculés.', 199.99, 'Finance', 'finance_cac40.csv', 'finance_thumb1.png', 890.30, 2500000, 7, 'actif'),
('Dataset Audio - Reconnaissance Vocale', '100 heures d\'enregistrements vocaux français avec transcriptions. Multi-locuteurs, bruit de fond varié.', 249.00, 'Audio', 'audio_speech_fr.csv', 'audio_thumb1.png', 3200.00, 360000, 8, 'actif'),
('Dataset E-commerce - Recommandation Produits', '5 millions d\'interactions utilisateur-produit avec ratings. Catégories: électronique, mode, maison. Idéal pour systèmes de recommandation.', 449.99, 'E-commerce', 'ecommerce_recommendations.csv', 'ecommerce_thumb1.png', 5600.80, 5000000, 9, 'actif'),
('Dataset Énergie - Prédiction Consommation', 'Données de consommation électrique de 1000 foyers sur 2 ans. Mesures horaires avec météo locale.', 179.50, 'Énergie', 'energy_consumption.csv', 'energy_thumb1.png', 670.45, 17520000, 10, 'actif'),
('Dataset Transport - Prédiction Trafic', 'Données de trafic routier de 50 villes avec capteurs IoT. Fréquence: 5 minutes. Variables: vitesse, densité, météo.', 229.00, 'Transport', 'transport_traffic.csv', 'transport_thumb1.png', 1450.60, 10512000, 4, 'actif'),
('Dataset Agriculture - Détection Maladies Plantes', '30 000 images de feuilles avec annotations: saine/malade. 5 types de maladies différentes. Culture: tomates, vigne.', 189.99, 'Agriculture', 'agriculture_plants.csv', 'agriculture_thumb1.png', 980.20, 30000, 5, 'actif'),
('Dataset Cybersecurity - Détection Intrusions', 'Logs réseau annotés: attaque/normal. 12 types d\'attaques. Format: NetFlow enrichi avec features comportementales.', 349.00, 'Cybersécurité', 'cyber_intrusions.csv', 'cyber_thumb1.png', 2800.90, 4500000, 6, 'actif');

-- ============================================
-- DONNÉES DE TEST - COMMANDES
-- ============================================
INSERT INTO commandes (client_id, date_commande, statut, total_prix, adresse_facturation) VALUES
(4, '2024-05-20 10:30:00', 'validée', 449.49, '15 Rue de la République, 75001 Paris, France'),
(5, '2024-05-19 14:15:00', 'livrée', 548.99, '42 Avenue des Champs-Élysées, 75008 Paris, France'),
(6, '2024-05-18 09:45:00', 'en_attente', 698.98, '8 Boulevard Haussmann, 75009 Paris, France'),
(7, '2024-05-17 16:20:00', 'livrée', 299.99, '23 Rue Saint-Honoré, 75001 Paris, France'),
(8, '2024-05-16 11:55:00', 'annulée', 179.50, '56 Rue de Rivoli, 75004 Paris, France');

-- ============================================
-- DONNÉES DE TEST - LIGNES_COMMANDE
-- ============================================
INSERT INTO lignes_commande (commande_id, dataset_id, quantite, prix_unitaire) VALUES
(1, 6, 1, 449.99),
(2, 1, 1, 299.99),
(2, 3, 1, 399.00),
(3, 2, 1, 149.50),
(3, 4, 1, 199.99),
(3, 10, 1, 349.49),
(4, 1, 1, 299.99),
(5, 7, 1, 179.50);

-- ============================================
-- DONNÉES DE TEST - TICKETS
-- ============================================
INSERT INTO tickets (client_id, titre, description, type_service, statut, priorite, date_creation, date_resolution, fichier_joint) VALUES
(4, 'Nettoyage dataset médical', 'Le dataset contient des valeurs manquantes et des doublons. Besoin de nettoyage complet avant utilisation.', 'nettoyage', 'en_cours', 'haute', '2024-05-18 10:00:00', NULL, 'medical_report.pdf'),
(5, 'Annotation images piétons', 'Nécessite une réannotation des bounding boxes sur 15% des images. Qualité actuelle insuffisante.', 'annotation', 'ouvert', 'normale', '2024-05-19 14:30:00', NULL, 'annotation_sample.zip'),
(6, 'Enrichissement dataset finance', 'Ajout de 20 nouveaux indicateurs techniques nécessaires pour notre modèle de prédiction.', 'enrichissement', 'résolu', 'basse', '2024-05-15 09:00:00', '2024-05-17 16:45:00', NULL),
(7, 'Nettoyage dataset NLP tweets', 'Suppression des bots et tweets spam. Filtrage par langue et qualité du contenu.', 'nettoyage', 'ouvert', 'haute', '2024-05-20 08:15:00', NULL, 'spam_analysis.xlsx');
