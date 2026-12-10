-- Maak altijd eerst een back-up. Dit migratiescript voegt de v7-accountflow toe.
SET NAMES utf8mb4;

ALTER TABLE users
 ADD COLUMN IF NOT EXISTS email_verified_at DATETIME NULL AFTER is_enabled,
 ADD COLUMN IF NOT EXISTS activated_at DATETIME NULL AFTER email_verified_at,
 ADD COLUMN IF NOT EXISTS force_password_change TINYINT(1) NOT NULL DEFAULT 0 AFTER avatar_path,
 MODIFY COLUMN password_hash VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS account_tokens (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_type ENUM('invite','password_reset') NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 requested_ip VARCHAR(45) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_v7_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_v7_tokens_lookup (token_type,token_hash,expires_at), INDEX idx_v7_tokens_user (user_id,token_type,used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NULL,
 message_type VARCHAR(40) NOT NULL,
 recipient VARCHAR(190) NOT NULL,
 subject VARCHAR(255) NOT NULL,
 status ENUM('sent','failed') NOT NULL,
 error_message TEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_v7_email_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_v7_email_created (created_at), INDEX idx_v7_email_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE participant_scores MODIFY COLUMN session_type ENUM('sprint_qualifying','sprint_race','qualifying','race','sprint_race_teams','race_teams') NOT NULL;

UPDATE users SET email_verified_at=COALESCE(email_verified_at,created_at),activated_at=COALESCE(activated_at,created_at) WHERE password_hash IS NOT NULL;
