#!/bin/bash
set -e

# Qgenda Scheduler Docker Entrypoint
echo "========================================="
echo "Starting Qgenda Scheduler Container"
echo "========================================="

# Set timezone
echo "Setting timezone to: ${TZ:-America/Los_Angeles}"
ln -snf /usr/share/zoneinfo/${TZ:-America/Los_Angeles} /etc/localtime
echo ${TZ:-America/Los_Angeles} > /etc/timezone

# Configure PHP timezone
echo "date.timezone = ${TZ:-America/Los_Angeles}" >> /usr/local/etc/php/conf.d/timezone.ini

# Ensure log directory exists and has correct permissions
mkdir -p /var/www/html/logs
chown -R www-data:www-data /var/www/html/logs
chmod -R 777 /var/www/html/logs

# Start cron service
echo "Starting cron service..."
service cron start

# Wait for cron to be ready
sleep 2

# Validate configuration on startup
echo "Validating application configuration..."
php /var/www/html/scheduler.php --validate-config || {
    echo "WARNING: Configuration validation failed. Please check your .env file."
    echo "Container will continue to start, but the scheduler may not work correctly."
}

# Display startup information
echo "========================================="
echo "Qgenda Scheduler Container Started"
echo "========================================="
echo "Web interface: http://localhost:8080/admin.php"
echo "Scheduler runs daily at 6:00 AM Pacific Time"
echo "Logs directory: /var/www/html/logs"
echo "Current time: $(date)"
echo "========================================="

# Execute the main command (Apache)
exec "$@"
