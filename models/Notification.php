<?php
/**
 * ============================================================================
 * NOTIFICATION.PHP — Modèle pour la gestion des notifications internes
 * ============================================================================
 * 
 * Les notifications sont générées automatiquement lors de certaines actions :
 *   - Une tâche est assignée à un utilisateur
 *   - Le statut d'une tâche change
 *   - Un commentaire est ajouté à une tâche
 *   - Un membre est invité dans un projet
 * 
 * Chaque notification appartient à un utilisateur (destinataire) et peut
 * être marquée comme lue via un formulaire POST.
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class Notification
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Crée une nouvelle notification.
     * 
     * @param int    $userId  ID du destinataire
     * @param string $type    Type de notification (assignment, status_change, etc.)
     * @param string $message Le message de la notification
     * @param string $link    Lien vers la ressource concernée (optionnel)
     * @return int L'ID de la notification
     */
    public function create(int $userId, string $type, string $message, string $link = ''): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO notifications (user_id, type, message, link)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$userId, $type, $message, $link]);
        
        return (int) $this->db->lastInsertId();
    }

    /**
     * Retourne toutes les notifications d'un utilisateur (les plus récentes d'abord).
     * 
     * @param int $userId L'ID de l'utilisateur
     * @param int $limit  Nombre maximum de notifications à retourner
     * @return array Liste des notifications
     */
    public function findByUser(int $userId, int $limit = 50): array
    {
        $stmt = $this->db->prepare('
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ');
        $stmt->execute([$userId, $limit]);
        
        return $stmt->fetchAll();
    }

    /**
     * Compte les notifications non lues d'un utilisateur.
     * 
     * Utilisé pour afficher le badge de notification dans le header.
     * 
     * @param int $userId L'ID de l'utilisateur
     * @return int Nombre de notifications non lues
     */
    public function countUnread(int $userId): int
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE user_id = ? AND is_read = 0
        ');
        $stmt->execute([$userId]);
        
        return (int) $stmt->fetch()['count'];
    }

    /**
     * Marque une notification comme lue.
     * 
     * SÉCURITÉ : On vérifie que la notification appartient bien à l'utilisateur
     * pour empêcher un utilisateur de marquer les notifications des autres.
     * 
     * @param int $notificationId L'ID de la notification
     * @param int $userId        L'ID de l'utilisateur (pour vérification)
     * @return bool true si la mise à jour a réussi
     */
    public function markAsRead(int $notificationId, int $userId): bool
    {
        $stmt = $this->db->prepare('
            UPDATE notifications 
            SET is_read = 1 
            WHERE id = ? AND user_id = ?
        ');
        
        return $stmt->execute([$notificationId, $userId]);
    }

    /**
     * Marque toutes les notifications d'un utilisateur comme lues.
     * 
     * @param int $userId L'ID de l'utilisateur
     * @return bool true si la mise à jour a réussi
     */
    public function markAllAsRead(int $userId): bool
    {
        $stmt = $this->db->prepare('
            UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0
        ');
        
        return $stmt->execute([$userId]);
    }
}
