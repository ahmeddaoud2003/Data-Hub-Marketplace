<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');

ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

$action = $_POST['action'] ?? '';

try {
    $pdo = Database::getInstance();

    if ($action === 'register') {
        $nom    = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $mdp    = $_POST['password'] ?? $_POST['mot_de_passe'] ?? '';

        if (!$nom || !$prenom || !$email || !$mdp) {
            echo json_encode(['success' => false, 'message' => 'Tous les champs sont obligatoires.']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Email invalide.']);
            exit;
        }
        if (strlen($mdp) < 8) {
            echo json_encode(['success' => false, 'message' => 'Le mot de passe doit contenir au moins 8 caractères.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé.']);
            exit;
        }

        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (:nom, :prenom, :email, :mdp, 'client')");
        $stmt->execute(['nom' => $nom, 'prenom' => $prenom, 'email' => $email, 'mdp' => $hash]);
        echo json_encode(['success' => true, 'message' => 'Inscription réussie !']);

    } elseif ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $mdp   = $_POST['password'] ?? $_POST['mot_de_passe'] ?? '';

        if (!$email || !$mdp) {
            echo json_encode(['success' => false, 'message' => 'Email et mot de passe requis.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($mdp, $user['mot_de_passe'])) {
            echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect.']);
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_nom']  = $user['nom'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['logged_in'] = true;

        echo json_encode([
            'success' => true,
            'message' => 'Connexion réussie !',
            'user'    => ['id' => $user['id'], 'nom' => $user['nom'], 'role' => $user['role']]
        ]);

    } elseif ($action === 'logout') {

        // 1. Clear all session data
        $_SESSION = [];

        // 2. Expire the session cookie in the browser
        if (ini_get("session.use_cookies")) {
            $p = session_get_cookie_params();
            setcookie(
                session_name(), '',
                time() - 86400,          // 1 day in the past = expired
                $p['path'],
                $p['domain'],
                $p['secure'],
                $p['httponly']
            );
        }

        // 3. Destroy server-side session file
        session_destroy();

        // !! DO NOT call session_start() here — that was recreating the cookie !!

        echo json_encode(['success' => true, 'message' => 'Déconnecté.']);

    } elseif ($action === 'check_session') {
        if (
            isset($_SESSION['logged_in']) &&
            $_SESSION['logged_in'] === true &&
            isset($_SESSION['user_id'])
        ) {
            echo json_encode([
                'success' => true,
                'user'    => [
                    'id'   => $_SESSION['user_id'],
                    'nom'  => $_SESSION['user_nom'],
                    'role' => $_SESSION['user_role']
                ]
            ]);
        } else {
            echo json_encode(['success' => false]);
        }

    } else {
        echo json_encode(['success' => false, 'message' => 'Action non reconnue.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur serveur : ' . $e->getMessage()]);
}