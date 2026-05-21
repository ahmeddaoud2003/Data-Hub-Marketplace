<?php
/**
 * Data-Hub - API de statistiques pour le dashboard admin
 * Retourne les KPI et données pour les graphiques
 */

header('Content-Type: application/json; charset=utf-8');

// Démarrage de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclusion de la configuration de la base de données
require_once '../config/database.php';
require_once 'middleware.php';

// Securing the endpoint (Admin only)
require_admin();

try {
    // Vérification de l'action demandée
    if (!isset($_POST['action'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Action non spécifiée'
        ]);
        exit;
    }
    
    $action = $_POST['action'];
    $pdo = Database::getInstance();
    
    // Vérification du rôle admin pour toutes les actions
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        echo json_encode([
            'success' => false,
            'message' => 'Accès non autorisé'
        ]);
        exit;
    }
    
    switch ($action) {
        case 'dashboard_kpi':
            handleDashboardKPI($pdo);
            break;
            
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Action non reconnue'
            ]);
            break;
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur: ' . $e->getMessage()
    ]);
}

/**
 * Retourne tous les KPI du dashboard
 */
function handleDashboardKPI($pdo) {
    $kpi = [];
    
    // Total clients
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'client'");
    $kpi['total_clients'] = $stmt->fetch()['total'];
    
    // Total datasets
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM datasets WHERE statut = 'actif'");
    $kpi['total_datasets'] = $stmt->fetch()['total'];
    
    // Total commandes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM commandes");
    $kpi['total_commandes'] = $stmt->fetch()['total'];
    
    // Revenue total (somme des commandes livrées ou validées)
    $stmt = $pdo->query("SELECT SUM(total_prix) as total FROM commandes WHERE statut IN ('validée', 'livrée')");
    $kpi['revenue_total'] = $stmt->fetch()['total'] ?? 0;
    
    // Commandes par mois (12 derniers mois)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(date_commande, '%Y-%m') as mois,
            COUNT(*) as nb_commandes,
            SUM(total_prix) as revenue
        FROM commandes
        WHERE date_commande >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(date_commande, '%Y-%m')
        ORDER BY mois ASC
    ");
    $commandesParMois = $stmt->fetchAll();
    
    // Compléter les mois manquants avec des zéros
    $moisData = [];
    for ($i = 11; $i >= 0; $i--) {
        $date = date('Y-m', strtotime("-{$i} months"));
        $moisData[$date] = ['mois' => $date, 'nb_commandes' => 0, 'revenue' => 0];
    }
    
    foreach ($commandesParMois as $row) {
        $moisData[$row['mois']] = $row;
    }
    
    $kpi['commandes_par_mois'] = array_values($moisData);
    
    // Tickets par statut
    $stmt = $pdo->query("
        SELECT statut, COUNT(*) as count
        FROM tickets
        GROUP BY statut
    ");
    $ticketsParStatut = $stmt->fetchAll();
    
    // S'assurer que tous les statuts sont présents
    $statuts = ['ouvert', 'en_cours', 'résolu', 'fermé'];
    $ticketsData = [];
    foreach ($statuts as $statut) {
        $ticketsData[$statut] = ['statut' => $statut, 'count' => 0];
    }
    
    foreach ($ticketsParStatut as $row) {
        $ticketsData[$row['statut']] = $row;
    }
    
    $kpi['tickets_par_statut'] = array_values($ticketsData);
    
    // Top 5 datasets les plus vendus
    $stmt = $pdo->query("
        SELECT 
            d.id,
            d.titre,
            d.categorie,
            d.prix,
            d.image_thumbnail,
            COUNT(lc.id) as nb_ventes,
            SUM(lc.quantite) as total_quantite,
            SUM(lc.prix_unitaire * lc.quantite) as revenue_total
        FROM datasets d
        LEFT JOIN lignes_commande lc ON d.id = lc.dataset_id
        LEFT JOIN commandes c ON lc.commande_id = c.id
        WHERE d.statut = 'actif' AND c.statut IN ('validée', 'livrée')
        GROUP BY d.id
        ORDER BY total_quantite DESC
        LIMIT 5
    ");
    $kpi['top_datasets'] = $stmt->fetchAll();
    
    // Nouveaux clients de la semaine
    $stmt = $pdo->query("
        SELECT COUNT(*) as total
        FROM utilisateurs
        WHERE role = 'client' 
        AND date_inscription >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $kpi['nouveaux_clients_semaine'] = $stmt->fetch()['total'];
    
    echo json_encode([
        'success' => true,
        'kpi' => $kpi
    ]);
}
