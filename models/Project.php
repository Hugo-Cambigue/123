<?php
/**
 * ============================================================================
 * PROJECT.PHP — Modèle pour la gestion des projets
 * ============================================================================
 * 
 * Gère les opérations CRUD sur les projets et les membres de projet.
 * 
 * RELATIONS SQL :
 *   - Un projet appartient à un utilisateur (owner_id → users.id)
 *   - Un projet a plusieurs membres (project_members)
 *   - Un projet a plusieurs boards (boards)
 *   - Un projet a plusieurs labels (labels)
 * 
 * Quand un projet est créé, le créateur est automatiquement ajouté
 * comme membre avec le rôle 'owner' dans project_members.
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Project
{
    /** @var PDO Instance de connexion à la base de données */
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Crée un nouveau projet et ajoute le créateur comme owner.
     * 
     * TRANSACTION SQL :
     *   On utilise une transaction pour garantir que les deux opérations
     *   (création du projet + ajout du membre owner) sont atomiques.
     *   Si l'une échoue, les deux sont annulées (rollback).
     * 
     * @param string $name        Nom du projet
     * @param string $description Description du projet
     * @param int    $ownerId     ID de l'utilisateur créateur
     * @return int L'ID du nouveau projet
     */
    public function create(string $name, string $description, int $ownerId): int
    {
        // Démarrer une transaction pour garantir la cohérence des données
        $this->db->beginTransaction();
        
        try {
            // Étape 1 : Créer le projet
            $stmt = $this->db->prepare('
                INSERT INTO projects (name, description, owner_id)
                VALUES (?, ?, ?)
            ');
            $stmt->execute([$name, $description, $ownerId]);
            $projectId = (int) $this->db->lastInsertId();
            
            // Étape 2 : Ajouter le créateur comme membre 'owner'
            $stmt = $this->db->prepare('
                INSERT INTO project_members (project_id, user_id, role)
                VALUES (?, ?, ?)
            ');
            $stmt->execute([$projectId, $ownerId, 'owner']);
            
            // Étape 3 : Créer un board par défaut
            $stmt = $this->db->prepare('
                INSERT INTO boards (project_id, name, description)
                VALUES (?, ?, ?)
            ');
            $stmt->execute([$projectId, 'Board Principal', 'Board par défaut du projet']);
            $boardId = (int) $this->db->lastInsertId();
            
            // Étape 4 : Créer les colonnes par défaut du workflow Kanban
            $columns = [
                ['To Do', 0],
                ['In Progress', 1],
                ['Review', 2],
                ['Done', 3],
            ];
            
            $stmt = $this->db->prepare('
                INSERT INTO columns_list (board_id, name, position)
                VALUES (?, ?, ?)
            ');
            
            foreach ($columns as $col) {
                $stmt->execute([$boardId, $col[0], $col[1]]);
            }
            
            // Étape 5 : Créer quelques labels par défaut
            $labels = [
                ['Bug', '#ef4444'],
                ['Feature', '#3b82f6'],
                ['Amélioration', '#10b981'],
                ['Urgent', '#f59e0b'],
            ];
            
            $stmt = $this->db->prepare('
                INSERT INTO labels (project_id, name, color)
                VALUES (?, ?, ?)
            ');
            
            foreach ($labels as $label) {
                $stmt->execute([$projectId, $label[0], $label[1]]);
            }
            
            // Si tout s'est bien passé, valider la transaction
            $this->db->commit();
            
            return $projectId;
        } catch (\Exception $e) {
            // En cas d'erreur, annuler toutes les opérations
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Recherche un projet par son ID.
     * 
     * Inclut le nom du propriétaire via une jointure SQL.
     * 
     * @param int $id L'ID du projet
     * @return array|null Les données du projet ou null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('
            SELECT p.*, u.username as owner_name
            FROM projects p
            JOIN users u ON u.id = p.owner_id
            WHERE p.id = ?
        ');
        $stmt->execute([$id]);
        $project = $stmt->fetch();
        
        return $project ?: null;
    }

    /**
     * Retourne tous les projets auxquels un utilisateur participe.
     * 
     * Jointure entre projects et project_members pour filtrer.
     * 
     * @param int $userId L'ID de l'utilisateur
     * @return array Liste des projets
     */
    public function findByUser(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT p.*, u.username as owner_name, pm.role as member_role
            FROM projects p
            JOIN users u ON u.id = p.owner_id
            JOIN project_members pm ON pm.project_id = p.id AND pm.user_id = ?
            WHERE p.status = "active"
            ORDER BY p.updated_at DESC
        ');
        $stmt->execute([$userId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Retourne tous les projets (admin uniquement).
     * 
     * @return array Liste de tous les projets
     */
    public function findAll(): array
    {
        $stmt = $this->db->query('
            SELECT p.*, u.username as owner_name
            FROM projects p
            JOIN users u ON u.id = p.owner_id
            ORDER BY p.created_at DESC
        ');
        
        return $stmt->fetchAll();
    }

    /**
     * Met à jour un projet.
     * 
     * @param int    $id          L'ID du projet
     * @param string $name        Le nouveau nom
     * @param string $description La nouvelle description
     * @param string $status      Le nouveau statut
     * @return bool true si la mise à jour a réussi
     */
    public function update(int $id, string $name, string $description, string $status = 'active'): bool
    {
        $stmt = $this->db->prepare('
            UPDATE projects 
            SET name = ?, description = ?, status = ?, updated_at = NOW()
            WHERE id = ?
        ');
        
        return $stmt->execute([$name, $description, $status, $id]);
    }

    /**
     * Supprime un projet.
     * Les boards, colonnes, tâches, labels, etc. seront supprimés en cascade.
     * 
     * @param int $id L'ID du projet
     * @return bool true si la suppression a réussi
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM projects WHERE id = ?');
        return $stmt->execute([$id]);
    }

    /**
     * Ajoute un membre à un projet.
     * 
     * @param int    $projectId L'ID du projet
     * @param int    $userId    L'ID de l'utilisateur à ajouter
     * @param string $role      Le rôle dans le projet ('owner' ou 'member')
     * @return bool true si l'ajout a réussi
     */
    public function addMember(int $projectId, int $userId, string $role = 'member'): bool
    {
        $stmt = $this->db->prepare('
            INSERT IGNORE INTO project_members (project_id, user_id, role)
            VALUES (?, ?, ?)
        ');
        
        return $stmt->execute([$projectId, $userId, $role]);
    }

    /**
     * Retire un membre d'un projet.
     * 
     * On ne peut pas retirer le propriétaire du projet.
     * 
     * @param int $projectId L'ID du projet
     * @param int $userId    L'ID de l'utilisateur à retirer
     * @return bool true si le retrait a réussi
     */
    public function removeMember(int $projectId, int $userId): bool
    {
        // Empêcher la suppression du propriétaire
        $stmt = $this->db->prepare('
            DELETE FROM project_members 
            WHERE project_id = ? AND user_id = ? AND role != "owner"
        ');
        
        return $stmt->execute([$projectId, $userId]);
    }

    /**
     * Retourne tous les membres d'un projet.
     * 
     * @param int $projectId L'ID du projet
     * @return array Liste des membres avec leurs informations
     */
    public function getMembers(int $projectId): array
    {
        $stmt = $this->db->prepare('
            SELECT u.id, u.username, u.email, pm.role, pm.joined_at
            FROM project_members pm
            JOIN users u ON u.id = pm.user_id
            WHERE pm.project_id = ?
            ORDER BY pm.role ASC, u.username ASC
        ');
        $stmt->execute([$projectId]);
        
        return $stmt->fetchAll();
    }

    /**
     * Compte le nombre total de projets.
     * 
     * @return int Nombre de projets
     */
    public function countAll(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) as count FROM projects');
        return (int) $stmt->fetch()['count'];
    }

    /**
     * Retourne les labels d'un projet.
     * 
     * @param int $projectId L'ID du projet
     * @return array Liste des labels
     */
    public function getLabels(int $projectId): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM labels WHERE project_id = ? ORDER BY name ASC
        ');
        $stmt->execute([$projectId]);
        
        return $stmt->fetchAll();
    }
        /**
     * Met à jour la date d'échéance d'un projet.
     */
    public function updateDueDate(int $projectId, string $dueDate): bool
{
    $stmt = $this->db->prepare('
        UPDATE projects
        SET due_date = ?, updated_at = NOW()
        WHERE id = ?
    ');

    return $stmt->execute([$dueDate, $projectId]);
}
    
}
