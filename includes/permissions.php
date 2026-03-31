<?php
/**
 * ============================================================================
 * PERMISSIONS.PHP — Centralisation des règles de permissions
 * ============================================================================
 * 
 * Ce fichier centralise TOUTES les vérifications de permissions de l'application.
 * 
 * PRINCIPE : Chaque action sensible doit passer par une fonction de ce fichier.
 * Cela évite de disperser les vérifications dans les contrôleurs et garantit
 * une application cohérente des règles de sécurité.
 * 
 * RÔLES :
 *   - visitor : Peut uniquement consulter les pages publiques
 *   - user    : Peut créer des projets, des tâches, commenter
 *   - owner   : Propriétaire d'un projet (tous les droits sur ce projet)
 *   - member  : Membre invité d'un projet (droits limités)
 *   - admin   : Administrateur global (tous les droits sur tout)
 * 
 * RÈGLES FONDAMENTALES :
 *   1. Un utilisateur ne peut modifier que ses propres ressources (sauf admin)
 *   2. Seul owner/admin peut supprimer un projet
 *   3. Seul admin peut gérer les utilisateurs
 *   4. Les permissions sont TOUJOURS vérifiées côté serveur
 * 
 * ============================================================================
 */

// On a besoin de la connexion BDD pour vérifier les appartenances
require_once __DIR__ . '/../config/database.php';

/**
 * Vérifie si l'utilisateur est membre d'un projet.
 * 
 * Un utilisateur est considéré membre s'il apparaît dans la table project_members
 * avec n'importe quel rôle (owner ou member).
 * 
 * @param int $userId    L'ID de l'utilisateur à vérifier
 * @param int $projectId L'ID du projet
 * @return bool true si l'utilisateur est membre du projet
 */
function isProjectMember(int $userId, int $projectId): bool
{
    $db = Database::getConnection();
    
    // Requête préparée pour éviter l'injection SQL
    // Le ? est un placeholder qui sera remplacé de manière sécurisée par PDO
    $stmt = $db->prepare('
        SELECT COUNT(*) as count 
        FROM project_members 
        WHERE user_id = ? AND project_id = ?
    ');
    $stmt->execute([$userId, $projectId]);
    $result = $stmt->fetch();
    
    return $result['count'] > 0;
}

/**
 * Vérifie si l'utilisateur est le propriétaire d'un projet.
 * 
 * Le propriétaire est celui qui a le rôle 'owner' dans project_members
 * OU qui est référencé comme owner_id dans la table projects.
 * 
 * @param int $userId    L'ID de l'utilisateur
 * @param int $projectId L'ID du projet
 * @return bool true si l'utilisateur est propriétaire
 */
function isProjectOwner(int $userId, int $projectId): bool
{
    $db = Database::getConnection();
    
    $stmt = $db->prepare('
        SELECT COUNT(*) as count 
        FROM projects 
        WHERE id = ? AND owner_id = ?
    ');
    $stmt->execute([$projectId, $userId]);
    $result = $stmt->fetch();
    
    return $result['count'] > 0;
}

/**
 * Vérifie si l'utilisateur peut voir un projet.
 * 
 * Peut voir un projet :
 *   - Admin (voit tout)
 *   - Membre du projet (owner ou member)
 * 
 * @param int $userId    L'ID de l'utilisateur
 * @param int $projectId L'ID du projet
 * @return bool true si l'utilisateur peut voir le projet
 */
function canViewProject(int $userId, int $projectId): bool
{
    // Les admins peuvent tout voir
    if (getCurrentUserRole() === 'admin') {
        return true;
    }
    
    return isProjectMember($userId, $projectId);
}

/**
 * Vérifie si l'utilisateur peut modifier un projet.
 * 
 * Peut modifier un projet :
 *   - Admin
 *   - Propriétaire du projet
 * 
 * Les simples membres ne peuvent PAS modifier les paramètres du projet.
 * 
 * @param int $userId    L'ID de l'utilisateur
 * @param int $projectId L'ID du projet
 * @return bool true si l'utilisateur peut modifier le projet
 */
function canEditProject(int $userId, int $projectId): bool
{
    if (getCurrentUserRole() === 'admin') {
        return true;
    }
    
    return isProjectOwner($userId, $projectId);
}

/**
 * Vérifie si l'utilisateur peut supprimer un projet.
 * 
 * Seuls le propriétaire et l'admin peuvent supprimer un projet.
 * C'est une action destructive qui nécessite une confirmation.
 * 
 * @param int $userId    L'ID de l'utilisateur
 * @param int $projectId L'ID du projet
 * @return bool true si l'utilisateur peut supprimer le projet
 */
function canDeleteProject(int $userId, int $projectId): bool
{
    if (getCurrentUserRole() === 'admin') {
        return true;
    }
    
    return isProjectOwner($userId, $projectId);
}

/**
 * Vérifie si l'utilisateur peut créer une tâche dans un projet.
 * 
 * Tout membre du projet peut créer des tâches.
 * 
 * @param int $userId    L'ID de l'utilisateur
 * @param int $projectId L'ID du projet
 * @return bool true si l'utilisateur peut créer une tâche
 */
function canCreateTask(int $userId, int $projectId): bool
{
    if (getCurrentUserRole() === 'admin') {
        return true;
    }
    
    return isProjectMember($userId, $projectId);
}

/**
 * Vérifie si l'utilisateur peut modifier une tâche.
 * 
 * Peut modifier une tâche :
 *   - Admin
 *   - Créateur de la tâche
 *   - Personne assignée à la tâche
 *   - Propriétaire du projet
 * 
 * @param int $userId L'ID de l'utilisateur
 * @param array $task Les données de la tâche (doit contenir created_by, assigned_to, board_id)
 * @return bool true si l'utilisateur peut modifier la tâche
 */
function canEditTask(int $userId, array $task): bool
{
    if (getCurrentUserRole() === 'admin') {
        return true;
    }
    
    // Le créateur peut modifier sa tâche
    if ((int) $task['created_by'] === $userId) {
        return true;
    }
    
    // La personne assignée peut modifier la tâche
    if (isset($task['assigned_to']) && (int) $task['assigned_to'] === $userId) {
        return true;
    }
    
    // Le propriétaire du projet peut modifier toutes les tâches
    $db = Database::getConnection();
    $stmt = $db->prepare('
        SELECT p.owner_id 
        FROM boards b 
        JOIN projects p ON p.id = b.project_id 
        WHERE b.id = ?
    ');
    $stmt->execute([$task['board_id']]);
    $board = $stmt->fetch();
    
    if ($board && (int) $board['owner_id'] === $userId) {
        return true;
    }
    
    return false;
}

/**
 * Vérifie si l'utilisateur peut supprimer une tâche.
 * 
 * Seuls le créateur, le propriétaire du projet et l'admin peuvent supprimer.
 * 
 * @param int $userId L'ID de l'utilisateur
 * @param array $task Les données de la tâche
 * @return bool true si l'utilisateur peut supprimer la tâche
 */
function canDeleteTask(int $userId, array $task): bool
{
    if (getCurrentUserRole() === 'admin') {
        return true;
    }
    
    // Seul le créateur de la tâche peut la supprimer
    if ((int) $task['created_by'] === $userId) {
        return true;
    }
    
    // Le propriétaire du projet peut supprimer les tâches
    $db = Database::getConnection();
    $stmt = $db->prepare('
        SELECT p.owner_id 
        FROM boards b 
        JOIN projects p ON p.id = b.project_id 
        WHERE b.id = ?
    ');
    $stmt->execute([$task['board_id']]);
    $board = $stmt->fetch();
    
    if ($board && (int) $board['owner_id'] === $userId) {
        return true;
    }
    
    return false;
}

/**
 * Vérifie si une transition de statut est valide.
 * 
 * WORKFLOW AUTORISÉ (strictement contrôlé) :
 *   To Do → In Progress
 *   In Progress → Review
 *   Review → Done
 * 
 * On autorise également le retour en arrière :
 *   In Progress → To Do
 *   Review → In Progress
 *   Done → Review
 * 
 * Toute autre transition est INTERDITE et retourne false.
 * 
 * @param string $currentStatus Le statut actuel de la tâche
 * @param string $newStatus     Le nouveau statut demandé
 * @return bool true si la transition est autorisée
 */
function isValidTransition(string $currentStatus, string $newStatus): bool
{
    // Définition des transitions autorisées
    // Chaque statut a une liste de statuts vers lesquels il peut évoluer
    $allowedTransitions = [
        'todo'        => ['in_progress'],              // To Do → seulement In Progress
        'in_progress' => ['todo', 'review'],           // In Progress → retour To Do OU avancer Review
        'review'      => ['in_progress', 'done'],      // Review → retour In Progress OU avancer Done
        'done'        => ['review'],                   // Done → seulement retour Review
    ];
    
    // Vérifier si le statut actuel existe dans les transitions
    if (!isset($allowedTransitions[$currentStatus])) {
        return false;
    }
    
    // Vérifier si le nouveau statut est dans la liste des transitions autorisées
    return in_array($newStatus, $allowedTransitions[$currentStatus], true);
}

/**
 * Retourne le statut suivant dans le workflow (avancer).
 * 
 * @param string $currentStatus Le statut actuel
 * @return string|null Le statut suivant ou null si c'est la dernière étape
 */
function getNextStatus(string $currentStatus): ?string
{
    $nextMap = [
        'todo'        => 'in_progress',
        'in_progress' => 'review',
        'review'      => 'done',
        'done'        => null,   // Pas d'étape suivante
    ];
    
    return $nextMap[$currentStatus] ?? null;
}

/**
 * Retourne le statut précédent dans le workflow (reculer).
 * 
 * @param string $currentStatus Le statut actuel
 * @return string|null Le statut précédent ou null si c'est la première étape
 */
function getPreviousStatus(string $currentStatus): ?string
{
    $prevMap = [
        'todo'        => null,          // Pas d'étape précédente
        'in_progress' => 'todo',
        'review'      => 'in_progress',
        'done'        => 'review',
    ];
    
    return $prevMap[$currentStatus] ?? null;
}

/**
 * Vérifie si l'utilisateur peut gérer les membres d'un projet.
 * 
 * Seuls le propriétaire du projet et l'admin peuvent ajouter/retirer des membres.
 * 
 * @param int $userId    L'ID de l'utilisateur
 * @param int $projectId L'ID du projet
 * @return bool true si l'utilisateur peut gérer les membres
 */
function canManageMembers(int $userId, int $projectId): bool
{
    if (getCurrentUserRole() === 'admin') {
        return true;
    }
    
    return isProjectOwner($userId, $projectId);
}
