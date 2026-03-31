<?php
/**
 * ============================================================================
 * DATABASE.PHP — Configuration et connexion à la base de données MySQL
 * ============================================================================
 * 
 * Ce fichier centralise la connexion à la base de données via PDO.
 * 
 * POURQUOI PDO ?
 *   - PDO (PHP Data Objects) offre une couche d'abstraction pour les bases de données.
 *   - Il permet d'utiliser des requêtes préparées, ce qui protège contre
 *     les injections SQL (l'attaque la plus courante sur les applications web).
 *   - Les requêtes préparées séparent les données des instructions SQL,
 *     empêchant un attaquant d'injecter du code malveillant.
 * 
 * CONFIGURATION WAMPSERVER :
 *   - Host : localhost (ou 127.0.0.1)
 *   - Port : 3306 (par défaut)
 *   - Utilisateur : root (par défaut sur Wamp, CHANGER en production !)
 *   - Mot de passe : vide par défaut sur Wamp
 *   - Base de données : kanban_agile (créée via schema.sql)
 * 
 * UTILISATION :
 *   require_once __DIR__ . '/../config/database.php';
 *   $db = Database::getConnection();
 * 
 * ============================================================================
 */

class Database
{
    // ========================================================================
    // PARAMÈTRES DE CONNEXION
    // ========================================================================
    // Ces constantes définissent les informations de connexion MySQL.
    // En production, ces valeurs devraient être dans un fichier .env
    // ou des variables d'environnement pour des raisons de sécurité.
    // ========================================================================
    
    /** @var string Adresse du serveur MySQL */
    private static $host = 'localhost';
    
    /** @var string Nom de la base de données */
    private static $dbname = 'tai_etu_hugo_cambigue_v2';
    
    /** @var string Nom d'utilisateur MySQL (root par défaut sur Wamp) */
    private static $username = 'tai_etu_hugo_cambigue_v2';
    
    /** @var string Mot de passe MySQL (vide par défaut sur Wamp) */
    private static $password = 'DUVOYCYA4R_v2';
    
    /** @var string Jeu de caractères utilisé (utf8mb4 supporte les emojis) */
    private static $charset = 'utf8mb4';
    
    /** @var PDO|null Instance unique de la connexion PDO (pattern Singleton) */
    private static $connection = null;

    // ========================================================================
    // MÉTHODE getConnection() — Obtenir la connexion PDO (Singleton)
    // ========================================================================
    // Le pattern Singleton garantit qu'une seule connexion à la base de données
    // est ouverte pendant toute la durée de la requête HTTP.
    // Cela évite d'ouvrir plusieurs connexions inutiles et améliore les performances.
    // ========================================================================
    
    /**
     * Retourne l'instance unique de la connexion PDO.
     * Si la connexion n'existe pas encore, elle est créée.
     * 
     * @return PDO Instance de connexion PDO
     * @throws PDOException Si la connexion échoue
     */
    public static function getConnection(): PDO
    {
        // Vérifier si une connexion existe déjà (pattern Singleton)
        if (self::$connection === null) {
            try {
                // Construction du DSN (Data Source Name)
                // Le DSN contient toutes les informations nécessaires pour se connecter
                $dsn = sprintf(
                    'mysql:host=%s;dbname=%s;charset=%s',
                    self::$host,
                    self::$dbname,
                    self::$charset
                );

                // Création de l'instance PDO avec les options de sécurité
                self::$connection = new PDO($dsn, self::$username, self::$password, [
                    // ============================================================
                    // OPTIONS PDO IMPORTANTES
                    // ============================================================
                    
                    // ERRMODE_EXCEPTION : PDO lancera des exceptions en cas d'erreur SQL.
                    // C'est essentiel pour le débogage et la gestion des erreurs.
                    // Sans cette option, les erreurs SQL seraient silencieuses.
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    
                    // FETCH_ASSOC : Les résultats sont retournés sous forme de tableaux
                    // associatifs (clé = nom de colonne, valeur = donnée).
                    // Plus pratique que les tableaux numériques par défaut.
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    
                    // EMULATE_PREPARES = false : Utilise les vraies requêtes préparées
                    // du serveur MySQL plutôt que l'émulation PHP.
                    // Cela offre une meilleure protection contre les injections SQL.
                    PDO::ATTR_EMULATE_PREPARES => false,
                    
                    // STRINGIFY_FETCHES = false : Les types numériques MySQL restent
                    // des nombres en PHP (et non des chaînes de caractères).
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                ]);
            } catch (PDOException $e) {
                // ============================================================
                // GESTION DES ERREURS DE CONNEXION
                // ============================================================
                // En production, ne JAMAIS afficher le message d'erreur brut
                // car il pourrait contenir des informations sensibles
                // (mot de passe, chemin du serveur, etc.).
                // Ici on affiche un message générique et on arrête l'exécution.
                // ============================================================
                die('Erreur de connexion à la base de données. Vérifiez votre configuration.');
            }
        }

        return self::$connection;
    }

    // ========================================================================
    // MÉTHODE closeConnection() — Fermer la connexion
    // ========================================================================
    // Bien que PHP ferme automatiquement les connexions à la fin du script,
    // il est bon de pouvoir fermer explicitement la connexion si nécessaire.
    // ========================================================================
    
    /**
     * Ferme la connexion à la base de données.
     */
    public static function closeConnection(): void
    {
        self::$connection = null;
    }
}
