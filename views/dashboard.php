<?php
/**
 * ============================================================================
 * DASHBOARD.PHP — Tableau de bord de l'utilisateur
 * ============================================================================
 * 
 * Page principale après connexion. Affiche :
 *   - Un résumé rapide des projets de l'utilisateur
 *   - Les activités récentes
 *   - Des raccourcis vers les actions principales
 * 
 * VARIABLES DISPONIBLES (fournies par ProjectController::dashboard()) :
 *   $projects         : array — Liste des projets de l'utilisateur
 *   $unreadCount      : int   — Nombre de notifications non lues
 *   $recentActivities : array — Dernières activités globales
 * 
 * ============================================================================
 */
$pageTitle = 'Tableau de bord - KanbanFlow';
require __DIR__ . '/layout/header.php';
?>

<!-- ================================================================
     SECTION : EN-TÊTE DU TABLEAU DE BORD
     ================================================================ -->
<div class="dashboard-header">
    <div class="dashboard-welcome">
        <h1>Bienvenue, <?php echo htmlspecialchars(getCurrentUsername()); ?></h1>
        <p class="text-muted">Voici un apercu de vos projets et activites recentes.</p>
    </div>
    <div class="dashboard-actions">
        <a href="index.php?action=projects" class="btn btn-primary">Voir mes projets</a>
    </div>
</div>

<!-- ================================================================
     SECTION : STATISTIQUES RAPIDES
     ================================================================
     Affiche le nombre de projets actifs de l'utilisateur.
-->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-number"><?php echo count($projects); ?></div>
        <div class="stat-label">Projets actifs</div>
    </div>
    <div class="stat-card">
        <div class="stat-number"><?php echo $unreadCount; ?></div>
        <div class="stat-label">Notifications non lues</div>
    </div>
</div>

<!-- ================================================================
     SECTION : LISTE DES PROJETS
     ================================================================
     Affiche les projets sous forme de cartes.
     Chaque carte contient le nom, la description et un lien vers le board.
-->
<section class="dashboard-section">
    <h2 class="section-title">Mes projets</h2>

    <?php if (empty($projects)): ?>
        <!-- Message si aucun projet -->
        <div class="empty-state">
            <p>Vous n'avez aucun projet pour le moment.</p>
            <a href="index.php?action=projects" class="btn btn-primary">Creer un projet</a>
        </div>
    <?php else: ?>
        <div class="projects-grid">
            <?php foreach ($projects as $project): ?>
                <div class="project-card">
                    <div class="project-card-header">
                        <h3 class="project-card-title">
                            <a href="index.php?action=board&amp;project_id=<?php echo (int) $project['id']; ?>">
                                <?php echo htmlspecialchars($project['name']); ?>
                            </a>
                        </h3>
                        <span class="badge badge-<?php echo htmlspecialchars($project['member_role']); ?>">
                            <?php echo htmlspecialchars($project['member_role']); ?>
                        </span>
                    </div>
                    <p class="project-card-desc">
                        <?php
                                $description = $project['description'] ?? 'Aucune description';
                                $shortDescription = strlen($description) > 120 ? substr($description, 0, 120) . '...' : $description;
                                echo htmlspecialchars($shortDescription);
                                ?>
                    </p>
                    <div class="project-card-footer">
                        <span class="text-muted">
                            Proprietaire : <?php echo htmlspecialchars($project['owner_name']); ?>
                        </span>
                        <a href="index.php?action=board&amp;project_id=<?php echo (int) $project['id']; ?>" class="btn btn-sm btn-outline">
                            Ouvrir le board
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- ================================================================
     SECTION : ACTIVITÉS RÉCENTES
     ================================================================
     Journal des dernières actions dans les projets de l'utilisateur.
-->
<section class="dashboard-section">
    <h2 class="section-title">Activites recentes</h2>

    <?php if (empty($recentActivities)): ?>
        <p class="text-muted">Aucune activite recente.</p>
    <?php else: ?>
        <div class="activity-list">
            <?php foreach ($recentActivities as $activity): ?>
                <div class="activity-item">
                    <div class="activity-icon activity-icon-<?php echo htmlspecialchars($activity['action_type']); ?>">
                        <!-- Icône textuelle selon le type d'action -->
                        <?php
                        $icons = [
                            'create'        => '+',
                            'update'        => '~',
                            'delete'        => 'x',
                            'status_change' => '&#8594;',
                            'assign'        => '@',
                            'comment'       => '#',
                            'member_add'    => '+@',
                            'member_remove' => '-@',
                        ];
                        echo $icons[$activity['action_type']] ?? '?';
                        ?>
                    </div>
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
