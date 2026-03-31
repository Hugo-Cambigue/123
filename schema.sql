-- ============================================================================
-- SCHEMA.SQL — Base de données complète pour l'application Kanban Agile
-- ============================================================================
-- Ce fichier crée toutes les tables nécessaires au fonctionnement de
-- l'application de gestion de projets Agile (type Trello).
--
-- INSTRUCTIONS :
--   1. Ouvrir phpMyAdmin sur WampServer
--   2. Créer une base de données nommée "kanban_agile"
--   3. Importer ce fichier SQL
--
-- CONVENTIONS :
--   - Toutes les tables utilisent InnoDB pour le support des clés étrangères
--   - Les timestamps sont gérés automatiquement via DEFAULT CURRENT_TIMESTAMP
--   - Les suppressions en cascade sont utilisées pour maintenir l'intégrité
--   - Les ENUM sont utilisés pour les champs à valeurs prédéfinies
-- ============================================================================

-- Création de la base de données (optionnel si déjà créée via phpMyAdmin)


-- ============================================================================
-- TABLE : users
-- ============================================================================
-- Stocke les informations des utilisateurs de l'application.
-- Le mot de passe est haché avec password_hash() côté PHP (bcrypt).
-- Le rôle global détermine les permissions administratives.
-- ============================================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,               -- Haché via password_hash()
    role ENUM('visitor', 'user', 'admin') NOT NULL DEFAULT 'user',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_email (email),
    INDEX idx_users_username (username),
    INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : projects
-- ============================================================================
-- Chaque projet appartient à un utilisateur (owner_id).
-- Le propriétaire a tous les droits sur le projet.
-- Le statut permet d'archiver ou de fermer un projet.
-- ============================================================================
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    owner_id INT NOT NULL,                        -- L'utilisateur qui a créé le projet
    status ENUM('active', 'archived', 'closed') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_projects_owner (owner_id),
    INDEX idx_projects_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : project_members
-- ============================================================================
-- Table de liaison entre users et projects (relation many-to-many).
-- Le rôle dans le projet est distinct du rôle global de l'utilisateur.
-- "owner" = créateur, "member" = participant invité.
-- ============================================================================
CREATE TABLE IF NOT EXISTS project_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    role ENUM('owner', 'member') NOT NULL DEFAULT 'member',
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_project_member (project_id, user_id),
    INDEX idx_pm_project (project_id),
    INDEX idx_pm_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : boards
-- ============================================================================
-- Chaque projet peut avoir plusieurs tableaux (boards).
-- Un board regroupe des colonnes et des tâches.
-- ============================================================================
CREATE TABLE IF NOT EXISTS boards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_boards_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : columns_list
-- ============================================================================
-- Représente les colonnes d'un board Kanban (ex: To Do, In Progress, etc.)
-- "position" détermine l'ordre d'affichage de gauche à droite.
-- Note : "columns" est un mot réservé MySQL, d'où le nom "columns_list".
-- ============================================================================
CREATE TABLE IF NOT EXISTS columns_list (
    id INT AUTO_INCREMENT PRIMARY KEY,
    board_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    position INT NOT NULL DEFAULT 0,              -- Ordre d'affichage (0 = première)
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (board_id) REFERENCES boards(id) ON DELETE CASCADE,
    INDEX idx_columns_board (board_id),
    INDEX idx_columns_position (position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : tasks
-- ============================================================================
-- Les tâches sont les éléments principaux du Kanban.
-- Chaque tâche appartient à une colonne, et peut être assignée à un utilisateur.
-- Le statut reflète la colonne actuelle (To Do, In Progress, Review, Done).
-- La priorité permet de trier les tâches par importance.
-- ============================================================================
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    column_id INT NOT NULL,                       -- Colonne actuelle dans le board
    board_id INT NOT NULL,                        -- Référence directe au board
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('todo', 'in_progress', 'review', 'done') NOT NULL DEFAULT 'todo',
    priority ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    assigned_to INT DEFAULT NULL,                 -- Utilisateur assigné (peut être NULL)
    created_by INT NOT NULL,                      -- Utilisateur qui a créé la tâche
    due_date DATE DEFAULT NULL,                   -- Date d'échéance (optionnelle)
    position INT NOT NULL DEFAULT 0,              -- Ordre dans la colonne
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (column_id) REFERENCES columns_list(id) ON DELETE CASCADE,
    FOREIGN KEY (board_id) REFERENCES boards(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tasks_column (column_id),
    INDEX idx_tasks_board (board_id),
    INDEX idx_tasks_assigned (assigned_to),
    INDEX idx_tasks_status (status),
    INDEX idx_tasks_due_date (due_date),
    INDEX idx_tasks_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : labels
-- ============================================================================
-- Les étiquettes (labels) permettent de catégoriser les tâches.
-- Chaque label a un nom et une couleur (code hexadécimal).
-- Les labels sont définis au niveau du projet.
-- ============================================================================
CREATE TABLE IF NOT EXISTS labels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    color VARCHAR(7) NOT NULL DEFAULT '#3b82f6',  -- Couleur hex (ex: #ff0000)
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX idx_labels_project (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : task_labels
-- ============================================================================
-- Table de liaison entre tasks et labels (relation many-to-many).
-- Permet d'associer plusieurs labels à une tâche.
-- ============================================================================
CREATE TABLE IF NOT EXISTS task_labels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    label_id INT NOT NULL,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (label_id) REFERENCES labels(id) ON DELETE CASCADE,
    UNIQUE KEY unique_task_label (task_id, label_id),
    INDEX idx_tl_task (task_id),
    INDEX idx_tl_label (label_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : comments
-- ============================================================================
-- Les commentaires sont attachés aux tâches.
-- Chaque commentaire est écrit par un utilisateur authentifié.
-- ============================================================================
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_comments_task (task_id),
    INDEX idx_comments_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : attachments
-- ============================================================================
-- Permet de joindre des fichiers aux tâches.
-- Le chemin du fichier est stocké (pas le fichier lui-même en base).
-- ============================================================================
CREATE TABLE IF NOT EXISTS attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    filename VARCHAR(255) NOT NULL,
    filepath VARCHAR(500) NOT NULL,
    filesize INT DEFAULT 0,
    mimetype VARCHAR(100) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_attachments_task (task_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : notifications
-- ============================================================================
-- Notifications internes envoyées aux utilisateurs.
-- Générées automatiquement lors d'assignation, changement de statut, etc.
-- "is_read" permet de savoir si l'utilisateur a lu la notification.
-- ============================================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,                         -- Destinataire de la notification
    type ENUM('assignment', 'status_change', 'comment', 'invitation', 'general') NOT NULL DEFAULT 'general',
    message TEXT NOT NULL,
    link VARCHAR(500) DEFAULT NULL,               -- Lien vers la ressource concernée
    is_read TINYINT(1) NOT NULL DEFAULT 0,        -- 0 = non lu, 1 = lu
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notifications_user (user_id),
    INDEX idx_notifications_read (is_read),
    INDEX idx_notifications_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- TABLE : activities
-- ============================================================================
-- Journal d'activités (audit log) pour tracer toutes les actions.
-- Chaque action est enregistrée avec le type, la description et l'auteur.
-- Permet de retracer l'historique complet d'un projet ou d'une tâche.
-- ============================================================================
CREATE TABLE IF NOT EXISTS activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,                         -- Qui a effectué l'action
    project_id INT DEFAULT NULL,                  -- Projet concerné (optionnel)
    task_id INT DEFAULT NULL,                     -- Tâche concernée (optionnel)
    action_type ENUM('create', 'update', 'delete', 'status_change', 'assign', 'comment', 'member_add', 'member_remove') NOT NULL,
    description TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE SET NULL,
    INDEX idx_activities_user (user_id),
    INDEX idx_activities_project (project_id),
    INDEX idx_activities_task (task_id),
    INDEX idx_activities_type (action_type),
    INDEX idx_activities_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- INSERTION DE DONNÉES INITIALES
-- ============================================================================
-- Création d'un compte administrateur par défaut.
-- Mot de passe : "admin123" (haché avec password_hash en PHP)
-- IMPORTANT : Changer ce mot de passe en production !
-- Le hash ci-dessous correspond à "admin123" via bcrypt.
-- ============================================================================
INSERT INTO users (username, email, password, role) VALUES
('admin', 'admin@kanban.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ============================================================================
-- FIN DU SCHÉMA
-- ============================================================================
-- Pour vérifier l'installation :
--   1. Vérifier que toutes les tables sont créées (SHOW TABLES;)
--   2. Vérifier les clés étrangères (SHOW CREATE TABLE tasks;)
--   3. Se connecter avec admin / admin123
-- ============================================================================
