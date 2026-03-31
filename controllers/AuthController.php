<?php
/**
 * ============================================================================
 * AUTHCONTROLLER.PHP — Contrôleur d'authentification
 * ============================================================================
 * 
 * Gère toutes les actions liées à l'authentification :
 *   - Affichage du formulaire de connexion
 *   - Traitement de la connexion (POST)
 *   - Affichage du formulaire d'inscription
 *   - Traitement de l'inscription (POST)
 *   - Déconnexion
 * 
 * VALIDATION SERVEUR :
 *   Puisque JavaScript est interdit, TOUTE la validation se fait côté serveur.
 *   Chaque champ est validé : longueur, format, unicité, etc.
 *   Les messages d'erreur sont affichés via les messages flash.
 * 
 * PROTECTION :
 *   - Les mots de passe sont hachés avec password_hash() (bcrypt)
 *   - La vérification utilise password_verify() (comparaison sécurisée)
 *   - L'ID de session est régénéré après connexion (anti fixation)
 *   - Les requêtes SQL utilisent des paramètres préparés PDO
 * 
 * ============================================================================
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/flash.php';

class AuthController
{
    /** @var User Instance du modèle User */
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Affiche le formulaire de connexion.
     * 
     * Si l'utilisateur est déjà connecté, on le redirige vers le dashboard.
     */
    public function showLogin(): void
    {
        // Rediriger si déjà connecté
        if (isLoggedIn()) {
            header('Location: index.php?action=dashboard');
            exit();
        }
        
        // Afficher la vue de connexion
        require __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Traite la soumission du formulaire de connexion (POST).
     * 
     * PROCESSUS DE CONNEXION :
     *   1. Récupérer et nettoyer les données du formulaire
     *   2. Valider que les champs ne sont pas vides
     *   3. Chercher l'utilisateur par email dans la base
     *   4. Vérifier le mot de passe avec password_verify()
     *   5. Créer la session si tout est correct
     *   6. Rediriger vers le dashboard
     * 
     * POURQUOI password_verify() ?
     *   - Cette fonction compare le mot de passe en clair avec le hash stocké
     *   - Elle gère automatiquement l'extraction du sel depuis le hash
     *   - Elle est résistante aux attaques par timing (comparaison en temps constant)
     *   - JAMAIS comparer les hash manuellement (ex: $hash === password_hash(...))
     */
    public function login(): void
    {
        // Rediriger si déjà connecté
        if (isLoggedIn()) {
            header('Location: index.php?action=dashboard');
            exit();
        }
        
        // Vérifier que la requête est bien un POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=login');
            exit();
        }

        // ================================================================
        // ÉTAPE 1 : Récupérer et nettoyer les données
        // ================================================================
        // trim() supprime les espaces en début et fin de chaîne
        // Cela évite les erreurs dues à un espace accidentel
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // ================================================================
        // ÉTAPE 2 : Validation des champs
        // ================================================================
        $errors = [];

        if (empty($email)) {
            $errors[] = 'L\'adresse email est obligatoire.';
        }

        if (empty($password)) {
            $errors[] = 'Le mot de passe est obligatoire.';
        }

        // S'il y a des erreurs de validation, on redirige avec les messages
        if (!empty($errors)) {
            foreach ($errors as $error) {
                setFlash('error', $error);
            }
            header('Location: index.php?action=login');
            exit();
        }

        // ================================================================
        // ÉTAPE 3 : Chercher l'utilisateur par email
        // ================================================================
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            // Message générique pour ne pas révéler si l'email existe ou non
            // (protection contre l'énumération d'utilisateurs)
            setFlash('error', 'Identifiants incorrects.');
            header('Location: index.php?action=login');
            exit();
        }

        // ================================================================
        // ÉTAPE 4 : Vérifier le mot de passe
        // ================================================================
        // password_verify() compare le mot de passe en clair avec le hash bcrypt
        if (!password_verify($password, $user['password'])) {
            setFlash('error', 'Identifiants incorrects.');
            header('Location: index.php?action=login');
            exit();
        }

        // Vérifier que le compte n'est pas un simple visiteur
        if ($user['role'] === 'visitor') {
            setFlash('error', 'Votre compte est en attente de validation.');
            header('Location: index.php?action=login');
            exit();
        }

        // ================================================================
        // ÉTAPE 5 : Créer la session
        // ================================================================
        loginUser($user);

        // ================================================================
        // ÉTAPE 6 : Rediriger vers le dashboard
        // ================================================================
        setFlash('success', 'Bienvenue, ' . htmlspecialchars($user['username']) . ' !');
        header('Location: index.php?action=dashboard');
        exit();
    }

    /**
     * Affiche le formulaire d'inscription.
     */
    public function showRegister(): void
    {
        if (isLoggedIn()) {
            header('Location: index.php?action=dashboard');
            exit();
        }
        
        require __DIR__ . '/../views/auth/register.php';
    }

    /**
     * Traite la soumission du formulaire d'inscription (POST).
     * 
     * VALIDATION STRICTE :
     *   - Nom d'utilisateur : 3-50 caractères, alphanumérique
     *   - Email : format valide, unique en base
     *   - Mot de passe : minimum 6 caractères
     *   - Confirmation : doit correspondre au mot de passe
     */
    public function register(): void
    {
        if (isLoggedIn()) {
            header('Location: index.php?action=dashboard');
            exit();
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=register');
            exit();
        }

        // Récupérer et nettoyer les données
        $username        = trim($_POST['username'] ?? '');
        $email           = trim($_POST['email'] ?? '');
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        // ================================================================
        // VALIDATION SERVEUR
        // ================================================================
        $errors = [];

        // Validation du nom d'utilisateur
        if (empty($username)) {
            $errors[] = 'Le nom d\'utilisateur est obligatoire.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors[] = 'Le nom d\'utilisateur doit contenir entre 3 et 50 caractères.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Le nom d\'utilisateur ne peut contenir que des lettres, chiffres et underscores.';
        }

        // Validation de l'email
        if (empty($email)) {
            $errors[] = 'L\'adresse email est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // filter_var avec FILTER_VALIDATE_EMAIL vérifie le format de l'email
            $errors[] = 'L\'adresse email n\'est pas valide.';
        }

        // Validation du mot de passe
        if (empty($password)) {
            $errors[] = 'Le mot de passe est obligatoire.';
        } elseif (strlen($password) < 6) {
            $errors[] = 'Le mot de passe doit contenir au moins 6 caractères.';
        }

        // Vérification de la confirmation
        if ($password !== $confirmPassword) {
            $errors[] = 'Les mots de passe ne correspondent pas.';
        }

        // Vérifier l'unicité du nom d'utilisateur
        if (empty($errors) && $this->userModel->usernameExists($username)) {
            $errors[] = 'Ce nom d\'utilisateur est déjà pris.';
        }

        // Vérifier l'unicité de l'email
        if (empty($errors) && $this->userModel->emailExists($email)) {
            $errors[] = 'Cette adresse email est déjà utilisée.';
        }

        // Afficher les erreurs s'il y en a
        if (!empty($errors)) {
            foreach ($errors as $error) {
                setFlash('error', $error);
            }
            header('Location: index.php?action=register');
            exit();
        }

        // ================================================================
        // CRÉATION DU COMPTE
        // ================================================================
        try {
            $userId = $this->userModel->create($username, $email, $password, 'user');
            
            // Connecter automatiquement l'utilisateur après inscription
            $user = $this->userModel->findById($userId);
            loginUser($user);
            
            setFlash('success', 'Compte créé avec succès ! Bienvenue, ' . htmlspecialchars($username) . ' !');
            header('Location: index.php?action=dashboard');
            exit();
        } catch (\Exception $e) {
            setFlash('error', 'Une erreur est survenue lors de la création du compte.');
            header('Location: index.php?action=register');
            exit();
        }
    }

    /**
     * Déconnecte l'utilisateur.
     * 
     * Détruit la session et redirige vers la page d'accueil.
     */
    public function logout(): void
    {
        logoutUser();
        setFlash('success', 'Vous avez été déconnecté.');
        header('Location: index.php?action=login');
        exit();
    }
}
