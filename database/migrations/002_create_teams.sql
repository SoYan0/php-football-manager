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
