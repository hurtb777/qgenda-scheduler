# Qgenda Scheduler - Installation & Setup Guide

This application automatically queries the Qgenda API daily and sends email notifications to residents assigned to contrast coverage.

## Prerequisites

- XAMPP server with PHP 7.4 or higher
- Windows 10/11 (for Task Scheduler setup)
- Qgenda API access credentials
- SMTP email server access (Gmail, Outlook, or corporate email)

## Installation Steps

### 1. Download and Setup XAMPP

1. Download XAMPP from https://www.apachefriends.org/
2. Install XAMPP to `C:\xampp` (default location)
3. Start Apache service from XAMPP Control Panel

### 2. Deploy the Application

1. Copy the `qgenda-scheduler` folder to `C:\xampp\htdocs\`
2. Your application should now be at: `C:\xampp\htdocs\qgenda-scheduler\`

### 3. Configuration

#### Option A: Using .env File (Recommended)
1. Copy `.env.example` to `.env`
2. Edit the `.env` file with your actual credentials:

```bash
# Qgenda API Credentials
QGENDA_EMAIL=your_qgenda_email@example.com
QGENDA_PASSWORD=your_qgenda_password
QGENDA_COMPANY_KEY=your_company_key

# Email Configuration
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=your_email@gmail.com
SMTP_PASSWORD=your_app_password
SMTP_ENCRYPTION=tls
FROM_EMAIL=scheduler@yourcompany.com
FROM_NAME=Radiology Scheduler

# Application Settings
TIMEZONE=America/Los_Angeles
LOG_LEVEL=INFO
SCHEDULE_TIME=06:00
```

#### Option B: Using config.php File
1. Copy `config/config.example.php` to `config/config.php`
2. Edit the configuration values directly in the PHP file

### 4. Email Setup (Gmail Example)

For Gmail SMTP:
1. Enable 2-Factor Authentication on your Google account
2. Generate an App Password:
   - Go to Google Account settings
   - Security → 2-Step Verification → App passwords
   - Generate password for "Mail"
3. Use the generated app password in `SMTP_PASSWORD`

### 5. Test the Configuration

#### Command Line Testing:
```bash
cd C:\xampp\htdocs\qgenda-scheduler
php scheduler.php --validate-config
php scheduler.php --test-email=your_email@example.com
```

#### Web Interface Testing:
- Open: `http://localhost/qgenda-scheduler/scheduler.php?validate`
- Test email: `http://localhost/qgenda-scheduler/scheduler.php?test-email=your_email@example.com`

## Windows Task Scheduler Setup

### 1. Create the Scheduled Task

1. Open **Task Scheduler** (search in Start menu)
2. Click **Create Basic Task** in the right panel
3. Follow these steps:

#### General Tab:
- **Name**: Qgenda Contrast Scheduler
- **Description**: Daily notification system for contrast coverage assignments
- **Security options**: Select "Run whether user is logged on or not"
- **Run with highest privileges**: ✓ (checked)

#### Triggers Tab:
- Click **New**
- **Begin the task**: On a schedule
- **Settings**: Daily
- **Start**: 6:00:00 AM
- **Recur every**: 1 days
- **Enabled**: ✓ (checked)

#### Actions Tab:
- Click **New**
- **Action**: Start a program
- **Program/script**: `C:\xampp\php\php.exe`
- **Add arguments**: `scheduler.php`
- **Start in**: `C:\xampp\htdocs\qgenda-scheduler`

#### Conditions Tab:
- **Start the task only if the computer is on AC power**: ✗ (unchecked)
- **Stop if the computer switches to battery power**: ✗ (unchecked)
- **Wake the computer to run this task**: ✓ (checked)

#### Settings Tab:
- **Allow task to be run on demand**: ✓ (checked)
- **Run task as soon as possible after a scheduled start is missed**: ✓ (checked)
- **If the task fails, restart every**: 5 minutes
- **Attempt to restart up to**: 3 times

### 2. Test the Scheduled Task

1. Right-click the task in Task Scheduler
2. Select **Run** to test immediately
3. Check the **History** tab for execution results
4. Review logs in `C:\xampp\htdocs\qgenda-scheduler\logs\`

## Monitoring and Maintenance

### Log Files
- Location: `qgenda-scheduler/logs/`
- Format: `scheduler_YYYY-MM-DD.log`
- Retention: 30 days (configurable)

### Important Log Messages:
- `=== Qgenda Scheduler Starting ===` - Process begins
- `Successfully authenticated with Qgenda API` - API connection OK
- `Found X contrast coverage assignments` - Assignments detected
- `Email SUCCESS` - Notification sent successfully
- `=== Qgenda Scheduler Completed: SUCCESS ===` - Process finished

### Troubleshooting

#### Common Issues:

1. **Authentication Failed**
   - Verify Qgenda credentials in config
   - Check company key is correct
   - Ensure API access is enabled for your account

2. **Email Sending Failed**
   - Verify SMTP settings
   - Check app password for Gmail
   - Ensure firewall allows SMTP connections

3. **No Contrast Assignments Found**
   - Verify keywords in `config/config.php` under `contrast_keywords`
   - Check if schedule data contains expected task names

4. **Task Scheduler Not Running**
   - Verify PHP path is correct
   - Check "Start in" directory
   - Ensure XAMPP services are running

### Security Recommendations

1. **File Permissions**: Restrict access to config files
2. **Log Rotation**: Monitor disk space usage
3. **Credentials**: Use environment variables, not hardcoded values
4. **SSL/TLS**: Always use encrypted connections (HTTPS/TLS)

## Customization

### Email Templates
- HTML template: `templates/contrast_notification.html`
- Text template: `templates/contrast_notification.txt`
- Variables available: `{{resident_name}}`, `{{date}}`, `{{location}}`, etc.

### Contrast Keywords
Edit in `config/config.php`:
```php
'contrast_keywords' => [
    'contrast',
    'CT with contrast',
    'MR with contrast',
    'IV contrast',
    // Add your custom keywords
],
```

### Schedule Time
Change in config:
```php
'schedule_time' => '06:00', // 24-hour format
```

## Support and Updates

### Logs Analysis
Check daily logs for:
- API connectivity issues
- Email delivery failures
- Configuration problems

### Performance Monitoring
- Execution time (logged automatically)
- Email delivery success rate
- API response times

### Backup Recommendations
- Backup configuration files
- Keep logs for audit trail
- Document any customizations

---

For technical support, review the log files first, then check the troubleshooting section above.
