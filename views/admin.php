<?php
/**
 * ============================================================================
 * ADMIN.PHP — Panneau d'administration
 * ============================================================================
 * 
 * Page réservée aux administrateurs. Affiche :
 *   - Statistiques globales (utilisateurs, projets, tâches)
 *   - Liste de tous les utilisateurs avec changement de rôle / suppression
 *   - Liste de tous les projets
 *   - Activités récentes globales
 * 
 * SÉCURITÉ :
 *   - Cette page est protégée par requireAdmin() dans AdminController
 *   - Seul un utilisateur avec le rôle 'admin' peut y accéder
 *   - Un admin ne peut pas modifier son propre rôle ni se supprimer
 * 
 * VARIABLES DISPONIBLES (fournies par AdminController::index()) :
 *   $stats       : array — Statistiques [users, projects, tasks]
 *   $users       : array — Liste de tous les utilisateurs
 *   $projects    : array — Liste de tous les projets
 *   $activities  : array — Activités récentes
 *   $unreadCount : int   — Notifications non lues
 * 
 * ============================================================================
 */
$pageTitle = 'Administration - KanbanFlow';
require __DIR__ . '/layout/header.php';
?>

<!-- ================================================================
     EN-TÊTE ADMIN
     ================================================================ -->
<div class="page-header">
    <h1>Panneau d'administration</h1>
</div>

<!-- ================================================================
     STATISTIQUES GLOBALES
     ================================================================ -->
<div class="stats-grid stats-grid-3">
    <div class="stat-card stat-card-users">
        <div class="stat-number"><?php echo (int) $stats['users']; ?></div>
        <div class="stat-label">Utilisateurs</div>
    </div>
    <div class="stat-card stat-card-projects">
        <div class="stat-number"><?php echo (int) $stats['projects']; ?></div>
        <div class="stat-label">Projets</div>
    </div>
    <div class="stat-card stat-card-tasks">
        <div class="stat-number"><?php echo (int) $stats['tasks']; ?></div>
        <div class="stat-label">Taches</div>
    </div>
</div>

<!-- ================================================================
     GESTION DES UTILISATEURS
     ================================================================ -->
<section class="admin-section">
    <h2 class="section-title">Gestion des utilisateurs (<?php echo count($users); ?>)</h2>
    
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom d'utilisateur</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Inscription</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo (int) $user['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo htmlspecialchars($user['role']); ?>">
                                <?php echo htmlspecialchars($user['role']); ?>
                            </span>
                        </td>
                        <td class="text-muted"><?php echo htmlspecialchars($user['created_at']); ?></td>
                        <td>
                            <?php if ((int) $user['id'] !== getCurrentUserId()): ?>
                                <!-- Formulaire de changement de rôle -->
                                <form method="POST" action="index.php?action=change_role" class="inline-form">
                                    <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                                    <select name="role" class="form-input form-input-sm">
                                        <option value="visitor" <?php echo $user['role'] === 'visitor' ? 'selected' : ''; ?>>Visitor</option>
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <button type="submit" class="btn btn-xs btn-outline">Changer</button>
                                </form>
                                
                                <!-- Formulaire de suppression -->
                                <details class="inline-details">
                                    <summary class="btn btn-xs btn-danger">Supprimer</summary>
                                    <form method="POST" action="index.php?action=delete_user" class="delete-confirm-form">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $user['id']; ?>">
                                        <input type="text" name="confirm_delete" class="form-input form-input-sm" 
                                               placeholder='Tapez "OUI"' required>
                                        <button type="submit" class="btn btn-xs btn-danger">Confirmer</button>
                                    </form>
                                </details>
                            <?php else: ?>
                                <span class="text-muted">(Vous)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ================================================================
     LISTE DE TOUS LES PROJETS
     ================================================================ -->
<section class="admin-section">
    <h2 class="section-title">Tous les projets (<?php echo count($projects); ?>)</h2>
    
    <?php if (empty($projects)): ?>
        <p class="text-muted">Aucun projet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Proprietaire</th>
                        <th>Statut</th>
                        <th>Cree le</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <td><?php echo (int) $project['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($project['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($project['owner_name']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo htmlspecialchars($project['status']); ?>">
                                    <?php echo htmlspecialchars($project['status']); ?>
                                </span>
                            </td>
                            <td class="text-muted"><?php echo htmlspecialchars($project['created_at']); ?></td>
                            <td>
                                <a href="index.php?action=board&amp;project_id=<?php echo (int) $project['id']; ?>" 
                                   class="btn btn-xs btn-outline">Voir</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- ================================================================
     ACTIVITÉS RÉCENTES
     ================================================================ -->
<section class="admin-section">
    <h2 class="section-title">Activites recentes</h2>
    
    <?php if (empty($activities)): ?>
        <p class="text-muted">Aucune activite.</p>
    <?php else: ?>
        <div class="activity-list">
            <?php foreach ($activities as $activity): ?>
                <div class="activity-item">
                    <div class="activity-content">
                        <strong><?php echo htmlspecialchars($activity['username']); ?></strong>
                        <?php echo htmlspecialchars($activity['description']); ?>
                        <?php if (!empty($activity['project_name'])): ?>
                            <span class="text-muted">
                                dans <?php echo htmlspecialchars($activity['project_name']); ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="activity-time">
                        <?php echo htmlspecialchars($activity['created_at']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
