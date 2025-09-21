# Qgenda Scheduler - Quick Start Guide

## Docker Deployment (Recommended) 🐳

### 1. Install Docker
- Download Docker Desktop: https://www.docker.com/products/docker-desktop
- Verify: `docker --version` and `docker-compose --version`

### 2. Quick Docker Setup
```bash
# Extract application files
cd qgenda-scheduler

# Configure environment
cp .env.docker .env
nano .env  # Edit with your credentials

# Start application
docker-compose up -d

# Test configuration
docker-compose exec qgenda-scheduler php scheduler.php --validate-config

# Send test email
docker-compose exec qgenda-scheduler php scheduler.php --test-email=admin@yourorg.com
```

### 3. Access Application
- Web interface: http://localhost:8080/admin.php
- Scheduler runs automatically at 6:00 AM Pacific
- View logs: `docker-compose logs -f`

**✅ Docker Benefits:** Cross-platform, no XAMPP needed, automatic scheduling, easy updates!

---

## Manual XAMPP Deployment (Alternative)

## For System Administrators

### 1. XAMPP Installation

#### Windows:
```bash
# Download from https://www.apachefriends.org/
# Install to C:\xampp
# Start Apache from XAMPP Control Panel
```

#### Linux/macOS:
```bash
# Download XAMPP for Linux/macOS from https://www.apachefriends.org/
# Install to /opt/lampp (Linux) or /Applications/XAMPP (macOS)
# Start services:
sudo /opt/lampp/lampp start          # Linux
sudo /Applications/XAMPP/xamppfiles/mampp start  # macOS
```

### 2. Application Deployment

#### Windows:
```bash
# Extract to: C:\xampp\htdocs\qgenda-scheduler\
# Set permissions: Read/Write for logs folder
```

#### Linux/macOS:
```bash
# Extract to: /opt/lampp/htdocs/qgenda-scheduler/ (Linux)
#         or: /Applications/XAMPP/xamppfiles/htdocs/qgenda-scheduler/ (macOS)
# Set permissions:
chmod -R 755 /path/to/qgenda-scheduler/
chmod -R 777 /path/to/qgenda-scheduler/logs/
```

### 3. Configuration (5 minutes)
```bash
# Copy .env.example to .env
# Fill in your credentials:
QGENDA_EMAIL=your_email
QGENDA_PASSWORD=your_password
QGENDA_COMPANY_KEY=your_key
SMTP_HOST=smtp.gmail.com
SMTP_USERNAME=your_email
SMTP_PASSWORD=your_app_password
FROM_EMAIL=scheduler@yourorg.com
```

### 4. Test Configuration

#### Windows:
```bash
cd C:\xampp\htdocs\qgenda-scheduler
php scheduler.php --validate-config
php scheduler.php --test-email=admin@yourorg.com
```

#### Linux:
```bash
cd /opt/lampp/htdocs/qgenda-scheduler
/opt/lampp/bin/php scheduler.php --validate-config
/opt/lampp/bin/php scheduler.php --test-email=admin@yourorg.com
```

#### macOS:
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/qgenda-scheduler
/Applications/XAMPP/xamppfiles/bin/php scheduler.php --validate-config
/Applications/XAMPP/xamppfiles/bin/php scheduler.php --test-email=admin@yourorg.com
```

### 5. Task Scheduling

#### Windows Task Scheduler:
1. Open Task Scheduler
2. Create Basic Task: "Qgenda Contrast Scheduler"
3. Daily at 6:00 AM
4. Action: Run `C:\xampp\php\php.exe scheduler.php`
5. Start in: `C:\xampp\htdocs\qgenda-scheduler`

#### Linux Cron Job:
```bash
# Edit crontab
crontab -e

# Add this line for daily execution at 6:00 AM Pacific (adjust for your timezone)
0 6 * * * cd /opt/lampp/htdocs/qgenda-scheduler && /opt/lampp/bin/php scheduler.php >/dev/null 2>&1

# For Pacific Time specifically (considering daylight saving):
# During PST (UTC-8): 0 14 * * *
# During PDT (UTC-7): 0 13 * * *
# Use this dynamic approach:
0 6 * * * cd /opt/lampp/htdocs/qgenda-scheduler && TZ=America/Los_Angeles /opt/lampp/bin/php scheduler.php >/dev/null 2>&1
```

#### macOS Cron Job:
```bash
# Edit crontab
crontab -e

# Add this line for daily execution at 6:00 AM Pacific
0 6 * * * cd /Applications/XAMPP/xamppfiles/htdocs/qgenda-scheduler && TZ=America/Los_Angeles /Applications/XAMPP/xamppfiles/bin/php scheduler.php >/dev/null 2>&1
```

#### Alternative: macOS LaunchAgent (Recommended)
Create file: `~/Library/LaunchAgents/com.qgenda.scheduler.plist`
```xml
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>Label</key>
    <string>com.qgenda.scheduler</string>
    <key>ProgramArguments</key>
    <array>
        <string>/Applications/XAMPP/xamppfiles/bin/php</string>
        <string>scheduler.php</string>
    </array>
    <key>WorkingDirectory</key>
    <string>/Applications/XAMPP/xamppfiles/htdocs/qgenda-scheduler</string>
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
</dict>
</plist>
```

Then load it:
```bash
launchctl load ~/Library/LaunchAgents/com.qgenda.scheduler.plist
launchctl start com.qgenda.scheduler
```

## Testing Commands

#### Windows:
```bash
# Validate everything
php scheduler.php --validate-config

# Send test email
php scheduler.php --test-email=test@example.com

# Run scheduler manually
php scheduler.php

# View help
php scheduler.php --help
```

#### Linux:
```bash
# Validate everything
/opt/lampp/bin/php scheduler.php --validate-config

# Send test email
/opt/lampp/bin/php scheduler.php --test-email=test@example.com

# Run scheduler manually
/opt/lampp/bin/php scheduler.php

# View help
/opt/lampp/bin/php scheduler.php --help
```

#### macOS:
```bash
# Validate everything
/Applications/XAMPP/xamppfiles/bin/php scheduler.php --validate-config

# Send test email
/Applications/XAMPP/xamppfiles/bin/php scheduler.php --test-email=test@example.com

# Run scheduler manually
/Applications/XAMPP/xamppfiles/bin/php scheduler.php

# View help
/Applications/XAMPP/xamppfiles/bin/php scheduler.php --help
```

## Web Testing URLs

#### All Platforms:
- Validate: `http://localhost/qgenda-scheduler/scheduler.php?validate`
- Test email: `http://localhost/qgenda-scheduler/scheduler.php?test-email=admin@yourorg.com`
- Admin interface: `http://localhost/qgenda-scheduler/admin.php`

## Important Files

#### Windows:
- **Configuration**: `.env` or `config/config.php`
- **Logs**: `logs/scheduler_YYYY-MM-DD.log`
- **Templates**: `templates/contrast_notification.html`
- **Main script**: `scheduler.php`
- **PHP executable**: `C:\xampp\php\php.exe`

#### Linux:
- **Configuration**: `.env` or `config/config.php`
- **Logs**: `logs/scheduler_YYYY-MM-DD.log`
- **Templates**: `templates/contrast_notification.html`
- **Main script**: `scheduler.php`
- **PHP executable**: `/opt/lampp/bin/php`

#### macOS:
- **Configuration**: `.env` or `config/config.php`
- **Logs**: `logs/scheduler_YYYY-MM-DD.log`
- **Templates**: `templates/contrast_notification.html`
- **Main script**: `scheduler.php`
- **PHP executable**: `/Applications/XAMPP/xamppfiles/bin/php`

## Common Issues

1. **"Authentication failed"** → Check Qgenda credentials
2. **"Email failed"** → Check SMTP settings & app password
3. **"No assignments found"** → Verify contrast keywords in config
4. **Task not running (Windows)** → Check PHP path in Task Scheduler
5. **Cron job not running (Linux/macOS)** → Check crontab syntax and PHP path
6. **Permission denied (Linux/macOS)** → Ensure proper file permissions with `chmod`

## Success Indicators

- Log shows: `=== Qgenda Scheduler Completed: SUCCESS ===`
- Residents receive emails at 6 AM Pacific
- No error messages in daily logs
- Task Scheduler/Cron history shows success

## Platform-Specific Notes

### Linux:
- Make sure XAMPP services are running: `sudo /opt/lampp/lampp status`
- Check cron service: `sudo systemctl status cron`
- View cron logs: `sudo tail -f /var/log/cron.log`

### macOS:
- Check LaunchAgent status: `launchctl list | grep qgenda`
- View system logs: `log show --predicate 'process == "php"' --last 1h`
- XAMPP might require allowing apps from unidentified developers

### All Platforms:
- Ensure timezone is set correctly in PHP and system
- Check PHP extensions: `php -m | grep -E "(curl|json|openssl)"`
- Verify email server connectivity: `telnet smtp.gmail.com 587`

---

**Need help?** Check the full README.md for detailed instructions.
