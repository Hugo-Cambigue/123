<?php
/**
 * ============================================================================
 * HEADER.PHP — En-tête commun à toutes les pages
 * ============================================================================
 * 
 * Ce fichier est inclus au début de chaque vue pour afficher :
 *   - Le doctype HTML5 et les balises meta
 *   - Le chargement de la feuille de style CSS
 *   - La barre de navigation principale
 *   - Les messages flash (notifications temporaires)
 * 
 * SÉCURITÉ :
 *   - htmlspecialchars() est utilisé pour échapper les données affichées
 *     afin de prévenir les attaques XSS (Cross-Site Scripting).
 *   - ENT_QUOTES échappe aussi les guillemets simples et doubles.
 * 
 * ============================================================================
 */

// S'assurer que la session est démarrée
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/flash.php';
startSecureSession();

// Récupérer le nombre de notifications non lues (si connecté)
$headerUnreadCount = 0;
if (isLoggedIn()) {
    require_once __DIR__ . '/../../models/Notification.php';
    $headerNotifModel = new Notification();
    $headerUnreadCount = $headerNotifModel->countUnread(getCurrentUserId());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <!-- ================================================================
         META TAGS
         ================================================================
         charset utf-8 : Supporte tous les caractères Unicode
         viewport : Assure un rendu responsive sur mobile
    -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'KanbanFlow - Gestion de Projets Agile'); ?></title>
    
    <!-- Feuille de style CSS principale -->
    <link rel="stylesheet" href="public/style.css">
</head>
<body>
    <!-- ================================================================
         BARRE DE NAVIGATION
         ================================================================
         Affiche les liens de navigation selon l'état de connexion.
         - Non connecté : Accueil, Connexion, Inscription
         - Connecté : Dashboard, Projets, Notifications, Admin (si admin), Déconnexion
    -->
    <nav class="navbar">
        <div class="navbar-container">
            <!-- Logo / Nom de l'application -->
            <a href="index.php" class="navbar-brand">
                <span class="brand-icon">&#9632;</span> KanbanFlow
            </a>
            
            <!-- Liens de navigation -->
            <div class="navbar-links">
                <?php if (isLoggedIn()): ?>
                    <!-- ============================================
                         Menu pour utilisateur connecté
                    ============================================ -->
                    <a href="index.php?action=dashboard" class="nav-link">Tableau de bord</a>
                    <a href="index.php?action=projects" class="nav-link">Projets</a>
                    <a href="index.php?action=notifications" class="nav-link nav-notif">
                        Notifications
                        <?php if ($headerUnreadCount > 0): ?>
                            <span class="notif-badge"><?php echo $headerUnreadCount; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <?php if (isAdmin()): ?>
                        <!-- Lien admin visible uniquement pour les administrateurs -->
                        <a href="index.php?action=admin" class="nav-link nav-admin">Admin</a>
                    <?php endif; ?>
                    
                    <span class="nav-user">
                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', getCurrentUsername()))); ?>
                        (<?php echo htmlspecialchars(ucwords(str_replace('_', ' ', getCurrentUserRole()))); ?>)
                    </span>
                    
                    <!-- Formulaire POST pour la déconnexion (pas un simple lien GET) -->
                    <!-- Utiliser POST pour la déconnexion empêche les attaques CSRF basiques -->
                    <form method="POST" action="index.php?action=logout" class="nav-logout-form">
                        <button type="submit" class="nav-link btn-link">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <!-- ============================================
                         Menu pour visiteur non connecté
                    ============================================ -->
                    <a href="index.php?action=login" class="nav-link">Connexion</a>
                    <a href="index.php?action=register" class="nav-link">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    
    <!-- ================================================================
         MESSAGES FLASH
         ================================================================
         Affiche les messages flash stockés en session.
         Chaque message a un type (success, error, warning, info)
         qui détermine la couleur du bandeau.
         Les messages sont affichés une seule fois puis supprimés.
    -->
    <div class="container">
        <?php
        $flashMessages = getFlashMessages();
        if (!empty($flashMessages)):
        ?>
            <div class="flash-messages">
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="flash flash-<?php echo htmlspecialchars($flash['type']); ?>">
                        <?php echo htmlspecialchars($flash['message']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Début du contenu principal -->
    <main class="container main-content">
