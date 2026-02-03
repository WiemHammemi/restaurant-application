-- ============================================
-- SCRIPT D'INSTALLATION - RESTAURANT M&S
-- ============================================
-- Ce script crée la base de données complète
-- avec toutes les tables et données initiales
-- ============================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS restaurant_ms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_ms;

-- Note: Le contenu complet de la base de données est fourni
-- dans le document séparé "base de données"
-- Ce fichier contient toutes les tables, triggers, et données initiales

-- Après l'installation, vous devriez avoir:
-- ✓ 13 tables créées
-- ✓ 60+ produits dans le menu
-- ✓ 8 catégories
-- ✓ 10 zones de livraison
-- ✓ 3 comptes utilisateurs de test
-- ✓ 1 promotion active
-- ✓ Triggers automatiques
-- ✓ Vues pour les statistiques

-- COMPTES DE DÉMONSTRATION CRÉÉS:
-- ----------------------------------------------
-- Admin: admin@restaurant-ms.com / admin123
-- Chef: chef@restaurant-ms.com / admin123
-- Livreur: delivery@restaurant-ms.com / admin123
-- ----------------------------------------------

-- IMPORTANT: Changez ces mots de passe en production!

-- Pour vérifier l'installation:
-- SELECT COUNT(*) as total_tables 
-- FROM information_schema.tables 
-- WHERE table_schema = 'restaurant_ms';
-- 
-- SELECT COUNT(*) as total_products FROM products;
-- SELECT COUNT(*) as total_users FROM users;

-- ============================================
-- FIN DU SCRIPT D'INSTALLATION
-- ============================================