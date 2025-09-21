# Qgenda Scheduler 🏥📧

An automated PHP application that queries the Qgenda API daily and sends personalized email notifications to residents assigned to contrast coverage duties.

[![Docker Support](https://img.shields.io/badge/Docker-Supported-blue.svg)](https://www.docker.com/)
[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1+-777BB4.svg)](https://www.php.net/)
[![XAMPP Compatible](https://img.shields.io/badge/XAMPP-Compatible-orange.svg)](https://www.apachefriends.org/)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](https://opensource.org/licenses/MIT)

## 🚀 Quick Start

### Docker Deployment (Recommended)

```bash
# 1. Clone the repository
git clone https://github.com/yourusername/qgenda-scheduler.git
cd qgenda-scheduler

# 2. Configure environment
cp .env.docker .env
nano .env  # Edit with your credentials

# 3. Start the application
docker-compose up -d

# 4. Test configuration
docker-compose exec qgenda-scheduler php scheduler.php --validate-config

# 5. Access web interface
open http://localhost:8080/admin.php
```

### Traditional XAMPP Deployment

```bash
# 1. Install XAMPP
# Download from https://www.apachefriends.org/

# 2. Deploy application
# Extract to C:\xampp\htdocs\qgenda-scheduler\ (Windows)
# or /opt/lampp/htdocs/qgenda-scheduler/ (Linux)

# 3. Run automated setup
setup.bat      # Windows
./setup.sh     # Linux/macOS

# 4. Configure credentials in .env file
```

## ✨ Features

- 🔄 **Daily Automated Scheduling**: Runs at 6:00 AM Pacific Time
- 📧 **Personalized Email Notifications**: HTML and text templates
- 🔐 **Secure API Integration**: Qgenda API with retry logic and error handling
- 🐳 **Docker Support**: Easy containerized deployment
- 🌐 **Cross-Platform**: Windows, macOS, and Linux support
- 📊 **Web Administration**: Built-in admin interface for testing and monitoring
- 📝 **Comprehensive Logging**: Daily logs with rotation and detailed error tracking
- 🎨 **Customizable Templates**: Easy-to-modify email templates
- ⚙️ **Flexible Configuration**: Environment variables and configuration files

## 📋 Requirements

### Docker Deployment
- Docker Desktop or Docker Engine
- Docker Compose v2.0+
- 2GB free disk space

### Manual Deployment
- XAMPP (Apache + PHP 7.4+)
- PHP extensions: curl, json, openssl
- Qgenda API access
- SMTP email server access

## 🛠️ Configuration

### Required Environment Variables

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
TZ=America/Los_Angeles
LOG_LEVEL=INFO
```

### Gmail SMTP Setup
1. Enable 2-Factor Authentication on your Google account
2. Generate App Password: Google Account → Security → App passwords
3. Use the app password in `SMTP_PASSWORD`

## 📖 Documentation

- **[Quick Start Guide](QUICKSTART.md)** - Get up and running in minutes
- **[Docker Guide](DOCKER.md)** - Comprehensive Docker deployment
- **[Full Documentation](README.md)** - Complete setup and configuration
- **[Troubleshooting](TROUBLESHOOTING.md)** - Common issues and solutions

## 🔧 Usage

### Docker Commands

```bash
# Start application
docker-compose up -d

# View logs
docker-compose logs -f

# Test email
docker-compose exec qgenda-scheduler php scheduler.php --test-email=admin@yourorg.com

# Manual run
docker-compose exec qgenda-scheduler php scheduler.php
```

### Build Script Commands

```bash
# Linux/macOS
./docker-build.sh start
./docker-build.sh test admin@yourorg.com
./docker-build.sh logs -f

# Windows
docker-build.bat start
docker-build.bat test admin@yourorg.com
docker-build.bat logs -f
```

## 📁 Project Structure

```
qgenda-scheduler/
├── src/                    # Core application classes
│   ├── QgendaClient.php    # API client
│   ├── EmailService.php    # Email handling
│   ├── TemplateEngine.php  # Template processing
│   ├── Logger.php          # Logging system
│   └── ConfigManager.php   # Configuration management
├── templates/              # Email templates
│   ├── contrast_notification.html
│   └── contrast_notification.txt
├── config/                 # Configuration files
├── docker/                 # Docker-specific files
├── logs/                   # Application logs
├── scheduler.php           # Main application
├── admin.php              # Web administration interface
├── docker-compose.yml     # Docker orchestration
├── Dockerfile             # Container definition
└── setup scripts          # Automated setup
```

## 🐛 Troubleshooting

### Common Issues

1. **Authentication Failed**
   - Verify Qgenda credentials in `.env`
   - Check company key is correct
   - Ensure API access is enabled

2. **Email Not Sending**
   - Verify SMTP settings
   - Check app password for Gmail
   - Test with: `php scheduler.php --test-email=test@example.com`

3. **Docker Container Not Starting**
   - Check `.env` file exists and is configured
   - View logs: `docker-compose logs`
   - Verify Docker is running

4. **No Contrast Assignments Found**
   - Review contrast keywords in configuration
   - Check schedule data format
   - Verify date range and API response

For detailed troubleshooting, see [TROUBLESHOOTING.md](TROUBLESHOOTING.md).

## 🔄 How It Works

1. **Daily Execution**: Runs automatically at 6:00 AM Pacific Time
2. **API Query**: Authenticates with Qgenda and retrieves daily schedule
3. **Data Processing**: Filters for contrast coverage assignments
4. **Notification**: Sends personalized emails to assigned residents
5. **Logging**: Records all activities for monitoring and debugging

## 🎨 Customization

### Email Templates
- Edit `templates/contrast_notification.html` for HTML emails
- Edit `templates/contrast_notification.txt` for plain text
- Variables: `{{resident_name}}`, `{{date}}`, `{{location}}`, etc.

### Contrast Keywords
Customize in configuration:
```php
'contrast_keywords' => [
    'contrast',
    'CT with contrast',
    'MR with contrast',
    'IV contrast',
    // Add your custom keywords
],
```

## 📈 Monitoring

- **Web Interface**: http://localhost:8080/admin.php
- **Log Files**: `logs/scheduler_YYYY-MM-DD.log`
- **Health Checks**: Built-in Docker health monitoring
- **Email Reports**: Success/failure notifications

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

- **Issues**: [GitHub Issues](https://github.com/yourusername/qgenda-scheduler/issues)
- **Documentation**: Check the docs in this repository
- **Logs**: Review application logs for troubleshooting

## 🏷️ Tags

`php` `qgenda` `scheduler` `email` `docker` `xampp` `radiology` `automation` `cron` `smtp` `healthcare` `api`

---

Built with ❤️ for healthcare automation
