<?php
/**
 * ============================================================================
 * COLUMN.PHP — Modèle pour la gestion des colonnes Kanban
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Column
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM columns_list WHERE id = ?');
        $stmt->execute([$id]);
        $column = $stmt->fetch();

        return $column ?: null;
    }

    public function findByStatus(int $boardId, string $status): ?array
    {
        $statusToColumn = [
            'todo'        => 'To Do',
            'in_progress' => 'In Progress',
            'review'      => 'Review',
            'done'        => 'Done',
        ];

        $columnName = $statusToColumn[$status] ?? null;
        if (!$columnName) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT * FROM columns_list
            WHERE board_id = ? AND name = ?
        ');
        $stmt->execute([$boardId, $columnName]);
        $column = $stmt->fetch();

        return $column ?: null;
    }

    public function findByBoard(int $boardId): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM columns_list
            WHERE board_id = ?
            ORDER BY position ASC, id ASC
        ');
        $stmt->execute([$boardId]);

        return $stmt->fetchAll();
    }

    public function create(int $boardId, string $name): int
    {
        $stmt = $this->db->prepare('
            SELECT COALESCE(MAX(position), -1) + 1 AS next_position
            FROM columns_list
            WHERE board_id = ?
        ');
        $stmt->execute([$boardId]);
        $nextPosition = (int) $stmt->fetch()['next_position'];

        $stmt = $this->db->prepare('
            INSERT INTO columns_list (board_id, name, position)
            VALUES (?, ?, ?)
        ');
        $stmt->execute([$boardId, $name, $nextPosition]);

        return (int) $this->db->lastInsertId();
    }

    public function updateName(int $columnId, string $name): bool
    {
        $stmt = $this->db->prepare('
            UPDATE columns_list
            SET name = ?
            WHERE id = ?
        ');

        return $stmt->execute([$name, $columnId]);
    }

    public function countTasks(int $columnId): int
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*) AS count
            FROM tasks
            WHERE column_id = ?
        ');
        $stmt->execute([$columnId]);

        return (int) $stmt->fetch()['count'];
    }

    public function delete(int $columnId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM columns_list WHERE id = ?');
        return $stmt->execute([$columnId]);
    }

    public function reorderBoardColumns(int $boardId): void
    {
        $columns = $this->findByBoard($boardId);

        $stmt = $this->db->prepare('
            UPDATE columns_list
            SET position = ?
            WHERE id = ?
        ');

        foreach ($columns as $index => $column) {
            $stmt->execute([$index, $column['id']]);
        }
    }

    public function getPreviousColumn(int $boardId, int $position): ?array
    {
        $stmt = $this->db->prepare('
            SELECT *
            FROM columns_list
            WHERE board_id = ? AND position < ?
            ORDER BY position DESC
            LIMIT 1
        ');
        $stmt->execute([$boardId, $position]);
        $column = $stmt->fetch();

        return $column ?: null;
    }

    public function getNextColumn(int $boardId, int $position): ?array
    {
        $stmt = $this->db->prepare('
            SELECT *
            FROM columns_list
            WHERE board_id = ? AND position > ?
            ORDER BY position ASC
            LIMIT 1
        ');
        $stmt->execute([$boardId, $position]);
        $column = $stmt->fetch();

        return $column ?: null;
    }
}