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
