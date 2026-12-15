-- Futbol Menajerlik: veritabanı şemasının tamamı (database/migrations dosyalarından bin/export-sql.php ile üretildi).
-- Yükleme sırası: 1) schema.sql  2) seed.sql   (veya: composer db:migrate && composer seed)

CREATE DATABASE IF NOT EXISTS `football_manager` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `football_manager`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS goal_events, results, fixtures, seasons, transfers, players, teams, users, schema_migrations;
SET FOREIGN_KEY_CHECKS = 1;

-- 001: Kullanıcılar (FR-01 … FR-03). Rol: admin veya manager.
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name          VARCHAR(50)  NOT NULL,
    email         VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'manager') NOT NULL DEFAULT 'manager',
    created_at    DATETIME     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 002: Kulüpler (FR-04, FR-05). Bir menajer en fazla bir kulübü yönetir (UNIQUE manager_id).
-- Para tam sayı avro olarak tutulur; bütçe hiçbir zaman eksiye düşemez (CHECK).
CREATE TABLE teams (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(60)  NOT NULL,
    short_name VARCHAR(5)   NOT NULL,
    city       VARCHAR(40)  NOT NULL,
    budget     BIGINT       NOT NULL,
    formation  VARCHAR(5)   NOT NULL DEFAULT '4-4-2',
    manager_id INT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_teams_name (name),
    UNIQUE KEY uq_teams_manager (manager_id),
    CONSTRAINT fk_teams_manager FOREIGN KEY (manager_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT ck_teams_budget CHECK (budget >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 003: Oyuncular (FR-04, FR-06, FR-17 … FR-20). team_id NULL ise oyuncu serbesttir.
CREATE TABLE players (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    team_id      INT UNSIGNED NULL,
    name         VARCHAR(60)  NOT NULL,
    position     ENUM('GK', 'DEF', 'MID', 'FWD') NOT NULL,
    age          TINYINT UNSIGNED NOT NULL,
    rating       TINYINT UNSIGNED NOT NULL,
    value        BIGINT       NOT NULL,
    is_listed    TINYINT(1)   NOT NULL DEFAULT 0,
    asking_price BIGINT       NULL,
    PRIMARY KEY (id),
    KEY ix_players_team (team_id),
    KEY ix_players_market (is_listed, rating),
    CONSTRAINT fk_players_team FOREIGN KEY (team_id) REFERENCES teams (id) ON DELETE SET NULL,
    CONSTRAINT ck_players_age CHECK (age BETWEEN 15 AND 45),
    CONSTRAINT ck_players_rating CHECK (rating BETWEEN 1 AND 99),
    CONSTRAINT ck_players_value CHECK (value > 0),
    CONSTRAINT ck_players_asking CHECK (asking_price IS NULL OR asking_price > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 004: Sezon bilgisi (FR-08, FR-12). Aynı anda tek sezon olduğu için tek satır (id = 1).
CREATE TABLE seasons (
    id           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    seed         INT UNSIGNED NOT NULL,
    total_weeks  SMALLINT UNSIGNED NOT NULL,
    generated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT ck_seasons_single CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 005: Fikstür (FR-08, FR-09). Çift devreli ligde her eşleşme (ev, deplasman) yalnızca bir kez bulunur.
-- id değerleri fikstür üreticisinden gelir; maç tohumu id'den türetildiği için AUTO_INCREMENT kullanılmaz.
CREATE TABLE fixtures (
    id           INT UNSIGNED NOT NULL,
    week         SMALLINT UNSIGNED NOT NULL,
    home_team_id INT UNSIGNED NOT NULL,
    away_team_id INT UNSIGNED NOT NULL,
    played       TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fixtures_pair (home_team_id, away_team_id),
    KEY ix_fixtures_week (week, id),
    KEY ix_fixtures_away (away_team_id),
    CONSTRAINT fk_fixtures_home FOREIGN KEY (home_team_id) REFERENCES teams (id),
    CONSTRAINT fk_fixtures_away FOREIGN KEY (away_team_id) REFERENCES teams (id),
    CONSTRAINT ck_fixtures_teams CHECK (home_team_id <> away_team_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 006: Maç sonuçları (FR-11 … FR-13). fixture_id birincil anahtar olduğu için
-- bir maç iki kez oynanamaz: ikinci INSERT veritabanı tarafından reddedilir (FR-10).
CREATE TABLE results (
    fixture_id     INT UNSIGNED NOT NULL,
    home_goals     TINYINT UNSIGNED NOT NULL,
    away_goals     TINYINT UNSIGNED NOT NULL,
    seed           INT UNSIGNED NOT NULL,
    home_formation VARCHAR(5) NOT NULL,
    away_formation VARCHAR(5) NOT NULL,
    home_gk        DECIMAL(5,2) NOT NULL,
    home_def       DECIMAL(5,2) NOT NULL,
    home_mid       DECIMAL(5,2) NOT NULL,
    home_att       DECIMAL(5,2) NOT NULL,
    away_gk        DECIMAL(5,2) NOT NULL,
    away_def       DECIMAL(5,2) NOT NULL,
    away_mid       DECIMAL(5,2) NOT NULL,
    away_att       DECIMAL(5,2) NOT NULL,
    played_at      DATETIME NOT NULL,
    PRIMARY KEY (fixture_id),
    CONSTRAINT fk_results_fixture FOREIGN KEY (fixture_id) REFERENCES fixtures (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Goller: her gol ayrı satırdır (1NF). Gol krallığı raporu bu tablodan JOIN + GROUP BY ile hesaplanır.
CREATE TABLE goal_events (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    fixture_id INT UNSIGNED NOT NULL,
    minute     TINYINT UNSIGNED NOT NULL,
    team_id    INT UNSIGNED NOT NULL,
    player_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY ix_goal_events_fixture (fixture_id, minute),
    KEY ix_goal_events_player (player_id),
    KEY ix_goal_events_team (team_id),
    CONSTRAINT fk_goal_events_result FOREIGN KEY (fixture_id) REFERENCES results (fixture_id) ON DELETE CASCADE,
    CONSTRAINT fk_goal_events_team FOREIGN KEY (team_id) REFERENCES teams (id),
    CONSTRAINT fk_goal_events_player FOREIGN KEY (player_id) REFERENCES players (id),
    CONSTRAINT ck_goal_events_minute CHECK (minute BETWEEN 1 AND 90)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 007: Transfer geçmişi (FR-21). from_team_id NULL = serbest oyuncudan; to_team_id NULL = hızlı satış.
CREATE TABLE transfers (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    player_id    INT UNSIGNED NOT NULL,
    from_team_id INT UNSIGNED NULL,
    to_team_id   INT UNSIGNED NULL,
    fee          BIGINT NOT NULL,
    type         ENUM('purchase', 'quick_sale') NOT NULL,
    created_at   DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY ix_transfers_player (player_id),
    KEY ix_transfers_from (from_team_id),
    KEY ix_transfers_to (to_team_id),
    CONSTRAINT fk_transfers_player FOREIGN KEY (player_id) REFERENCES players (id),
    CONSTRAINT fk_transfers_from FOREIGN KEY (from_team_id) REFERENCES teams (id) ON DELETE SET NULL,
    CONSTRAINT fk_transfers_to FOREIGN KEY (to_team_id) REFERENCES teams (id) ON DELETE SET NULL,
    CONSTRAINT ck_transfers_fee CHECK (fee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bu dosyanın uyguladığı migration'lar (bin/migrate.php bunları tekrar çalıştırmaz).
CREATE TABLE schema_migrations (
    version    VARCHAR(100) NOT NULL PRIMARY KEY,
    applied_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO schema_migrations (version, applied_at) VALUES ('001_create_users', NOW()), ('002_create_teams', NOW()), ('003_create_players', NOW()), ('004_create_seasons', NOW()), ('005_create_fixtures', NOW()), ('006_create_results', NOW()), ('007_create_transfers', NOW());
