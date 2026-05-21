<?php
/**
 * Data-Hub - API admin pour la gestion des datasets
 * CRUD complet avec upload de fichiers CSV et images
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
        case 'get_all':
            handleGetAll($pdo);
            break;
            
        case 'create':
            handleCreate($pdo);
            break;
            
        case 'update':
            handleUpdate($pdo);
            break;
            
        case 'delete':
            handleDelete($pdo);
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
 * Récupère tous les datasets avec pagination et filtres
 */
function handleGetAll($pdo) {
    // Récupération des paramètres de pagination
    $page = isset($_POST['page']) ? max(1, intval($_POST['page'])) : 1;
    $limit = isset($_POST['limit']) ? max(1, min(50, intval($_POST['limit']))) : 20;
    $offset = ($page - 1) * $limit;
    
    // Récupération des filtres
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : '';
    $categorie = isset($_POST['categorie']) ? trim($_POST['categorie']) : '';
    $search = isset($_POST['search']) ? trim($_POST['search']) : '';
    
    // Construction de la requête
    $sql = "
        SELECT 
            d.*,
            u.nom as vendeur_nom,
            u.prenom as vendeur_prenom,
            COUNT(lc.id) as nb_ventes
        FROM datasets d
        LEFT JOIN utilisateurs u ON d.vendeur_id = u.id
        LEFT JOIN lignes_commande lc ON d.id = lc.dataset_id
    ";
    
    $params = [];
    $whereConditions = [];
    
    if (!empty($statut)) {
        $whereConditions[] = "d.statut = :statut";
        $params['statut'] = $statut;
    }
    
    if (!empty($categorie)) {
        $whereConditions[] = "d.categorie = :categorie";
        $params['categorie'] = $categorie;
    }
    
    if (!empty($search)) {
        $whereConditions[] = "(d.titre LIKE :search OR d.description LIKE :search)";
        $params['search'] = '%' . $search . '%';
    }
    
    if (!empty($whereConditions)) {
        $sql .= " WHERE " . implode(' AND ', $whereConditions);
    }
    
    $sql .= " GROUP BY d.id ORDER BY d.date_ajout DESC LIMIT :limit OFFSET :offset";
    
    // Comptage du total
    $countSql = "SELECT COUNT(*) as total FROM datasets d";
    $countParams = [];
    $countWhereConditions = [];
    
    if (!empty($statut)) {
        $countWhereConditions[] = "statut = :statut";
        $countParams['statut'] = $statut;
    }
    
    if (!empty($categorie)) {
        $countWhereConditions[] = "categorie = :categorie";
        $countParams['categorie'] = $categorie;
    }
    
    if (!empty($search)) {
        $countWhereConditions[] = "(titre LIKE :search OR description LIKE :search)";
        $countParams['search'] = '%' . $search . '%';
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
    $datasets = $stmt->fetchAll();
    
    // Calcul du nombre total de pages
    $totalPages = ceil($total / $limit);
    
    echo json_encode([
        'success' => true,
        'datasets' => $datasets,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $totalPages
        ]
    ]);
}

/**
 * Crée un nouveau dataset avec upload de fichiers
 */
function handleCreate($pdo) {
    // Validation des données
    $requiredFields = ['titre', 'description', 'prix', 'categorie', 'nb_lignes', 'taille_mo'];
    foreach ($requiredFields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            echo json_encode([
                'success' => false,
                'message' => "Le champ {$field} est requis"
            ]);
            return;
        }
    }
    
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $prix = floatval($_POST['prix']);
    $categorie = trim($_POST['categorie']);
    $nbLignes = intval($_POST['nb_lignes']);
    $tailleMo = floatval($_POST['taille_mo']);
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : 'actif';
    
    // Validation du prix
    if ($prix < 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Le prix doit être positif'
        ]);
        return;
    }
    
    // Validation du statut
    $allowedStatuts = ['actif', 'inactif', 'en_revision'];
    if (!in_array($statut, $allowedStatuts)) {
        echo json_encode([
            'success' => false,
            'message' => 'Statut invalide'
        ]);
        return;
    }
    
    // Upload du fichier CSV
    $fichierCsv = null;
    if (isset($_FILES['fichier_csv']) && $_FILES['fichier_csv']['error'] === UPLOAD_ERR_OK) {
        $result = handleFileUpload($_FILES['fichier_csv'], ['csv'], '../uploads/datasets/', 50 * 1024 * 1024);
        if (!$result['success']) {
            echo json_encode([
                'success' => false,
                'message' => $result['message']
            ]);
            return;
        }
        $fichierCsv = $result['filename'];
    }
    
    // Upload de l'image thumbnail
    $imageThumbnail = null;
    if (isset($_FILES['image_thumbnail']) && $_FILES['image_thumbnail']['error'] === UPLOAD_ERR_OK) {
        $result = handleFileUpload($_FILES['image_thumbnail'], ['jpg', 'jpeg', 'png', 'webp'], '../uploads/thumbnails/', 5 * 1024 * 1024);
        if (!$result['success']) {
            // Supprimer le CSV si l'upload de l'image échoue
            if ($fichierCsv && file_exists('../uploads/datasets/' . $fichierCsv)) {
                unlink('../uploads/datasets/' . $fichierCsv);
            }
            echo json_encode([
                'success' => false,
                'message' => $result['message']
            ]);
            return;
        }
        $imageThumbnail = $result['filename'];
    }
    
    // Insertion du dataset
    try {
        $stmt = $pdo->prepare("
            INSERT INTO datasets (titre, description, prix, categorie, fichier_csv, image_thumbnail, taille_mo, nb_lignes, vendeur_id, date_ajout, statut)
            VALUES (:titre, :description, :prix, :categorie, :fichier_csv, :image_thumbnail, :taille_mo, :nb_lignes, :vendeur_id, NOW(), :statut)
        ");
        
        $stmt->execute([
            'titre' => $titre,
            'description' => $description,
            'prix' => $prix,
            'categorie' => $categorie,
            'fichier_csv' => $fichierCsv,
            'image_thumbnail' => $imageThumbnail,
            'taille_mo' => $tailleMo,
            'nb_lignes' => $nbLignes,
            'vendeur_id' => $_SESSION['user_id'],
            'statut' => $statut
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Dataset créé avec succès',
            'dataset_id' => $pdo->lastInsertId()
        ]);
        
    } catch (PDOException $e) {
        // Suppression des fichiers uploadés en cas d'erreur
        if ($fichierCsv && file_exists('../uploads/datasets/' . $fichierCsv)) {
            unlink('../uploads/datasets/' . $fichierCsv);
        }
        if ($imageThumbnail && file_exists('../uploads/thumbnails/' . $imageThumbnail)) {
            unlink('../uploads/thumbnails/' . $imageThumbnail);
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la création du dataset: ' . $e->getMessage()
        ]);
    }
}

/**
 * Met à jour un dataset existant
 */
function handleUpdate($pdo) {
    // Validation de l'ID
    if (!isset($_POST['id']) || empty($_POST['id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'ID du dataset requis'
        ]);
        return;
    }
    
    $datasetId = intval($_POST['id']);
    
    // Récupération du dataset actuel
    $stmt = $pdo->prepare("SELECT * FROM datasets WHERE id = :id");
    $stmt->execute(['id' => $datasetId]);
    $dataset = $stmt->fetch();
    
    if (!$dataset) {
        echo json_encode([
            'success' => false,
            'message' => 'Dataset introuvable'
        ]);
        return;
    }
    
    // Validation des données
    $requiredFields = ['titre', 'description', 'prix', 'categorie', 'nb_lignes', 'taille_mo'];
    foreach ($requiredFields as $field) {
        if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
            echo json_encode([
                'success' => false,
                'message' => "Le champ {$field} est requis"
            ]);
            return;
        }
    }
    
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $prix = floatval($_POST['prix']);
    $categorie = trim($_POST['categorie']);
    $nbLignes = intval($_POST['nb_lignes']);
    $tailleMo = floatval($_POST['taille_mo']);
    $statut = isset($_POST['statut']) ? trim($_POST['statut']) : $dataset['statut'];
    
    // Validation du statut
    $allowedStatuts = ['actif', 'inactif', 'en_revision'];
    if (!in_array($statut, $allowedStatuts)) {
        echo json_encode([
            'success' => false,
            'message' => 'Statut invalide'
        ]);
        return;
    }
    
    // Upload du nouveau fichier CSV si fourni
    $fichierCsv = $dataset['fichier_csv'];
    if (isset($_FILES['fichier_csv']) && $_FILES['fichier_csv']['error'] === UPLOAD_ERR_OK) {
        $result = handleFileUpload($_FILES['fichier_csv'], ['csv'], '../uploads/datasets/', 50 * 1024 * 1024);
        if (!$result['success']) {
            echo json_encode([
                'success' => false,
                'message' => $result['message']
            ]);
            return;
        }
        
        // Supprimer l'ancien fichier
        if ($dataset['fichier_csv'] && file_exists('../uploads/datasets/' . $dataset['fichier_csv'])) {
            unlink('../uploads/datasets/' . $dataset['fichier_csv']);
        }
        
        $fichierCsv = $result['filename'];
    }
    
    // Upload de la nouvelle image thumbnail si fournie
    $imageThumbnail = $dataset['image_thumbnail'];
    if (isset($_FILES['image_thumbnail']) && $_FILES['image_thumbnail']['error'] === UPLOAD_ERR_OK) {
        $result = handleFileUpload($_FILES['image_thumbnail'], ['jpg', 'jpeg', 'png', 'webp'], '../uploads/thumbnails/', 5 * 1024 * 1024);
        if (!$result['success']) {
            // Supprimer le nouveau CSV si l'upload de l'image échoue
            if ($fichierCsv !== $dataset['fichier_csv'] && file_exists('../uploads/datasets/' . $fichierCsv)) {
                unlink('../uploads/datasets/' . $fichierCsv);
            }
            echo json_encode([
                'success' => false,
                'message' => $result['message']
            ]);
            return;
        }
        
        // Supprimer l'ancienne image
        if ($dataset['image_thumbnail'] && file_exists('../uploads/thumbnails/' . $dataset['image_thumbnail'])) {
            unlink('../uploads/thumbnails/' . $dataset['image_thumbnail']);
        }
        
        $imageThumbnail = $result['filename'];
    }
    
    // Mise à jour du dataset
    try {
        $stmt = $pdo->prepare("
            UPDATE datasets 
            SET titre = :titre, 
                description = :description, 
                prix = :prix, 
                categorie = :categorie, 
                fichier_csv = :fichier_csv, 
                image_thumbnail = :image_thumbnail, 
                taille_mo = :taille_mo, 
                nb_lignes = :nb_lignes, 
                statut = :statut
            WHERE id = :id
        ");
        
        $stmt->execute([
            'titre' => $titre,
            'description' => $description,
            'prix' => $prix,
            'categorie' => $categorie,
            'fichier_csv' => $fichierCsv,
            'image_thumbnail' => $imageThumbnail,
            'taille_mo' => $tailleMo,
            'nb_lignes' => $nbLignes,
            'statut' => $statut,
            'id' => $datasetId
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Dataset mis à jour avec succès'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la mise à jour du dataset: ' . $e->getMessage()
        ]);
    }
}

/**
 * Supprime un dataset
 */
function handleDelete($pdo) {
    // Validation de l'ID
    if (!isset($_POST['id']) || empty($_POST['id'])) {
        echo json_encode([
            'success' => false,
            'message' => 'ID du dataset requis'
        ]);
        return;
    }
    
    $datasetId = intval($_POST['id']);
    
    // Récupération du dataset
    $stmt = $pdo->prepare("SELECT * FROM datasets WHERE id = :id");
    $stmt->execute(['id' => $datasetId]);
    $dataset = $stmt->fetch();
    
    if (!$dataset) {
        echo json_encode([
            'success' => false,
            'message' => 'Dataset introuvable'
        ]);
        return;
    }
    
    // Suppression des fichiers physiques
    if ($dataset['fichier_csv'] && file_exists('../uploads/datasets/' . $dataset['fichier_csv'])) {
        unlink('../uploads/datasets/' . $dataset['fichier_csv']);
    }
    
    if ($dataset['image_thumbnail'] && file_exists('../uploads/thumbnails/' . $dataset['image_thumbnail'])) {
        unlink('../uploads/thumbnails/' . $dataset['image_thumbnail']);
    }
    
    // Suppression du dataset de la base de données
    try {
        $stmt = $pdo->prepare("DELETE FROM datasets WHERE id = :id");
        $stmt->execute(['id' => $datasetId]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Dataset supprimé avec succès'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la suppression du dataset: ' . $e->getMessage()
        ]);
    }
}

/**
 * Gère l'upload d'un fichier
 */
function handleFileUpload($file, $allowedExtensions, $uploadDir, $maxSize) {
    // Vérification de la taille
    if ($file['size'] > $maxSize) {
        return [
            'success' => false,
            'message' => 'Le fichier dépasse la taille maximale de ' . ($maxSize / 1024 / 1024) . 'MB'
        ];
    }
    
    // Vérification de l'extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions)) {
        return [
            'success' => false,
            'message' => 'Extension de fichier non autorisée. Formats acceptés: ' . implode(', ', $allowedExtensions)
        ];
    }
    
    // Création du répertoire d'upload si nécessaire
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Génération d'un nom de fichier unique
    $fileName = uniqid('file_') . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // Déplacement du fichier
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        return [
            'success' => false,
            'message' => 'Erreur lors de l\'upload du fichier'
        ];
    }
    
    return [
        'success' => true,
        'filename' => $fileName
    ];
}
