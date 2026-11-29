CREATE TABLE roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
  role_id INT NOT NULL,
  permission_id INT NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id),
  FOREIGN KEY (permission_id) REFERENCES permissions(id)
) ENGINE=InnoDB;

CREATE TABLE utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role_id INT NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;


CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE produits (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(50) NOT NULL UNIQUE,
  code_barres VARCHAR(50) NULL,
  nom VARCHAR(120) NOT NULL,
  categorie_id INT NULL,
  prix_achat DECIMAL(12,2) NOT NULL CHECK (prix_achat >= 0),
  prix_vente DECIMAL(12,2) NOT NULL CHECK (prix_vente >= 0),
  seuil_min INT NOT NULL DEFAULT 0 CHECK (seuil_min >= 0),
  seuil_max INT NULL CHECK (seuil_max >= 0),
  delai_livraison_j INT NOT NULL DEFAULT 7 CHECK (delai_livraison_j >= 0),
  actif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (categorie_id) REFERENCES categories(id)
) ENGINE=InnoDB;


CREATE TABLE variantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produit_id INT NOT NULL,
  libelle VARCHAR(80) NOT NULL,
  quantite INT NOT NULL DEFAULT 0 CHECK (quantite >= 0),
  actif TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (produit_id) REFERENCES produits(id)
) ENGINE=InnoDB;

CREATE TABLE mouvements_stock (
  id INT AUTO_INCREMENT PRIMARY KEY,
  variante_id INT NOT NULL,
  type ENUM('entree','sortie','ajustement') NOT NULL,
  quantite INT NOT NULL,
  motif VARCHAR(150) NOT NULL,
  ref_type VARCHAR(20) NULL,
  ref_id INT NULL,
  utilisateur_id INT NULL,
  date_mvt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (variante_id) REFERENCES variantes(id),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;


CREATE TABLE ventes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vendeur_id INT NOT NULL,
  date_vente DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total_ht DECIMAL(12,2) NOT NULL CHECK (total_ht >= 0),
  total_taxe DECIMAL(12,2) NOT NULL CHECK (total_taxe >= 0),
  total_ttc DECIMAL(12,2) NOT NULL CHECK (total_ttc >= 0),
  INDEX idx_ventes_date (date_vente),
  FOREIGN KEY (vendeur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;


CREATE TABLE lignes_vente (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vente_id INT NOT NULL,
  variante_id INT NOT NULL,
  quantite INT NOT NULL CHECK (quantite > 0),
  prix_unitaire DECIMAL(12,2) NOT NULL CHECK (prix_unitaire >= 0),
  cout_unitaire DECIMAL(12,2) NOT NULL CHECK (cout_unitaire >= 0),
  taux_taxe DECIMAL(5,2) NOT NULL DEFAULT 0 CHECK (taux_taxe >= 0),
  INDEX idx_lignes_vente_variante (variante_id),
  FOREIGN KEY (vente_id) REFERENCES ventes(id),
  FOREIGN KEY (variante_id) REFERENCES variantes(id)
) ENGINE=InnoDB;

CREATE TABLE paiements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  vente_id INT NOT NULL,
  mode ENUM('especes','carte','mobile','autre') NOT NULL,
  montant DECIMAL(12,2) NOT NULL CHECK (montant >= 0),
  FOREIGN KEY (vente_id) REFERENCES ventes(id)
) ENGINE=InnoDB;

-- Fournisseurs et réceptions
CREATE TABLE fournisseurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL,
  telephone VARCHAR(30) NULL,
  email VARCHAR(120) NULL
) ENGINE=InnoDB;

CREATE TABLE commandes_fournisseur (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fournisseur_id INT NOT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('preparation','commandee','partiellement_recue','receptionnee','annulee') NOT NULL DEFAULT 'preparation',
  date_commande DATE NULL,
  FOREIGN KEY (fournisseur_id) REFERENCES fournisseurs(id)
) ENGINE=InnoDB;

CREATE TABLE lignes_commande (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  variante_id INT NOT NULL,
  qte_commandee INT NOT NULL CHECK (qte_commandee > 0),
  qte_recue INT NOT NULL DEFAULT 0,
  cout_unitaire DECIMAL(12,2) NOT NULL CHECK (cout_unitaire >= 0),
  CONSTRAINT chk_qte_recue CHECK (qte_recue >= 0 AND qte_recue <= qte_commandee),
  FOREIGN KEY (commande_id) REFERENCES commandes_fournisseur(id),
  FOREIGN KEY (variante_id) REFERENCES variantes(id)
) ENGINE=InnoDB;

CREATE TABLE receptions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  commande_id INT NOT NULL,
  ligne_id INT NOT NULL,
  qte_recue INT NOT NULL CHECK (qte_recue > 0),
  date_reception DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  utilisateur_id INT NULL,
  FOREIGN KEY (commande_id) REFERENCES commandes_fournisseur(id),
  FOREIGN KEY (ligne_id) REFERENCES lignes_commande(id),
  FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB;

CREATE TABLE previsions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  variante_id INT NULL,
  horizon_jours INT NULL,
  quantite_prevue DECIMAL(10,2) NULL,
  methode VARCHAR(40) NULL,
  date_calcul DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE recommandations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  variante_id INT NULL,
  type VARCHAR(30) NULL,
  quantite_suggeree INT NULL,
  message VARCHAR(255) NULL,
  statut ENUM('proposee','validee','rejetee') DEFAULT 'proposee',
  date_calcul DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO roles (id, nom) VALUES (1, 'administrateur'), (2, 'responsable'), (3, 'vendeur');
INSERT INTO permissions (code) VALUES ('users.manage'), ('products.manage'), ('stock.manage'),
  ('sales.create'), ('sales.view'), ('purchases.manage'), ('stats.view'), ('ai.use');
INSERT INTO role_permissions SELECT 1, id FROM permissions;
INSERT INTO role_permissions SELECT 2, id FROM permissions WHERE code <> 'users.manage';
INSERT INTO role_permissions SELECT 3, id FROM permissions WHERE code IN ('sales.create', 'sales.view');

