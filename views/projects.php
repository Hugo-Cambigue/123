<?php
/**
 * ============================================================================
 * PROJECTS.PHP — Page de gestion des projets
 * ============================================================================
 * 
 * Affiche la liste complète des projets de l'utilisateur avec :
 *   - Formulaire de création de nouveau projet
 *   - Liste des projets existants avec options d'édition/suppression
 *   - Informations de chaque projet (nom, description, statut, propriétaire)
 * 
 * VARIABLES DISPONIBLES (fournies par ProjectController::projects()) :
 *   $projects    : array — Liste des projets de l'utilisateur
 *   $unreadCount : int   — Nombre de notifications non lues
 * 
 * SÉCURITÉ :
 *   - Toutes les données affichées sont échappées avec htmlspecialchars()
 *   - Les formulaires utilisent POST pour les actions de modification
 *   - La suppression nécessite une confirmation (taper "OUI")
 * 
 * ============================================================================
 */
$pageTitle = 'Mes Projets - KanbanFlow';
require __DIR__ . '/layout/header.php';
?>

<!-- ================================================================
     SECTION : EN-TÊTE + CRÉATION DE PROJET
     ================================================================ -->
<div class="page-header">
    <h1>Mes Projets</h1>
</div>

<!-- ================================================================
     FORMULAIRE : Création d'un nouveau projet
     ================================================================
     Le formulaire envoie les données en POST au contrôleur.
     Les champs name et description sont validés côté serveur.
-->
<section class="card form-section">
    <h2 class="card-title">Creer un nouveau projet</h2>
    <form method="POST" action="index.php?action=create_project" class="form-inline-group">
        <div class="form-group">
            <label for="project_name" class="form-label">Nom du projet</label>
            <input 
                type="text" 
                id="project_name" 
                name="name" 
                class="form-input" 
                required 
                maxlength="100"
                placeholder="Ex: Application Mobile v2"
            >
        </div>
        <div class="form-group">
            <label for="project_desc" class="form-label">Description (optionnelle)</label>
            <textarea 
                id="project_desc" 
                name="description" 
                class="form-input form-textarea" 
                rows="2"
                placeholder="Decrivez brievement votre projet..."
            ></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Creer le projet</button>
    </form>
</section>

<!-- ================================================================
     SECTION : Liste des projets existants
     ================================================================ -->
<section class="projects-section">
    <h2 class="section-title">Projets existants (<?php echo count($projects); ?>)</h2>

    <?php if (empty($projects)): ?>
        <div class="empty-state">
            <p>Vous n'avez aucun projet. Creez-en un ci-dessus !</p>
        </div>
    <?php else: ?>
        <div class="projects-list">
            <?php foreach ($projects as $project): ?>
                <div class="project-row">
                    <!-- Informations du projet -->
                    <div class="project-info">
                        <h3 class="project-name">
                            <a href="index.php?action=board&amp;project_id=<?php echo (int) $project['id']; ?>">
                                <?php echo htmlspecialchars($project['name']); ?>
                            </a>
                        </h3>
                        <p class="project-desc">
                            <?php echo htmlspecialchars($project['description'] ?? 'Aucune description'); ?>
                        </p>
                        <div class="project-meta">
                            <span class="badge badge-<?php echo htmlspecialchars($project['member_role']); ?>">
                                <?php echo htmlspecialchars($project['member_role']); ?>
                            </span>
                            <span class="text-muted">
                                Proprietaire : <?php echo htmlspecialchars($project['owner_name']); ?>
                            </span>
                            <span class="text-muted">
                                Cree le <?php echo htmlspecialchars($project['created_at']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <!-- Actions du projet -->
                    <div class="project-actions">
                        <a href="index.php?action=board&amp;project_id=<?php echo (int) $project['id']; ?>" 
                           class="btn btn-sm btn-primary">Board</a>
                        <a href="index.php?action=members&amp;project_id=<?php echo (int) $project['id']; ?>" 
                           class="btn btn-sm btn-outline">Membres</a>

                        <?php
                        // Seul le propriétaire (owner) ou l'admin peut modifier/supprimer
                        $isOwner = ($project['member_role'] === 'owner');
                        $isAdminUser = isAdmin();
                        ?>

                        <?php if ($isOwner || $isAdminUser): ?>
                            <!-- ================================================
                                 FORMULAIRE DE MODIFICATION DU PROJET
                                 ================================================
                                 Utilise details/summary pour un affichage compact
                                 sans JavaScript (élément HTML5 natif).
                            -->
                            <details class="project-edit-details">
                                <summary class="btn btn-sm btn-warning">Modifier</summary>
                                <div class="project-edit-form">
                                    <form method="POST" action="index.php?action=update_project">
                                        <input type="hidden" name="project_id" 
                                               value="<?php echo (int) $project['id']; ?>">
                                        <div class="form-group">
                                            <label class="form-label">Nom</label>
                                            <input type="text" name="name" class="form-input" 
                                                   value="<?php echo htmlspecialchars($project['name']); ?>" 
                                                   required maxlength="100">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Description</label>
                                            <textarea name="description" class="form-input form-textarea" 
                                                      rows="2"><?php echo htmlspecialchars($project['description'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Statut</label>
                                            <select name="status" class="form-input">
                                                <option value="active" <?php echo $project['status'] === 'active' ? 'selected' : ''; ?>>Actif</option>
                                                <option value="archived" <?php echo $project['status'] === 'archived' ? 'selected' : ''; ?>>Archive</option>
                                                <option value="closed" <?php echo $project['status'] === 'closed' ? 'selected' : ''; ?>>Ferme</option>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                                    </form>
                                </div>
                            </details>

                            <!-- ================================================
                                 FORMULAIRE DE SUPPRESSION DU PROJET
                                 ================================================
                                 Confirmation obligatoire : l'utilisateur doit
                                 taper "OUI" pour confirmer la suppression.
                            -->
                            <details class="project-delete-details">
                                <summary class="btn btn-sm btn-danger">Supprimer</summary>
                                <div class="project-delete-form">
                                    <form method="POST" action="index.php?action=delete_project">
                                        <input type="hidden" name="project_id" 
                                               value="<?php echo (int) $project['id']; ?>">
                                        <p class="text-danger">
                                            Cette action est irreversible ! Tapez <strong>OUI</strong> pour confirmer.
                                        </p>
                                        <div class="form-group">
                                            <input type="text" name="confirm_delete" class="form-input" 
                                                   placeholder='Tapez "OUI" pour confirmer' required>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-danger">Confirmer la suppression</button>
                                    </form>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
