<?php
/**
 * ============================================================================
 * TASKCONTROLLER.PHP — Contrôleur pour les tâches
 * ============================================================================
 * 
 * Gère toutes les opérations sur les tâches :
 *   - Affichage du détail d'une tâche
 *   - Création d'une tâche (POST)
 *   - Modification d'une tâche (POST)
 *   - Suppression d'une tâche (POST)
 *   - Changement de statut / déplacement dans le workflow (POST)
 *   - Ajout de commentaires (POST)
 *   - Gestion des labels (POST)
 * 
 * WORKFLOW SANS JAVASCRIPT :
 *   Puisque JavaScript est interdit, le déplacement des tâches entre colonnes
 *   se fait via des formulaires POST avec des boutons :
 *     - "Passer à l'étape suivante" (avancer)
 *     - "Revenir à l'étape précédente" (reculer)
 *   Chaque transition est validée côté serveur.
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Task.php';
require_once __DIR__ . '/../models/Board.php';
require_once __DIR__ . '/../models/Column.php';
require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/Activity.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/flash.php';

class TaskController
{
    private Task $taskModel;
    private Board $boardModel;
    private Column $columnModel;
    private Project $projectModel;
    private User $userModel;
    private Notification $notificationModel;
    private Activity $activityModel;

    public function __construct()
    {
        $this->taskModel         = new Task();
        $this->boardModel        = new Board();
        $this->columnModel       = new Column();
        $this->projectModel      = new Project();
        $this->userModel         = new User();
        $this->notificationModel = new Notification();
        $this->activityModel     = new Activity();
    }

    /**
     * Affiche le détail d'une tâche.
     * 
     * Inclut : titre, description, statut, priorité, assignation,
     * commentaires, labels, historique d'activités.
     */
    public function show(): void
    {
        requireLogin();
        
        $userId = getCurrentUserId();
        $taskId = (int) ($_GET['id'] ?? 0);
        
        $task = $this->taskModel->findById($taskId);
        if (!$task) {
            setFlash('error', 'Tâche introuvable.');
            header('Location: index.php?action=dashboard');
            exit();
        }
        
        // Vérifier que l'utilisateur a accès au projet
        $projectId = (int) $task['project_id'];
        if (!canViewProject($userId, $projectId)) {
            setFlash('error', 'Accès refusé.');
            header('Location: index.php?action=dashboard');
            exit();
        }
        
        // Récupérer les données associées
        $comments   = $this->taskModel->getComments($taskId);
        $taskLabels = $this->taskModel->getLabels($taskId);
        $activities = $this->activityModel->findByTask($taskId);
        $members    = $this->projectModel->getMembers($projectId);
        $allLabels  = $this->projectModel->getLabels($projectId);
        
        // Déterminer les transitions possibles
                $currentColumn = $this->columnModel->findById((int) $task['column_id']);
        $prevColumn = $currentColumn
            ? $this->columnModel->getPreviousColumn((int) $task['board_id'], (int) $currentColumn['position'])
            : null;
        $nextColumn = $currentColumn
            ? $this->columnModel->getNextColumn((int) $task['board_id'], (int) $currentColumn['position'])
            : null;
        
        // Permissions
        $canEdit = canEditTask($userId, $task);
        
        $unreadCount = $this->notificationModel->countUnread($userId);
        
        require __DIR__ . '/../views/task.php';
    }

    /**
     * Crée une nouvelle tâche (POST).
     * 
     * La tâche est placée dans la première colonne (To Do) par défaut.
     */
    public function create(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=dashboard');
            exit();
        }

        $userId  = getCurrentUserId();
        $boardId = (int) ($_POST['board_id'] ?? 0);

        // Vérifier que le board existe et récupérer le projet
        $board = $this->boardModel->findById($boardId);
        if (!$board) {
            setFlash('error', 'Board introuvable.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        $projectId = (int) $board['project_id'];
        
        // Vérifier les permissions
        if (!canCreateTask($userId, $projectId)) {
            setFlash('error', 'Vous n\'avez pas la permission de créer des tâches.');
            header('Location: index.php?action=board&project_id=' . $projectId);
            exit();
        }

        // Récupérer et valider les données
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority    = $_POST['priority'] ?? 'medium';
        $assignedTo  = !empty($_POST['assigned_to']) ? (int) $_POST['assigned_to'] : null;
        $dueDate     = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        // Validation
        $errors = [];
        if (empty($title)) {
            $errors[] = 'Le titre de la tâche est obligatoire.';
        } elseif (strlen($title) > 200) {
            $errors[] = 'Le titre ne peut pas dépasser 200 caractères.';
        }

        $validPriorities = ['low', 'medium', 'high', 'urgent'];
        if (!in_array($priority, $validPriorities, true)) {
            $priority = 'medium';
        }

        // Valider la date si fournie
        if ($dueDate && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            $errors[] = 'Format de date invalide.';
        }

        if (!empty($errors)) {
            foreach ($errors as $error) {
                setFlash('error', $error);
            }
            header('Location: index.php?action=board&project_id=' . $projectId);
            exit();
        }

        // Trouver la première colonne (To Do) du board
        $columns = $this->boardModel->getColumns($boardId);
        if (empty($columns)) {
            setFlash('error', 'Aucune colonne trouvée dans ce board.');
            header('Location: index.php?action=board&project_id=' . $projectId);
            exit();
        }
        $firstColumn = $columns[0]; // La première colonne (To Do)

        // Créer la tâche
        try {
            $taskId = $this->taskModel->create([
                'column_id'   => $firstColumn['id'],
                'board_id'    => $boardId,
                'title'       => $title,
                'description' => $description,
                'status'      => 'todo',
                'priority'    => $priority,
                'assigned_to' => $assignedTo,
                'created_by'  => $userId,
                'due_date'    => $dueDate,
            ]);

            // Enregistrer l'activité
            $this->activityModel->log(
                $userId, 'create',
                'A créé la tâche "' . $title . '"',
                $projectId, $taskId
            );

            // Notification si assignée à quelqu'un d'autre
            if ($assignedTo && $assignedTo !== $userId) {
                $this->notificationModel->create(
                    $assignedTo,
                    'assignment',
                    'Vous avez été assigné à la tâche "' . $title . '"',
                    'index.php?action=task&id=' . $taskId
                );
            }

            setFlash('success', 'Tâche créée avec succès !');
        } catch (\Exception $e) {
            setFlash('error', 'Erreur lors de la création de la tâche.');
        }

        header('Location: index.php?action=board&project_id=' . $projectId);
        exit();
    }

    /**
     * Met à jour une tâche existante (POST).
     */
    public function update(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=dashboard');
            exit();
        }

        $userId = getCurrentUserId();
        $taskId = (int) ($_POST['task_id'] ?? 0);
        
        $task = $this->taskModel->findById($taskId);
        if (!$task) {
            setFlash('error', 'Tâche introuvable.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        // Vérifier les permissions
        if (!canEditTask($userId, $task)) {
            setFlash('error', 'Vous n\'avez pas la permission de modifier cette tâche.');
            header('Location: index.php?action=task&id=' . $taskId);
            exit();
        }

        // Récupérer les données
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority    = $_POST['priority'] ?? 'medium';
        $assignedTo  = !empty($_POST['assigned_to']) ? (int) $_POST['assigned_to'] : null;
        $dueDate     = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

        // Validation
        if (empty($title)) {
            setFlash('error', 'Le titre est obligatoire.');
            header('Location: index.php?action=task&id=' . $taskId);
            exit();
        }

        $validPriorities = ['low', 'medium', 'high', 'urgent'];
        if (!in_array($priority, $validPriorities, true)) {
            $priority = 'medium';
        }

        // Mettre à jour
        $this->taskModel->update($taskId, [
            'title'       => $title,
            'description' => $description,
            'priority'    => $priority,
            'assigned_to' => $assignedTo,
            'due_date'    => $dueDate,
        ]);

        // Activité
        $this->activityModel->log(
            $userId, 'update',
            'A modifié la tâche "' . $title . '"',
            (int) $task['project_id'], $taskId
        );

        // Notification si l'assignation a changé
        if ($assignedTo && $assignedTo !== (int) ($task['assigned_to'] ?? 0) && $assignedTo !== $userId) {
            $this->notificationModel->create(
                $assignedTo,
                'assignment',
                'Vous avez été assigné à la tâche "' . $title . '"',
                'index.php?action=task&id=' . $taskId
            );
        }

        setFlash('success', 'Tâche mise à jour.');
        header('Location: index.php?action=task&id=' . $taskId);
        exit();
    }

    /**
     * Supprime une tâche (POST).
     */
    public function delete(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=dashboard');
            exit();
        }

        $userId = getCurrentUserId();
        $taskId = (int) ($_POST['task_id'] ?? 0);
        
        $task = $this->taskModel->findById($taskId);
        if (!$task) {
            setFlash('error', 'Tâche introuvable.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        if (!canDeleteTask($userId, $task)) {
            setFlash('error', 'Vous n\'avez pas la permission de supprimer cette tâche.');
            header('Location: index.php?action=task&id=' . $taskId);
            exit();
        }

        $projectId = (int) $task['project_id'];
        $boardId   = (int) $task['board_id'];
        
        $this->activityModel->log(
            $userId, 'delete',
            'A supprimé la tâche "' . $task['title'] . '"',
            $projectId
        );

        $this->taskModel->delete($taskId);
        
        setFlash('success', 'Tâche supprimée.');
        header('Location: index.php?action=board&project_id=' . $projectId);
        exit();
    }

    /**
     * Change le statut d'une tâche (avancer ou reculer dans le workflow).
     * 
     * C'est LA méthode clé du workflow Kanban sans JavaScript.
     * Le formulaire envoie la direction ('next' ou 'prev').
     * 
     * WORKFLOW :
     *   To Do → In Progress → Review → Done
     * 
     * VALIDATION :
     *   1. La tâche existe
     *   2. L'utilisateur a les permissions
     *   3. La transition est valide (vérifiée via isValidTransition)
     *   4. La colonne de destination existe
     *   5. Le changement est enregistré dans activities
     *   6. Une notification est envoyée si la tâche est assignée
     */
    public function changeStatus(): void
{
    requireLogin();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: index.php?action=dashboard');
        exit();
    }

    $userId    = getCurrentUserId();
    $taskId    = (int) ($_POST['task_id'] ?? 0);
    $direction = $_POST['direction'] ?? '';

    $task = $this->taskModel->findById($taskId);
    if (!$task) {
        setFlash('error', 'Tâche introuvable.');
        header('Location: index.php?action=dashboard');
        exit();
    }

    if (!canEditTask($userId, $task)) {
        setFlash('error', 'Vous n\'avez pas la permission de déplacer cette tâche.');
        header('Location: index.php?action=task&id=' . $taskId);
        exit();
    }

    $currentColumn = $this->columnModel->findById((int) $task['column_id']);
    if (!$currentColumn) {
        setFlash('error', 'Colonne actuelle introuvable.');
        header('Location: index.php?action=task&id=' . $taskId);
        exit();
    }

    $targetColumn = null;

    if ($direction === 'next') {
        $targetColumn = $this->columnModel->getNextColumn((int) $task['board_id'], (int) $currentColumn['position']);
    } elseif ($direction === 'prev') {
        $targetColumn = $this->columnModel->getPreviousColumn((int) $task['board_id'], (int) $currentColumn['position']);
    }

    if (!$targetColumn) {
        setFlash('error', 'Déplacement impossible.');
        header('Location: index.php?action=task&id=' . $taskId);
        exit();
    }

    $this->taskModel->moveToColumn($taskId, (int) $targetColumn['id']);

    $this->activityModel->log(
        $userId,
        'status_change',
        'A déplacé "' . $task['title'] . '" de "' . $currentColumn['name'] . '" vers "' . $targetColumn['name'] . '"',
        (int) $task['project_id'],
        $taskId
    );

    if (!empty($task['assigned_to']) && (int) $task['assigned_to'] !== $userId) {
        $this->notificationModel->create(
            (int) $task['assigned_to'],
            'status_change',
            'La tâche "' . $task['title'] . '" a été déplacée vers "' . $targetColumn['name'] . '"',
            'index.php?action=task&id=' . $taskId
        );
    }

    setFlash('success', 'Tâche déplacée vers "' . $targetColumn['name'] . '".');
    header('Location: index.php?action=board&project_id=' . (int) $task['project_id']);
    exit();
}

    /**
     * Ajoute un commentaire à une tâche (POST).
     */
    public function addComment(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=dashboard');
            exit();
        }

        $userId  = getCurrentUserId();
        $taskId  = (int) ($_POST['task_id'] ?? 0);
        $content = trim($_POST['content'] ?? '');

        $task = $this->taskModel->findById($taskId);
        if (!$task) {
            setFlash('error', 'Tâche introuvable.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        // Vérifier l'accès au projet
        if (!canViewProject($userId, (int) $task['project_id'])) {
            setFlash('error', 'Accès refusé.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        if (empty($content)) {
            setFlash('error', 'Le commentaire ne peut pas être vide.');
            header('Location: index.php?action=task&id=' . $taskId);
            exit();
        }

        $this->taskModel->addComment($taskId, $userId, $content);

        // Activité
        $this->activityModel->log(
            $userId, 'comment',
            'A commenté la tâche "' . $task['title'] . '"',
            (int) $task['project_id'], $taskId
        );

        // Notification au créateur et à l'assigné
        $notifyUsers = [];
        if ((int) $task['created_by'] !== $userId) {
            $notifyUsers[] = (int) $task['created_by'];
        }
        if (!empty($task['assigned_to']) && (int) $task['assigned_to'] !== $userId 
            && !in_array((int) $task['assigned_to'], $notifyUsers)) {
            $notifyUsers[] = (int) $task['assigned_to'];
        }

        $currentUser = getCurrentUsername();
        foreach ($notifyUsers as $notifyId) {
            $this->notificationModel->create(
                $notifyId,
                'comment',
                $currentUser . ' a commenté la tâche "' . $task['title'] . '"',
                'index.php?action=task&id=' . $taskId
            );
        }

        setFlash('success', 'Commentaire ajouté.');
        header('Location: index.php?action=task&id=' . $taskId);
        exit();
    }

    /**
     * Ajoute ou retire un label d'une tâche (POST).
     */
    public function toggleLabel(): void
    {
        requireLogin();
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=dashboard');
            exit();
        }

        $userId  = getCurrentUserId();
        $taskId  = (int) ($_POST['task_id'] ?? 0);
        $labelId = (int) ($_POST['label_id'] ?? 0);
        $action  = $_POST['label_action'] ?? 'add'; // 'add' ou 'remove'

        $task = $this->taskModel->findById($taskId);
        if (!$task || !canEditTask($userId, $task)) {
            setFlash('error', 'Action non autorisée.');
            header('Location: index.php?action=dashboard');
            exit();
        }

        if ($action === 'add') {
            $this->taskModel->addLabel($taskId, $labelId);
            setFlash('success', 'Label ajouté.');
        } else {
            $this->taskModel->removeLabel($taskId, $labelId);
            setFlash('success', 'Label retiré.');
        }

        header('Location: index.php?action=task&id=' . $taskId);
        exit();
    }
}
