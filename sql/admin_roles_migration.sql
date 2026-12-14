-- Admin roles (includes/admin_roles.php)
--
--   admin     Administrator: the whole admin panel (every existing user)
--   research  Research Office: only the research portal, i.e. profile claims,
--             researchers and the research pages
--
-- The admin panel adds this column by itself the first time it is needed. Run
-- this by hand only if the database user cannot ALTER tables.

ALTER TABLE admin_users
    ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin' AFTER email;
