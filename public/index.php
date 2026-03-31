<?php
error_reporting(E_ALL);
ini_set('display_errors',1);
/**
 * ============================================================================
 * INDEX.PHP — Point d'entrée unique de l'application (Front Controller)
 * ============================================================================
 * 
 * Ce fichier est le SEUL point d'entrée de l'application.
 * Toutes les requêtes HTTP passent par ici.
 * 
 * FONCTIONNEMENT :
 *   1. L'URL contient un paramètre "action" (ex: index.php?action=login)
 *   2. Ce fichier détermine quel contrôleur et quelle méthode appeler
 *   3. Le contrôleur traite la requête et affiche la vue
 * 
 * POURQUOI UN POINT D'ENTRÉE UNIQUE ?
 *   - Centralise la gestion des requêtes
 *   - Facilite la sécurité (vérification de session à un seul endroit)
 *   - Permet d'ajouter facilement de nouvelles routes
 *   - Pattern MVC simplifié (pas besoin de framework)
 * 
 * UTILISATION SUR WAMPSERVER :
 *   1. Placer le dossier du projet dans C:\wamp64\www\
 *   2. Accéder via http://localhost/kanban-app/public/index.php
 *   3. Ou configurer un VirtualHost pour http://kanban.local/
 * 
 * ROUTES DISPONIBLES :
 *   - (vide/home)    : Page d'accueil (redirige vers login ou dashboard)
 *   - login          : Affiche le formulaire de connexion
 *   - do_login       : Traite la connexion (POST)
 *   - register       : Affiche le formulaire d'inscription
 *   - do_register    : Traite l'inscription (POST)
 *   - logout         : Déconnexion (POST)
 *   - dashboard      : Tableau de bord
 *   - projects       : Liste des projets
 *   - create_project : Crée un projet (POST)
 *   - update_project : Met à jour un projet (POST)
 *   - delete_project : Supprime un projet (POST)
 *   - board          : Affiche le board Kanban
 *   - task           : Détail d'une tâche
 *   - create_task    : Crée une tâche (POST)
 *   - update_task    : Met à jour une tâche (POST)
 *   - delete_task    : Supprime une tâche (POST)
 *   - change_status  : Change le statut d'une tâche (POST)
 *   - add_comment    : Ajoute un commentaire (POST)
 *   - toggle_label   : Ajoute/retire un label (POST)
 *   - members        : Gestion des membres
 *   - add_member     : Ajoute un membre (POST)
 *   - remove_member  : Retire un membre (POST)
 *   - notifications  : Page des notifications
 *   - mark_read      : Marque une notification comme lue (POST)
 *   - mark_all_read  : Marque toutes les notifications comme lues (POST)
 *   - admin          : Panneau d'administration
 *   - change_role    : Change le rôle d'un utilisateur (POST)
 *   - delete_user    : Supprime un utilisateur (POST)
 * 
 * ============================================================================
 */

// ============================================================================
// INITIALISATION
// ============================================================================

// Démarrer la session sécurisée
require_once __DIR__ . '/../includes/auth.php';
startSecureSession();

// Charger les contrôleurs
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/ProjectController.php';
require_once __DIR__ . '/../controllers/TaskController.php';
require_once __DIR__ . '/../controllers/AdminController.php';

// Instancier les contrôleurs
$authController    = new AuthController();
$projectController = new ProjectController();
$taskController    = new TaskController();
$adminController   = new AdminController();

// ============================================================================
// ROUTEUR
// ============================================================================
// Récupérer l'action demandée depuis le paramètre GET "action".
// Si aucune action n'est spécifiée, on redirige vers la page d'accueil.
// ============================================================================

$action = $_GET['action'] ?? 'home';

// Tableau de correspondance : action → [contrôleur, méthode]
// Ce tableau sert de "carte" pour diriger chaque action vers le bon code.
switch ($action) {
    // ============================================================
    // ROUTES D'AUTHENTIFICATION
    // ============================================================
    
    case 'home':
        // Page d'accueil : redirige selon l'état de connexion
        if (isLoggedIn()) {
            header('Location: index.php?action=dashboard');
        } else {
            header('Location: index.php?action=login');
        }
        exit();
        break;

    case 'login':
        // Affiche le formulaire de connexion
        $authController->showLogin();
        break;

    case 'do_login':
        // Traite la soumission du formulaire de connexion (POST)
        $authController->login();
        break;

    case 'register':
        // Affiche le formulaire d'inscription
        $authController->showRegister();
        break;

    case 'do_register':
        // Traite la soumission du formulaire d'inscription (POST)
        $authController->register();
        break;

    case 'logout':
        // Déconnexion de l'utilisateur (POST recommandé)
        $authController->logout();
        break;

    // ============================================================
    // ROUTES DU TABLEAU DE BORD ET DES PROJETS
    // ============================================================

    case 'dashboard':
        // Affiche le tableau de bord principal
        $projectController->dashboard();
        break;

    case 'projects':
        // Liste des projets de l'utilisateur
        $projectController->projects();
        break;

    case 'create_project':
        // Crée un nouveau projet (POST)
        $projectController->createProject();
        break;

    case 'update_project':
        // Met à jour un projet existant (POST)
        $projectController->updateProject();
        break;

    case 'delete_project':
        // Supprime un projet (POST, avec confirmation)
        $projectController->deleteProject();
        break;

    // ============================================================
    // ROUTES DU BOARD KANBAN
    // ============================================================

    case 'board':
        // Affiche le board Kanban d'un projet
        $projectController->board();
        break;

    case 'create_column':
    $projectController->createColumn();
    break;

    case 'update_column':
        $projectController->updateColumn();
        break;

    case 'delete_column':
        $projectController->deleteColumn();
        break;

    // ============================================================
    // ROUTES DES TÂCHES
    // ============================================================

    case 'task':
        // Affiche le détail d'une tâche
        $taskController->show();
        break;

    case 'create_task':
        // Crée une nouvelle tâche (POST)
        $taskController->create();
        break;

    case 'update_task':
        // Met à jour une tâche existante (POST)
        $taskController->update();
        break;

    case 'delete_task':
        // Supprime une tâche (POST)
        $taskController->delete();
        break;

    case 'change_status':
        // Change le statut d'une tâche (avancer/reculer dans le workflow)
        // C'est l'action clé du Kanban sans JavaScript
        $taskController->changeStatus();
        break;

    case 'add_comment':
        // Ajoute un commentaire à une tâche (POST)
        $taskController->addComment();
        break;

    case 'toggle_label':
        // Ajoute ou retire un label d'une tâche (POST)
        $taskController->toggleLabel();
        break;

    // ============================================================
    // ROUTES DES MEMBRES
    // ============================================================

    case 'members':
        // Affiche la page de gestion des membres d'un projet
        $projectController->members();
        break;

    case 'add_member':
        // Ajoute un membre à un projet (POST)
        $projectController->addMember();
        break;

    case 'remove_member':
        // Retire un membre d'un projet (POST)
        $projectController->removeMember();
        break;

    // ============================================================
    // ROUTES DES NOTIFICATIONS
    // ============================================================

    case 'notifications':
        // Affiche la page des notifications
        $projectController->notifications();
        break;

    case 'mark_read':
        // Marque une notification comme lue (POST)
        $projectController->markNotificationRead();
        break;

    case 'mark_all_read':
        // Marque toutes les notifications comme lues (POST)
        $projectController->markAllNotificationsRead();
        break;

    // ============================================================
    // ROUTES D'ADMINISTRATION
    // ============================================================

    case 'admin':
        // Affiche le panneau d'administration (admin seulement)
        $adminController->index();
        break;

    case 'change_role':
        // Change le rôle d'un utilisateur (POST, admin seulement)
        $adminController->changeUserRole();
        break;

    case 'delete_user':
        // Supprime un utilisateur (POST, admin seulement)
        $adminController->deleteUser();
        break;
    case 'update_project_date':
    $adminController->updateProjectDate();
    break;

    case 'export_users':
        $adminController->exportUsers();
        break;

    case 'export_projects':
        $adminController->exportProjects();
        break;

    case 'settings':
        $adminController->settings();
        break;

    case 'update_settings':
        $adminController->updateSettings();
        break;

    // ============================================================
    // ROUTE PAR DÉFAUT (404)
    // ============================================================

    default:
        // Action non reconnue → rediriger vers l'accueil
        header('Location: index.php?action=home');
        exit();
        break;
}
