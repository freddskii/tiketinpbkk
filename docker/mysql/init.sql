-- Separate database for PHPUnit, created once when the db volume is first initialised.
CREATE DATABASE IF NOT EXISTS tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON tiketin_test.* TO 'tiketin'@'%';
