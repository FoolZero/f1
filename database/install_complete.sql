SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 username VARCHAR(80) NOT NULL UNIQUE,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NULL,
 role ENUM('user','admin') NOT NULL DEFAULT 'user',
 is_enabled TINYINT(1) NOT NULL DEFAULT 1,
 email_verified_at DATETIME NULL,
 activated_at DATETIME NULL,
 avatar_path VARCHAR(255) NULL,
 force_password_change TINYINT(1) NOT NULL DEFAULT 0,
 last_login_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_users_enabled (is_enabled), INDEX idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username,email,password_hash,role,is_enabled,email_verified_at,activated_at,force_password_change)
VALUES ('admin','info@baan8.nl','legacy_sha256$8c6976e5b5410415bde908bd4dee15dfb167a9c873fc4bb8a81f6f2ab448a918','admin',1,NOW(),NOW(),1);

CREATE TABLE account_tokens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_type ENUM('invite','password_reset') NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 requested_ip VARCHAR(45) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_tokens_lookup (token_type,token_hash,expires_at), INDEX idx_tokens_user (user_id,token_type,used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE email_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 message_type VARCHAR(40) NOT NULL,
 recipient VARCHAR(190) NOT NULL,
 subject VARCHAR(255) NOT NULL,
 status ENUM('sent','failed') NOT NULL,
 error_message TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_email_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_email_created (created_at), INDEX idx_email_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE teams (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 external_id VARCHAR(80) NULL UNIQUE,
 name VARCHAR(120) NOT NULL UNIQUE,
 nationality VARCHAR(80) NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE drivers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 external_id VARCHAR(80) NULL UNIQUE,
 driver_number INT NULL,
 first_name VARCHAR(80) NOT NULL,
 last_name VARCHAR(100) NOT NULL,
 nationality VARCHAR(80) NULL,
 team_id BIGINT UNSIGNED NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_driver_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
 INDEX idx_driver_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE circuits (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 external_id VARCHAR(80) NULL UNIQUE,
 name VARCHAR(150) NOT NULL,
 locality VARCHAR(100) NULL,
 country VARCHAR(100) NULL,
 latitude DECIMAL(10,7) NULL,
 longitude DECIMAL(10,7) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE races (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 external_id VARCHAR(120) NULL UNIQUE,
 season SMALLINT UNSIGNED NOT NULL,
 round_number SMALLINT UNSIGNED NOT NULL,
 name VARCHAR(160) NOT NULL,
 country VARCHAR(100) NULL,
 circuit_id BIGINT UNSIGNED NULL,
 weekend_start DATE NOT NULL,
 weekend_end DATE NOT NULL,
 race_start DATETIME NULL,
 prediction_deadline DATETIME NOT NULL,
 has_sprint TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_race_circuit FOREIGN KEY (circuit_id) REFERENCES circuits(id) ON DELETE SET NULL,
 UNIQUE KEY uq_race_round (season,round_number), INDEX idx_race_date (weekend_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE result_entries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 race_id BIGINT UNSIGNED NOT NULL,
 session_type ENUM('sprint_qualifying','sprint_race','qualifying','race') NOT NULL,
 driver_id BIGINT UNSIGNED NOT NULL,
 finish_position SMALLINT UNSIGNED NULL,
 finish_status ENUM('classified','DNS','DNF','N/A') NOT NULL DEFAULT 'N/A',
 updated_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_result_race FOREIGN KEY (race_id) REFERENCES races(id) ON DELETE CASCADE,
 CONSTRAINT fk_result_driver FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
 CONSTRAINT fk_result_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
 UNIQUE KEY uq_result_driver (race_id,session_type,driver_id),
 UNIQUE KEY uq_result_position (race_id,session_type,finish_position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE team_results (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 race_id BIGINT UNSIGNED NOT NULL,
 session_type ENUM('sprint_race','race') NOT NULL,
 team_id BIGINT UNSIGNED NOT NULL,
 position TINYINT UNSIGNED NOT NULL,
 points DECIMAL(7,2) NULL,
 CONSTRAINT fk_team_result_race FOREIGN KEY (race_id) REFERENCES races(id) ON DELETE CASCADE,
 CONSTRAINT fk_team_result_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
 UNIQUE KEY uq_team_result_team (race_id,session_type,team_id), UNIQUE KEY uq_team_result_position (race_id,session_type,position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE predictions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 race_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_prediction_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_prediction_race FOREIGN KEY (race_id) REFERENCES races(id) ON DELETE CASCADE,
 UNIQUE KEY uq_prediction (user_id,race_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prediction_driver_choices (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 prediction_id BIGINT UNSIGNED NOT NULL,
 session_type ENUM('sprint_qualifying','sprint_race','qualifying','race') NOT NULL,
 position TINYINT UNSIGNED NOT NULL,
 driver_id BIGINT UNSIGNED NOT NULL,
 CONSTRAINT fk_pdc_prediction FOREIGN KEY (prediction_id) REFERENCES predictions(id) ON DELETE CASCADE,
 CONSTRAINT fk_pdc_driver FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE CASCADE,
 UNIQUE KEY uq_pdc_position (prediction_id,session_type,position), UNIQUE KEY uq_pdc_driver (prediction_id,session_type,driver_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prediction_team_choices (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 prediction_id BIGINT UNSIGNED NOT NULL,
 session_type ENUM('sprint_race','race') NOT NULL,
 position TINYINT UNSIGNED NOT NULL,
 team_id BIGINT UNSIGNED NOT NULL,
 CONSTRAINT fk_ptc_prediction FOREIGN KEY (prediction_id) REFERENCES predictions(id) ON DELETE CASCADE,
 CONSTRAINT fk_ptc_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
 UNIQUE KEY uq_ptc_position (prediction_id,session_type,position), UNIQUE KEY uq_ptc_team (prediction_id,session_type,team_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE participant_scores (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 race_id BIGINT UNSIGNED NOT NULL,
 session_type ENUM('sprint_qualifying','sprint_race','qualifying','race','sprint_race_teams','race_teams') NOT NULL,
 points SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 calculated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_score_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_score_race FOREIGN KEY (race_id) REFERENCES races(id) ON DELETE CASCADE,
 UNIQUE KEY uq_score (user_id,race_id,session_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historical_driver_standings (
 season SMALLINT UNSIGNED NOT NULL,
 position SMALLINT UNSIGNED NOT NULL,
 driver_external_id VARCHAR(80) NOT NULL,
 driver_number INT NULL,
 driver_name VARCHAR(180) NOT NULL,
 constructor_name VARCHAR(180) NOT NULL DEFAULT '',
 nationality VARCHAR(80) NULL,
 points DECIMAL(9,2) NOT NULL DEFAULT 0,
 wins SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (season,driver_external_id), INDEX idx_hist_driver_position (season,position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historical_constructor_standings (
 season SMALLINT UNSIGNED NOT NULL,
 position SMALLINT UNSIGNED NOT NULL,
 constructor_external_id VARCHAR(80) NOT NULL,
 constructor_name VARCHAR(180) NOT NULL,
 nationality VARCHAR(80) NULL,
 points DECIMAL(9,2) NOT NULL DEFAULT 0,
 wins SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY (season,constructor_external_id), INDEX idx_hist_constructor_position (season,position)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 actor_user_id BIGINT UNSIGNED NULL,
 action VARCHAR(80) NOT NULL,
 entity_type VARCHAR(80) NOT NULL,
 entity_id BIGINT UNSIGNED NULL,
 before_json JSON NULL,
 after_json JSON NULL,
 ip_address VARCHAR(45) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_audit_user FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE external_sync_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sync_type VARCHAR(40) NOT NULL,
 season SMALLINT UNSIGNED NULL,
 status ENUM('running','success','failed') NOT NULL,
 item_count INT UNSIGNED NOT NULL DEFAULT 0,
 message TEXT NULL,
 started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 finished_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
