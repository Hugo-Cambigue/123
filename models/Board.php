<?php
/**
 * ============================================================================
 * BOARD.PHP — Modèle pour la gestion des tableaux Kanban
 * ============================================================================
 * 
 * Un board (tableau) est l'espace de travail principal dans un projet.
 * Il contient des colonnes (workflow) et des tâches.
 * 
 * RELATIONS SQL :
 *   - Un board appartient à un projet (project_id → projects.id)
 *   - Un board a plusieurs colonnes (columns_list)
 *   - Les tâches sont liées au board ET à une colonne
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Board
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Recherche un board par son ID.
     * Inclut le nom du projet via jointure.
     * 
     * @param int $id L'ID du board
     * @return array|null Données du board ou null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('
            SELECT b.*, p.name as project_name, p.owner_id
            FROM boards b
            JOIN projects p ON p.id = b.project_id
            WHERE b.id = ?
        ');
        $stmt->execute([$id]);
        $board = $stmt->fetch();
        
        return $board ?: null;
    }

    /**
     * Retourne tous les boards d'un projet.
     * 
     * @param int $projectId L'ID du projet
     * @return array Liste des boards
     */
    public function findByProject(int $projectId): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM boards WHERE project_id = ? ORDER BY created_at ASC
        ');
        $stmt->execute([$projectId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Retourne les colonnes d'un board, triées par position.
     * 
     * @param int $boardId L'ID du board
     * @return array Liste des colonnes
     */
    public function getColumns(int $boardId): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM columns_list 
            WHERE board_id = ? 
            ORDER BY position ASC
        ');
        $stmt->execute([$boardId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Retourne les tâches d'une colonne, avec les infos d'assignation.
     * 
     * Jointure avec users pour afficher le nom de la personne assignée.
     * 
     * @param int $columnId L'ID de la colonne
     * @return array Liste des tâches
     */
    public function getTasksByColumn(int $columnId): array
    {
        $stmt = $this->db->prepare('
            SELECT t.*, u.username as assigned_username
            FROM tasks t
            LEFT JOIN users u ON u.id = t.assigned_to
            WHERE t.column_id = ?
            ORDER BY t.priority DESC, t.position ASC
        ');
        $stmt->execute([$columnId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Crée un nouveau board dans un projet.
     * 
     * @param int    $projectId   L'ID du projet
     * @param string $name        Le nom du board
     * @param string $description La description du board
     * @return int L'ID du nouveau board
     */
    public function create(int $projectId, string $name, string $description = ''): int
    {
        $this->db->beginTransaction();
        
        try {
            $stmt = $this->db->prepare('
                INSERT INTO boards (project_id, name, description)
                VALUES (?, ?, ?)
            ');
            $stmt->execute([$projectId, $name, $description]);
            $boardId = (int) $this->db->lastInsertId();
            
            // Créer les colonnes par défaut du workflow
            $columns = [
                ['To Do', 0],
                ['In Progress', 1],
                ['Review', 2],
                ['Done', 3],
            ];
            
            $stmt = $this->db->prepare('
                INSERT INTO columns_list (board_id, name, position) VALUES (?, ?, ?)
            ');
            
            foreach ($columns as $col) {
                $stmt->execute([$boardId, $col[0], $col[1]]);
            }
            
            $this->db->commit();
            return $boardId;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Retourne le project_id d'un board.
     * 
     * @param int $boardId L'ID du board
     * @return int|null L'ID du projet
     */
    public function getProjectId(int $boardId): ?int
    {
        $stmt = $this->db->prepare('SELECT project_id FROM boards WHERE id = ?');
        $stmt->execute([$boardId]);
        $result = $stmt->fetch();
        
        return $result ? (int) $result['project_id'] : null;
    }
}
