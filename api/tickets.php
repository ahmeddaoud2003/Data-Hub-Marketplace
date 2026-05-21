<?php
/**
 * Data-Hub - API de gestion des tickets
 * Gère create, get_user_tickets, get_all, update_status avec upload de fichiers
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
    
    switch ($action) {
        case 'create':
            handleCreateTicket($pdo);
            break;
            
        case 'get_user_tickets':
            handleGetUserTickets($pdo);
            break;
            
        case 'get_all':
            handleGetAllTickets($pdo);
            break;
            
        case 'update_status':
            handleUpdateStatus($pdo);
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
 * Crée un nouveau ticket avec upload de fichier
 */
function handleCreateTicket($pdo) {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Non authentifié']);
        return;
    }

    $clientId = $_SESSION['user_id'];
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $typeService = trim($_POST['type_service']);
    $priorite = $_POST['priorite'] ?? 'normale';
    $fichierJoint = null;

    // --- GESTION DE L'UPLOAD ---
    if (isset($_FILES['fichier_joint']) && $_FILES['fichier_joint']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['fichier_joint'];
        $allowedExtensions = ['csv', 'xlsx', 'pdf', 'zip', 'jpg', 'jpeg', 'png'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        // Vérifier l'extension
        if (!in_array($extension, $allowedExtensions)) {
            echo json_encode(['success' => false, 'message' => 'Format de fichier non autorisé']);
            return;
        }

        // Vérifier la taille (10 Mo max)
        if ($file['size'] > 10 * 1024 * 1024) {
            echo json_encode(['success' => false, 'message' => 'Fichier trop lourd (10Mo max)']);
            return;
        }

        // Créer le dossier s'il n'existe pas
        $uploadDir = '../uploads/tickets/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Nom unique pour le fichier
        $fichierJoint = uniqid('ticket_') . '.' . $extension;
        move_uploaded_file($file['tmp_name'], $uploadDir . $fichierJoint);
    }

    // --- INSERTION BDD ---
    try {
        $stmt = $pdo->prepare("
            INSERT INTO tickets (client_id, titre, description, type_service, statut, priorite, date_creation, fichier_joint)
            VALUES (:client_id, :titre, :description, :type_service, 'ouvert', :priorite, NOW(), :fichier_joint)
        ");
        
        $stmt->execute([
            'client_id' => $clientId,
            'titre' => $titre,
            'description' => $description,
            'type_service' => $typeService,
            'priorite' => $priorite,
            'fichier_joint' => $fichierJoint
        ]);

        echo json_encode(['success' => true, 'message' => 'Ticket créé avec succès']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur BDD : ' . $e->getMessage()]);
    }
}

/**
 * Récupère les tickets de l'utilisateur connecté
 */
function handleGetUserTickets($pdo) {
    // Vérification de la session
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Non authentifié'
        ]);
        return;
    }
    
    $clientId = $_SESSION['user_id'];
    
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
    $stmt->execute(['client_id' => $clientId]);
    $tickets = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'tickets' => $tickets
    ]);
}

/**
 * Récupère tous les tickets (admin only)
 */
function handleGetAllTickets($pdo) {
    // Vérification de la session et du rôle admin
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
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
    
    // Récupération des filtres
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : '';
    $priorite = isset($_POST['priorite']) ? trim($_POST['priorite']) : '';
    
    // Construction de la requête
    $sql = "
        SELECT 
            t.id,
            t.client_id,
            t.titre,
            t.description,
            t.type_service,
            t.statut,
            t.priorite,
            t.date_creation,
            t.date_resolution,
            t.fichier_joint,
            u.nom as client_nom,
            u.prenom as client_prenom,
            u.email as client_email
        FROM tickets t
        LEFT JOIN utilisateurs u ON t.client_id = u.id
    ";
    
    $params = [];
    $whereConditions = [];
    
    if (!empty($statut)) {
        $whereConditions[] = "t.statut = :statut";
        $params['statut'] = $statut;
    }
    
    if (!empty($priorite)) {
        $whereConditions[] = "t.priorite = :priorite";
        $params['priorite'] = $priorite;
    }
    
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(' AND ', $whereConditions);
    }
    
    $sql .= " ORDER BY t.date_creation DESC LIMIT :limit OFFSET :offset";
    
    // Comptage du total
    $countSql = "SELECT COUNT(*) as total FROM tickets t";
    $countParams = [];
    $countWhereConditions = [];
    
    if (!empty($statut)) {
        $countWhereConditions[] = "statut = :statut";
        $countParams['statut'] = $statut;
    }
    
    if (!empty($priorite)) {
        $countWhereConditions[] = "priorite = :priorite";
        $countParams['priorite'] = $priorite;
    }
    
    if (!empty($countWhereConditions)) {
        $countSql .= " WHERE " . implode(' AND ', $countWhereConditions);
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
    $tickets = $stmt->fetchAll();
    
    // Calcul du nombre total de pages
    $totalPages = ceil($total / $limit);
    
    echo json_encode([
        'success' => true,
        'tickets' => $tickets,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $totalPages
        ]
    ]);
}

/**
 * Met à jour le statut d'un ticket (admin only)
 */
function handleUpdateStatus($pdo) {
    // Vérification de la session et du rôle admin
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        echo json_encode([
            'success' => false,
            'message' => 'Accès non autorisé'
        ]);
        return;
    }
    
    // Validation des données
    if (!isset($_POST['ticket_id']) || empty($_POST['ticket_id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'ID du ticket requis'
        ]);
        return;
    }
    
    if (!isset($_POST['statut']) || empty($_POST['statut'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Statut requis'
        ]);
        return;
    }
    
    $ticketId = intval($_POST['ticket_id']);
    $nouveauStatut = trim($_POST['statut']);
    
    // Validation du statut
    $allowedStatuts = ['ouvert', 'en_cours', 'résolu', 'fermé'];
    if (!in_array($nouveauStatut, $allowedStatuts)) {
        echo json_encode([
            'success' => false,
            'message' => 'Statut invalide'
        ]);
        return;
    }
    
    // Mise à jour du statut
    try {
        $sql = "UPDATE tickets SET statut = :statut";
        $params = ['statut' => $nouveauStatut, 'ticket_id' => $ticketId];
        
        // Si le statut est résolu ou fermé, on met à jour la date de résolution
        if ($nouveauStatut === 'résolu' || $nouveauStatut === 'fermé') {
            $sql .= ", date_resolution = NOW()";
        }
        
        $sql .= " WHERE id = :ticket_id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        if ($stmt->rowCount() === 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Ticket introuvable'
            ]);
            return;
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Statut mis à jour avec succès'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour du statut: ' . $e->getMessage()
        ]);
    }
}
