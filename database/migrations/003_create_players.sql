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
