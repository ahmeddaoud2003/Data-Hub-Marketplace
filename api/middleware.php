<?php
/**
 * middleware.php
 * Fonctions utilitaires pour sécuriser les endpoints API.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vérifie si l'utilisateur est connecté.
 * Si non, renvoie une erreur JSON et arrête l'exécution.
 */
function require_auth() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Veuillez vous connecter pour continuer.']);
        exit;
    }
}

/**
 * Vérifie si l'utilisateur est un administrateur.
 * Si non, renvoie une erreur JSON et arrête l'exécution.
 */
function require_admin() {
    require_auth();
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'message' => 'Accès restreint aux administrateurs.']);
        exit;
    }
}
