<?php
/**
 * ============================================================================
 * MEMBERS.PHP — Page de gestion des membres d'un projet
 * ============================================================================
 * 
 * Affiche la liste des membres du projet et permet :
 *   - Voir tous les membres avec leur rôle
 *   - Ajouter un nouveau membre (si owner/admin)
 *   - Retirer un membre (si owner/admin, sauf le propriétaire)
 * 
 * VARIABLES DISPONIBLES (fournies par ProjectController::members()) :
 *   $project     : array — Données du projet
 *   $members     : array — Liste des membres du projet
 *   $canManage   : bool  — L'utilisateur peut-il gérer les membres ?
 *   $allUsers    : array — Liste de tous les utilisateurs (pour l'ajout)
 *   $unreadCount : int   — Notifications non lues
 * 
 * ============================================================================
 */
$pageTitle = 'Membres - ' . htmlspecialchars($project['name']) . ' - KanbanFlow';
require __DIR__ . '/layout/header.php';
?>

<!-- ================================================================
     EN-TÊTE
     ================================================================ -->
<div class="page-header">
    <div>
        <h1>Membres du projet</h1>
        <p class="text-muted"><?php echo htmlspecialchars($project['name']); ?></p>
    </div>
    <div>
        <a href="index.php?action=board&amp;project_id=<?php echo (int) $project['id']; ?>" 
           class="btn btn-sm btn-outline">&#8592; Retour au board</a>
    </div>
</div>

<!-- ================================================================
     FORMULAIRE : Ajouter un membre
     ================================================================
     Visible uniquement si l'utilisateur peut gérer les membres
     (propriétaire du projet ou admin).
-->
<?php if ($canManage): ?>
    <section class="card form-section">
        <h2 class="card-title">Ajouter un membre</h2>
        <form method="POST" action="index.php?action=add_member" class="form-inline-group">
            <input type="hidden" name="project_id" value="<?php echo (int) $project['id']; ?>">
            
            <div class="form-group form-group-grow">
                <label for="user_select" class="form-label">Selectionner un utilisateur</label>
                <select id="user_select" name="user_id" class="form-input" required>
                    <option value="">Choisir un utilisateur...</option>
                    <?php
                    // Filtrer les utilisateurs qui ne sont pas déjà membres
                    $memberIds = array_column($members, 'id');
                    foreach ($allUsers as $user):
                        if (!in_array($user['id'], $memberIds)):
                    ?>
                        <option value="<?php echo (int) $user['id']; ?>">
                            <?php echo htmlspecialchars($user['username']); ?> 
                            (<?php echo htmlspecialchars($user['email']); ?>)
                        </option>
                    <?php
                        endif;
                    endforeach;
                    ?>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">Ajouter au projet</button>
        </form>
    </section>
<?php endif; ?>

<!-- ================================================================
     LISTE DES MEMBRES
     ================================================================ -->
<section class="members-section">
    <h2 class="section-title">Membres actuels (<?php echo count($members); ?>)</h2>
    
    <div class="members-list">
        <?php foreach ($members as $member): ?>
            <div class="member-row">
                <div class="member-info">
                    <div class="member-avatar">
                        <?php echo strtoupper(mb_substr($member['username'], 0, 1)); ?>
                    </div>
                    <div class="member-details">
                        <strong><?php echo htmlspecialchars($member['username']); ?></strong>
                        <span class="text-muted"><?php echo htmlspecialchars($member['email']); ?></span>
                    </div>
                </div>
                <div class="member-meta">
                    <span class="badge badge-<?php echo htmlspecialchars($member['role']); ?>">
                        <?php echo htmlspecialchars($member['role']); ?>
                    </span>
                    <span class="text-muted">
                        Depuis le <?php echo htmlspecialchars($member['joined_at']); ?>
                    </span>
                </div>
                <div class="member-actions">
                    <?php
                    // On ne peut pas retirer le propriétaire (rôle 'owner')
                    // Seul le gestionnaire peut retirer des membres
                    if ($canManage && $member['role'] !== 'owner'):
                    ?>
                        <form method="POST" action="index.php?action=remove_member" class="inline-form">
                            <input type="hidden" name="project_id" value="<?php echo (int) $project['id']; ?>">
                            <input type="hidden" name="user_id" value="<?php echo (int) $member['id']; ?>">
                            <button type="submit" class="btn btn-xs btn-danger">Retirer</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
