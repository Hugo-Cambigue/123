<?php
/**
 * ============================================================================
 * AUTH.PHP — Fonctions d'authentification et gestion des sessions
 * ============================================================================
 * 
 * Ce fichier contient toutes les fonctions liées à l'authentification :
 *   - Démarrage sécurisé des sessions
 *   - Vérification de l'état de connexion
 *   - Récupération des informations de l'utilisateur connecté
 *   - Déconnexion sécurisée
 * 
 * SÉCURITÉ DES SESSIONS :
 *   - Les sessions PHP stockent un identifiant unique côté serveur.
 *   - Le cookie de session ne contient que l'ID de session, pas les données.
 *   - On régénère l'ID de session à la connexion pour éviter le "session fixation".
 *   - Les données sensibles ne sont jamais stockées dans les cookies.
 * 
 * UTILISATION :
 *   require_once __DIR__ . '/../includes/auth.php';
 *   startSecureSession();
 *   if (isLoggedIn()) { ... }
 * 
 * ============================================================================
 */

/**
 * Démarre une session PHP de manière sécurisée.
 * 
 * POURQUOI sécuriser la session ?
 *   - Par défaut, PHP utilise des paramètres de session basiques.
 *   - En configurant les options, on réduit les risques de :
 *     * Vol de session (session hijacking)
 *     * Fixation de session (session fixation)
 *     * Accès non autorisé aux cookies de session
 */
function startSecureSession(): void
{
    // Ne démarrer la session que si elle n'est pas déjà active
    if (session_status() === PHP_SESSION_NONE) {
        // Configuration des paramètres de cookie de session
        session_set_cookie_params([
            'lifetime' => 0,          // Le cookie expire quand le navigateur se ferme
            'path'     => '/',        // Cookie accessible sur tout le site
            'domain'   => '',         // Domaine actuel uniquement
            'secure'   => false,      // false pour développement (true en production HTTPS)
            'httponly'  => true,       // Empêche l'accès au cookie via JavaScript (protection XSS)
            'samesite'  => 'Strict',  // Protection contre les attaques CSRF
        ]);
        
        session_start();
    }
}

/**
 * Vérifie si un utilisateur est actuellement connecté.
 * 
 * La vérification se fait en consultant la session PHP.
 * Si 'user_id' est défini dans $_SESSION, l'utilisateur est connecté.
 * 
 * @return bool true si l'utilisateur est connecté, false sinon
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Récupère l'ID de l'utilisateur connecté.
 * 
 * @return int|null L'ID de l'utilisateur ou null s'il n'est pas connecté
 */
function getCurrentUserId(): ?int
{
    return isLoggedIn() ? (int) $_SESSION['user_id'] : null;
}

/**
 * Récupère le nom d'utilisateur de l'utilisateur connecté.
 * 
 * @return string|null Le nom d'utilisateur ou null
 */
function getCurrentUsername(): ?string
{
    return $_SESSION['username'] ?? null;
}

/**
 * Récupère le rôle global de l'utilisateur connecté.
 * 
 * @return string|null Le rôle ('visitor', 'user', 'admin') ou null
 */
function getCurrentUserRole(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

/**
 * Vérifie si l'utilisateur connecté est un administrateur.
 * 
 * @return bool true si l'utilisateur est admin
 */
function isAdmin(): bool
{
    return getCurrentUserRole() === 'admin';
}

/**
 * Connecte un utilisateur en stockant ses informations dans la session.
 * 
 * SÉCURITÉ : On régénère l'ID de session avec session_regenerate_id()
 * pour prévenir les attaques de fixation de session.
 * 
 * Attaque de fixation de session :
 *   1. L'attaquant obtient un ID de session valide
 *   2. Il force la victime à utiliser cet ID
 *   3. Quand la victime se connecte, l'attaquant partage la même session
 *   → En régénérant l'ID après connexion, l'ancien ID devient invalide.
 * 
 * @param array $user Les données de l'utilisateur depuis la base de données
 */
function loginUser(array $user): void
{
    // Régénérer l'ID de session pour prévenir la fixation de session
    // Le paramètre true supprime l'ancienne session
    session_regenerate_id(true);
    
    // Stocker les informations essentielles de l'utilisateur dans la session
    // On ne stocke JAMAIS le mot de passe dans la session
    $_SESSION['user_id']   = (int) $user['id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

/**
 * Déconnecte l'utilisateur en détruisant complètement la session.
 * 
 * Étapes de déconnexion sécurisée :
 *   1. Vider toutes les variables de session
 *   2. Détruire le cookie de session côté client
 *   3. Détruire la session côté serveur
 */
function logoutUser(): void
{
    // Étape 1 : Vider toutes les variables de session
    $_SESSION = [];
    
    // Étape 2 : Supprimer le cookie de session côté client
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,   // Date dans le passé → le navigateur supprime le cookie
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    
    // Étape 3 : Détruire la session côté serveur
    session_destroy();
}

/**
 * Redirige vers la page de connexion si l'utilisateur n'est pas connecté.
 * 
 * Cette fonction est appelée au début de chaque page protégée.
 * Si l'utilisateur n'est pas authentifié, il est redirigé vers login.php.
 * 
 * IMPORTANT : Après un header('Location: ...'), il faut TOUJOURS appeler exit()
 * pour arrêter l'exécution du script. Sans exit(), le code continue de s'exécuter
 * et pourrait afficher des données protégées.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: index.php?action=login');
        exit();
    }
}

/**
 * Redirige vers la page d'accueil si l'utilisateur n'est pas administrateur.
 * 
 * Double vérification : connecté ET admin.
 */
function requireAdmin(): void
{
    requireLogin();
    if (!isAdmin()) {
        header('Location: index.php?action=dashboard');
        exit();
    }
}
