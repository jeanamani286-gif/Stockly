-- STOCKLY : structure et données de démonstration
-- Installation sur une base neuve uniquement.
-- Ne pas réimporter sur une base déjà utilisée.

CREATE DATABASE stockly
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE stockly;

-- Table : utilisateurs
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    prenoms VARCHAR(100) NOT NULL,
    identifiant VARCHAR(30) UNIQUE NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('vendeur','responsable','admin') NOT NULL,
    actif BOOLEAN DEFAULT TRUE
);

-- Table : categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) UNIQUE NOT NULL
);

-- Table : fournisseurs
CREATE TABLE fournisseurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150)
);

-- Table : produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT NOT NULL,
    nom VARCHAR(120) NOT NULL,
    actif BOOLEAN DEFAULT TRUE,
    FOREIGN KEY(categorie_id) REFERENCES categories(id)
);

-- Table : variantes
CREATE TABLE variantes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produit_id INT NOT NULL,
    reference VARCHAR(50) UNIQUE NOT NULL,
    libelle VARCHAR(100) NOT NULL,
    prix_achat DECIMAL(10,2) CHECK(prix_achat>=0),
    prix_vente DECIMAL(10,2) CHECK(prix_vente>=0),
    stock INT NOT NULL CHECK(stock>=0),
    seuil_min INT DEFAULT 5,
    seuil_max INT DEFAULT 80,
    FOREIGN KEY(produit_id) REFERENCES produits(id)
);

-- Table : ventes
CREATE TABLE ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    date_vente DATETIME DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(12,2) NOT NULL,
    FOREIGN KEY(utilisateur_id) REFERENCES utilisateurs(id),
    INDEX(date_vente)
);

-- Table : lignes_vente
CREATE TABLE lignes_vente (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vente_id INT NOT NULL,
    variante_id INT NOT NULL,
    quantite INT CHECK(quantite>0),
    prix DECIMAL(10,2),
    cout DECIMAL(10,2),
    taxe DECIMAL(5,2) DEFAULT 20,
    FOREIGN KEY(vente_id) REFERENCES ventes(id),
    FOREIGN KEY(variante_id) REFERENCES variantes(id)
);

-- Table : paiements
CREATE TABLE paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vente_id INT NOT NULL,
    mode ENUM('carte','especes') NOT NULL,
    montant DECIMAL(12,2),
    FOREIGN KEY(vente_id) REFERENCES ventes(id)
);

-- Table : mouvements
CREATE TABLE mouvements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    variante_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    quantite INT NOT NULL,
    motif VARCHAR(150),
    date_mouvement DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(variante_id) REFERENCES variantes(id),
    FOREIGN KEY(utilisateur_id) REFERENCES utilisateurs(id)
);

-- Table : commandes
CREATE TABLE commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fournisseur_id INT NOT NULL,
    statut ENUM('commandee','partielle','recue','annulee') DEFAULT 'commandee',
    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(fournisseur_id) REFERENCES fournisseurs(id)
);

-- Table : lignes_commande
CREATE TABLE lignes_commande (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    variante_id INT NOT NULL,
    quantite INT NOT NULL CHECK(quantite>0),
    recue INT DEFAULT 0,
    CHECK(recue>=0 AND recue<=quantite),
    FOREIGN KEY(commande_id) REFERENCES commandes(id),
    FOREIGN KEY(variante_id) REFERENCES variantes(id)
);

-- Table : journal
CREATE TABLE journal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NULL,
    evenement VARCHAR(255),
    date_evenement DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Données fictives : insertion dans une transaction
START TRANSACTION;


-- Données : utilisateurs
INSERT INTO utilisateurs (id, nom, prenoms, identifiant, mot_de_passe, role, actif)
VALUES (1, 'Kone', 'Mohamed', 'KM0001', '$2y$12$n5ngEExjw6zA/BcLhoUiqOmN2A70Vlp6ZenzYy3LJx5w/Bgj9YOg6', 'responsable', 1);
INSERT INTO utilisateurs (id, nom, prenoms, identifiant, mot_de_passe, role, actif)
VALUES (2, 'Franco', 'Daniel', 'FD0002', '$2y$12$n5ngEExjw6zA/BcLhoUiqOmN2A70Vlp6ZenzYy3LJx5w/Bgj9YOg6', 'vendeur', 1);
INSERT INTO utilisateurs (id, nom, prenoms, identifiant, mot_de_passe, role, actif)
VALUES (3, 'Laurent', 'Camille', 'LC0003', '$2y$12$n5ngEExjw6zA/BcLhoUiqOmN2A70Vlp6ZenzYy3LJx5w/Bgj9YOg6', 'vendeur', 1);
INSERT INTO utilisateurs (id, nom, prenoms, identifiant, mot_de_passe, role, actif)
VALUES (4, 'Bernard', 'Lucas', 'BL0004', '$2y$12$n5ngEExjw6zA/BcLhoUiqOmN2A70Vlp6ZenzYy3LJx5w/Bgj9YOg6', 'vendeur', 1);
INSERT INTO utilisateurs (id, nom, prenoms, identifiant, mot_de_passe, role, actif)
VALUES (5, 'Moreau', 'Thomas', 'ML0005', '$2y$12$n5ngEExjw6zA/BcLhoUiqOmN2A70Vlp6ZenzYy3LJx5w/Bgj9YOg6', 'vendeur', 1);
INSERT INTO utilisateurs (id, nom, prenoms, identifiant, mot_de_passe, role, actif)
VALUES (6, 'Administration', 'Stockly', 'ADM0000', '$2y$12$nGIPryINbyOeZw5ZlqgJleZYfZGMGJ1h6j32bOYY5H1vjaSmoIBea', 'admin', 1);

-- Données : categories
INSERT INTO categories (id, nom)
VALUES (1, 'Informatique');
INSERT INTO categories (id, nom)
VALUES (2, 'Maison');
INSERT INTO categories (id, nom)
VALUES (3, 'Papeterie');
INSERT INTO categories (id, nom)
VALUES (4, 'Accessoires');

-- Données : fournisseurs
INSERT INTO fournisseurs (id, nom, email)
VALUES (1, 'Tech Distribution', 'contact1@example.test');
INSERT INTO fournisseurs (id, nom, email)
VALUES (2, 'Maison Pro', 'contact2@example.test');
INSERT INTO fournisseurs (id, nom, email)
VALUES (3, 'Bureau Plus', 'contact3@example.test');

-- Données : produits
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (1, 1, 'Souris sans fil', 1);

-- Données : variantes
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (1, 1, 'REF-001', 'Standard', 12, 25, 32, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (2, 1, 'Clavier USB', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (2, 2, 'REF-002', 'Standard', 15, 35, 3, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (3, 1, 'Casque audio', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (3, 3, 'REF-003', 'Standard', 22, 49, 18, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (4, 1, 'Chargeur USB', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (4, 4, 'REF-004', 'Standard', 8, 19, 0, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (5, 2, 'Lampe LED', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (5, 5, 'REF-005', 'Standard', 14, 29, 25, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (6, 2, 'Gourde inox', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (6, 6, 'REF-006', 'Standard', 7, 18, 95, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (7, 2, 'Tasse', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (7, 7, 'REF-007', 'Standard', 3, 9, 40, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (8, 3, 'Carnet A5', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (8, 8, 'REF-008', 'Standard', 2, 6, 55, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (9, 3, 'Stylo gel', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (9, 9, 'REF-009', 'Standard', 1, 3, 110, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (10, 4, 'Sac ordinateur', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (10, 10, 'REF-010', 'Standard', 18, 39, 12, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (11, 4, 'Cable USB-C', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (11, 11, 'REF-011', 'Standard', 3, 10, 4, 5, 80);
INSERT INTO produits (id, categorie_id, nom, actif)
VALUES (12, 4, 'Support telephone', 1);
INSERT INTO variantes (id, produit_id, reference, libelle, prix_achat, prix_vente, stock, seuil_min, seuil_max)
VALUES (12, 12, 'REF-012', 'Standard', 5, 15, 22, 5, 80);

-- Données : mouvements
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 1, 79, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 1, 61, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 1, 75, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 1, 55, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 1, 95, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 1, 137, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 1, 112, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 1, 127, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 1, 166, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 1, 53, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 1, 77, 'Stock initial', '2026-09-01 08:00:00');
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 1, 86, 'Stock initial', '2026-09-01 08:00:00');

-- Vente de démonstration n° 1
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (1, 2, '2026-09-24 09:00:00', 96);

-- Données : paiements
INSERT INTO paiements (vente_id, mode, montant)
VALUES (1, 'carte', 96);

-- Données : lignes_vente
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (1, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 1', '2026-09-24 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (1, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -3, 'Vente 1', '2026-09-24 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (1, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -1, 'Vente 1', '2026-09-24 09:00:00');

-- Vente de démonstration n° 2
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (2, 2, '2026-09-30 04:00:00', 35);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (2, 'carte', 35);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (2, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -1, 'Vente 2', '2026-09-30 04:00:00');

-- Vente de démonstration n° 3
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (3, 3, '2026-10-11 10:00:00', 43);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (3, 'especes', 43);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (3, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -1, 'Vente 3', '2026-10-11 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (3, 9, 2, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 3, -2, 'Vente 3', '2026-10-11 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (3, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -3, 'Vente 3', '2026-10-11 10:00:00');

-- Vente de démonstration n° 4
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (4, 5, '2026-12-14 08:00:00', 127);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (4, 'carte', 127);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (4, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 5, -1, 'Vente 4', '2026-12-14 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (4, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -2, 'Vente 4', '2026-12-14 08:00:00');

-- Vente de démonstration n° 5
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (5, 2, '2026-12-03 04:00:00', 75);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (5, 'especes', 75);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (5, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 2, -2, 'Vente 5', '2026-12-03 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (5, 10, 1, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 2, -1, 'Vente 5', '2026-12-03 04:00:00');

-- Vente de démonstration n° 6
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (6, 5, '2026-10-07 09:00:00', 6);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (6, 'especes', 6);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (6, 9, 2, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 5, -2, 'Vente 6', '2026-10-07 09:00:00');

-- Vente de démonstration n° 7
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (7, 2, '2026-10-02 07:00:00', 10);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (7, 'especes', 10);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (7, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -1, 'Vente 7', '2026-10-02 07:00:00');

-- Vente de démonstration n° 8
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (8, 2, '2026-12-04 07:00:00', 99);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (8, 'carte', 99);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (8, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -3, 'Vente 8', '2026-12-04 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (8, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -2, 'Vente 8', '2026-12-04 07:00:00');

-- Vente de démonstration n° 9
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (9, 3, '2026-10-28 05:00:00', 152);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (9, 'carte', 152);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (9, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 3, -3, 'Vente 9', '2026-10-28 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (9, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -3, 'Vente 9', '2026-10-28 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (9, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 3, -1, 'Vente 9', '2026-10-28 05:00:00');

-- Vente de démonstration n° 10
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (10, 5, '2026-11-24 03:00:00', 19);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (10, 'especes', 19);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (10, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 5, -1, 'Vente 10', '2026-11-24 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (10, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 5, -3, 'Vente 10', '2026-11-24 03:00:00');

-- Vente de démonstration n° 11
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (11, 2, '2026-12-07 07:00:00', 38);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (11, 'especes', 38);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (11, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -1, 'Vente 11', '2026-12-07 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (11, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 11', '2026-12-07 07:00:00');

-- Vente de démonstration n° 12
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (12, 5, '2026-11-17 03:00:00', 142);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (12, 'especes', 142);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (12, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -1, 'Vente 12', '2026-11-17 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (12, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -1, 'Vente 12', '2026-11-17 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (12, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 5, -3, 'Vente 12', '2026-11-17 03:00:00');

-- Vente de démonstration n° 13
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (13, 5, '2026-10-01 04:00:00', 155);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (13, 'carte', 155);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (13, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 5, -3, 'Vente 13', '2026-10-01 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (13, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -2, 'Vente 13', '2026-10-01 04:00:00');

-- Vente de démonstration n° 14
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (14, 3, '2026-12-08 09:00:00', 175);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (14, 'especes', 175);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (14, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -3, 'Vente 14', '2026-12-08 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (14, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -1, 'Vente 14', '2026-12-08 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (14, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -2, 'Vente 14', '2026-12-08 09:00:00');

-- Vente de démonstration n° 15
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (15, 4, '2026-09-29 03:00:00', 175);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (15, 'especes', 175);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (15, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 4, -3, 'Vente 15', '2026-09-29 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (15, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -3, 'Vente 15', '2026-09-29 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (15, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -2, 'Vente 15', '2026-09-29 03:00:00');

-- Vente de démonstration n° 16
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (16, 5, '2026-11-30 06:00:00', 6);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (16, 'especes', 6);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (16, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -1, 'Vente 16', '2026-11-30 06:00:00');

-- Vente de démonstration n° 17
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (17, 2, '2026-10-11 08:00:00', 100);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (17, 'especes', 100);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (17, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -3, 'Vente 17', '2026-10-11 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (17, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -1, 'Vente 17', '2026-10-11 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (17, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -1, 'Vente 17', '2026-10-11 08:00:00');

-- Vente de démonstration n° 18
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (18, 4, '2026-11-24 10:00:00', 120);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (18, 'carte', 120);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (18, 1, 2, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 4, -2, 'Vente 18', '2026-11-24 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (18, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -2, 'Vente 18', '2026-11-24 10:00:00');

-- Vente de démonstration n° 19
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (19, 2, '2026-12-07 07:00:00', 30);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (19, 'carte', 30);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (19, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -2, 'Vente 19', '2026-12-07 07:00:00');

-- Vente de démonstration n° 20
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (20, 3, '2026-10-07 08:00:00', 168);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (20, 'especes', 168);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (20, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 3, -2, 'Vente 20', '2026-10-07 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (20, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 3, -3, 'Vente 20', '2026-10-07 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (20, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -3, 'Vente 20', '2026-10-07 08:00:00');

-- Vente de démonstration n° 21
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (21, 4, '2026-11-17 07:00:00', 50);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (21, 'especes', 50);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (21, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -2, 'Vente 21', '2026-11-17 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (21, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -2, 'Vente 21', '2026-11-17 07:00:00');

-- Vente de démonstration n° 22
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (22, 3, '2026-11-29 07:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (22, 'carte', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (22, 6, 1, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 3, -1, 'Vente 22', '2026-11-29 07:00:00');

-- Vente de démonstration n° 23
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (23, 2, '2026-09-30 07:00:00', 45);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (23, 'carte', 45);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (23, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -3, 'Vente 23', '2026-09-30 07:00:00');

-- Vente de démonstration n° 24
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (24, 2, '2026-11-15 09:00:00', 41);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (24, 'especes', 41);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (24, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -1, 'Vente 24', '2026-11-15 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (24, 9, 2, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -2, 'Vente 24', '2026-11-15 09:00:00');

-- Vente de démonstration n° 25
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (25, 5, '2026-11-17 08:00:00', 12);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (25, 'carte', 12);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (25, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -2, 'Vente 25', '2026-11-17 08:00:00');

-- Vente de démonstration n° 26
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (26, 5, '2026-12-02 09:00:00', 63);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (26, 'carte', 63);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (26, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 5, -2, 'Vente 26', '2026-12-02 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (26, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -3, 'Vente 26', '2026-12-02 09:00:00');

-- Vente de démonstration n° 27
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (27, 2, '2026-09-19 09:00:00', 33);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (27, 'carte', 33);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (27, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -1, 'Vente 27', '2026-09-19 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (27, 6, 1, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 2, -1, 'Vente 27', '2026-09-19 09:00:00');

-- Vente de démonstration n° 28
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (28, 3, '2026-11-20 03:00:00', 127);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (28, 'carte', 127);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (28, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -2, 'Vente 28', '2026-11-20 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (28, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 3, -1, 'Vente 28', '2026-11-20 03:00:00');

-- Vente de démonstration n° 29
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (29, 2, '2026-10-19 09:00:00', 98);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (29, 'especes', 98);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (29, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -1, 'Vente 29', '2026-10-19 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (29, 1, 1, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 2, -1, 'Vente 29', '2026-10-19 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (29, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -2, 'Vente 29', '2026-10-19 09:00:00');

-- Vente de démonstration n° 30
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (30, 5, '2026-10-14 07:00:00', 98);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (30, 'carte', 98);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (30, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -2, 'Vente 30', '2026-10-14 07:00:00');

-- Vente de démonstration n° 31
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (31, 5, '2026-10-26 06:00:00', 36);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (31, 'especes', 36);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (31, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 5, -3, 'Vente 31', '2026-10-26 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (31, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 5, -3, 'Vente 31', '2026-10-26 06:00:00');

-- Vente de démonstration n° 32
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (32, 4, '2026-11-25 07:00:00', 75);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (32, 'carte', 75);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (32, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 4, -3, 'Vente 32', '2026-11-25 07:00:00');

-- Vente de démonstration n° 33
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (33, 2, '2026-11-04 10:00:00', 39);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (33, 'carte', 39);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (33, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -1, 'Vente 33', '2026-11-04 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (33, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -1, 'Vente 33', '2026-11-04 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (33, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -3, 'Vente 33', '2026-11-04 10:00:00');

-- Vente de démonstration n° 34
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (34, 2, '2026-11-21 09:00:00', 171);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (34, 'carte', 171);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (34, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -3, 'Vente 34', '2026-11-21 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (34, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -1, 'Vente 34', '2026-11-21 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (34, 2, 3, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -3, 'Vente 34', '2026-11-21 09:00:00');

-- Vente de démonstration n° 35
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (35, 5, '2026-09-26 09:00:00', 111);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (35, 'especes', 111);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (35, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 5, -2, 'Vente 35', '2026-09-26 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (35, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -2, 'Vente 35', '2026-09-26 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (35, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 5, -1, 'Vente 35', '2026-09-26 09:00:00');

-- Vente de démonstration n° 36
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (36, 5, '2026-11-14 06:00:00', 30);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (36, 'especes', 30);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (36, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 5, -3, 'Vente 36', '2026-11-14 06:00:00');

-- Vente de démonstration n° 37
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (37, 2, '2026-10-17 05:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (37, 'carte', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (37, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -3, 'Vente 37', '2026-10-17 05:00:00');

-- Vente de démonstration n° 38
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (38, 4, '2026-12-05 07:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (38, 'carte', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (38, 6, 1, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 4, -1, 'Vente 38', '2026-12-05 07:00:00');

-- Vente de démonstration n° 39
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (39, 3, '2026-10-28 06:00:00', 96);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (39, 'carte', 96);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (39, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 3, -3, 'Vente 39', '2026-10-28 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (39, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 3, -3, 'Vente 39', '2026-10-28 06:00:00');

-- Vente de démonstration n° 40
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (40, 2, '2026-09-20 06:00:00', 29);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (40, 'carte', 29);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (40, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 40', '2026-09-20 06:00:00');

-- Vente de démonstration n° 41
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (41, 4, '2026-10-05 08:00:00', 155);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (41, 'carte', 155);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (41, 10, 3, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 4, -3, 'Vente 41', '2026-10-05 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (41, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 4, -2, 'Vente 41', '2026-10-05 08:00:00');

-- Vente de démonstration n° 42
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (42, 5, '2026-09-18 06:00:00', 145);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (42, 'especes', 145);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (42, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -3, 'Vente 42', '2026-09-18 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (42, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 5, -2, 'Vente 42', '2026-09-18 06:00:00');

-- Vente de démonstration n° 43
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (43, 4, '2026-12-09 10:00:00', 20);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (43, 'carte', 20);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (43, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -2, 'Vente 43', '2026-12-09 10:00:00');

-- Vente de démonstration n° 44
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (44, 2, '2026-10-19 04:00:00', 105);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (44, 'carte', 105);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (44, 2, 3, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -3, 'Vente 44', '2026-10-19 04:00:00');

-- Vente de démonstration n° 45
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (45, 4, '2026-10-06 10:00:00', 70);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (45, 'especes', 70);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (45, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 4, -1, 'Vente 45', '2026-10-06 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (45, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 4, -1, 'Vente 45', '2026-10-06 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (45, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -2, 'Vente 45', '2026-10-06 10:00:00');

-- Vente de démonstration n° 46
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (46, 3, '2026-12-09 05:00:00', 138);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (46, 'carte', 138);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (46, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 3, -2, 'Vente 46', '2026-12-09 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (46, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -3, 'Vente 46', '2026-12-09 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (46, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 3, -2, 'Vente 46', '2026-12-09 05:00:00');

-- Vente de démonstration n° 47
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (47, 3, '2026-11-14 08:00:00', 173);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (47, 'especes', 173);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (47, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 3, -3, 'Vente 47', '2026-11-14 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (47, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -2, 'Vente 47', '2026-11-14 08:00:00');

-- Vente de démonstration n° 48
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (48, 4, '2026-09-20 07:00:00', 15);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (48, 'especes', 15);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (48, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -1, 'Vente 48', '2026-09-20 07:00:00');

-- Vente de démonstration n° 49
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (49, 3, '2026-12-10 03:00:00', 12);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (49, 'especes', 12);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (49, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 3, -2, 'Vente 49', '2026-12-10 03:00:00');

-- Vente de démonstration n° 50
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (50, 2, '2026-11-15 07:00:00', 83);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (50, 'especes', 83);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (50, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -2, 'Vente 50', '2026-11-15 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (50, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -1, 'Vente 50', '2026-11-15 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (50, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 2, -2, 'Vente 50', '2026-11-15 07:00:00');

-- Vente de démonstration n° 51
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (51, 4, '2026-09-23 04:00:00', 70);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (51, 'carte', 70);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (51, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -2, 'Vente 51', '2026-09-23 04:00:00');

-- Vente de démonstration n° 52
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (52, 2, '2026-10-01 06:00:00', 78);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (52, 'especes', 78);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (52, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 2, -2, 'Vente 52', '2026-10-01 06:00:00');

-- Vente de démonstration n° 53
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (53, 2, '2026-11-04 04:00:00', 97);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (53, 'especes', 97);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (53, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 2, -2, 'Vente 53', '2026-11-04 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (53, 4, 1, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -1, 'Vente 53', '2026-11-04 04:00:00');

-- Vente de démonstration n° 54
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (54, 4, '2026-12-14 07:00:00', 100);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (54, 'especes', 100);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (54, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -2, 'Vente 54', '2026-12-14 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (54, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -3, 'Vente 54', '2026-12-14 07:00:00');

-- Vente de démonstration n° 55
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (55, 4, '2026-09-21 09:00:00', 105);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (55, 'especes', 105);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (55, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 4, -2, 'Vente 55', '2026-09-21 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (55, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -2, 'Vente 55', '2026-09-21 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (55, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -3, 'Vente 55', '2026-09-21 09:00:00');

-- Vente de démonstration n° 56
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (56, 3, '2026-10-05 08:00:00', 57);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (56, 'carte', 57);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (56, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -3, 'Vente 56', '2026-10-05 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (56, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -3, 'Vente 56', '2026-10-05 08:00:00');

-- Vente de démonstration n° 57
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (57, 5, '2026-09-27 06:00:00', 113);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (57, 'especes', 113);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (57, 1, 1, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -1, 'Vente 57', '2026-09-27 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (57, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 5, -2, 'Vente 57', '2026-09-27 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (57, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 5, -3, 'Vente 57', '2026-09-27 06:00:00');

-- Vente de démonstration n° 58
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (58, 5, '2026-10-16 03:00:00', 78);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (58, 'carte', 78);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (58, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 5, -3, 'Vente 58', '2026-10-16 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (58, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 5, -1, 'Vente 58', '2026-10-16 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (58, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -3, 'Vente 58', '2026-10-16 03:00:00');

-- Vente de démonstration n° 59
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (59, 2, '2026-11-08 05:00:00', 20);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (59, 'carte', 20);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (59, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -2, 'Vente 59', '2026-11-08 05:00:00');

-- Vente de démonstration n° 60
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (60, 2, '2026-11-19 08:00:00', 38);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (60, 'carte', 38);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (60, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -2, 'Vente 60', '2026-11-19 08:00:00');

-- Vente de démonstration n° 61
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (61, 3, '2026-10-17 04:00:00', 45);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (61, 'carte', 45);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (61, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 3, -2, 'Vente 61', '2026-10-17 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (61, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -1, 'Vente 61', '2026-10-17 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (61, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 3, -1, 'Vente 61', '2026-10-17 04:00:00');

-- Vente de démonstration n° 62
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (62, 3, '2026-12-01 04:00:00', 45);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (62, 'especes', 45);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (62, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 3, -3, 'Vente 62', '2026-12-01 04:00:00');

-- Vente de démonstration n° 63
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (63, 2, '2026-12-08 07:00:00', 165);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (63, 'especes', 165);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (63, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 2, -3, 'Vente 63', '2026-12-08 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (63, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -3, 'Vente 63', '2026-12-08 07:00:00');

-- Vente de démonstration n° 64
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (64, 5, '2026-10-19 04:00:00', 30);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (64, 'especes', 30);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (64, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -2, 'Vente 64', '2026-10-19 04:00:00');

-- Vente de démonstration n° 65
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (65, 4, '2026-11-11 07:00:00', 51);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (65, 'especes', 51);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (65, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -2, 'Vente 65', '2026-11-11 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (65, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -2, 'Vente 65', '2026-11-11 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (65, 4, 1, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 4, -1, 'Vente 65', '2026-11-11 07:00:00');

-- Vente de démonstration n° 66
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (66, 4, '2026-11-14 06:00:00', 38);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (66, 'carte', 38);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (66, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 4, -1, 'Vente 66', '2026-11-14 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (66, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -1, 'Vente 66', '2026-11-14 06:00:00');

-- Vente de démonstration n° 67
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (67, 3, '2026-10-26 08:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (67, 'especes', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (67, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -2, 'Vente 67', '2026-10-26 08:00:00');

-- Vente de démonstration n° 68
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (68, 5, '2026-10-06 03:00:00', 38);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (68, 'especes', 38);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (68, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 5, -2, 'Vente 68', '2026-10-06 03:00:00');

-- Vente de démonstration n° 69
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (69, 5, '2026-10-01 10:00:00', 86);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (69, 'especes', 86);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (69, 1, 2, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -2, 'Vente 69', '2026-10-01 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (69, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 5, -2, 'Vente 69', '2026-10-01 10:00:00');

-- Vente de démonstration n° 70
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (70, 5, '2026-10-07 07:00:00', 58);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (70, 'especes', 58);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (70, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 5, -2, 'Vente 70', '2026-10-07 07:00:00');

-- Vente de démonstration n° 71
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (71, 4, '2026-12-11 04:00:00', 176);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (71, 'carte', 176);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (71, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -2, 'Vente 71', '2026-12-11 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (71, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -1, 'Vente 71', '2026-12-11 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (71, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 4, -3, 'Vente 71', '2026-12-11 04:00:00');

-- Vente de démonstration n° 72
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (72, 2, '2026-10-25 10:00:00', 70);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (72, 'especes', 70);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (72, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -1, 'Vente 72', '2026-10-25 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (72, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 2, -1, 'Vente 72', '2026-10-25 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (72, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -2, 'Vente 72', '2026-10-25 10:00:00');

-- Vente de démonstration n° 73
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (73, 5, '2026-11-03 07:00:00', 54);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (73, 'especes', 54);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (73, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 5, -2, 'Vente 73', '2026-11-03 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (73, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 5, -2, 'Vente 73', '2026-11-03 07:00:00');

-- Vente de démonstration n° 74
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (74, 2, '2026-12-04 03:00:00', 96);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (74, 'carte', 96);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (74, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -1, 'Vente 74', '2026-12-04 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (74, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 2, -3, 'Vente 74', '2026-12-04 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (74, 6, 1, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 2, -1, 'Vente 74', '2026-12-04 03:00:00');

-- Vente de démonstration n° 75
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (75, 3, '2026-12-11 07:00:00', 39);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (75, 'carte', 39);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (75, 10, 1, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 3, -1, 'Vente 75', '2026-12-11 07:00:00');

-- Vente de démonstration n° 76
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (76, 2, '2026-11-28 03:00:00', 131);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (76, 'carte', 131);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (76, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -2, 'Vente 76', '2026-11-28 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (76, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -1, 'Vente 76', '2026-11-28 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (76, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -3, 'Vente 76', '2026-11-28 03:00:00');

-- Vente de démonstration n° 77
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (77, 2, '2026-11-24 06:00:00', 211);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (77, 'carte', 211);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (77, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 2, -3, 'Vente 77', '2026-11-24 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (77, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -2, 'Vente 77', '2026-11-24 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (77, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 2, -2, 'Vente 77', '2026-11-24 06:00:00');

-- Vente de démonstration n° 78
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (78, 2, '2026-12-05 07:00:00', 98);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (78, 'especes', 98);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (78, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 78', '2026-12-05 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (78, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -3, 'Vente 78', '2026-12-05 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (78, 10, 1, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 2, -1, 'Vente 78', '2026-12-05 07:00:00');

-- Vente de démonstration n° 79
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (79, 4, '2026-10-07 04:00:00', 9);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (79, 'especes', 9);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (79, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 4, -3, 'Vente 79', '2026-10-07 04:00:00');

-- Vente de démonstration n° 80
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (80, 5, '2026-12-13 04:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (80, 'especes', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (80, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 5, -2, 'Vente 80', '2026-12-13 04:00:00');

-- Vente de démonstration n° 81
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (81, 3, '2026-11-25 04:00:00', 97);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (81, 'especes', 97);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (81, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 3, -3, 'Vente 81', '2026-11-25 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (81, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -3, 'Vente 81', '2026-11-25 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (81, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 3, -2, 'Vente 81', '2026-11-25 04:00:00');

-- Vente de démonstration n° 82
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (82, 4, '2026-10-20 06:00:00', 70);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (82, 'especes', 70);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (82, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -2, 'Vente 82', '2026-10-20 06:00:00');

-- Vente de démonstration n° 83
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (83, 5, '2026-11-13 03:00:00', 56);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (83, 'especes', 56);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (83, 1, 2, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -2, 'Vente 83', '2026-11-13 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (83, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -1, 'Vente 83', '2026-11-13 03:00:00');

-- Vente de démonstration n° 84
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (84, 4, '2026-11-17 05:00:00', 165);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (84, 'carte', 165);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (84, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 4, -3, 'Vente 84', '2026-11-17 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (84, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 4, -2, 'Vente 84', '2026-11-17 05:00:00');

-- Vente de démonstration n° 85
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (85, 2, '2026-10-09 07:00:00', 30);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (85, 'especes', 30);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (85, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -2, 'Vente 85', '2026-10-09 07:00:00');

-- Vente de démonstration n° 86
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (86, 5, '2026-10-04 07:00:00', 41);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (86, 'carte', 41);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (86, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -1, 'Vente 86', '2026-10-04 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (86, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -1, 'Vente 86', '2026-10-04 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (86, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 5, -2, 'Vente 86', '2026-10-04 07:00:00');

-- Vente de démonstration n° 87
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (87, 4, '2026-10-24 07:00:00', 183);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (87, 'especes', 183);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (87, 10, 3, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 4, -3, 'Vente 87', '2026-10-24 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (87, 6, 3, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 4, -3, 'Vente 87', '2026-10-24 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (87, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -2, 'Vente 87', '2026-10-24 07:00:00');

-- Vente de démonstration n° 88
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (88, 4, '2026-10-05 05:00:00', 51);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (88, 'carte', 51);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (88, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -2, 'Vente 88', '2026-10-05 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (88, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 4, -1, 'Vente 88', '2026-10-05 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (88, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -1, 'Vente 88', '2026-10-05 05:00:00');

-- Vente de démonstration n° 89
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (89, 3, '2026-11-04 09:00:00', 57);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (89, 'especes', 57);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (89, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 3, -3, 'Vente 89', '2026-11-04 09:00:00');

-- Vente de démonstration n° 90
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (90, 2, '2026-11-09 06:00:00', 29);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (90, 'especes', 29);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (90, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 90', '2026-11-09 06:00:00');

-- Vente de démonstration n° 91
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (91, 2, '2026-11-22 06:00:00', 139);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (91, 'especes', 139);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (91, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -1, 'Vente 91', '2026-11-22 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (91, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 2, -1, 'Vente 91', '2026-11-22 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (91, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -3, 'Vente 91', '2026-11-22 06:00:00');

-- Vente de démonstration n° 92
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (92, 5, '2026-09-16 08:00:00', 75);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (92, 'especes', 75);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (92, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -3, 'Vente 92', '2026-09-16 08:00:00');

-- Vente de démonstration n° 93
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (93, 5, '2026-10-15 03:00:00', 148);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (93, 'carte', 148);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (93, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -2, 'Vente 93', '2026-10-15 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (93, 1, 2, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -2, 'Vente 93', '2026-10-15 03:00:00');

-- Vente de démonstration n° 94
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (94, 5, '2026-12-06 04:00:00', 117);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (94, 'carte', 117);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (94, 10, 3, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 5, -3, 'Vente 94', '2026-12-06 04:00:00');

-- Vente de démonstration n° 95
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (95, 4, '2026-11-25 08:00:00', 19);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (95, 'especes', 19);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (95, 4, 1, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 4, -1, 'Vente 95', '2026-11-25 08:00:00');

-- Vente de démonstration n° 96
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (96, 5, '2026-09-28 07:00:00', 76);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (96, 'especes', 76);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (96, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -3, 'Vente 96', '2026-09-28 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (96, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 5, -2, 'Vente 96', '2026-09-28 07:00:00');

-- Vente de démonstration n° 97
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (97, 2, '2026-10-03 10:00:00', 10);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (97, 'especes', 10);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (97, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -1, 'Vente 97', '2026-10-03 10:00:00');

-- Vente de démonstration n° 98
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (98, 3, '2026-09-21 09:00:00', 147);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (98, 'carte', 147);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (98, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -3, 'Vente 98', '2026-09-21 09:00:00');

-- Vente de démonstration n° 99
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (99, 5, '2026-11-24 10:00:00', 108);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (99, 'carte', 108);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (99, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -2, 'Vente 99', '2026-11-24 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (99, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 5, -2, 'Vente 99', '2026-11-24 10:00:00');

-- Vente de démonstration n° 100
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (100, 4, '2026-11-15 06:00:00', 174);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (100, 'carte', 174);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (100, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -2, 'Vente 100', '2026-11-15 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (100, 2, 3, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -3, 'Vente 100', '2026-11-15 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (100, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 4, -3, 'Vente 100', '2026-11-15 06:00:00');

-- Vente de démonstration n° 101
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (101, 3, '2026-10-21 09:00:00', 93);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (101, 'especes', 93);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (101, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -1, 'Vente 101', '2026-10-21 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (101, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 3, -1, 'Vente 101', '2026-10-21 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (101, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 3, -1, 'Vente 101', '2026-10-21 09:00:00');

-- Vente de démonstration n° 102
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (102, 5, '2026-09-29 06:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (102, 'especes', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (102, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -3, 'Vente 102', '2026-09-29 06:00:00');

-- Vente de démonstration n° 103
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (103, 4, '2026-09-16 04:00:00', 31);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (103, 'especes', 31);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (103, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 4, -1, 'Vente 103', '2026-09-16 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (103, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -3, 'Vente 103', '2026-09-16 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (103, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -1, 'Vente 103', '2026-09-16 04:00:00');

-- Vente de démonstration n° 104
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (104, 2, '2026-11-03 06:00:00', 57);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (104, 'carte', 57);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (104, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -3, 'Vente 104', '2026-11-03 06:00:00');

-- Vente de démonstration n° 105
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (105, 2, '2026-09-19 06:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (105, 'especes', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (105, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -3, 'Vente 105', '2026-09-19 06:00:00');

-- Vente de démonstration n° 106
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (106, 5, '2026-11-09 08:00:00', 112);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (106, 'especes', 112);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (106, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -2, 'Vente 106', '2026-11-09 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (106, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 5, -2, 'Vente 106', '2026-11-09 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (106, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -2, 'Vente 106', '2026-11-09 08:00:00');

-- Vente de démonstration n° 107
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (107, 3, '2026-09-20 09:00:00', 36);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (107, 'especes', 36);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (107, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -2, 'Vente 107', '2026-09-20 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (107, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 3, -3, 'Vente 107', '2026-09-20 09:00:00');

-- Vente de démonstration n° 108
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (108, 5, '2026-10-05 10:00:00', 36);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (108, 'especes', 36);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (108, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 5, -2, 'Vente 108', '2026-10-05 10:00:00');

-- Vente de démonstration n° 109
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (109, 2, '2026-11-30 04:00:00', 36);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (109, 'especes', 36);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (109, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -1, 'Vente 109', '2026-11-30 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (109, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -1, 'Vente 109', '2026-11-30 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (109, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -3, 'Vente 109', '2026-11-30 04:00:00');

-- Vente de démonstration n° 110
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (110, 5, '2026-09-26 03:00:00', 38);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (110, 'carte', 38);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (110, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 5, -2, 'Vente 110', '2026-09-26 03:00:00');

-- Vente de démonstration n° 111
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (111, 5, '2026-11-08 03:00:00', 75);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (111, 'carte', 75);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (111, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -3, 'Vente 111', '2026-11-08 03:00:00');

-- Vente de démonstration n° 112
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (112, 2, '2026-11-24 06:00:00', 98);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (112, 'carte', 98);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (112, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -1, 'Vente 112', '2026-11-24 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (112, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -2, 'Vente 112', '2026-11-24 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (112, 4, 1, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -1, 'Vente 112', '2026-11-24 06:00:00');

-- Vente de démonstration n° 113
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (113, 4, '2026-10-12 06:00:00', 36);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (113, 'carte', 36);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (113, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -1, 'Vente 113', '2026-10-12 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (113, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -2, 'Vente 113', '2026-10-12 06:00:00');

-- Vente de démonstration n° 114
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (114, 3, '2026-10-26 07:00:00', 58);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (114, 'especes', 58);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (114, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 3, -2, 'Vente 114', '2026-10-26 07:00:00');

-- Vente de démonstration n° 115
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (115, 2, '2026-10-11 06:00:00', 132);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (115, 'especes', 132);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (115, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -3, 'Vente 115', '2026-10-11 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (115, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -3, 'Vente 115', '2026-10-11 06:00:00');

-- Vente de démonstration n° 116
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (116, 5, '2026-11-25 03:00:00', 60);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (116, 'especes', 60);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (116, 6, 3, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 5, -3, 'Vente 116', '2026-11-25 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (116, 9, 2, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 5, -2, 'Vente 116', '2026-11-25 03:00:00');

-- Vente de démonstration n° 117
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (117, 3, '2026-11-03 07:00:00', 92);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (117, 'especes', 92);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (117, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -1, 'Vente 117', '2026-11-03 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (117, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 3, -2, 'Vente 117', '2026-11-03 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (117, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 3, -3, 'Vente 117', '2026-11-03 07:00:00');

-- Vente de démonstration n° 118
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (118, 3, '2026-10-27 04:00:00', 222);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (118, 'especes', 222);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (118, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 3, -3, 'Vente 118', '2026-10-27 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (118, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -3, 'Vente 118', '2026-10-27 04:00:00');

-- Vente de démonstration n° 119
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (119, 2, '2026-12-02 03:00:00', 136);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (119, 'carte', 136);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (119, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -2, 'Vente 119', '2026-12-02 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (119, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 2, -3, 'Vente 119', '2026-12-02 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (119, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 2, -1, 'Vente 119', '2026-12-02 03:00:00');

-- Vente de démonstration n° 120
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (120, 4, '2026-10-15 06:00:00', 162);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (120, 'especes', 162);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (120, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -2, 'Vente 120', '2026-10-15 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (120, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -3, 'Vente 120', '2026-10-15 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (120, 2, 3, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -3, 'Vente 120', '2026-10-15 06:00:00');

-- Vente de démonstration n° 121
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (121, 2, '2026-11-04 03:00:00', 121);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (121, 'especes', 121);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (121, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -1, 'Vente 121', '2026-11-04 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (121, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -3, 'Vente 121', '2026-11-04 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (121, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 121', '2026-11-04 03:00:00');

-- Vente de démonstration n° 122
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (122, 5, '2026-12-02 09:00:00', 30);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (122, 'carte', 30);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (122, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -2, 'Vente 122', '2026-12-02 09:00:00');

-- Vente de démonstration n° 123
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (123, 2, '2026-12-09 05:00:00', 51);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (123, 'carte', 51);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (123, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 2, -2, 'Vente 123', '2026-12-09 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (123, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -1, 'Vente 123', '2026-12-09 05:00:00');

-- Vente de démonstration n° 124
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (124, 3, '2026-10-08 04:00:00', 49);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (124, 'especes', 49);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (124, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -1, 'Vente 124', '2026-10-08 04:00:00');

-- Vente de démonstration n° 125
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (125, 5, '2026-09-26 07:00:00', 197);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (125, 'especes', 197);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (125, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -3, 'Vente 125', '2026-09-26 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (125, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 5, -2, 'Vente 125', '2026-09-26 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (125, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -2, 'Vente 125', '2026-09-26 07:00:00');

-- Vente de démonstration n° 126
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (126, 5, '2026-09-20 10:00:00', 13);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (126, 'especes', 13);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (126, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 5, -1, 'Vente 126', '2026-09-20 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (126, 9, 1, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 5, -1, 'Vente 126', '2026-09-20 10:00:00');

-- Vente de démonstration n° 127
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (127, 5, '2026-10-31 06:00:00', 71);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (127, 'carte', 71);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (127, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 5, -1, 'Vente 127', '2026-10-31 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (127, 8, 2, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -2, 'Vente 127', '2026-10-31 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (127, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -2, 'Vente 127', '2026-10-31 06:00:00');

-- Vente de démonstration n° 128
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (128, 4, '2026-11-14 04:00:00', 167);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (128, 'carte', 167);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (128, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 4, -3, 'Vente 128', '2026-11-14 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (128, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -2, 'Vente 128', '2026-11-14 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (128, 1, 2, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 4, -2, 'Vente 128', '2026-11-14 04:00:00');

-- Vente de démonstration n° 129
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (129, 5, '2026-10-03 10:00:00', 77);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (129, 'carte', 77);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (129, 4, 2, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 5, -2, 'Vente 129', '2026-10-03 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (129, 10, 1, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 5, -1, 'Vente 129', '2026-10-03 10:00:00');

-- Vente de démonstration n° 130
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (130, 3, '2026-09-26 06:00:00', 115);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (130, 'especes', 115);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (130, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 3, -2, 'Vente 130', '2026-09-26 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (130, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -2, 'Vente 130', '2026-09-26 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (130, 1, 1, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 3, -1, 'Vente 130', '2026-09-26 06:00:00');

-- Vente de démonstration n° 131
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (131, 4, '2026-11-28 09:00:00', 24);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (131, 'carte', 24);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (131, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -1, 'Vente 131', '2026-11-28 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (131, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -1, 'Vente 131', '2026-11-28 09:00:00');

-- Vente de démonstration n° 132
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (132, 4, '2026-10-06 05:00:00', 58);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (132, 'especes', 58);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (132, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 4, -2, 'Vente 132', '2026-10-06 05:00:00');

-- Vente de démonstration n° 133
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (133, 5, '2026-11-01 09:00:00', 49);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (133, 'especes', 49);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (133, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -1, 'Vente 133', '2026-11-01 09:00:00');

-- Vente de démonstration n° 134
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (134, 2, '2026-10-04 05:00:00', 104);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (134, 'especes', 104);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (134, 1, 3, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 2, -3, 'Vente 134', '2026-10-04 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (134, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 134', '2026-10-04 05:00:00');

-- Vente de démonstration n° 135
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (135, 5, '2026-10-28 06:00:00', 128);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (135, 'especes', 128);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (135, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 5, -2, 'Vente 135', '2026-10-28 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (135, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 5, -1, 'Vente 135', '2026-10-28 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (135, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 5, -3, 'Vente 135', '2026-10-28 06:00:00');

-- Vente de démonstration n° 136
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (136, 2, '2026-09-27 07:00:00', 44);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (136, 'carte', 44);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (136, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -1, 'Vente 136', '2026-09-27 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (136, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 136', '2026-09-27 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (136, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -1, 'Vente 136', '2026-09-27 07:00:00');

-- Vente de démonstration n° 137
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (137, 2, '2026-11-06 03:00:00', 57);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (137, 'carte', 57);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (137, 4, 3, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -3, 'Vente 137', '2026-11-06 03:00:00');

-- Vente de démonstration n° 138
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (138, 4, '2026-10-26 03:00:00', 81);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (138, 'carte', 81);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (138, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -3, 'Vente 138', '2026-10-26 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (138, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 4, -3, 'Vente 138', '2026-10-26 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (138, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -3, 'Vente 138', '2026-10-26 03:00:00');

-- Vente de démonstration n° 139
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (139, 5, '2026-10-22 09:00:00', 110);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (139, 'especes', 110);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (139, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 5, -3, 'Vente 139', '2026-10-22 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (139, 5, 2, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 5, -2, 'Vente 139', '2026-10-22 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (139, 1, 1, 25, 12, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (1, 5, -1, 'Vente 139', '2026-10-22 09:00:00');

-- Vente de démonstration n° 140
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (140, 4, '2026-10-19 07:00:00', 20);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (140, 'especes', 20);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (140, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -2, 'Vente 140', '2026-10-19 07:00:00');

-- Vente de démonstration n° 141
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (141, 4, '2026-12-07 04:00:00', 70);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (141, 'carte', 70);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (141, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -2, 'Vente 141', '2026-12-07 04:00:00');

-- Vente de démonstration n° 142
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (142, 2, '2026-09-21 07:00:00', 18);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (142, 'carte', 18);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (142, 6, 1, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 2, -1, 'Vente 142', '2026-09-21 07:00:00');

-- Vente de démonstration n° 143
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (143, 2, '2026-10-03 07:00:00', 112);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (143, 'carte', 112);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (143, 4, 1, 19, 8, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (4, 2, -1, 'Vente 143', '2026-10-03 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (143, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 2, -2, 'Vente 143', '2026-10-03 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (143, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -1, 'Vente 143', '2026-10-03 07:00:00');

-- Vente de démonstration n° 144
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (144, 3, '2026-11-09 08:00:00', 171);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (144, 'carte', 171);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (144, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 3, -3, 'Vente 144', '2026-11-09 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (144, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 3, -1, 'Vente 144', '2026-11-09 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (144, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 3, -1, 'Vente 144', '2026-11-09 08:00:00');

-- Vente de démonstration n° 145
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (145, 4, '2026-10-30 07:00:00', 98);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (145, 'carte', 98);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (145, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 4, -2, 'Vente 145', '2026-10-30 07:00:00');

-- Vente de démonstration n° 146
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (146, 2, '2026-11-28 04:00:00', 118);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (146, 'carte', 118);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (146, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -2, 'Vente 146', '2026-11-28 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (146, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 2, -3, 'Vente 146', '2026-11-28 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (146, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -3, 'Vente 146', '2026-11-28 04:00:00');

-- Vente de démonstration n° 147
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (147, 2, '2026-10-18 07:00:00', 58);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (147, 'carte', 58);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (147, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -2, 'Vente 147', '2026-10-18 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (147, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -3, 'Vente 147', '2026-10-18 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (147, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 147', '2026-10-18 07:00:00');

-- Vente de démonstration n° 148
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (148, 5, '2026-10-14 04:00:00', 61);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (148, 'carte', 61);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (148, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 5, -1, 'Vente 148', '2026-10-14 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (148, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -1, 'Vente 148', '2026-10-14 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (148, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 5, -2, 'Vente 148', '2026-10-14 04:00:00');

-- Vente de démonstration n° 149
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (149, 4, '2026-12-06 08:00:00', 114);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (149, 'especes', 114);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (149, 11, 3, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -3, 'Vente 149', '2026-12-06 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (149, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 4, -2, 'Vente 149', '2026-12-06 08:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (149, 9, 2, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 4, -2, 'Vente 149', '2026-12-06 08:00:00');

-- Vente de démonstration n° 150
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (150, 2, '2026-10-17 04:00:00', 121);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (150, 'especes', 121);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (150, 2, 3, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 2, -3, 'Vente 150', '2026-10-17 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (150, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 2, -1, 'Vente 150', '2026-10-17 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (150, 9, 2, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -2, 'Vente 150', '2026-10-17 04:00:00');

-- Vente de démonstration n° 151
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (151, 4, '2026-11-15 04:00:00', 42);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (151, 'especes', 42);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (151, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -3, 'Vente 151', '2026-11-15 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (151, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 4, -1, 'Vente 151', '2026-11-15 04:00:00');

-- Vente de démonstration n° 152
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (152, 4, '2026-10-21 05:00:00', 108);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (152, 'carte', 108);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (152, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 4, -2, 'Vente 152', '2026-10-21 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (152, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -1, 'Vente 152', '2026-10-21 05:00:00');

-- Vente de démonstration n° 153
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (153, 5, '2026-12-04 09:00:00', 45);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (153, 'especes', 45);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (153, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -3, 'Vente 153', '2026-12-04 09:00:00');

-- Vente de démonstration n° 154
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (154, 4, '2026-11-28 10:00:00', 177);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (154, 'carte', 177);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (154, 2, 3, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -3, 'Vente 154', '2026-11-28 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (154, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -2, 'Vente 154', '2026-11-28 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (154, 6, 3, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 4, -3, 'Vente 154', '2026-11-28 10:00:00');

-- Vente de démonstration n° 155
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (155, 4, '2026-11-08 06:00:00', 117);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (155, 'carte', 117);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (155, 10, 3, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 4, -3, 'Vente 155', '2026-11-08 06:00:00');

-- Vente de démonstration n° 156
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (156, 3, '2026-11-25 03:00:00', 54);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (156, 'especes', 54);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (156, 6, 3, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 3, -3, 'Vente 156', '2026-11-25 03:00:00');

-- Vente de démonstration n° 157
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (157, 3, '2026-11-30 06:00:00', 126);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (157, 'carte', 126);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (157, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 3, -3, 'Vente 157', '2026-11-30 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (157, 10, 3, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 3, -3, 'Vente 157', '2026-11-30 06:00:00');

-- Vente de démonstration n° 158
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (158, 2, '2026-09-28 06:00:00', 87);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (158, 'especes', 87);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (158, 5, 3, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -3, 'Vente 158', '2026-09-28 06:00:00');

-- Vente de démonstration n° 159
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (159, 2, '2026-11-01 05:00:00', 147);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (159, 'especes', 147);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (159, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 2, -3, 'Vente 159', '2026-11-01 05:00:00');

-- Vente de démonstration n° 160
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (160, 2, '2026-12-06 08:00:00', 45);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (160, 'carte', 45);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (160, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -3, 'Vente 160', '2026-12-06 08:00:00');

-- Vente de démonstration n° 161
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (161, 5, '2026-10-27 04:00:00', 152);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (161, 'especes', 152);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (161, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 5, -2, 'Vente 161', '2026-10-27 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (161, 6, 3, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 5, -3, 'Vente 161', '2026-10-27 04:00:00');

-- Vente de démonstration n° 162
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (162, 2, '2026-10-03 09:00:00', 147);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (162, 'carte', 147);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (162, 3, 3, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 2, -3, 'Vente 162', '2026-10-03 09:00:00');

-- Vente de démonstration n° 163
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (163, 4, '2026-09-19 09:00:00', 47);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (163, 'especes', 47);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (163, 11, 2, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 4, -2, 'Vente 163', '2026-09-19 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (163, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -3, 'Vente 163', '2026-09-19 09:00:00');

-- Vente de démonstration n° 164
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (164, 3, '2026-10-22 06:00:00', 98);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (164, 'especes', 98);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (164, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 3, -1, 'Vente 164', '2026-10-22 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (164, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 3, -2, 'Vente 164', '2026-10-22 06:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (164, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 3, -3, 'Vente 164', '2026-10-22 06:00:00');

-- Vente de démonstration n° 165
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (165, 2, '2026-10-08 06:00:00', 27);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (165, 'carte', 27);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (165, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -3, 'Vente 165', '2026-10-08 06:00:00');

-- Vente de démonstration n° 166
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (166, 4, '2026-12-14 07:00:00', 98);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (166, 'especes', 98);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (166, 3, 2, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 4, -2, 'Vente 166', '2026-12-14 07:00:00');

-- Vente de démonstration n° 167
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (167, 2, '2026-11-03 09:00:00', 24);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (167, 'especes', 24);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (167, 12, 1, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -1, 'Vente 167', '2026-11-03 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (167, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -1, 'Vente 167', '2026-11-03 09:00:00');

-- Vente de démonstration n° 168
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (168, 4, '2026-10-07 07:00:00', 27);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (168, 'carte', 27);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (168, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -3, 'Vente 168', '2026-10-07 07:00:00');

-- Vente de démonstration n° 169
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (169, 5, '2026-10-20 10:00:00', 54);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (169, 'especes', 54);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (169, 6, 3, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 5, -3, 'Vente 169', '2026-10-20 10:00:00');

-- Vente de démonstration n° 170
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (170, 5, '2026-10-02 04:00:00', 53);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (170, 'carte', 53);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (170, 2, 1, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 5, -1, 'Vente 170', '2026-10-02 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (170, 7, 2, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 5, -2, 'Vente 170', '2026-10-02 04:00:00');

-- Vente de démonstration n° 171
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (171, 4, '2026-09-26 03:00:00', 9);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (171, 'carte', 9);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (171, 7, 1, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 4, -1, 'Vente 171', '2026-09-26 03:00:00');

-- Vente de démonstration n° 172
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (172, 2, '2026-10-20 04:00:00', 65);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (172, 'carte', 65);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (172, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 2, -1, 'Vente 172', '2026-10-20 04:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (172, 6, 2, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 2, -2, 'Vente 172', '2026-10-20 04:00:00');

-- Vente de démonstration n° 173
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (173, 3, '2026-12-05 09:00:00', 28);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (173, 'carte', 28);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (173, 6, 1, 18, 7, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (6, 3, -1, 'Vente 173', '2026-12-05 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (173, 11, 1, 10, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (11, 3, -1, 'Vente 173', '2026-12-05 09:00:00');

-- Vente de démonstration n° 174
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (174, 3, '2026-11-26 06:00:00', 39);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (174, 'carte', 39);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (174, 10, 1, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 3, -1, 'Vente 174', '2026-11-26 06:00:00');

-- Vente de démonstration n° 175
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (175, 5, '2026-11-22 03:00:00', 180);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (175, 'especes', 180);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (175, 10, 3, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 5, -3, 'Vente 175', '2026-11-22 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (175, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 5, -3, 'Vente 175', '2026-11-22 03:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (175, 12, 3, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 5, -3, 'Vente 175', '2026-11-22 03:00:00');

-- Vente de démonstration n° 176
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (176, 3, '2026-09-25 05:00:00', 88);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (176, 'especes', 88);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (176, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 3, -2, 'Vente 176', '2026-09-25 05:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (176, 8, 3, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 3, -3, 'Vente 176', '2026-09-25 05:00:00');

-- Vente de démonstration n° 177
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (177, 4, '2026-11-09 10:00:00', 105);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (177, 'especes', 105);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (177, 2, 2, 35, 15, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (2, 4, -2, 'Vente 177', '2026-11-09 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (177, 5, 1, 29, 14, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (5, 4, -1, 'Vente 177', '2026-11-09 10:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (177, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -1, 'Vente 177', '2026-11-09 10:00:00');

-- Vente de démonstration n° 178
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (178, 2, '2026-11-08 09:00:00', 114);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (178, 'carte', 114);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (178, 10, 2, 39, 18, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (10, 2, -2, 'Vente 178', '2026-11-08 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (178, 9, 3, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 2, -3, 'Vente 178', '2026-11-08 09:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (178, 7, 3, 9, 3, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (7, 2, -3, 'Vente 178', '2026-11-08 09:00:00');

-- Vente de démonstration n° 179
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (179, 4, '2026-10-18 07:00:00', 61);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (179, 'especes', 61);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (179, 8, 1, 6, 2, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (8, 4, -1, 'Vente 179', '2026-10-18 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (179, 9, 2, 3, 1, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (9, 4, -2, 'Vente 179', '2026-10-18 07:00:00');
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (179, 3, 1, 49, 22, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (3, 4, -1, 'Vente 179', '2026-10-18 07:00:00');

-- Vente de démonstration n° 180
INSERT INTO ventes (id, utilisateur_id, date_vente, total)
VALUES (180, 2, '2026-12-04 08:00:00', 30);
INSERT INTO paiements (vente_id, mode, montant)
VALUES (180, 'especes', 30);
INSERT INTO lignes_vente (vente_id, variante_id, quantite, prix, cout, taxe)
VALUES (180, 12, 2, 15, 5, 20);
INSERT INTO mouvements (variante_id, utilisateur_id, quantite, motif, date_mouvement)
VALUES (12, 2, -2, 'Vente 180', '2026-12-04 08:00:00');
COMMIT;
