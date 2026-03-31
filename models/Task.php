<?php
/**
 * ============================================================================
 * TASK.PHP — Modèle pour la gestion des tâches
 * ============================================================================
 * 
 * Les tâches sont les éléments centraux de l'application Kanban.
 * Chaque tâche appartient à une colonne et un board, et peut être :
 *   - Assignée à un utilisateur
 *   - Étiquetée avec des labels
 *   - Commentée
 *   - Déplacée entre colonnes selon le workflow
 * 
 * RELATIONS SQL :
 *   - task → column_id  (appartient à une colonne)
 *   - task → board_id   (appartient à un board)
 *   - task → assigned_to (assignée à un utilisateur, nullable)
 *   - task → created_by  (créée par un utilisateur)
 *   - task ↔ labels      (relation many-to-many via task_labels)
 *   - task → comments    (a plusieurs commentaires)
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Task
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Crée une nouvelle tâche.
     * 
     * La tâche est automatiquement placée dans la première colonne (To Do)
     * avec le statut 'todo'.
     * 
     * @param array $data Données de la tâche (title, description, board_id, column_id, etc.)
     * @return int L'ID de la nouvelle tâche
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO tasks (
                column_id, board_id, title, description, 
                status, priority, assigned_to, created_by, due_date
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        
        $stmt->execute([
            $data['column_id'],
            $data['board_id'],
            $data['title'],
            $data['description'] ?? '',
            $data['status'] ?? 'todo',
            $data['priority'] ?? 'medium',
            $data['assigned_to'] ?? null,
            $data['created_by'],
            $data['due_date'] ?? null,
        ]);
        
        return (int) $this->db->lastInsertId();
    }

    /**
     * Recherche une tâche par son ID avec toutes les informations jointes.
     * 
     * Jointures multiples pour obtenir :
     *   - Le nom de l'utilisateur assigné
     *   - Le nom du créateur
     *   - Le nom de la colonne actuelle
     *   - Le nom du board
     *   - L'ID du projet
     * 
     * @param int $id L'ID de la tâche
     * @return array|null Données complètes de la tâche
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('
            SELECT t.*, 
                   u_assigned.username as assigned_username,
                   u_created.username as creator_username,
                   cl.name as column_name,
                   b.name as board_name,
                   b.project_id
            FROM tasks t
            LEFT JOIN users u_assigned ON u_assigned.id = t.assigned_to
            JOIN users u_created ON u_created.id = t.created_by
            JOIN columns_list cl ON cl.id = t.column_id
            JOIN boards b ON b.id = t.board_id
            WHERE t.id = ?
        ');
        $stmt->execute([$id]);
        $task = $stmt->fetch();
        
        return $task ?: null;
    }

    /**
     * Met à jour une tâche.
     * 
     * @param int   $id   L'ID de la tâche
     * @param array $data Les données à mettre à jour
     * @return bool true si la mise à jour a réussi
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare('
            UPDATE tasks 
            SET title = ?, description = ?, priority = ?, 
                assigned_to = ?, due_date = ?, updated_at = NOW()
            WHERE id = ?
        ');
        
        return $stmt->execute([
            $data['title'],
            $data['description'] ?? '',
            $data['priority'] ?? 'medium',
            $data['assigned_to'] ?? null,
            $data['due_date'] ?? null,
            $id,
        ]);
    }

    /**
     * Change le statut d'une tâche et la déplace dans la colonne correspondante.
     * 
     * Cette méthode est au coeur du workflow Kanban.
     * Elle met à jour à la fois le statut ET la colonne de la tâche.
     * 
     * IMPORTANT : La validation de la transition doit être faite AVANT
     * d'appeler cette méthode (via isValidTransition() dans permissions.php).
     * 
     * @param int    $taskId    L'ID de la tâche
     * @param string $newStatus Le nouveau statut
     * @param int    $newColumnId L'ID de la nouvelle colonne
     * @return bool true si le changement a réussi
     */
    public function changeStatus(int $taskId, string $newStatus, int $newColumnId): bool
    {
        $stmt = $this->db->prepare('
            UPDATE tasks 
            SET status = ?, column_id = ?, updated_at = NOW()
            WHERE id = ?
        ');
        
        return $stmt->execute([$newStatus, $newColumnId, $taskId]);
    }

    /**
     * Supprime une tâche.
     * Les commentaires, labels associés et pièces jointes seront supprimés en cascade.
     * 
     * @param int $id L'ID de la tâche
     * @return bool true si la suppression a réussi
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tasks WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Retourne les commentaires d'une tâche.
     * 
     * @param int $taskId L'ID de la tâche
     * @return array Liste des commentaires
     */
    public function getComments(int $taskId): array
    {
        $stmt = $this->db->prepare('
            SELECT c.*, u.username
            FROM comments c
            JOIN users u ON u.id = c.user_id
            WHERE c.task_id = ?
            ORDER BY c.created_at ASC
        ');
        $stmt->execute([$taskId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Ajoute un commentaire à une tâche.
     * 
     * @param int    $taskId  L'ID de la tâche
     * @param int    $userId  L'ID de l'auteur
     * @param string $content Le contenu du commentaire
     * @return int L'ID du nouveau commentaire
     */
    public function addComment(int $taskId, int $userId, string $content): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO comments (task_id, user_id, content)
            VALUES (?, ?, ?)
        ');
        $stmt->execute([$taskId, $userId, $content]);
        
        return (int) $this->db->lastInsertId();
    }

    /**
     * Retourne les labels associés à une tâche.
     * 
     * @param int $taskId L'ID de la tâche
     * @return array Liste des labels
     */
    public function getLabels(int $taskId): array
    {
        $stmt = $this->db->prepare('
            SELECT l.*
            FROM labels l
            JOIN task_labels tl ON tl.label_id = l.id
            WHERE tl.task_id = ?
            ORDER BY l.name ASC
        ');
        $stmt->execute([$taskId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Associe un label à une tâche.
     * 
     * @param int $taskId  L'ID de la tâche
     * @param int $labelId L'ID du label
     * @return bool true si l'association a réussi
     */
    public function addLabel(int $taskId, int $labelId): bool
    {
        $stmt = $this->db->prepare('
            INSERT IGNORE INTO task_labels (task_id, label_id) VALUES (?, ?)
        ');
        return $stmt->execute([$taskId, $labelId]);
    }

    /**
     * Retire un label d'une tâche.
     * 
     * @param int $taskId  L'ID de la tâche
     * @param int $labelId L'ID du label
     * @return bool true si le retrait a réussi
     */
    public function removeLabel(int $taskId, int $labelId): bool
    {
        $stmt = $this->db->prepare('
            DELETE FROM task_labels WHERE task_id = ? AND label_id = ?
        ');
        return $stmt->execute([$taskId, $labelId]);
    }

    /**
     * Recherche et filtre les tâches d'un board.
     * 
     * FILTRES COMBINABLES (logique AND) :
     *   - Recherche par titre (LIKE)
     *   - Filtre par statut
     *   - Filtre par utilisateur assigné
     *   - Filtre par date d'échéance
     * 
     * Les filtres sont passés via GET et combinés dynamiquement
     * dans la requête SQL préparée.
     * 
     * @param int   $boardId L'ID du board
     * @param array $filters Les filtres à appliquer
     * @return array Liste des tâches filtrées
     */
    public function search(int $boardId, array $filters = []): array
    {
        // Construction dynamique de la requête avec les filtres
        $sql = '
            SELECT t.*, u.username as assigned_username,
                   cl.name as column_name
            FROM tasks t
            LEFT JOIN users u ON u.id = t.assigned_to
            JOIN columns_list cl ON cl.id = t.column_id
            WHERE t.board_id = ?
        ';
        
        $params = [$boardId];
        
        // Filtre par titre (recherche partielle avec LIKE)
        // On utilise LIKE avec des % pour trouver le terme n'importe où dans le titre
        if (!empty($filters['search'])) {
            $sql .= ' AND t.title LIKE ?';
            $params[] = '%' . $filters['search'] . '%';
        }
        
        // Filtre par statut
        if (!empty($filters['status'])) {
            $sql .= ' AND t.status = ?';
            $params[] = $filters['status'];
        }
        
        // Filtre par utilisateur assigné
        if (!empty($filters['assigned_to'])) {
            $sql .= ' AND t.assigned_to = ?';
            $params[] = (int) $filters['assigned_to'];
        }
        
        // Filtre par date d'échéance
        if (!empty($filters['due_date'])) {
            $sql .= ' AND t.due_date <= ?';
            $params[] = $filters['due_date'];
        }
        
        $sql .= ' ORDER BY cl.position ASC, t.priority DESC, t.position ASC';
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll();
    }

    /**
     * Compte le nombre total de tâches.
     * 
     * @return int Nombre de tâches
     */
    public function countAll(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) as count FROM tasks');
        return (int) $stmt->fetch()['count'];
    }

    /**
     * Compte les tâches par statut pour un board donné.
     * 
     * @param int $boardId L'ID du board
     * @return array Compteurs par statut
     */
    public function countByStatus(int $boardId): array
    {
        $stmt = $this->db->prepare('
            SELECT status, COUNT(*) as count 
            FROM tasks 
            WHERE board_id = ? 
            GROUP BY status
        ');
        $stmt->execute([$boardId]);
        
        $counts = ['todo' => 0, 'in_progress' => 0, 'review' => 0, 'done' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['count'];
        }
        
        return $counts;
    }
        public function moveToColumn(int $taskId, int $newColumnId): bool
    {
        $stmt = $this->db->prepare('
            UPDATE tasks
            SET column_id = ?, updated_at = NOW()
            WHERE id = ?
        ');

        return $stmt->execute([$newColumnId, $taskId]);
    }
}
