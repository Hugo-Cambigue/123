<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

/**
 * INDEX.PHP — Point d'entrée unique de l'application
 */

// Démarrer la session sécurisée
require_once __DIR__ . '/includes/auth.php';
startSecureSession();

// Charger les contrôleurs
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ProjectController.php';
require_once __DIR__ . '/controllers/TaskController.php';
require_once __DIR__ . '/controllers/AdminController.php';

// Instancier les contrôleurs
$authController    = new AuthController();
$projectController = new ProjectController();
$taskController    = new TaskController();
$adminController   = new AdminController();

// Routeur
$action = $_GET['action'] ?? 'home';

switch ($action) {
    case 'home':
        if (isLoggedIn()) {
            header('Location: index.php?action=dashboard');
        } else {
            header('Location: index.php?action=login');
        }
        exit();

    case 'login':
        $authController->showLogin();
        break;

    case 'do_login':
        $authController->login();
        break;

    case 'register':
        $authController->showRegister();
        break;

    case 'do_register':
        $authController->register();
        break;

    case 'logout':
        $authController->logout();
        break;

    case 'dashboard':
        $projectController->dashboard();
        break;

    case 'projects':
        $projectController->projects();
        break;

    case 'create_project':
        $projectController->createProject();
        break;

    case 'update_project':
        $projectController->updateProject();
        break;

    case 'delete_project':
        $projectController->deleteProject();
        break;

    case 'board':
        $projectController->board();
        break;

    case 'task':
        $taskController->show();
        break;

    case 'create_task':
        $taskController->create();
        break;

    case 'update_task':
        $taskController->update();
        break;

    case 'delete_task':
        $taskController->delete();
        break;

    case 'change_status':
        $taskController->changeStatus();
        break;

    case 'add_comment':
        $taskController->addComment();
        break;

    case 'toggle_label':
        $taskController->toggleLabel();
        break;

    case 'members':
        $projectController->members();
        break;

    case 'add_member':
        $projectController->addMember();
        break;

    case 'remove_member':
        $projectController->removeMember();
        break;

    case 'notifications':
        $projectController->notifications();
        break;

    case 'mark_read':
        $projectController->markNotificationRead();
        break;

    case 'mark_all_read':
        $projectController->markAllNotificationsRead();
        break;

    case 'admin':
        $adminController->index();
        break;

    case 'change_role':
        $adminController->changeUserRole();
        break;

    case 'delete_user':
        $adminController->deleteUser();
        break;

    default:
        header('Location: index.php?action=home');
        exit();
}