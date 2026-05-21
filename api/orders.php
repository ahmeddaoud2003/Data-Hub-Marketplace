<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
require_once 'middleware.php';

// Securing the endpoint
require_auth();

if (!isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'Action non spécifiée']);
    exit;
}

$action = $_POST['action'];
$pdo    = Database::getInstance();

switch ($action) {
    case 'create':         handleCreateOrder($pdo);    break;
    case 'get_user_orders': handleGetUserOrders($pdo); break;
    case 'get_all':        handleGetAllOrders($pdo);   break;
    case 'get_details':    handleGetOrderDetails($pdo); break;
    case 'update_status':  handleUpdateStatus($pdo);   break;
    default:
        echo json_encode(['success' => false, 'message' => 'Action non reconnue']);
}

function handleCreateOrder($pdo) {
    // Session check — log exactly what is in session for debugging
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        echo json_encode([
            'success' => false,
            'message' => 'Session expirée. Veuillez vous reconnecter.',
            'redirect' => 'login.html'
        ]);
        return;
    }

    $clientId = $_SESSION['user_id'];

    $adresse = trim($_POST['adresse_facturation'] ?? '');
    if (empty($adresse)) {
        echo json_encode(['success' => false, 'message' => 'Adresse de facturation requise.']);
        return;
    }

    // Strip any currency text and spaces before checking numeric
    $totalRaw  = str_replace([' ', 'DT', '€', ','], ['', '', '', '.'], $_POST['total_prix'] ?? '');
    $totalPrix = floatval($totalRaw);
    if ($totalPrix <= 0) {
        echo json_encode(['success' => false, 'message' => 'Total invalide : ' . $totalRaw]);
        return;
    }

    $items = $_POST['items'] ?? [];
    if (!is_array($items) || empty($items)) {
        echo json_encode(['success' => false, 'message' => 'Panier vide.']);
        return;
    }

    foreach ($items as $item) {
        if (!isset($item['dataset_id'], $item['quantite'], $item['prix_unitaire'])) {
            echo json_encode(['success' => false, 'message' => 'Données items invalides.']);
            return;
        }
        if (intval($item['quantite']) < 1) {
            echo json_encode(['success' => false, 'message' => 'Quantité invalide.']);
            return;
        }
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO commandes (client_id, date_commande, statut, total_prix, adresse_facturation)
            VALUES (:client_id, NOW(), 'en_attente', :total_prix, :adresse)
        ");
        $stmt->execute([
            'client_id'  => $clientId,
            'total_prix' => $totalPrix,
            'adresse'    => $adresse
        ]);

        $commandeId = $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO lignes_commande (commande_id, dataset_id, quantite, prix_unitaire)
            VALUES (:commande_id, :dataset_id, :quantite, :prix_unitaire)
        ");

        foreach ($items as $item) {
            $stmt->execute([
                'commande_id'  => $commandeId,
                'dataset_id'   => intval($item['dataset_id']),
                'quantite'     => intval($item['quantite']),
                'prix_unitaire'=> floatval($item['prix_unitaire'])
            ]);
        }

        $pdo->commit();
        echo json_encode([
            'success'     => true,
            'message'     => 'Commande créée avec succès',
            'commande_id' => $commandeId
        ]);

    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Erreur DB : ' . $e->getMessage()]);
    }
}

function handleGetUserOrders($pdo) {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Non authentifié']);
        return;
    }

    $stmt = $pdo->prepare("
        SELECT c.id, c.date_commande, c.statut, c.total_prix, c.adresse_facturation,
               lc.id as ligne_id, lc.quantite, lc.prix_unitaire,
               d.id as dataset_id, d.titre as dataset_titre, d.categorie as dataset_categorie
        FROM commandes c
        LEFT JOIN lignes_commande lc ON c.id = lc.commande_id
        LEFT JOIN datasets d ON lc.dataset_id = d.id
        WHERE c.client_id = :client_id
        ORDER BY c.date_commande DESC
    ");
    $stmt->execute(['client_id' => $_SESSION['user_id']]);
    $rows   = $stmt->fetchAll();
    $orders = [];

    foreach ($rows as $row) {
        $oid = $row['id'];
        if (!isset($orders[$oid])) {
            $orders[$oid] = [
                'id'                  => $row['id'],
                'date_commande'       => $row['date_commande'],
                'statut'              => $row['statut'],
                'total_prix'          => $row['total_prix'],
                'adresse_facturation' => $row['adresse_facturation'],
                'lignes'              => []
            ];
        }
        if ($row['ligne_id']) {
            $orders[$oid]['lignes'][] = [
                'quantite'     => $row['quantite'],
                'prix_unitaire'=> $row['prix_unitaire'],
                'dataset'      => [
                    'id'        => $row['dataset_id'],
                    'titre'     => $row['dataset_titre'],
                    'categorie' => $row['dataset_categorie']
                ]
            ];
        }
    }

    echo json_encode(['success' => true, 'orders' => array_values($orders)]);
}

function handleGetAllOrders($pdo) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
        return;
    }

    $page   = max(1, intval($_POST['page'] ?? 1));
    $limit  = max(1, min(50, intval($_POST['limit'] ?? 20)));
    $offset = ($page - 1) * $limit;
    $statut = trim($_POST['statut'] ?? '');

    $where  = $statut ? "WHERE c.statut = :statut" : "";
    $params = $statut ? ['statut' => $statut] : [];

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM commandes c $where");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();

    $sql  = "SELECT c.id, c.date_commande, c.statut, c.total_prix,
                    u.nom as client_nom, u.prenom as client_prenom, u.email as client_email,
                    COUNT(lc.id) as nb_items
             FROM commandes c
             LEFT JOIN utilisateurs u ON c.client_id = u.id
             LEFT JOIN lignes_commande lc ON c.id = lc.commande_id
             $where
             GROUP BY c.id ORDER BY c.date_commande DESC
             LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode([
        'success'    => true,
        'orders'     => $stmt->fetchAll(),
        'pagination' => [
            'page'        => $page,
            'total'       => $total,
            'total_pages' => ceil($total / $limit)
        ]
    ]);
}

function handleGetOrderDetails($pdo) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
        return;
    }

    $orderId = intval($_POST['order_id'] ?? 0);
    if (!$orderId) {
        echo json_encode(['success' => false, 'message' => 'ID de commande requis']);
        return;
    }

    $stmt = $pdo->prepare("
        SELECT c.id, c.date_commande, c.statut, c.total_prix, c.adresse_facturation,
               u.id as client_id, u.nom as client_nom, u.prenom as client_prenom, u.email as client_email
        FROM commandes c
        LEFT JOIN utilisateurs u ON c.client_id = u.id
        WHERE c.id = :order_id
    ");
    $stmt->execute(['order_id' => $orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Commande introuvable']);
        return;
    }

    // Get order items
    $stmt = $pdo->prepare("
        SELECT lc.id, lc.quantite, lc.prix_unitaire,
               d.id as dataset_id, d.titre as dataset_titre, d.categorie as dataset_categorie
        FROM lignes_commande lc
        LEFT JOIN datasets d ON lc.dataset_id = d.id
        WHERE lc.commande_id = :order_id
    ");
    $stmt->execute(['order_id' => $orderId]);
    $items = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'order' => $order,
        'items' => $items
    ]);
}

function handleUpdateStatus($pdo) {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
        return;
    }

    $orderId = intval($_POST['order_id'] ?? 0);
    $newStatus = trim($_POST['status'] ?? '');

    if (!$orderId) {
        echo json_encode(['success' => false, 'message' => 'ID de commande requis']);
        return;
    }

    $allowedStatuses = ['en_attente', 'validée', 'livrée', 'annulée'];
    if (!in_array($newStatus, $allowedStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Statut invalide']);
        return;
    }

    try {
        $stmt = $pdo->prepare("UPDATE commandes SET statut = :status WHERE id = :id");
        $stmt->execute(['status' => $newStatus, 'id' => $orderId]);

        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Statut mis à jour avec succès'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Commande introuvable ou statut identique'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
        ]);
    }
}