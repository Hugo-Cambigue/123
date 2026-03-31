<?php
/**
 * ============================================================================
 * REGISTER.PHP — Page d'inscription
 * ============================================================================
 * 
 * Affiche le formulaire d'inscription avec 4 champs :
 *   - Nom d'utilisateur (3-50 caractères, alphanumérique)
 *   - Email (format valide, unique)
 *   - Mot de passe (minimum 6 caractères)
 *   - Confirmation du mot de passe
 * 
 * Toute la validation se fait côté serveur dans AuthController::register().
 * 
 * ============================================================================
 */
$pageTitle = 'Inscription - KanbanFlow';
require __DIR__ . '/../layout/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title">Creer un compte</h1>
        <p class="auth-subtitle">Rejoignez KanbanFlow pour gerer vos projets</p>
        
        <form method="POST" action="index.php?action=do_register" class="auth-form">
            
            <!-- Nom d'utilisateur -->
            <div class="form-group">
                <label for="username" class="form-label">Nom d'utilisateur</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    class="form-input" 
                    required
                    minlength="3"
                    maxlength="50"
                    placeholder="ex: jean_dupont"
                    autocomplete="username"
                >
                <small class="form-hint">3-50 caracteres, lettres, chiffres et underscores uniquement</small>
            </div>
            
            <!-- Email -->
            <div class="form-group">
                <label for="email" class="form-label">Adresse email</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-input" 
                    required
                    placeholder="votre@email.com"
                    autocomplete="email"
                >
            </div>
            
            <!-- Mot de passe -->
            <div class="form-group">
                <label for="password" class="form-label">Mot de passe</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input" 
                    required
                    minlength="6"
                    placeholder="Minimum 6 caracteres"
                    autocomplete="new-password"
                >
            </div>
            
            <!-- Confirmation mot de passe -->
            <div class="form-group">
                <label for="confirm_password" class="form-label">Confirmer le mot de passe</label>
                <input 
                    type="password" 
                    id="confirm_password" 
                    name="confirm_password" 
                    class="form-input" 
                    required
                    minlength="6"
                    placeholder="Retapez votre mot de passe"
                    autocomplete="new-password"
                >
            </div>
            
            <button type="submit" class="btn btn-primary btn-full">Creer mon compte</button>
        </form>
        
        <p class="auth-footer">
            Deja un compte ? 
            <a href="index.php?action=login" class="auth-link">Se connecter</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
