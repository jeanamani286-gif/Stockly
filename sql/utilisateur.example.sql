CREATE USER IF NOT EXISTS 'boutique_user'@'localhost' IDENTIFIED BY 'CHANGE_MOI';
GRANT SELECT, INSERT, UPDATE, DELETE ON boutique.* TO 'boutique_user'@'localhost';
