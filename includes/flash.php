<?php
/**
 * ============================================================================
 * FLASH.PHP — Gestion des messages flash (notifications temporaires)
 * ============================================================================
 * 
 * Les messages flash sont des messages qui s'affichent une seule fois
 * après une action (création, modification, erreur, etc.).
 * 
 * FONCTIONNEMENT :
 *   1. Un contrôleur stocke un message flash dans la session
 *   2. L'utilisateur est redirigé vers une autre page
 *   3. La page affiche le message flash
 *   4. Le message est automatiquement supprimé de la session
 * 
 * TYPES DE MESSAGES :
 *   - success : Action réussie (vert)
 *   - error   : Erreur (rouge)
 *   - warning : Avertissement (orange)
 *   - info    : Information (bleu)
 * 
 * UTILISATION :
 *   setFlash('success', 'Projet créé avec succès !');
 *   header('Location: index.php?action=projects');
 * 
 * ============================================================================
 */

/**
 * Stocke un message flash dans la session.
 * 
 * Le message sera affiché une seule fois sur la prochaine page chargée,
 * puis automatiquement supprimé.
 * 
 * @param string $type    Le type de message ('success', 'error', 'warning', 'info')
 * @param string $message Le contenu du message à afficher
 */
function setFlash(string $type, string $message): void
{
    // On stocke le message dans un tableau de session dédié
    // Cela permet d'avoir plusieurs messages flash en même temps
    $_SESSION['flash_messages'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Récupère et supprime tous les messages flash de la session.
 * 
 * Cette fonction est appelée dans le template (header.php) pour afficher
 * les messages. Une fois récupérés, ils sont supprimés de la session
 * pour ne pas s'afficher à nouveau.
 * 
 * @return array Tableau des messages flash (peut être vide)
 */
function getFlashMessages(): array
{
    // Récupérer les messages s'ils existent, sinon retourner un tableau vide
    $messages = $_SESSION['flash_messages'] ?? [];
    
    // Supprimer les messages de la session (affichage unique)
    unset($_SESSION['flash_messages']);
    
    return $messages;
}

/**
 * Vérifie s'il y a des messages flash en attente.
 * 
 * @return bool true s'il y a des messages flash à afficher
 */
function hasFlashMessages(): bool
{
    return !empty($_SESSION['flash_messages']);
}
