#!/bin/bash
set -e

# Initialize MariaDB data directory if empty
if [ -z "$(ls -A /var/lib/mysql)" ]; then
    echo "Initializing MariaDB data directory..."
    mysql_install_db --user=mysql --datadir=/var/lib/mysql
fi

# Start MariaDB service
echo "Starting MariaDB..."
service mariadb start

# Wait for MariaDB to be ready
until mysqladmin ping --silent; do
    echo "Waiting for MariaDB to be ready..."
    sleep 1
done

# Create database and user matching config.php if not exists
mysql -u root -e "CREATE DATABASE IF NOT EXISTS smart_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || true
mysql -u root -e "CREATE USER IF NOT EXISTS 'root'@'localhost'; GRANT ALL PRIVILEGES ON *.* TO 'root'@'localhost' WITH GRANT OPTION; FLUSH PRIVILEGES;" || true

# Import database schema if users table doesn't exist
TABLE_EXISTS=$(mysql -u root -D smart_inventory -e "SHOW TABLES LIKE 'users';" 2>/dev/null | grep -c "users" || true)

if [ "$TABLE_EXISTS" -eq 0 ]; then
    echo "Importing database schema..."
    if [ -f /var/www/html/database.sql ]; then
        mysql -u root -D smart_inventory < /var/www/html/database.sql
        echo "Database imported successfully."
    else
        echo "Warning: database.sql not found!"
    fi
else
    echo "Database already initialized."
fi

# Start Apache in foreground
echo "Starting Apache..."
exec apachectl -D FOREGROUND

