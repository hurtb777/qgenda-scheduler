# Qgenda Scheduler - Troubleshooting Guide

## Common Issues and Solutions

### 1. Authentication Issues

#### "Authentication failed" Error
**Symptoms:**
- Log shows authentication failure
- API requests return 401/403 errors

**Solutions:**
1. Verify Qgenda credentials:
   - Check email address (must match Qgenda login)
   - Verify password (consider recent password changes)
   - Confirm company key is correct

2. Test credentials manually:
   - Log into Qgenda web interface with same credentials
   - Check if account has API access enabled

3. Check network connectivity:
   - Verify internet connection
   - Test if firewall blocks HTTPS requests
   - Try from different network

**Log Examples:**
```
[ERROR] Authentication failed: HTTP Error 401
[ERROR] Failed to authenticate after 3 attempts
```

### 2. Email Delivery Issues

#### "Email sending failed" Error
**Symptoms:**
- Emails not received by residents
- Log shows email delivery failures

**Solutions:**

#### For Gmail SMTP:
1. Enable 2-Factor Authentication
2. Generate App Password:
   - Google Account → Security → 2-Step Verification → App passwords
   - Select "Mail" → Generate password
   - Use this password in SMTP_PASSWORD

3. Check Gmail settings:
   - Less secure app access (if not using 2FA)
   - Account locks or security holds

#### For Corporate SMTP:
1. Verify SMTP server details:
   - Host, port, encryption (TLS/SSL)
   - Authentication requirements
   - IP whitelisting needs

2. Test SMTP manually:
   ```bash
   telnet your-smtp-host.com 587
   ```

#### General Email Issues:
1. Check spam/junk folders
2. Verify recipient email addresses in Qgenda
3. Test with simple email address first

**Log Examples:**
```
[ERROR] Email FAILED: To=resident@email.com
[WARNING] No email address found for resident: John Doe
```

### 3. API Data Issues

#### "No contrast assignments found" Warning
**Symptoms:**
- Script runs successfully but no emails sent
- Log shows zero assignments found

**Solutions:**
1. Check contrast keywords in config:
   ```php
   'contrast_keywords' => [
       'contrast',
       'CT with contrast',
       'MR with contrast',
       // Add your facility's specific terms
   ],
   ```

2. Verify schedule data:
   - Log into Qgenda manually
   - Check if contrast assignments exist for today
   - Note exact task names used

3. Debug API response:
   - Set log level to DEBUG
   - Review raw API response in logs

#### "Failed to retrieve schedule" Error
**Symptoms:**
- Cannot get schedule data from API
- HTTP errors or timeouts

**Solutions:**
1. Check API rate limits
2. Verify date format in requests
3. Increase timeout settings in config
4. Check Qgenda API status

### 4. Task Scheduler Issues

#### Task Shows "Failed" Status
**Solutions:**
1. Check PHP path:
   - Verify: `C:\xampp\php\php.exe` exists
   - Test in command prompt: `C:\xampp\php\php.exe -v`

2. Verify working directory:
   - "Start in" should be: `C:\xampp\htdocs\qgenda-scheduler`

3. Check permissions:
   - Task should run with appropriate user privileges
   - User should have access to PHP and application files

4. XAMPP services:
   - Ensure Apache is running
   - Check MySQL if using database features

#### Task Runs but No Output
**Solutions:**
1. Check logs folder permissions (write access needed)
2. Verify timezone configuration
3. Review Task Scheduler history for details

### 5. Configuration Issues

#### "Configuration file not found" Error
**Solutions:**
1. Ensure config files exist:
   - `.env` file OR `config/config.php`
   - Copy from .example files if needed

2. Check file permissions:
   - Application should have read access
   - Logs folder needs write access

#### Invalid Configuration Values
**Solutions:**
1. Validate email addresses with FILTER_VALIDATE_EMAIL
2. Check timezone names against PHP timezone list
3. Verify log levels: DEBUG, INFO, WARNING, ERROR
4. Test SMTP ports are numeric

### 6. Performance Issues

#### Script Timeout
**Symptoms:**
- Script stops mid-execution
- Incomplete log entries

**Solutions:**
1. Increase PHP timeout:
   ```php
   ini_set('max_execution_time', 300); // 5 minutes
   ```

2. Check API response times
3. Reduce retry attempts if needed
4. Add rate limiting delays

#### High Memory Usage
**Solutions:**
1. Process assignments in batches
2. Unset large variables after use
3. Increase PHP memory limit if needed

### 7. Log Analysis

#### Reading Log Files
**Location:** `logs/scheduler_YYYY-MM-DD.log`

**Key Patterns:**
```
=== Qgenda Scheduler Starting ===     // Process start
Successfully authenticated           // API connection OK
Found X contrast coverage           // Assignments detected  
Email SUCCESS                      // Notification sent
=== Qgenda Scheduler Completed    // Process end
```

#### Log Levels:
- **DEBUG**: Detailed execution info
- **INFO**: Normal operation messages  
- **WARNING**: Minor issues, process continues
- **ERROR**: Serious problems, may stop execution

### 8. Testing Procedures

#### Step-by-Step Testing:
1. **Configuration Test:**
   ```bash
   php scheduler.php --validate-config
   ```

2. **Email Test:**
   ```bash
   php scheduler.php --test-email=admin@yourorg.com
   ```

3. **Full Run Test:**
   ```bash
   php scheduler.php
   ```

4. **Check Logs:**
   ```bash
   type logs\scheduler_2024-01-15.log
   ```

#### Manual Testing Workflow:
1. Test Qgenda login manually
2. Verify contrast assignments exist today
3. Test SMTP with external tool
4. Run scheduler with DEBUG logging
5. Review complete log output

### 9. Environment-Specific Issues

#### Windows-Specific:
- Use backslashes in file paths
- Check Windows Defender exclusions
- Verify User Account Control settings

#### XAMPP-Specific:
- Ensure Apache service is running
- Check PHP version compatibility
- Verify PHP extensions (curl, openssl)

### 10. Emergency Procedures

#### If Daily Emails Fail:
1. Check Task Scheduler last run status
2. Review today's log file
3. Test configuration immediately
4. Send manual notifications if critical
5. Fix issues before next scheduled run

#### Contact Information:
- **Logs Location**: `C:\xampp\htdocs\qgenda-scheduler\logs\`
- **Config Location**: `C:\xampp\htdocs\qgenda-scheduler\.env`
- **Task Scheduler**: Windows → Task Scheduler → Qgenda Contrast Scheduler

---

## Need More Help?

1. Enable DEBUG logging
2. Run full test suite
3. Collect complete log files
4. Document exact error messages
5. Note system environment details
