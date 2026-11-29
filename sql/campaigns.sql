-- Table des campagnes (rattachées éventuellement à une saga et à un personnage)
--
-- players : nombre de joueurs
-- saga_id et character_id sont facultatifs (NULL si aucune saga ou aucun personnage)
--
-- Dépend de : users, sagas, characters

CREATE TABLE IF NOT EXISTS campaigns (
    id           INT          NOT NULL AUTO_INCREMENT,
    saga_id      INT          NULL,
    character_id INT          NULL,
    name         VARCHAR(100) NOT NULL,
    universe     VARCHAR(100) NULL,
    players      INT          NOT NULL DEFAULT 0,
    picture      VARCHAR(255) NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by   INT          NOT NULL,
    updated_at   DATETIME     NULL,
    updated_by   INT          NULL,
    deleted_at   DATETIME     NULL,
    deleted_by   INT          NULL,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    CONSTRAINT fk_campaigns_saga_id      FOREIGN KEY (saga_id)      REFERENCES sagas (id),
    CONSTRAINT fk_campaigns_character_id FOREIGN KEY (character_id) REFERENCES characters (id),
    CONSTRAINT fk_campaigns_created_by   FOREIGN KEY (created_by)   REFERENCES users (id),
    CONSTRAINT fk_campaigns_updated_by   FOREIGN KEY (updated_by)   REFERENCES users (id),
    CONSTRAINT fk_campaigns_deleted_by   FOREIGN KEY (deleted_by)   REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
