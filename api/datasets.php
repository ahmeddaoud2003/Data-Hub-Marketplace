<?php
error_reporting(0); 
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once 'middleware.php';

// Securing the endpoint
require_auth();

try {
    $pdo = Database::getInstance();
    $action = $_POST['action'] ?? '';

    if ($action === 'get_all') {
        $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
        $limit = 9;
        $offset = ($page - 1) * $limit;
        
        $params = [];
        $sql = "SELECT * FROM datasets WHERE statut = 'actif'";

        // Filtre Catégorie
        if (!empty($_POST['categorie'])) {
            $sql .= " AND categorie = :cat";
            $params['cat'] = $_POST['categorie'];
        }

        // Filtre Recherche
        if (!empty($_POST['search'])) {
            $sql .= " AND (titre LIKE :s OR description LIKE :s)";
            $params['s'] = '%' . $_POST['search'] . '%';
        }

        // FIXED: ADDED PRICE FILTER HERE
        if (!empty($_POST['prix_max'])) {
            $sql .= " AND prix <= :pmax";
            $params['pmax'] = floatval($_POST['prix_max']);
        }

        // Requête pour compter le total
        $countSql = str_replace("*", "COUNT(*)", $sql);
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        // Requête finale
        $sql .= " ORDER BY date_ajout DESC LIMIT $limit OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $datasets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true, 
            'datasets' => $datasets,
            'pagination' => [
                'page' => $page,
                'total_pages' => ceil($total / $limit)
            ]
        ]);

    } elseif ($action === 'get_categories') {
        $stmt = $pdo->query("SELECT DISTINCT categorie, COUNT(*) as count FROM datasets GROUP BY categorie");
        echo json_encode(['success' => true, 'categories' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur SQL : ' . $e->getMessage()]);
}