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
