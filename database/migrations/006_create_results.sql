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
