CREATE DATABASE IF NOT EXISTS budget_app;
USE budget_app;

-- Nettoyage propre
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS categories;

-- Table des catégories (on utilise 'Depense' sans accent pour éviter tout bug de filtre)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    type ENUM('Revenu', 'Depense', 'Epargne') NOT NULL,
    icone VARCHAR(50) DEFAULT NULL
);

-- Insertion des catégories de base
INSERT INTO categories (nom, type, icone) VALUES 
('Salaire', 'Revenu', 'briefcase'),
('Virements recus', 'Revenu', 'shield'),
('Revenus complementaires', 'Revenu', 'ticket'),
('Autres Revenus', 'Revenu', 'plus-circle'),

('Loyer & Charges', 'Depense', 'home'),
('Factures (Eau, Electricite, Internet)', 'Depense', 'zap'),
('Alimentation & Courses', 'Depense', 'shopping-cart'),
('Salle de Sport', 'Depense', 'activity'),
('Cafe & Plaisirs', 'Depense', 'coffee'),
('Divertissement (Jeux video, Sorties)', 'Depense', 'gamepad'),
('Transport', 'Depense', 'truck'),
('Sante', 'Depense', 'heart'),
('Shopping', 'Depense', 'shopping-bag'),
('Abonnements divers', 'Depense', 'repeat'),
('Formation / Materiel', 'Depense', 'book'),

('Livret A', 'Epargne', 'piggy-bank'),
('Epargne de Precaution', 'Epargne', 'lock'),
('Projets / Vacances', 'Epargne', 'star');

-- Table des transactions
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    montant DECIMAL(10,2) NOT NULL,
    date_transaction DATE NOT NULL,
    description TEXT DEFAULT NULL,
    categorie_id INT,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE
);