<?php
/**
 * ============================================================================
 * USER.PHP — Modèle pour la gestion des utilisateurs
 * ============================================================================
 * 
 * Ce modèle encapsule toutes les opérations liées aux utilisateurs :
 *   - Création de compte (inscription)
 *   - Recherche par ID, email, nom d'utilisateur
 *   - Mise à jour du profil
 *   - Suppression de compte
 *   - Listage de tous les utilisateurs (admin)
 * 
 * SÉCURITÉ :
 *   - Les mots de passe sont TOUJOURS hachés avec password_hash() avant stockage.
 *   - password_hash() utilise bcrypt par défaut (algorithme PASSWORD_DEFAULT).
 *   - Les requêtes utilisent des paramètres préparés PDO (anti injection SQL).
 *   - Le mot de passe n'est JAMAIS retourné dans les résultats publics.
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';

class User
{
    /** @var PDO Instance de connexion à la base de données */
    private PDO $db;

    /**
     * Constructeur : initialise la connexion à la base de données.
     */
    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Crée un nouvel utilisateur dans la base de données.
     * 
     * PROCESSUS :
     *   1. Le mot de passe en clair est haché avec password_hash()
     *   2. Les données sont insérées via une requête préparée
     *   3. L'ID auto-incrémenté est retourné
     * 
     * POURQUOI password_hash() ?
     *   - Génère un hash bcrypt unique à chaque appel (grâce au sel aléatoire)
     *   - Même si deux utilisateurs ont le même mot de passe, les hash sont différents
     *   - Le hash inclut le sel, donc pas besoin de le stocker séparément
     *   - Résistant aux attaques par rainbow tables et brute force
     * 
     * @param string $username Le nom d'utilisateur (unique)
     * @param string $email    L'adresse email (unique)
     * @param string $password Le mot de passe en clair (sera haché)
     * @param string $role     Le rôle global ('visitor', 'user', 'admin')
     * @return int L'ID du nouvel utilisateur
     */
    public function create(string $username, string $email, string $password, string $role = 'user'): int
    {
        // Hachage du mot de passe avec l'algorithme par défaut (bcrypt)
        // PASSWORD_DEFAULT s'adapte automatiquement aux meilleures pratiques futures
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Requête préparée : les ? sont des placeholders sécurisés
        // PDO remplace les ? par les valeurs de manière sécurisée (pas de SQL injection)
        $stmt = $this->db->prepare('
            INSERT INTO users (username, email, password, role)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$username, $email, $hashedPassword, $role]);

        // lastInsertId() retourne l'ID auto-incrémenté généré par MySQL
        return (int) $this->db->lastInsertId();
    }

    /**
     * Recherche un utilisateur par son ID.
     * 
     * @param int $id L'ID de l'utilisateur
     * @return array|null Les données de l'utilisateur ou null si non trouvé
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        // fetch() retourne false si aucun résultat, on convertit en null
        return $user ?: null;
    }

    /**
     * Recherche un utilisateur par son email.
     * 
     * Utilisé principalement pour la connexion (login).
     * 
     * @param string $email L'adresse email
     * @return array|null Les données de l'utilisateur ou null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        return $user ?: null;
    }

    /**
     * Recherche un utilisateur par son nom d'utilisateur.
     * 
     * @param string $username Le nom d'utilisateur
     * @return array|null Les données de l'utilisateur ou null
     */
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        
        return $user ?: null;
    }

    /**
     * Retourne la liste de tous les utilisateurs.
     * 
     * Utilisé dans le panneau d'administration.
     * Le mot de passe est exclu des résultats pour des raisons de sécurité.
     * 
     * @return array Liste de tous les utilisateurs
     */
    public function findAll(): array
    {
        $stmt = $this->db->query('
            SELECT id, username, email, role, created_at, updated_at 
            FROM users 
            ORDER BY created_at DESC
        ');
        
        return $stmt->fetchAll();
    }

    /**
     * Met à jour le profil d'un utilisateur.
     * 
     * @param int    $id       L'ID de l'utilisateur
     * @param string $username Le nouveau nom d'utilisateur
     * @param string $email    Le nouvel email
     * @return bool true si la mise à jour a réussi
     */
    public function update(int $id, string $username, string $email): bool
    {
        $stmt = $this->db->prepare('
            UPDATE users 
            SET username = ?, email = ?, updated_at = NOW() 
            WHERE id = ?
        ');
        
        return $stmt->execute([$username, $email, $id]);
    }

    /**
     * Met à jour le mot de passe d'un utilisateur.
     * 
     * Le nouveau mot de passe est haché avant d'être stocké.
     * 
     * @param int    $id          L'ID de l'utilisateur
     * @param string $newPassword Le nouveau mot de passe en clair
     * @return bool true si la mise à jour a réussi
     */
    public function updatePassword(int $id, string $newPassword): bool
    {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare('
            UPDATE users 
            SET password = ?, updated_at = NOW() 
            WHERE id = ?
        ');
        
        return $stmt->execute([$hashedPassword, $id]);
    }

    /**
     * Met à jour le rôle d'un utilisateur (admin seulement).
     * 
     * @param int    $id   L'ID de l'utilisateur
     * @param string $role Le nouveau rôle ('visitor', 'user', 'admin')
     * @return bool true si la mise à jour a réussi
     */
    public function updateRole(int $id, string $role): bool
    {
        $validRoles = ['visitor', 'user', 'admin'];
        if (!in_array($role, $validRoles, true)) {
            return false;
        }
        
        $stmt = $this->db->prepare('
            UPDATE users SET role = ?, updated_at = NOW() WHERE id = ?
        ');
        
        return $stmt->execute([$role, $id]);
    }

    /**
     * Supprime un utilisateur de la base de données.
     * 
     * ATTENTION : Grâce aux ON DELETE CASCADE dans le schéma SQL,
     * la suppression d'un utilisateur supprimera automatiquement :
     *   - Ses projets (et tout leur contenu)
     *   - Ses commentaires
     *   - Ses notifications
     *   - Ses activités
     * 
     * @param int $id L'ID de l'utilisateur à supprimer
     * @return bool true si la suppression a réussi
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = ?');
        
        return $stmt->execute([$id]);
    }

    /**
     * Vérifie si un email est déjà utilisé (pour l'inscription).
     * 
     * @param string $email L'email à vérifier
     * @param int|null $excludeId ID utilisateur à exclure (pour la modification)
     * @return bool true si l'email est déjà pris
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId) {
            $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM users WHERE email = ? AND id != ?');
            $stmt->execute([$email, $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM users WHERE email = ?');
            $stmt->execute([$email]);
        }
        
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * Vérifie si un nom d'utilisateur est déjà utilisé.
     * 
     * @param string $username Le nom à vérifier
     * @param int|null $excludeId ID utilisateur à exclure
     * @return bool true si le nom est déjà pris
     */
    public function usernameExists(string $username, ?int $excludeId = null): bool
    {
        if ($excludeId) {
            $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM users WHERE username = ? AND id != ?');
            $stmt->execute([$username, $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM users WHERE username = ?');
            $stmt->execute([$username]);
        }
        
        return $stmt->fetch()['count'] > 0;
    }

    /**
     * Compte le nombre total d'utilisateurs.
     * Utilisé dans le tableau de bord admin.
     * 
     * @return int Le nombre total d'utilisateurs
     */
    public function countAll(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) as count FROM users');
        return (int) $stmt->fetch()['count'];
    }
}
