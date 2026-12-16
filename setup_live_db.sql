-- Create the database the live grazuri app expects
CREATE DATABASE IF NOT EXISTS `xygbfpsg_phin-uzuri`;

-- Create the user with the exact password from connect.php
CREATE USER IF NOT EXISTS 'xygbfpsg_phinuzuri'@'localhost' IDENTIFIED BY '5YU59$@RxiJ&$k?';
CREATE USER IF NOT EXISTS 'xygbfpsg_phinuzuri'@'127.0.0.1' IDENTIFIED BY '5YU59$@RxiJ&$k?';

-- Grant full access
GRANT ALL PRIVILEGES ON `xygbfpsg_phin-uzuri`.* TO 'xygbfpsg_phinuzuri'@'localhost';
GRANT ALL PRIVILEGES ON `xygbfpsg_phin-uzuri`.* TO 'xygbfpsg_phinuzuri'@'127.0.0.1';
FLUSH PRIVILEGES;

-- Confirm
SHOW DATABASES LIKE 'xygbfpsg%';
SELECT user, host FROM mysql.user WHERE user = 'xygbfpsg_phinuzuri';
