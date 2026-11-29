-- Données fictives de démonstration, à importer une seule fois après schema.sql.
-- Aucun compte utilisateur ici : voir bin/creer_compte.php.
-- Les textes ne doivent contenir ni point-virgule ni double tiret.

INSERT INTO categories (id, nom) VALUES
  (1, 'Épicerie'),
  (2, 'Boissons'),
  (3, 'Papeterie'),
  (4, 'Textile');

INSERT INTO produits (id, reference, nom, categorie_id, prix_achat, prix_vente, seuil_min) VALUES
  (1, 'REF-001', 'T-shirt uni', 4, 4.50, 12.00, 5),
  (2, 'REF-002', 'Café moulu 250 g', 1, 2.10, 4.50, 10),
  (3, 'REF-003', 'Thé vert 20 sachets', 1, 1.20, 2.90, 8),
  (4, 'REF-004', 'Eau minérale 1,5 L', 2, 0.25, 0.80, 24),
  (5, 'REF-005', 'Jus de pomme 1 L', 2, 0.90, 2.20, 12),
  (6, 'REF-006', 'Cahier A4', 3, 0.70, 1.80, 15),
  (7, 'REF-007', 'Stylo bille bleu', 3, 0.15, 0.60, 30),
  (8, 'REF-008', 'Chocolat noir 100 g', 1, 0.80, 1.90, 10),
  (9, 'REF-009', 'Casquette', 4, 3.00, 9.50, 3),
  (10, 'REF-010', 'Biscuits sablés', 1, 0.95, 2.30, 10);

-- Le T-shirt a deux variantes. Le café et la casquette sont en stock faible ou en rupture.
INSERT INTO variantes (produit_id, libelle, quantite) VALUES
  (1, 'Taille M', 20),
  (1, 'Taille L', 15),
  (2, 'Standard', 6),
  (3, 'Standard', 25),
  (4, 'Standard', 80),
  (5, 'Standard', 30),
  (6, 'Standard', 50),
  (7, 'Standard', 120),
  (8, 'Standard', 40),
  (9, 'Standard', 0),
  (10, 'Standard', 35);

INSERT INTO fournisseurs (id, nom, telephone, email) VALUES
  (1, 'Grossiste Démo', '01 00 00 00 00', 'contact@grossiste.example.test');
