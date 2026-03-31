<?php
/**
 * ============================================================================
 * LOGIN.PHP — Page de connexion
 * ============================================================================
 * 
 * Affiche le formulaire de connexion.
 * Le formulaire envoie les données en POST vers index.php?action=do_login.
 * La validation se fait entièrement côté serveur (pas de JavaScript).
 * 
 * ============================================================================
 */
$pageTitle = 'Connexion - KanbanFlow';
require __DIR__ . '/../layout/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title">Connexion</h1>
        <p class="auth-subtitle">Connectez-vous pour acceder a vos projets</p>
        
        <!-- ================================================================
             FORMULAIRE DE CONNEXION
             ================================================================
             method="POST" : Les données sont envoyées dans le corps de la requête
             (pas visible dans l'URL, contrairement à GET).
             action : Pointe vers le routeur avec l'action de traitement.
        -->
        <form method="POST" action="index.php?action=do_login" class="auth-form">
            
            <!-- Champ Email -->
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
            
            <!-- Champ Mot de passe -->
            <div class="form-group">
                <label for="password" class="form-label">Mot de passe</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-input" 
                    required
                    placeholder="Votre mot de passe"
                    autocomplete="current-password"
                >
            </div>
            
            
            <!-- Bouton de soumission -->
            <button type="submit" class="btn btn-primary btn-full">Se connecter</button>
        
        </form>
              <!-- ================================================================
     COMPTES DE TEST
     ================================================================ -->
<div style="margin-top: 25px; padding: 15px; border: 1px solid #ddd; border-radius: 8px; background: #f8f9fa;">
    <h3 style="margin-bottom: 10px;">Comptes de test</h3>
    <p style="font-size: 14px; color: #666;">
        Utilisez ces comptes pour tester l'application :
    </p>

    <ul style="line-height: 1.8; padding-left: 15px;">
        <li>
            <strong>Administrateur</strong><br>
            Email : <code>admin@test.com</code><br>
            Mot de passe : <code>Admin123!</code>
        </li>

        <li style="margin-top: 10px;">
            <strong>Chef de projet</strong><br>
            Email : <code>manager@test.com</code><br>
            Mot de passe : <code>Manager123!</code>
        </li>

        <li style="margin-top: 10px;">
            <strong>Utilisateur</strong><br>
            Email : <code>user@test.com</code><br>
            Mot de passe : <code>User123!</code>
        </li>
    </ul>
</div>

        <p class="auth-footer">
            Pas encore de compte ? 
            <a href="index.php?action=register" class="auth-link">Creer un compte</a>
        </p>
    </div>
</div>

<?php require __DIR__ . '/../layout/footer.php'; ?>
