<?php
/**
 * ============================================================================
 * ADMINCONTROLLER.PHP — Contrôleur du panneau d'administration
 * ============================================================================
 * 
 * Gère les fonctionnalités réservées aux administrateurs :
 *   - Tableau de bord admin (statistiques globales)
 *   - Liste et gestion des utilisateurs
 *   - Changement de rôle des utilisateurs
 *   - Suppression d'utilisateurs
 *   - Vue de tous les projets
 * 
 * SÉCURITÉ :
 *   Chaque méthode appelle requireAdmin() qui vérifie :
 *     1. L'utilisateur est connecté (sinon → page de login)
 *     2. L'utilisateur a le rôle 'admin' (sinon → dashboard)
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/Task.php';
require_once __DIR__ . '/../models/Activity.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';

class AdminController
{
    private User $userModel;
    private Project $projectModel;
    private Task $taskModel;
    private Activity $activityModel;
    private Notification $notificationModel;

    public function __construct()
    {
        $this->userModel         = new User();
        $this->projectModel      = new Project();
        $this->taskModel         = new Task();
        $this->activityModel     = new Activity();
        $this->notificationModel = new Notification();
    }

    /**
     * Affiche le panneau d'administration.
     * 
     * Contient :
     *   - Statistiques globales (nombre d'utilisateurs, projets, tâches)
     *   - Liste des utilisateurs avec actions
     *   - Activités récentes
     */
    public function index(): void
    {
        requireAdmin();
        
        $userId = getCurrentUserId();
        
        // Statistiques
        $stats = [
            'users'    => $this->userModel->countAll(),
            'projects' => $this->projectModel->countAll(),
            'tasks'    => $this->taskModel->countAll(),
        ];
        
        // Liste des utilisateurs
        $users = $this->userModel->findAll();
        
        // Liste de tous les projets
        $projects = $this->projectModel->findAll();
        
        // Activités récentes
        $activities = $this->activityModel->findRecent(20);
        
        $unreadCount = $this->notificationModel->countUnread($userId);
        
        require __DIR__ . '/../views/admin.php';
    }

    /**
     * Change le rôle d'un utilisateur (POST).
     * 
     * Un admin ne peut pas changer son propre rôle (protection).
     */
    public function changeUserRole(): void
    {
        requireAdmin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin');
            exit();
        }

        $currentUserId = getCurrentUserId();
        $targetUserId  = (int) ($_POST['user_id'] ?? 0);
        $newRole       = $_POST['role'] ?? '';

        // Empêcher un admin de modifier son propre rôle
        if ($targetUserId === $currentUserId) {
            setFlash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            header('Location: index.php?action=admin');
            exit();
        }

        // Valider le rôle
        $validRoles = ['visitor', 'user', 'admin'];
        if (!in_array($newRole, $validRoles, true)) {
            setFlash('error', 'Rôle invalide.');
            header('Location: index.php?action=admin');
            exit();
        }

        $user = $this->userModel->findById($targetUserId);
        if (!$user) {
            setFlash('error', 'Utilisateur introuvable.');
            header('Location: index.php?action=admin');
            exit();
        }

        $this->userModel->updateRole($targetUserId, $newRole);
        
        setFlash('success', 'Rôle de "' . htmlspecialchars($user['username']) . '" changé en "' . $newRole . '".');
        header('Location: index.php?action=admin');
        exit();
    }

    /**
     * Supprime un utilisateur (POST).
     * 
     * Un admin ne peut pas se supprimer lui-même.
     * Confirmation requise via champ "confirm_delete".
     */
    public function deleteUser(): void
    {
        requireAdmin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin');
            exit();
        }

        $currentUserId = getCurrentUserId();
        $targetUserId  = (int) ($_POST['user_id'] ?? 0);
        $confirm       = $_POST['confirm_delete'] ?? '';

        // Empêcher l'auto-suppression
        if ($targetUserId === $currentUserId) {
            setFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            header('Location: index.php?action=admin');
            exit();
        }

        if ($confirm !== 'OUI') {
            setFlash('error', 'Veuillez confirmer la suppression en tapant "OUI".');
            header('Location: index.php?action=admin');
            exit();
        }

        $user = $this->userModel->findById($targetUserId);
        if (!$user) {
            setFlash('error', 'Utilisateur introuvable.');
            header('Location: index.php?action=admin');
            exit();
        }

        $this->userModel->delete($targetUserId);
        
        setFlash('success', 'Utilisateur "' . htmlspecialchars($user['username']) . '" supprimé.');
        header('Location: index.php?action=admin');
        exit();
    }
    // ============================================================
// NOUVELLES FONCTIONS ADMIN
// ============================================================

    public function updateProjectDate(): void
    {
        requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=admin');
            exit();
        }

        $projectId = (int) ($_POST['project_id'] ?? 0);
        $dueDate   = $_POST['due_date'] ?? null;

        if ($projectId <= 0 || empty($dueDate)) {
            setFlash('error', 'Données invalides.');
            header('Location: index.php?action=admin');
            exit();
        }

        // Mettre à jour la date
        $this->projectModel->updateDueDate($projectId, $dueDate);

        setFlash('success', 'Date du projet mise à jour.');
        header('Location: index.php?action=admin');
        exit();
    }

    public function exportUsers(): void
    {
        requireAdmin();

        $users = $this->userModel->findAll();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment;filename=users.csv');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Nom', 'Email', 'Rôle']);

        foreach ($users as $user) {
            fputcsv($output, [
                $user['id'],
                $user['username'],
                $user['email'],
                $user['role']
            ]);
        }

        fclose($output);
        exit();
    }

        public function exportProjects(): void
    {
        requireAdmin();

        $projects = $this->projectModel->findAll();

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment;filename=projects.csv');

        $output = fopen('php://output', 'w');
        fputcsv($output, ['ID', 'Nom', 'Description']);

        foreach ($projects as $project) {
            fputcsv($output, [
                $project['id'],
                $project['name'],
                $project['description']
            ]);
        }

        fclose($output);
        exit();
    }
    public function settings(): void
    {
        requireAdmin();

        // Pour l'instant simple vue
        require __DIR__ . '/../views/admin_settings.php';
    }
        public function updateSettings(): void
    {
        requireAdmin();

        // Exemple simple (à améliorer plus tard)
        setFlash('success', 'Paramètres mis à jour (démo).');
        header('Location: index.php?action=admin');
        exit();
    }
  
    public function reports(): void
    {
        requireAdmin();

        // Pour l'instant vide (démo)
        require __DIR__ . '/../views/admin_reports.php';
    }

        public function resolveReport(): void
    {
        requireAdmin();

        setFlash('success', 'Report résolu.');
        header('Location: index.php?action=reports');
        exit();
    }

        public function rejectReport(): void
    {
        requireAdmin();

        setFlash('success', 'Report rejeté.');
        header('Location: index.php?action=reports');
        exit();
    }
}
