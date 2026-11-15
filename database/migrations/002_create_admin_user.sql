INSERT INTO users (username, password, role)
VALUES ('admin', 'admin', 'admin')
ON DUPLICATE KEY UPDATE
    password = 'admin',
    role = 'admin';