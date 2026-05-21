<?php
/**
 * Data-Hub - API de gestion du profil utilisateur
 * Gère get_profile, update_profile, get_orders, get_tickets
 */

header('Content-Type: application/json; charset=utf-8');

// Démarrage de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclusion de la configuration de la base de données
require_once '../config/database.php';
require_once 'middleware.php';

// Securing the endpoint
require_auth();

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
    
    // Vérification de la session pour toutes les actions
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Non authentifié'
        ]);
        exit;
    }
    
    $userId = $_SESSION['user_id'];
    
    switch ($action) {
        case 'get_profile':
            handleGetProfile($pdo, $userId);
            break;
            
        case 'update_profile':
            handleUpdateProfile($pdo, $userId);
            break;
            
        case 'get_orders':
            handleGetOrders($pdo, $userId);
            break;
            
        case 'get_tickets':
            handleGetTickets($pdo, $userId);
            break;
            
        case 'get_all_users':
            handleGetAllUsers($pdo);
            break;
            
        case 'update_role':
            handleUpdateRole($pdo);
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
 * Récupère les informations du profil utilisateur
 */
function handleGetProfile($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT id, nom, prenom, email, role, date_inscription, avatar
        FROM utilisateurs
        WHERE id = :id
    ");
    $stmt->execute(['id' => $userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode([
            'success' => false,
            'message' => 'Utilisateur introuvable'
        ]);
        return;
    }
    
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
}

/**
 * Met à jour les informations du profil utilisateur
 */
function handleUpdateProfile($pdo, $userId) {
    // Validation des données
    $allowedFields = ['nom', 'prenom', 'email'];
    $updates = [];
    $params = ['id' => $userId];
    
    foreach ($allowedFields as $field) {
        if (isset($_POST[$field]) && !empty(trim($_POST[$field]))) {
            $value = trim($_POST[$field]);
            
            // Validation spécifique pour l'email
            if ($field === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Format d\'email invalide'
                ]);
                return;
            }
            
            // Vérification de l'unicité de l'email si modifié
            if ($field === 'email') {
                $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email AND id != :id");
                $stmt->execute(['email' => $value, 'id' => $userId]);
                if ($stmt->fetch()) {
                    echo json_encode([
                        'success' => false,
                        'message' => 'Cet email est déjà utilisé'
                    ]);
                    return;
                }
            }
            
            $updates[] = "$field = :$field";
            $params[$field] = $value;
        }
    }
    
    // Gestion du changement de mot de passe
    if (isset($_POST['current_password']) && !empty($_POST['current_password'])) {
        if (!isset($_POST['new_password']) || empty($_POST['new_password'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Le nouveau mot de passe est requis'
            ]);
            return;
        }
        
        // Vérification du mot de passe actuel
        $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        $user = $stmt->fetch();
        
        if (!password_verify($_POST['current_password'], $user['mot_de_passe'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Mot de passe actuel incorrect'
            ]);
            return;
        }
        
        // Validation du nouveau mot de passe
        if (strlen($_POST['new_password']) < 8) {
            echo json_encode([
                'success' => false,
                'message' => 'Le nouveau mot de passe doit contenir au moins 8 caractères'
            ]);
            return;
        }
        
        $updates[] = "mot_de_passe = :mot_de_passe";
        $params['mot_de_passe'] = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    }
    
    if (empty($updates)) {
        echo json_encode([
            'success' => false,
            'message' => 'Aucune donnée à mettre à jour'
        ]);
        return;
    }
    
    // Mise à jour
    $sql = "UPDATE utilisateurs SET " . implode(', ', $updates) . " WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    
    try {
        $stmt->execute($params);
        
        // Mise à jour de la session si l'email a changé
        if (isset($params['email'])) {
            $_SESSION['user_email'] = $params['email'];
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Profil mis à jour avec succès'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
        ]);
    }
}

/**
 * Récupère les commandes de l'utilisateur avec leurs lignes
 */
function handleGetOrders($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT 
            c.id,
            c.date_commande,
            c.statut,
            c.total_prix,
            c.adresse_facturation,
            lc.id as ligne_id,
            lc.quantite,
            lc.prix_unitaire,
            d.id as dataset_id,
            d.titre as dataset_titre,
            d.categorie as dataset_categorie,
            d.image_thumbnail as dataset_thumbnail
        FROM commandes c
        LEFT JOIN lignes_commande lc ON c.id = lc.commande_id
        LEFT JOIN datasets d ON lc.dataset_id = d.id
        WHERE c.client_id = :client_id
        ORDER BY c.date_commande DESC
    ");
    $stmt->execute(['client_id' => $userId]);
    $rows = $stmt->fetchAll();
    
    // Organisation des données par commande
    $orders = [];
    foreach ($rows as $row) {
        $orderId = $row['id'];
        
        if (!isset($orders[$orderId])) {
            $orders[$orderId] = [
                'id' => $row['id'],
                'date_commande' => $row['date_commande'],
                'statut' => $row['statut'],
                'total_prix' => $row['total_prix'],
                'adresse_facturation' => $row['adresse_facturation'],
                'lignes' => []
            ];
        }
        
        if ($row['ligne_id']) {
            $orders[$orderId]['lignes'][] = [
                'id' => $row['ligne_id'],
                'quantite' => $row['quantite'],
                'prix_unitaire' => $row['prix_unitaire'],
                'dataset' => [
                    'id' => $row['dataset_id'],
                    'titre' => $row['dataset_titre'],
                    'categorie' => $row['dataset_categorie'],
                    'thumbnail' => $row['dataset_thumbnail']
                ]
            ];
        }
    }
    
    echo json_encode([
        'success' => true,
        'orders' => array_values($orders)
    ]);
}

/**
 * Récupère les tickets de l'utilisateur
 */
function handleGetTickets($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT 
            id,
            client_id,
            titre,
            description,
            type_service,
            statut,
            priorite,
            date_creation,
            date_resolution,
            fichier_joint
        FROM tickets
        WHERE client_id = :client_id
        ORDER BY date_creation DESC
    ");
    $stmt->execute(['client_id' => $userId]);
    $tickets = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'tickets' => $tickets
    ]);
}

/**
 * Récupère tous les utilisateurs (admin only)
 */
function handleGetAllUsers($pdo) {
    // Vérification du rôle admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        echo json_encode([
            'success' => false,
            'message' => 'Accès non autorisé'
        ]);
        return;
    }
    
    // Récupération des paramètres de pagination
    $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
    $limit = isset($_POST['limit']) ? max(1, min(50, intval($_POST['limit']))) : 20;
    $offset = ($page - 1) * $limit;
    
    // Récupération du filtre de recherche
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    
    // Construction de la requête
    $sql = "
        SELECT 
            u.id,
            u.nom,
            u.prenom,
            u.email,
            u.role,
            u.date_inscription,
            u.avatar,
            COUNT(DISTINCT c.id) as nb_commandes,
            COUNT(DISTINCT t.id) as nb_tickets
        FROM utilisateurs u
        LEFT JOIN commandes c ON u.id = c.client_id
        LEFT JOIN tickets t ON u.id = t.client_id
    ";
    
    $params = [];
    
    if (!empty($search)) {
        $sql .= " WHERE (u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search)";
        $params['search'] = '%' . $search . '%';
    }
    
    $sql .= " GROUP BY u.id ORDER BY u.date_inscription DESC LIMIT :limit OFFSET :offset";
    
    // Comptage du total
    $countSql = "SELECT COUNT(*) as total FROM utilisateurs u";
    $countParams = [];
    
    if (!empty($search)) {
        $countSql .= " WHERE (u.nom LIKE :search OR u.prenom LIKE :search OR u.email LIKE :search)";
        $countParams['search'] = '%' . $search . '%';
    }
    
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($countParams);
    $total = $countStmt->fetch()['total'];
    
    // Exécution de la requête principale
    $stmt = $pdo->prepare($sql);
    
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    // Calcul du nombre total de pages
    $totalPages = ceil($total / $limit);
    
    echo json_encode([
        'success' => true,
        'users' => $users,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $totalPages
        ]
    ]);
}

/**
 * Met à jour le rôle d'un utilisateur (admin only)
 */
function handleUpdateRole($pdo) {
    // Vérification du rôle admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        echo json_encode([
            'success' => false,
            'message' => 'Accès non autorisé'
        ]);
        return;
    }
    
    // Validation des paramètres
    if (!isset($_POST['user_id']) || !isset($_POST['role'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Paramètres manquants'
        ]);
        return;
    }
    
    $userId = intval($_POST['user_id']);
    $role = trim($_POST['role']);
    
    // Validation du rôle
    $allowedRoles = ['admin', 'client'];
    if (!in_array($role, $allowedRoles)) {
        echo json_encode([
            'success' => false,
            'message' => 'Rôle invalide'
        ]);
        return;
    }
    
    // Empêcher de changer son propre rôle
    if ($userId === $_SESSION['user_id']) {
        echo json_encode([
            'success' => false,
            'message' => 'Vous ne pouvez pas changer votre propre rôle'
        ]);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET role = :role WHERE id = :id");
        $stmt->execute(['role' => $role, 'id' => $userId]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode([
                'success' => true,
                'message' => 'Rôle mis à jour avec succès'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Utilisateur introuvable'
            ]);
        }
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
        ]);
    }
}
