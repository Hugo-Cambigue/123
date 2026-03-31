<?php
/**
 * ============================================================================
 * BOARD.PHP — Affichage du tableau Kanban
 * ============================================================================
 * 
 * Page principale du Kanban. Affiche :
 *   - Les colonnes du workflow (To Do, In Progress, Review, Done)
 *   - Les tâches dans chaque colonne (cartes Kanban)
 *   - Un formulaire de création de tâche
 *   - Des filtres de recherche combinables (GET)
 *   - Des boutons "Avancer" / "Reculer" pour déplacer les tâches (POST)
 * 
 * LAYOUT CSS :
 *   Le board utilise une disposition flexbox pour les colonnes,
 *   créant un affichage horizontal typique d'un Kanban.
 *   Chaque colonne contient les tâches correspondantes.
 * 
 * VARIABLES DISPONIBLES (fournies par ProjectController::board()) :
 *   $project     : array  — Données du projet
 *   $board       : array  — Données du board actuel
 *   $boards      : array  — Liste des boards du projet
 *   $columns     : array  — Colonnes du board
 *   $columnTasks : array  — Tâches groupées par colonne [column_id => [tasks]]
 *   $members     : array  — Membres du projet
 *   $labels      : array  — Labels du projet
 *   $filters     : array  — Filtres actuellement appliqués
 *   $hasFilters  : bool   — True si des filtres sont actifs
 *   $taskCounts  : array  — Compteurs par statut
 *   $unreadCount : int    — Notifications non lues
 * 
 * ============================================================================
 */
$pageTitle = htmlspecialchars($project['name']) . ' - Board - KanbanFlow';
require __DIR__ . '/layout/header.php';
?>

<!-- ================================================================
     EN-TÊTE DU BOARD
     ================================================================ -->
<div class="board-header">
    <div class="board-header-info">
        <h1><?php echo htmlspecialchars($project['name']); ?></h1>
        <p class="text-muted"><?php echo htmlspecialchars($board['name']); ?></p>
    </div>
    <div class="board-header-actions">
        <a href="index.php?action=members&amp;project_id=<?php echo (int) $project['id']; ?>" 
           class="btn btn-sm btn-outline">Membres</a>
        <a href="index.php?action=projects" class="btn btn-sm btn-outline">Retour aux projets</a>
    </div>
</div>

<!-- ================================================================
     COMPTEURS DE TÂCHES PAR STATUT
     ================================================================ -->
<div class="task-counts">
    <span class="count-badge count-todo">To Do : <?php echo (int) $taskCounts['todo']; ?></span>
    <span class="count-badge count-progress">In Progress : <?php echo (int) $taskCounts['in_progress']; ?></span>
    <span class="count-badge count-review">Review : <?php echo (int) $taskCounts['review']; ?></span>
    <span class="count-badge count-done">Done : <?php echo (int) $taskCounts['done']; ?></span>
</div>

<!-- ================================================================
     FILTRES ET RECHERCHE
     ================================================================
     Les filtres utilisent GET pour pouvoir être bookmarkés et partagés.
     Tous les filtres sont combinables (logique AND côté serveur).
-->
<details class="filters-section" <?php echo $hasFilters ? 'open' : ''; ?>>
    <summary class="btn btn-sm btn-outline">Recherche et filtres</summary>
    <form method="GET" action="index.php" class="filters-form">
        <!-- On conserve l'action et le project_id dans des champs hidden -->
        <input type="hidden" name="action" value="board">
        <input type="hidden" name="project_id" value="<?php echo (int) $project['id']; ?>">
        <input type="hidden" name="board_id" value="<?php echo (int) $board['id']; ?>">
        
        <div class="filters-grid">
            <!-- Recherche par titre -->
            <div class="form-group">
                <label for="search" class="form-label">Rechercher par titre</label>
                <input type="text" id="search" name="search" class="form-input" 
                       value="<?php echo htmlspecialchars($filters['search']); ?>"
                       placeholder="Titre de la tache...">
            </div>
            
            <!-- Filtre par statut -->
            <div class="form-group">
                <label for="filter_status" class="form-label">Statut</label>
                <select id="filter_status" name="filter_status" class="form-input">
                    <option value="">Tous</option>
                    <option value="todo" <?php echo $filters['status'] === 'todo' ? 'selected' : ''; ?>>To Do</option>
                    <option value="in_progress" <?php echo $filters['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                    <option value="review" <?php echo $filters['status'] === 'review' ? 'selected' : ''; ?>>Review</option>
                    <option value="done" <?php echo $filters['status'] === 'done' ? 'selected' : ''; ?>>Done</option>
                </select>
            </div>
            
            <!-- Filtre par utilisateur assigné -->
            <div class="form-group">
                <label for="filter_assigned" class="form-label">Assigne a</label>
                <select id="filter_assigned" name="filter_assigned" class="form-input">
                    <option value="">Tous</option>
                    <?php foreach ($members as $member): ?>
                        <option value="<?php echo (int) $member['id']; ?>"
                            <?php echo $filters['assigned_to'] == $member['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($member['username']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <!-- Filtre par date d'échéance -->
            <div class="form-group">
                <label for="filter_due_date" class="form-label">Echeance avant le</label>
                <input type="date" id="filter_due_date" name="filter_due_date" class="form-input"
                       value="<?php echo htmlspecialchars($filters['due_date']); ?>">
            </div>
        </div>
        
        <div class="filters-actions">
            <button type="submit" class="btn btn-sm btn-primary">Appliquer les filtres</button>
            <a href="index.php?action=board&amp;project_id=<?php echo (int) $project['id']; ?>&amp;board_id=<?php echo (int) $board['id']; ?>" 
               class="btn btn-sm btn-outline">Reinitialiser</a>
        </div>
    </form>
</details>

<!-- ================================================================
     FORMULAIRE : Création d'une nouvelle tâche
     ================================================================ -->
<details class="create-task-section">
    <summary class="btn btn-primary">+ Nouvelle tache</summary>
    <div class="create-task-form-wrapper">
        <form method="POST" action="index.php?action=create_task" class="create-task-form">
            <input type="hidden" name="board_id" value="<?php echo (int) $board['id']; ?>">
            
            <div class="form-row">
                <div class="form-group form-group-grow">
                    <label for="task_title" class="form-label">Titre de la tache</label>
                    <input type="text" id="task_title" name="title" class="form-input" 
                           required maxlength="200" placeholder="Ex: Implementer la page de connexion">
                </div>
                <div class="form-group">
                    <label for="task_priority" class="form-label">Priorite</label>
                    <select id="task_priority" name="priority" class="form-input">
                        <option value="low">Basse</option>
                        <option value="medium" selected>Moyenne</option>
                        <option value="high">Haute</option>
                        <option value="urgent">Urgente</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="task_desc" class="form-label">Description (optionnelle)</label>
                <textarea id="task_desc" name="description" class="form-input form-textarea" 
                          rows="2" placeholder="Decrivez la tache..."></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="task_assigned" class="form-label">Assigner a</label>
                    <select id="task_assigned" name="assigned_to" class="form-input">
                        <option value="">Non assignee</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?php echo (int) $member['id']; ?>">
                                <?php echo htmlspecialchars($member['username']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="task_due_date" class="form-label">Date d'echeance</label>
                    <input type="date" id="task_due_date" name="due_date" class="form-input">
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary">Creer la tache</button>
        </form>
    </div>
</details>


<?php if (canEditProject(getCurrentUserId(), (int) $project['id'])): ?>
    <details class="create-task-section">
        <summary class="btn btn-outline">+ Nouvelle colonne</summary>
        <div class="create-task-form-wrapper">
            <form method="POST" action="index.php?action=create_column">
                <input type="hidden" name="board_id" value="<?php echo (int) $board['id']; ?>">

                <div class="form-group">
                    <label for="column_name" class="form-label">Nom de la colonne</label>
                    <input type="text" id="column_name" name="name" class="form-input" required maxlength="50"
                           placeholder="Ex: En validation">
                </div>

                <button type="submit" class="btn btn-primary">Créer la colonne</button>
            </form>
        </div>
    </details>
<?php endif; ?>
<!-- ================================================================
     KANBAN BOARD — Affichage en colonnes
     ================================================================
     Chaque colonne affiche ses tâches.
     Les tâches ont des boutons POST pour avancer/reculer dans le workflow.
     Aucun JavaScript n'est utilisé : tout passe par des formulaires POST.
-->

<div class="kanban-board">
    <?php foreach ($columns as $index => $column): ?>
        <?php
        // Déterminer la classe CSS de la colonne selon sa position
        $columnClasses = ['column-todo', 'column-progress', 'column-review', 'column-done'];
        $columnClass = $columnClasses[$index] ?? 'column-todo';
        $tasks = $columnTasks[$column['id']] ?? [];
        ?>
        <div class="kanban-column <?php echo $columnClass; ?>">
            <!-- En-tête de la colonne -->
            <div class="kanban-column-header">
                <h3 class="kanban-column-title">
                    <?php echo htmlspecialchars($column['name']); ?>
                </h3>
                <span class="kanban-column-count"><?php echo count($tasks); ?></span>
            </div>
            
            <!-- Liste des tâches de cette colonne -->
            <div class="kanban-column-body">
                <?php if (empty($tasks)): ?>
                    <p class="kanban-empty">Aucune tache</p>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                        <div class="kanban-card priority-<?php echo htmlspecialchars($task['priority']); ?>">
                            <!-- Titre de la tâche (lien vers le détail) -->
                            <a href="index.php?action=task&amp;id=<?php echo (int) $task['id']; ?>" 
                               class="kanban-card-title">
                                <?php echo htmlspecialchars($task['title']); ?>
                            </a>
                            
                            <!-- Métadonnées de la tâche -->
                            <div class="kanban-card-meta">
                                <!-- Priorité -->
                                <span class="priority-badge priority-<?php echo htmlspecialchars($task['priority']); ?>">
                                    <?php
                                    $priorityLabels = [
                                        'low'    => 'Basse',
                                        'medium' => 'Moyenne',
                                        'high'   => 'Haute',
                                        'urgent' => 'Urgente',
                                    ];
                                    echo $priorityLabels[$task['priority']] ?? $task['priority'];
                                    ?>
                                </span>
                                
                                <!-- Assignation -->
                                <?php if (!empty($task['assigned_username'])): ?>
                                    <span class="assigned-badge">
                                        @<?php echo htmlspecialchars($task['assigned_username']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <!-- Date d'échéance -->
                                <?php if (!empty($task['due_date'])): ?>
                                    <?php
                                    $isOverdue = (strtotime($task['due_date']) < strtotime('today') && $task['status'] !== 'done');
                                    ?>
                                    <span class="due-date-badge <?php echo $isOverdue ? 'overdue' : ''; ?>">
                                        <?php echo htmlspecialchars($task['due_date']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                                                            <?php if (canEditProject(getCurrentUserId(), (int) $project['id'])): ?>
                                    <details class="inline-details">
                                        <summary class="btn btn-xs btn-outline">Gérer</summary>
                                        <div class="project-edit-form">
                                            <form method="POST" action="index.php?action=update_column">
                                                <input type="hidden" name="column_id" value="<?php echo (int) $column['id']; ?>">
                                                <div class="form-group">
                                                    <label class="form-label">Nom</label>
                                                    <input type="text" name="name" class="form-input"
                                                        value="<?php echo htmlspecialchars($column['name']); ?>" required maxlength="50">
                                                </div>
                                                <button type="submit" class="btn btn-sm btn-primary">Renommer</button>
                                            </form>

                                            <hr style="margin: 12px 0;">

                                            <form method="POST" action="index.php?action=delete_column">
                                                <input type="hidden" name="column_id" value="<?php echo (int) $column['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                            </form>
                                        </div>
                                    </details>
                                <?php endif; ?>
                            <!-- ================================================
                                 BOUTONS DE DÉPLACEMENT (WORKFLOW)
                                 ================================================
                                 Boutons POST pour déplacer la tâche :
                                   - "Precedent" envoie direction=prev
                                   - "Suivant" envoie direction=next
                                 Chaque transition est validée côté serveur.
                            -->
                            <div class="kanban-card-actions">
                                <?php
                                // Déterminer si on peut reculer ou avancer
                                $prevStatus = getPreviousStatus($task['status']);
                                $nextStatus = getNextStatus($task['status']);
                                ?>
                                
                                <?php if ($prevStatus): ?>
                                    <form method="POST" action="index.php?action=change_status" class="inline-form">
                                        <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                                        <input type="hidden" name="direction" value="prev">
                                        <button type="submit" class="btn btn-xs btn-outline" 
                                                title="Revenir a l'etape precedente">
                                            &#8592; Precedent
                                        </button>
                                    </form>
                                <?php endif; ?>
                                
                                <?php if ($nextStatus): ?>
                                    <form method="POST" action="index.php?action=change_status" class="inline-form">
                                        <input type="hidden" name="task_id" value="<?php echo (int) $task['id']; ?>">
                                        <input type="hidden" name="direction" value="next">
                                        <button type="submit" class="btn btn-xs btn-primary" 
                                                title="Passer a l'etape suivante">
                                            Suivant &#8594;
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
