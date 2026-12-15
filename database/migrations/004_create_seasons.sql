-- 004: Sezon bilgisi (FR-08, FR-12). Aynı anda tek sezon olduğu için tek satır (id = 1).
CREATE TABLE seasons (
    id           TINYINT UNSIGNED NOT NULL DEFAULT 1,
    seed         INT UNSIGNED NOT NULL,
    total_weeks  SMALLINT UNSIGNED NOT NULL,
    generated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT ck_seasons_single CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
