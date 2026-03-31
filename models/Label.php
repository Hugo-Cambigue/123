<?php
/**
 * ============================================================================
 * LABEL.PHP — Modèle pour la gestion des étiquettes (labels)
 * ============================================================================
 * 
 * Les labels permettent de catégoriser et de filtrer visuellement les tâches.
 * Chaque label appartient à un projet et peut être associé à plusieurs tâches.
 * 
 * Exemples de labels : Bug, Feature, Amélioration, Urgent, etc.
 * Chaque label a un nom et une couleur (code hexadécimal).
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Label
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Recherche un label par son ID.
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM labels WHERE id = ?');
        $stmt->execute([$id]);
        $label = $stmt->fetch();
        return $label ?: null;
    }

    /**
     * Retourne tous les labels d'un projet.
     */
    public function findByProject(int $projectId): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM labels WHERE project_id = ? ORDER BY name ASC
        ');
        $stmt->execute([$projectId]);
        return $stmt->fetchAll();
    }

    /**
     * Crée un nouveau label.
     */
    public function create(int $projectId, string $name, string $color = '#3b82f6'): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO labels (project_id, name, color) VALUES (?, ?, ?)
        ');
        $stmt->execute([$projectId, $name, $color]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Supprime un label.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM labels WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
