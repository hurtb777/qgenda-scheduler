#!/bin/bash

# Qgenda Scheduler - Linux/macOS Setup Script
# Run with: chmod +x setup.sh && sudo ./setup.sh

set -e

echo "========================================"
echo "Qgenda Scheduler - Linux/macOS Setup"
echo "========================================"
echo

# Detect OS
OS=""
if [[ "$OSTYPE" == "linux-gnu"* ]]; then
    OS="linux"
    XAMPP_PATH="/opt/lampp"
    HTDOCS_PATH="/opt/lampp/htdocs"
    PHP_BIN="/opt/lampp/bin/php"
elif [[ "$OSTYPE" == "darwin"* ]]; then
    OS="macos"
    XAMPP_PATH="/Applications/XAMPP/xamppfiles"
    HTDOCS_PATH="/Applications/XAMPP/xamppfiles/htdocs"
    PHP_BIN="/Applications/XAMPP/xamppfiles/bin/php"
else
    echo "ERROR: Unsupported operating system: $OSTYPE"
    echo "This script supports Linux and macOS only."
    exit 1
fi

echo "Detected OS: $OS"
echo "XAMPP Path: $XAMPP_PATH"
echo

# Check if running as root (required for some operations)
if [[ $EUID -ne 0 ]]; then
    echo "WARNING: Not running as root. Some operations may require sudo."
    echo "If you encounter permission errors, run: sudo $0"
    echo
fi

# Check XAMPP installation
echo "Checking XAMPP installation..."
if [[ ! -d "$XAMPP_PATH" ]]; then
    echo "ERROR: XAMPP not found at $XAMPP_PATH"
    echo "Please install XAMPP first from https://www.apachefriends.org/"
    exit 1
fi

if [[ ! -f "$PHP_BIN" ]]; then
    echo "ERROR: PHP executable not found at $PHP_BIN"
    echo "Please check your XAMPP installation"
    exit 1
fi

echo "XAMPP found: OK"
echo "PHP found: OK"
echo

# Set application path
APP_PATH="$HTDOCS_PATH/qgenda-scheduler"

# Check if application is deployed
echo "Checking application deployment..."
if [[ ! -d "$APP_PATH" ]]; then
    echo "ERROR: Application not found at $APP_PATH"
    echo "Please extract the qgenda-scheduler folder to $HTDOCS_PATH/"
    exit 1
fi

echo "Application found: OK"
echo

# Create logs directory and set permissions
echo "Setting up directories and permissions..."
mkdir -p "$APP_PATH/logs"
chmod -R 755 "$APP_PATH"
chmod -R 777 "$APP_PATH/logs"

# Set ownership (if running as root)
if [[ $EUID -eq 0 ]]; then
    if [[ "$OS" == "linux" ]]; then
        chown -R www-data:www-data "$APP_PATH" 2>/dev/null || chown -R apache:apache "$APP_PATH" 2>/dev/null || chown -R nobody:nogroup "$APP_PATH"
    elif [[ "$OS" == "macos" ]]; then
        chown -R _www:_www "$APP_PATH" 2>/dev/null || chown -R $(whoami):staff "$APP_PATH"
    fi
fi

echo "Permissions set: OK"
echo

# Check configuration
echo "Checking configuration..."
if [[ ! -f "$APP_PATH/.env" ]]; then
    if [[ -f "$APP_PATH/.env.example" ]]; then
        echo "WARNING: .env file not found"
        echo "Please copy .env.example to .env and configure your settings:"
        echo "  cp $APP_PATH/.env.example $APP_PATH/.env"
        echo "  nano $APP_PATH/.env"
        echo
    fi
fi

if [[ ! -f "$APP_PATH/config/config.php" ]]; then
    if [[ -f "$APP_PATH/config/config.example.php" ]]; then
        echo "INFO: Using default config.example.php"
        echo "You may want to copy this to config.php for customization"
        echo
    fi
fi

# Test PHP and application
echo "Testing PHP and application..."
cd "$APP_PATH"
"$PHP_BIN" -f scheduler.php -- --help > /dev/null
if [[ $? -ne 0 ]]; then
    echo "ERROR: Application test failed"
    echo "Please check PHP installation and application files"
    exit 1
fi

echo "Application test: OK"
echo

# Setup cron job
echo "Setting up cron job..."

# Create cron entry
CRON_ENTRY="0 6 * * * cd $APP_PATH && TZ=America/Los_Angeles $PHP_BIN scheduler.php >/dev/null 2>&1"

# Check if cron entry already exists
if crontab -l 2>/dev/null | grep -q "qgenda-scheduler"; then
    echo "Cron job already exists, updating..."
    # Remove old entry and add new one
    (crontab -l 2>/dev/null | grep -v "qgenda-scheduler"; echo "# Qgenda Scheduler - Daily at 6 AM Pacific") | crontab -
    (crontab -l 2>/dev/null; echo "$CRON_ENTRY") | crontab -
else
    echo "Adding new cron job..."
    (crontab -l 2>/dev/null; echo "# Qgenda Scheduler - Daily at 6 AM Pacific"; echo "$CRON_ENTRY") | crontab -
fi

echo "Cron job configured: OK"
echo

# macOS LaunchAgent alternative
if [[ "$OS" == "macos" ]]; then
    echo "Setting up macOS LaunchAgent (alternative to cron)..."
    
    LAUNCH_AGENT_DIR="$HOME/Library/LaunchAgents"
    LAUNCH_AGENT_FILE="$LAUNCH_AGENT_DIR/com.qgenda.scheduler.plist"
    
    mkdir -p "$LAUNCH_AGENT_DIR"
    
    cat > "$LAUNCH_AGENT_FILE" << EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>Label</key>
    <string>com.qgenda.scheduler</string>
    <key>ProgramArguments</key>
    <array>
        <string>$PHP_BIN</string>
        <string>scheduler.php</string>
    </array>
    <key>WorkingDirectory</key>
    <string>$APP_PATH</string>
    <key>EnvironmentVariables</key>
    <dict>
        <key>TZ</key>
        <string>America/Los_Angeles</string>
    </dict>
    <key>StartCalendarInterval</key>
    <dict>
        <key>Hour</key>
        <integer>6</integer>
        <key>Minute</key>
        <integer>0</integer>
    </dict>
    <key>RunAtLoad</key>
    <false/>
    <key>StandardOutPath</key>
    <string>$APP_PATH/logs/launchagent.log</string>
    <key>StandardErrorPath</key>
    <string>$APP_PATH/logs/launchagent_error.log</string>
</dict>
</plist>
EOF
    
    # Load the LaunchAgent
    launchctl unload "$LAUNCH_AGENT_FILE" 2>/dev/null || true
    launchctl load "$LAUNCH_AGENT_FILE"
    
    echo "LaunchAgent configured: OK"
    echo "Note: LaunchAgent provides better reliability than cron on macOS"
    echo
fi

# Start XAMPP services if not running
echo "Checking XAMPP services..."
if [[ "$OS" == "linux" ]]; then
    if ! pgrep -f "httpd.*xampp" > /dev/null; then
        echo "Starting XAMPP services..."
        "$XAMPP_PATH/lampp" start
    else
        echo "XAMPP services already running"
    fi
elif [[ "$OS" == "macos" ]]; then
    if ! pgrep -f "httpd.*xampp" > /dev/null; then
        echo "Starting XAMPP services..."
        "$XAMPP_PATH/mampp" start 2>/dev/null || echo "Please start XAMPP manually from Applications"
    else
        echo "XAMPP services already running"
    fi
fi

echo

echo "========================================"
echo "Setup completed successfully!"
echo "========================================"
echo
echo "Next steps:"
echo "1. Configure your credentials in .env file:"
echo "   nano $APP_PATH/.env"
echo
echo "2. Test the configuration:"
echo "   cd $APP_PATH"
echo "   $PHP_BIN scheduler.php --validate-config"
echo
echo "3. Test email delivery:"
echo "   $PHP_BIN scheduler.php --test-email=your_email@example.com"
echo
echo "4. The scheduler will run daily at 6:00 AM Pacific Time"
echo
echo "5. Access the web interface:"
echo "   http://localhost/qgenda-scheduler/admin.php"
echo
echo "Logs location: $APP_PATH/logs/"
echo "Configuration: $APP_PATH/.env"
echo

if [[ "$OS" == "macos" ]]; then
    echo "macOS-specific commands:"
    echo "View LaunchAgent status: launchctl list | grep qgenda"
    echo "Test LaunchAgent: launchctl start com.qgenda.scheduler"
    echo "Remove LaunchAgent: launchctl unload $LAUNCH_AGENT_FILE"
    echo
fi

echo "View cron jobs: crontab -l"
echo "Edit cron jobs: crontab -e"
echo
