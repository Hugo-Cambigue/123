<?php
/**
 * ============================================================================
 * ACTIVITY.PHP — Modèle pour le journal d'activités (audit log)
 * ============================================================================
 * 
 * Le journal d'activités enregistre toutes les actions effectuées dans
 * l'application. C'est un outil d'audit essentiel pour :
 *   - Tracer qui a fait quoi et quand
 *   - Retracer l'historique d'une tâche ou d'un projet
 *   - Diagnostiquer des problèmes
 * 
 * TYPES D'ACTIONS :
 *   - create         : Création d'une ressource
 *   - update         : Modification d'une ressource
 *   - delete         : Suppression d'une ressource
 *   - status_change  : Changement de statut d'une tâche
 *   - assign         : Assignation d'une tâche
 *   - comment        : Ajout d'un commentaire
 *   - member_add     : Ajout d'un membre au projet
 *   - member_remove  : Retrait d'un membre du projet
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Activity
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Enregistre une nouvelle activité dans le journal.
     * 
     * @param int         $userId     L'ID de l'utilisateur qui effectue l'action
     * @param string      $actionType Le type d'action (ENUM)
     * @param string      $description Description lisible de l'action
     * @param int|null    $projectId  L'ID du projet concerné (optionnel)
     * @param int|null    $taskId     L'ID de la tâche concernée (optionnel)
     * @return int L'ID de l'activité créée
     */
    public function log(
        int $userId,
        string $actionType,
        string $description,
        ?int $projectId = null,
        ?int $taskId = null
    ): int {
        $stmt = $this->db->prepare('
            INSERT INTO activities (user_id, action_type, description, project_id, task_id)
            VALUES (?, ?, ?, ?, ?)
        ');
        $stmt->execute([$userId, $actionType, $description, $projectId, $taskId]);
        
        return (int) $this->db->lastInsertId();
    }

    /**
     * Retourne l'historique d'activités d'un projet.
     * 
     * Inclut le nom de l'utilisateur via jointure.
     * 
     * @param int $projectId L'ID du projet
     * @param int $limit     Nombre maximum d'activités
     * @return array Liste des activités
     */
    public function findByProject(int $projectId, int $limit = 50): array
    {
        $stmt = $this->db->prepare('
            SELECT a.*, u.username
            FROM activities a
            JOIN users u ON u.id = a.user_id
            WHERE a.project_id = ?
            ORDER BY a.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$projectId, $limit]);
        
        return $stmt->fetchAll();
    }

    /**
     * Retourne l'historique d'activités d'une tâche.
     * 
     * @param int $taskId L'ID de la tâche
     * @return array Liste des activités
     */
    public function findByTask(int $taskId): array
    {
        $stmt = $this->db->prepare('
            SELECT a.*, u.username
            FROM activities a
            JOIN users u ON u.id = a.user_id
            WHERE a.task_id = ?
            ORDER BY a.created_at DESC
        ');
        $stmt->execute([$taskId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Retourne les activités récentes globales (pour le dashboard admin).
     * 
     * @param int $limit Nombre maximum d'activités
     * @return array Liste des activités récentes
     */
    public function findRecent(int $limit = 20): array
    {
        $stmt = $this->db->prepare('
            SELECT a.*, u.username, p.name as project_name
            FROM activities a
            JOIN users u ON u.id = a.user_id
            LEFT JOIN projects p ON p.id = a.project_id
            ORDER BY a.created_at DESC
            LIMIT ?
        ');
        $stmt->execute([$limit]);
        
        return $stmt->fetchAll();
    }
}
