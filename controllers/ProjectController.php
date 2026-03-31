<?php
/**
 * ============================================================================
 * PROJECTCONTROLLER.PHP — Contrôleur pour les projets, boards, membres
 * ============================================================================
 * 
 * Gère toutes les actions liées aux projets :
 *   - Dashboard (liste des projets de l'utilisateur)
 *   - Création / modification / suppression de projets
 *   - Affichage du board Kanban
 *   - Gestion des membres (ajout, retrait)
 *   - Notifications
 * 
 * SÉCURITÉ :
 *   - Chaque action vérifie que l'utilisateur est connecté (requireLogin)
 *   - Les permissions sont vérifiées via permissions.php
 *   - Les données POST sont validées côté serveur
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/Board.php';
require_once __DIR__ . '/../models/Task.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Activity.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../models/Column.php';

class ProjectController
{
    private Project $projectModel;
    private Board $boardModel;
    private Task $taskModel;
    private User $userModel;
    private Notification $notificationModel;
    private Activity $activityModel;
    private Column $columnModel;

    public function __construct()
    {
        $this->projectModel      = new Project();
        $this->boardModel        = new Board();
        $this->taskModel         = new Task();
        $this->userModel         = new User();
        $this->notificationModel = new Notification();
        $this->activityModel     = new Activity();
        $this->columnModel = new Column();
        
    }

    /**
     * Affiche le tableau de bord avec la liste des projets de l'utilisateur.
     */
    public function dashboard(): void
    {
        requireLogin();
        
        $userId   = getCurrentUserId();
        $projects = $this->projectModel->findByUser($userId);
        
        // Récupérer les notifications non lues pour le badge
        $unreadCount = $this->notificationModel->countUnread($userId);
        
        // Récupérer les activités récentes
        $recentActivities = $this->activityModel->findRecent(10);
        
        require __DIR__ . '/../views/dashboard.php';
    }

    /**
     * Affiche la page de gestion des projets (liste complète).
     */
    public function projects(): void
    {
        requireLogin();
        
        $userId   = getCurrentUserId();
        $projects = $this->projectModel->findByUser($userId);
        $unreadCount = $this->notificationModel->countUnread($userId);
        
        require __DIR__ . '/../views/projects.php';
    }

    /**
     * Crée un nouveau projet (traitement POST).
     */
    public function createProject(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId      = getCurrentUserId();
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        // Validation
        $errors = [];
        if (empty($name)) {
            $errors[] = 'Le nom du projet est obligatoire.';
        } elseif (strlen($name) > 100) {
            $errors[] = 'Le nom du projet ne peut pas dépasser 100 caractères.';
        }

        if (!empty($errors)) {
            foreach ($errors as $error) {
                setFlash('error', $error);
            }
            header('Location: index.php?action=projects');
            exit();
        }

        try {
            $projectId = $this->projectModel->create($name, $description, $userId);
            
            // Enregistrer l'activité
            $this->activityModel->log(
                $userId,
                'create',
                'A créé le projet "' . $name . '"',
                $projectId
            );
            
            setFlash('success', 'Projet "' . htmlspecialchars($name) . '" créé avec succès !');
            header('Location: index.php?action=board&project_id=' . $projectId);
            exit();
        } catch (\Exception $e) {
            setFlash('error', 'Erreur lors de la création du projet.');
            header('Location: index.php?action=projects');
            exit();
        }
    }

    /**
     * Met à jour un projet existant (POST).
     */
    public function updateProject(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId    = getCurrentUserId();
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $name      = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status    = $_POST['status'] ?? 'active';

        // Vérifier les permissions
        if (!canEditProject($userId, $projectId)) {
            setFlash('error', 'Vous n\'avez pas la permission de modifier ce projet.');
            header('Location: index.php?action=projects');
            exit();
        }

        // Validation
        if (empty($name)) {
            setFlash('error', 'Le nom du projet est obligatoire.');
            header('Location: index.php?action=projects');
            exit();
        }

        // Valider le statut
        $validStatuses = ['active', 'archived', 'closed'];
        if (!in_array($status, $validStatuses, true)) {
            $status = 'active';
        }

        $this->projectModel->update($projectId, $name, $description, $status);
        
        $this->activityModel->log(
            $userId,
            'update',
            'A modifié le projet "' . $name . '"',
            $projectId
        );
        
        setFlash('success', 'Projet mis à jour.');
        header('Location: index.php?action=projects');
        exit();
    }

    /**
     * Supprime un projet (POST avec confirmation).
     * 
     * SÉCURITÉ : Seul le propriétaire ou l'admin peut supprimer.
     * La confirmation est gérée via un champ hidden "confirm_delete".
     */
    public function deleteProject(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId    = getCurrentUserId();
        $projectId = (int) ($_POST['project_id'] ?? 0);
        $confirm   = $_POST['confirm_delete'] ?? '';

        // Vérifier la confirmation
        if ($confirm !== 'OUI') {
            setFlash('error', 'Veuillez confirmer la suppression en tapant "OUI".');
            header('Location: index.php?action=projects');
            exit();
        }

        // Vérifier les permissions
        if (!canDeleteProject($userId, $projectId)) {
            setFlash('error', 'Vous n\'avez pas la permission de supprimer ce projet.');
            header('Location: index.php?action=projects');
            exit();
        }

        $project = $this->projectModel->findById($projectId);
        $this->projectModel->delete($projectId);
        
        $this->activityModel->log(
            $userId,
            'delete',
            'A supprimé le projet "' . ($project['name'] ?? 'inconnu') . '"'
        );
        
        setFlash('success', 'Projet supprimé.');
        header('Location: index.php?action=projects');
        exit();
    }

    /**
     * Affiche le board Kanban d'un projet.
     * 
     * Le board affiche les colonnes (To Do, In Progress, Review, Done)
     * avec les tâches de chaque colonne.
     * Supporte la recherche et les filtres combinés via GET.
     */
    public function board(): void
    {
        requireLogin();
        
        $userId    = getCurrentUserId();
        $projectId = (int) ($_GET['project_id'] ?? 0);

        // Vérifier que le projet existe et que l'utilisateur y a accès
        $project = $this->projectModel->findById($projectId);
        if (!$project || !canViewProject($userId, $projectId)) {
            setFlash('error', 'Projet introuvable ou accès refusé.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        // Récupérer les boards du projet
        $boards = $this->boardModel->findByProject($projectId);
        
        if (empty($boards)) {
            setFlash('error', 'Aucun board trouvé pour ce projet.');
            header('Location: index.php?action=projects');
            exit();
        }

        // Utiliser le premier board par défaut ou un board spécifique
        $boardId = (int) ($_GET['board_id'] ?? $boards[0]['id']);
        $board   = $this->boardModel->findById($boardId);

        if (!$board) {
            setFlash('error', 'Board introuvable.');
            header('Location: index.php?action=projects');
            exit();
        }

        // Récupérer les colonnes et les tâches
        $columns = $this->boardModel->getColumns($boardId);
        
        // Récupérer les filtres depuis GET
        $filters = [
            'search'      => trim($_GET['search'] ?? ''),
            'status'      => $_GET['filter_status'] ?? '',
            'assigned_to' => $_GET['filter_assigned'] ?? '',
            'due_date'    => $_GET['filter_due_date'] ?? '',
        ];
        
        $hasFilters = !empty($filters['search']) || !empty($filters['status']) 
                   || !empty($filters['assigned_to']) || !empty($filters['due_date']);
        
        // Si des filtres sont actifs, utiliser la recherche
        if ($hasFilters) {
            $filteredTasks = $this->taskModel->search($boardId, $filters);
        }
        
        // Pour chaque colonne, récupérer ses tâches
        $columnTasks = [];
        foreach ($columns as $col) {
            if ($hasFilters) {
                // Filtrer les tâches déjà récupérées par colonne
                $columnTasks[$col['id']] = array_filter($filteredTasks, function ($t) use ($col) {
                    return (int) $t['column_id'] === (int) $col['id'];
                });
            } else {
                $columnTasks[$col['id']] = $this->boardModel->getTasksByColumn($col['id']);
            }
        }

        // Récupérer les membres du projet (pour le filtre et l'assignation)
        $members = $this->projectModel->getMembers($projectId);
        
        // Récupérer les labels du projet
        $labels = $this->projectModel->getLabels($projectId);
        
        // Compteurs de tâches par statut
        $taskCounts = $this->taskModel->countByStatus($boardId);
        
        $unreadCount = $this->notificationModel->countUnread($userId);
        
        require __DIR__ . '/../views/board.php';
    }

    /**
     * Affiche la page de gestion des membres d'un projet.
     */
    public function members(): void
    {
        requireLogin();
        
        $userId    = getCurrentUserId();
        $projectId = (int) ($_GET['project_id'] ?? 0);

        $project = $this->projectModel->findById($projectId);
        if (!$project || !canViewProject($userId, $projectId)) {
            setFlash('error', 'Projet introuvable ou accès refusé.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        $members   = $this->projectModel->getMembers($projectId);
        $canManage = canManageMembers($userId, $projectId);
        $allUsers  = $this->userModel->findAll();
        $unreadCount = $this->notificationModel->countUnread($userId);
        
        require __DIR__ . '/../views/members.php';
    }

    /**
     * Ajoute un membre à un projet (POST).
     */
    public function addMember(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId      = getCurrentUserId();
        $projectId   = (int) ($_POST['project_id'] ?? 0);
        $newMemberId = (int) ($_POST['user_id'] ?? 0);

        if (!canManageMembers($userId, $projectId)) {
            setFlash('error', 'Vous n\'avez pas la permission d\'ajouter des membres.');
            header('Location: index.php?action=members&project_id=' . $projectId);
            exit();
        }

        if ($newMemberId <= 0) {
            setFlash('error', 'Veuillez sélectionner un utilisateur.');
            header('Location: index.php?action=members&project_id=' . $projectId);
            exit();
        }

        $this->projectModel->addMember($projectId, $newMemberId, 'member');
        
        $project = $this->projectModel->findById($projectId);
        
        // Créer une notification pour le nouveau membre
        $this->notificationModel->create(
            $newMemberId,
            'invitation',
            'Vous avez été invité au projet "' . ($project['name'] ?? '') . '"',
            'index.php?action=board&project_id=' . $projectId
        );
        
        // Enregistrer l'activité
        $newMember = $this->userModel->findById($newMemberId);
        $this->activityModel->log(
            $userId,
            'member_add',
            'A ajouté ' . ($newMember['username'] ?? '') . ' au projet',
            $projectId
        );
        
        setFlash('success', 'Membre ajouté au projet.');
        header('Location: index.php?action=members&project_id=' . $projectId);
        exit();
    }

    /**
     * Retire un membre d'un projet (POST).
     */
    public function removeMember(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId       = getCurrentUserId();
        $projectId    = (int) ($_POST['project_id'] ?? 0);
        $removeMemberId = (int) ($_POST['user_id'] ?? 0);

        if (!canManageMembers($userId, $projectId)) {
            setFlash('error', 'Vous n\'avez pas la permission de retirer des membres.');
            header('Location: index.php?action=members&project_id=' . $projectId);
            exit();
        }

        $this->projectModel->removeMember($projectId, $removeMemberId);
        
        $removedUser = $this->userModel->findById($removeMemberId);
        $this->activityModel->log(
            $userId,
            'member_remove',
            'A retiré ' . ($removedUser['username'] ?? '') . ' du projet',
            $projectId
        );
        
        setFlash('success', 'Membre retiré du projet.');
        header('Location: index.php?action=members&project_id=' . $projectId);
        exit();
    }

    /**
     * Affiche la page des notifications de l'utilisateur.
     */
    public function notifications(): void
    {
        requireLogin();
        
        $userId        = getCurrentUserId();
        $notifications = $this->notificationModel->findByUser($userId);
        $unreadCount   = $this->notificationModel->countUnread($userId);
        
        require __DIR__ . '/../views/notifications.php';
    }

    /**
     * Marque une notification comme lue (POST).
     */
    public function markNotificationRead(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=notifications');
            exit();
        }

        $userId         = getCurrentUserId();
        $notificationId = (int) ($_POST['notification_id'] ?? 0);
        
        if ($notificationId > 0) {
            $this->notificationModel->markAsRead($notificationId, $userId);
        }
        
        header('Location: index.php?action=notifications');
        exit();
    }

    /**
     * Marque toutes les notifications comme lues (POST).
     */
    public function markAllNotificationsRead(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=notifications');
            exit();
        }

        $userId = getCurrentUserId();
        $this->notificationModel->markAllAsRead($userId);
        
        setFlash('success', 'Toutes les notifications ont été marquées comme lues.');
        header('Location: index.php?action=notifications');
        exit();
    }

        public function createColumn(): void
    {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId   = getCurrentUserId();
        $boardId  = (int) ($_POST['board_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');

        if ($boardId <= 0 || $name === '') {
            setFlash('error', 'Nom de colonne invalide.');
            header('Location: index.php?action=projects');
            exit();
        }

        $board = $this->boardModel->findById($boardId);
        if (!$board || !canEditProject($userId, (int) $board['project_id'])) {
            setFlash('error', 'Action non autorisée.');
            header('Location: index.php?action=projects');
            exit();
        }

        $this->columnModel->create($boardId, $name);

        $this->activityModel->log(
            $userId,
            'update',
            'A ajouté la colonne "' . $name . '"',
            (int) $board['project_id']
        );

        setFlash('success', 'Colonne ajoutée.');
        header('Location: index.php?action=board&project_id=' . (int) $board['project_id'] . '&board_id=' . $boardId);
        exit();
    }

    public function updateColumn(): void
    {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId   = getCurrentUserId();
        $columnId = (int) ($_POST['column_id'] ?? 0);
        $name     = trim($_POST['name'] ?? '');

        if ($columnId <= 0 || $name === '') {
            setFlash('error', 'Données invalides.');
            header('Location: index.php?action=projects');
            exit();
        }

        $column = $this->columnModel->findById($columnId);
        if (!$column) {
            setFlash('error', 'Colonne introuvable.');
            header('Location: index.php?action=projects');
            exit();
        }

        $board = $this->boardModel->findById((int) $column['board_id']);
        if (!$board || !canEditProject($userId, (int) $board['project_id'])) {
            setFlash('error', 'Action non autorisée.');
            header('Location: index.php?action=projects');
            exit();
        }

        $this->columnModel->updateName($columnId, $name);

        $this->activityModel->log(
            $userId,
            'update',
            'A renommé une colonne en "' . $name . '"',
            (int) $board['project_id']
        );

        setFlash('success', 'Colonne renommée.');
        header('Location: index.php?action=board&project_id=' . (int) $board['project_id'] . '&board_id=' . (int) $column['board_id']);
        exit();
    }

    public function deleteColumn(): void
    {
        requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=projects');
            exit();
        }

        $userId   = getCurrentUserId();
        $columnId = (int) ($_POST['column_id'] ?? 0);

        $column = $this->columnModel->findById($columnId);
        if (!$column) {
            setFlash('error', 'Colonne introuvable.');
            header('Location: index.php?action=projects');
            exit();
        }

        $board = $this->boardModel->findById((int) $column['board_id']);
        if (!$board || !canEditProject($userId, (int) $board['project_id'])) {
            setFlash('error', 'Action non autorisée.');
            header('Location: index.php?action=projects');
            exit();
        }

        if ($this->columnModel->countTasks($columnId) > 0) {
            setFlash('error', 'Impossible de supprimer une colonne non vide.');
            header('Location: index.php?action=board&project_id=' . (int) $board['project_id'] . '&board_id=' . (int) $column['board_id']);
            exit();
        }

        $this->columnModel->delete($columnId);
        $this->columnModel->reorderBoardColumns((int) $column['board_id']);

        $this->activityModel->log(
            $userId,
            'update',
            'A supprimé la colonne "' . $column['name'] . '"',
            (int) $board['project_id']
        );

        setFlash('success', 'Colonne supprimée.');
        header('Location: index.php?action=board&project_id=' . (int) $board['project_id'] . '&board_id=' . (int) $column['board_id']);
        exit();
    }
}
