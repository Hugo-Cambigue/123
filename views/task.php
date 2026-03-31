<?php
/**
 * ============================================================================
 * TASK.PHP — Page de détail d'une tâche
 * ============================================================================
 * 
 * Affiche toutes les informations d'une tâche :
 *   - Titre, description, statut, priorité
 *   - Assignation et date d'échéance
 *   - Labels associés
 *   - Commentaires
 *   - Historique d'activités
 *   - Formulaires de modification, déplacement, commentaire, labels
 * 
 * VARIABLES DISPONIBLES (fournies par TaskController::show()) :
 *   $task        : array  — Données complètes de la tâche
 *   $comments    : array  — Commentaires de la tâche
 *   $taskLabels  : array  — Labels associés à cette tâche
 *   $activities  : array  — Historique d'activités de la tâche
 *   $members     : array  — Membres du projet (pour l'assignation)
 *   $allLabels   : array  — Tous les labels du projet
 *   $nextStatus  : string|null — Prochain statut possible
 *   $prevStatus  : string|null — Statut précédent possible
 *   $canEdit     : bool   — L'utilisateur peut-il modifier cette tâche ?
 *   $unreadCount : int    — Notifications non lues
 * 
 * ============================================================================
 */
$pageTitle = htmlspecialchars($task['title']) . ' - KanbanFlow';
require __DIR__ . '/layout/header.php';

// Noms lisibles des statuts
$statusNames = [
    'todo'        => 'To Do',
    'in_progress' => 'In Progress',
    'review'      => 'Review',
    'done'        => 'Done',
];

// Noms lisibles des priorités
$priorityNames = [
    'low'    => 'Basse',
    'medium' => 'Moyenne',
    'high'   => 'Haute',
    'urgent' => 'Urgente',
];
?>

<!-- ================================================================
     EN-TÊTE DE LA TÂCHE
     ================================================================ -->
<div class="task-detail-header">
    <div class="task-detail-breadcrumb">
        <a href="index.php?action=board&amp;project_id=<?php echo (int) $task['project_id']; ?>">
            &#8592; Retour au board
        </a>
    </div>
    <h1 class="task-detail-title"><?php echo htmlspecialchars($task['title']); ?></h1>
    <div class="task-detail-badges">
        <span class="status-badge status-<?php echo htmlspecialchars($task['status']); ?>">
            <?php echo $statusNames[$task['status']] ?? $task['status']; ?>
        </span>
        <span class="priority-badge priority-<?php echo htmlspecialchars($task['priority']); ?>">
            <?php echo $priorityNames[$task['priority']] ?? $task['priority']; ?>
        </span>
        <?php if (!empty($task['assigned_username'])): ?>
            <span class="assigned-badge">
                Assigne a : @<?php echo htmlspecialchars($task['assigned_username']); ?>
            </span>
        <?php endif; ?>
        <?php if (!empty($task['due_date'])): ?>
            <?php $isOverdue = (strtotime($task['due_date']) < strtotime('today') && $task['status'] !== 'done'); ?>
            <span class="due-date-badge <?php echo $isOverdue ? 'overdue' : ''; ?>">
                Echeance : <?php echo htmlspecialchars($task['due_date']); ?>
            </span>
        <?php endif; ?>
    </div>
</div>

<div class="task-detail-grid">
    <!-- ================================================================
         COLONNE PRINCIPALE : Détails, commentaires
         ================================================================ -->
    <div class="task-detail-main">
        
        <!-- Description -->
        <section class="card">
            <h2 class="card-title">Description</h2>
            <div class="task-description">
                <?php if (!empty($task['description'])): ?>
                    <p><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
                <?php else: ?>
                    <p class="text-muted">Aucune description.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Labels associés -->
        <section class="card">
            <h2 class="card-title">Labels</h2>
            <div class="task-labels">
                <?php if (empty($taskLabels)): ?>
                    <p class="text-muted">Aucun label associe.</p>
                <?php else: ?>
                    <?php foreach ($taskLabels as $label): ?>
                        <span class="label-tag" style="background-color: <?php echo htmlspecialchars($label['color']); ?>;">
                            <?php echo htmlspecialchars($label['name']); ?>
                            <?php if ($canEdit): ?>
                                <!-- Formulaire POST pour retirer le label -->
                                <form method="POST" action="index.php?action=toggle_label" class="inline-form">
                                    <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                                    <input type="hidden" name="label_id" value="<?php echo (int) $label['id']; ?>">
                                    <input type="hidden" name="label_action" value="remove">
                                    <button type="submit" class="label-remove" title="Retirer ce label">x</button>
                                </form>
                            <?php endif; ?>
                        </span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($canEdit && !empty($allLabels)): ?>
                <!-- Formulaire pour ajouter un label -->
                <form method="POST" action="index.php?action=toggle_label" class="label-add-form">
                    <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                    <input type="hidden" name="label_action" value="add">
                    <div class="form-row">
                        <select name="label_id" class="form-input" required>
                            <option value="">Ajouter un label...</option>
                            <?php
                            // Afficher uniquement les labels non associés
                            $associatedIds = array_column($taskLabels, 'id');
                            foreach ($allLabels as $label):
                                if (!in_array($label['id'], $associatedIds)):
                            ?>
                                <option value="<?php echo (int) $label['id']; ?>">
                                    <?php echo htmlspecialchars($label['name']); ?>
                                </option>
                            <?php
                                endif;
                            endforeach;
                            ?>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline">Ajouter</button>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <!-- ================================================================
             COMMENTAIRES
             ================================================================ -->
        <section class="card">
            <h2 class="card-title">Commentaires (<?php echo count($comments); ?>)</h2>
            
            <?php if (empty($comments)): ?>
                <p class="text-muted">Aucun commentaire pour le moment.</p>
            <?php else: ?>
                <div class="comments-list">
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment-item">
                            <div class="comment-header">
                                <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                <span class="text-muted">
                                    le <?php echo htmlspecialchars($comment['created_at']); ?>
                                </span>
                            </div>
                            <div class="comment-body">
                                <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Formulaire d'ajout de commentaire -->
            <form method="POST" action="index.php?action=add_comment" class="comment-form">
                <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                <div class="form-group">
                    <label for="comment_content" class="form-label">Ajouter un commentaire</label>
                    <textarea id="comment_content" name="content" class="form-input form-textarea" 
                              rows="3" required placeholder="Votre commentaire..."></textarea>
                </div>
                <button type="submit" class="btn btn-sm btn-primary">Publier</button>
            </form>
        </section>

        <!-- ================================================================
             HISTORIQUE D'ACTIVITÉS
             ================================================================ -->
        <section class="card">
            <h2 class="card-title">Historique</h2>
            <?php if (empty($activities)): ?>
                <p class="text-muted">Aucune activite enregistree.</p>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($activities as $act): ?>
                        <div class="activity-item activity-item-small">
                            <strong><?php echo htmlspecialchars($act['username']); ?></strong>
                            <?php echo htmlspecialchars($act['description']); ?>
                            <span class="text-muted">
                                — <?php echo htmlspecialchars($act['created_at']); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- ================================================================
         COLONNE LATÉRALE : Actions et workflow
         ================================================================ -->
    <div class="task-detail-sidebar">
        
        <!-- Déplacement dans le workflow -->
        <section class="card">
            <h2 class="card-title">Workflow</h2>
            <p class="text-muted">
                Statut actuel : <strong><?php echo $statusNames[$task['status']] ?? $task['status']; ?></strong>
            </p>
            
            <div class="workflow-actions">
                        <?php if ($prevColumn): ?>
                <form method="POST" action="index.php?action=change_status">
                    <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                    <input type="hidden" name="direction" value="prev">
                    <button type="submit" class="btn btn-outline btn-full">
                        &#8592; Revenir à "<?php echo htmlspecialchars($prevColumn['name']); ?>"
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($nextColumn): ?>
                <form method="POST" action="index.php?action=change_status">
                    <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                    <input type="hidden" name="direction" value="next">
                    <button type="submit" class="btn btn-primary btn-full">
                        Passer à "<?php echo htmlspecialchars($nextColumn['name']); ?>" &#8594;
                    </button>
                </form>
            <?php endif; ?>

            <?php if (!$prevColumn && !$nextColumn): ?>
                <p class="text-success workflow-done">Cette tâche est dans une colonne isolée.</p>
            <?php endif; ?>
            </div>
        </section>

        <!-- Informations -->
        <section class="card">
            <h2 class="card-title">Informations</h2>
            <dl class="info-list">
                <dt>Board</dt>
                <dd><?php echo htmlspecialchars($task['board_name']); ?></dd>
                
                <dt>Colonne</dt>
                <dd><?php echo htmlspecialchars($task['column_name']); ?></dd>
                
                <dt>Creee par</dt>
                <dd><?php echo htmlspecialchars($task['creator_username']); ?></dd>
                
                <dt>Creee le</dt>
                <dd><?php echo htmlspecialchars($task['created_at']); ?></dd>
                
                <dt>Mise a jour</dt>
                <dd><?php echo htmlspecialchars($task['updated_at']); ?></dd>
            </dl>
        </section>

        <?php if ($canEdit): ?>
            <!-- ================================================================
                 FORMULAIRE DE MODIFICATION DE LA TÂCHE
                 ================================================================ -->
            <section class="card">
                <h2 class="card-title">Modifier la tache</h2>
                <form method="POST" action="index.php?action=update_task">
                    <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                    
                    <div class="form-group">
                        <label for="edit_title" class="form-label">Titre</label>
                        <input type="text" id="edit_title" name="title" class="form-input" 
                               value="<?php echo htmlspecialchars($task['title']); ?>" required maxlength="200">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_desc" class="form-label">Description</label>
                        <textarea id="edit_desc" name="description" class="form-input form-textarea" 
                                  rows="3"><?php echo htmlspecialchars($task['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_priority" class="form-label">Priorite</label>
                        <select id="edit_priority" name="priority" class="form-input">
                            <option value="low" <?php echo $task['priority'] === 'low' ? 'selected' : ''; ?>>Basse</option>
                            <option value="medium" <?php echo $task['priority'] === 'medium' ? 'selected' : ''; ?>>Moyenne</option>
                            <option value="high" <?php echo $task['priority'] === 'high' ? 'selected' : ''; ?>>Haute</option>
                            <option value="urgent" <?php echo $task['priority'] === 'urgent' ? 'selected' : ''; ?>>Urgente</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_assigned" class="form-label">Assigner a</label>
                        <select id="edit_assigned" name="assigned_to" class="form-input">
                            <option value="">Non assignee</option>
                            <?php foreach ($members as $member): ?>
                                <option value="<?php echo (int) $member['id']; ?>"
                                    <?php echo (int) ($task['assigned_to'] ?? 0) === (int) $member['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($member['username']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_due_date" class="form-label">Date d'echeance</label>
                        <input type="date" id="edit_due_date" name="due_date" class="form-input"
                               value="<?php echo htmlspecialchars($task['due_date'] ?? ''); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-full">Enregistrer</button>
                </form>
            </section>

            <!-- ================================================================
                 SUPPRESSION DE LA TÂCHE
                 ================================================================ -->
            <section class="card">
                <h2 class="card-title text-danger">Zone dangereuse</h2>
                <form method="POST" action="index.php?action=delete_task">
                    <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                    <button type="submit" class="btn btn-danger btn-full">Supprimer cette tache</button>
                </form>
            </section>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
