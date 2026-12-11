CREATE TABLE rate_limits (
    -- sha256 от ключа вида «login:user@example.com»: не храним email и IP в открытом виде.
    bucket   CHAR(64)     NOT NULL PRIMARY KEY,
    hits     INT UNSIGNED NOT NULL,
    reset_at INT UNSIGNED NOT NULL,
    KEY idx_rate_limits_reset_at (reset_at)
) ENGINE=InnoDB DEFAULT CHARSET=ascii;
