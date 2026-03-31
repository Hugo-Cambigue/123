<?php
/**
 * ============================================================================
 * NOTIFICATIONS.PHP — Page des notifications de l'utilisateur
 * ============================================================================
 * 
 * Affiche toutes les notifications de l'utilisateur connecté.
 * Permet de :
 *   - Voir toutes les notifications (lues et non lues)
 *   - Marquer une notification comme lue (POST)
 *   - Marquer toutes les notifications comme lues (POST)
 *   - Cliquer sur le lien de la notification pour y accéder
 * 
 * VARIABLES DISPONIBLES (fournies par ProjectController::notifications()) :
 *   $notifications : array — Liste des notifications de l'utilisateur
 *   $unreadCount   : int   — Nombre de notifications non lues
 * 
 * TYPES DE NOTIFICATIONS :
 *   - assignment    : Assignation d'une tâche
 *   - status_change : Changement de statut d'une tâche
 *   - comment       : Nouveau commentaire sur une tâche
 *   - invitation    : Invitation dans un projet
 *   - general       : Notification générale
 * 
 * ============================================================================
 */
$pageTitle = 'Notifications - KanbanFlow';
require __DIR__ . '/layout/header.php';
?>

<!-- ================================================================
     EN-TÊTE
     ================================================================ -->
<div class="page-header">
    <div>
        <h1>Notifications</h1>
        <p class="text-muted">
            <?php echo $unreadCount; ?> notification(s) non lue(s)
        </p>
    </div>
    <div>
        <?php if ($unreadCount > 0): ?>
            <!-- Formulaire pour marquer toutes les notifications comme lues -->
            <form method="POST" action="index.php?action=mark_all_read" class="inline-form">
                <button type="submit" class="btn btn-sm btn-outline">
                    Tout marquer comme lu
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- ================================================================
     LISTE DES NOTIFICATIONS
     ================================================================ -->
<?php if (empty($notifications)): ?>
    <div class="empty-state">
        <p>Vous n'avez aucune notification.</p>
    </div>
<?php else: ?>
    <div class="notifications-list">
        <?php foreach ($notifications as $notif): ?>
            <?php
            // Déterminer la classe CSS selon l'état lu/non-lu
            $notifClass = $notif['is_read'] ? 'notification-read' : 'notification-unread';
            
            // Icônes textuelles par type
            $typeIcons = [
                'assignment'    => '@',
                'status_change' => '&#8594;',
                'comment'       => '#',
                'invitation'    => '+',
                'general'       => 'i',
            ];
            $icon = $typeIcons[$notif['type']] ?? 'i';
            ?>
            <div class="notification-item <?php echo $notifClass; ?>">
                <div class="notification-icon notification-icon-<?php echo htmlspecialchars($notif['type']); ?>">
                    <?php echo $icon; ?>
                </div>
                
                <div class="notification-content">
                    <p class="notification-message">
                        <?php echo htmlspecialchars($notif['message']); ?>
                    </p>
                    <span class="notification-time text-muted">
                        <?php echo htmlspecialchars($notif['created_at']); ?>
                    </span>
                </div>
                
                <div class="notification-actions">
                    <!-- Lien vers la ressource -->
                    <?php if (!empty($notif['link'])): ?>
                        <a href="<?php echo htmlspecialchars($notif['link']); ?>" 
                           class="btn btn-xs btn-outline">Voir</a>
                    <?php endif; ?>
                    
                    <!-- Bouton pour marquer comme lu -->
                    <?php if (!$notif['is_read']): ?>
                        <form method="POST" action="index.php?action=mark_read" class="inline-form">
                            <input type="hidden" name="notification_id" 
                                   value="<?php echo (int) $notif['id']; ?>">
                            <button type="submit" class="btn btn-xs btn-outline">Marquer lu</button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted notification-read-label">Lu</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
