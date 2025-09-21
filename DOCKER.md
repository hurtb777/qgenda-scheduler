# Qgenda Scheduler - Docker Deployment Guide

This guide covers deploying the Qgenda Scheduler application using Docker and Docker Compose for easy, consistent deployment across all platforms.

## 🐳 Docker Benefits

- **Cross-Platform Consistency**: Works identically on Windows, macOS, and Linux
- **Easy Deployment**: Single command deployment
- **Isolated Environment**: No conflicts with existing system configurations
- **Automatic Service Management**: Built-in cron scheduling and web server
- **Easy Updates**: Simple container replacement for updates
- **Scalable**: Easy to replicate for multiple environments

## Prerequisites

- Docker Desktop (Windows/macOS) or Docker Engine (Linux)
- Docker Compose v2.0 or higher
- 2GB free disk space
- Network access to Qgenda API and your SMTP server

## Quick Start

### 1. Download Docker Desktop
- **Windows/macOS**: Download from https://www.docker.com/products/docker-desktop
- **Linux**: Install Docker Engine and Docker Compose

### 2. Clone or Download Application
```bash
# Extract the qgenda-scheduler folder to your desired location
cd qgenda-scheduler
```

### 3. Configure Environment
```bash
# Copy the Docker environment template
cp .env.docker .env

# Edit the configuration file
nano .env  # Linux/macOS
# or use any text editor on Windows
```

### 4. Start the Application
```bash
# Build and start the container
docker-compose up -d

# View logs
docker-compose logs -f
```

### 5. Access the Application
- **Web Interface**: http://localhost:8080/admin.php
- **Direct API**: http://localhost:8080/scheduler.php

## Detailed Configuration

### Environment Variables (.env file)

```bash
# Qgenda API Credentials (Required)
QGENDA_EMAIL=your_qgenda_email@example.com
QGENDA_PASSWORD=your_qgenda_password
QGENDA_COMPANY_KEY=your_company_key

# Email Configuration (Required)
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

# Optional: Database (for future features)
DB_ROOT_PASSWORD=secure_root_password
DB_NAME=qgenda_scheduler
DB_USER=qgenda
DB_PASSWORD=secure_password
```

### Gmail SMTP Setup
1. Enable 2-Factor Authentication
2. Generate App Password: Google Account → Security → App passwords
3. Use the app password in `SMTP_PASSWORD`

## Docker Commands

### Basic Operations
```bash
# Start the application
docker-compose up -d

# Stop the application
docker-compose down

# View logs
docker-compose logs -f qgenda-scheduler

# Restart the application
docker-compose restart

# Update the application
docker-compose pull
docker-compose up -d --force-recreate
```

### Testing and Validation
```bash
# Test configuration
docker-compose exec qgenda-scheduler php scheduler.php --validate-config

# Send test email
docker-compose exec qgenda-scheduler php scheduler.php --test-email=admin@yourcompany.com

# Run scheduler manually
docker-compose exec qgenda-scheduler php scheduler.php

# Access container shell
docker-compose exec qgenda-scheduler bash
```

### Log Management
```bash
# View application logs
docker-compose logs qgenda-scheduler

# View scheduler-specific logs
docker-compose exec qgenda-scheduler tail -f logs/scheduler_$(date +%Y-%m-%d).log

# View cron logs
docker-compose exec qgenda-scheduler tail -f logs/cron.log

# View all recent logs
docker-compose exec qgenda-scheduler find logs/ -name "*.log" -exec tail -n 20 {} +
```

## Production Deployment

### 1. Security Considerations
```bash
# Use Docker secrets for sensitive data
echo "your_password" | docker secret create qgenda_password -

# Use a reverse proxy (nginx/traefik) for HTTPS
# Example nginx configuration:
```

### 2. Performance Optimization
```yaml
# In docker-compose.yml, add resource limits:
services:
  qgenda-scheduler:
    deploy:
      resources:
        limits:
          cpus: '0.5'
          memory: 512M
        reservations:
          cpus: '0.25'
          memory: 256M
```

### 3. High Availability Setup
```bash
# Use Docker Swarm or Kubernetes for HA
docker swarm init
docker stack deploy -c docker-compose.yml qgenda-stack
```

### 4. Backup Strategy
```bash
# Backup logs and configuration
docker run --rm -v qgenda-scheduler_logs:/data -v $(pwd)/backup:/backup ubuntu tar czf /backup/logs-$(date +%Y%m%d).tar.gz -C /data .

# Backup database (if using MySQL)
docker-compose exec mysql mysqldump -u root -p qgenda_scheduler > backup/db-$(date +%Y%m%d).sql
```

## Monitoring and Maintenance

### Health Checks
The container includes built-in health checks:
```bash
# Check container health
docker-compose ps

# View health check logs
docker inspect qgenda-scheduler --format='{{json .State.Health}}'
```

### Log Rotation
```bash
# Configure Docker log rotation in /etc/docker/daemon.json:
{
  "log-driver": "json-file",
  "log-opts": {
    "max-size": "10m",
    "max-file": "3"
  }
}
```

### Updates and Maintenance
```bash
# Update container image
docker-compose pull
docker-compose up -d --force-recreate

# Clean up old images
docker image prune -a

# Clean up volumes (careful!)
docker volume prune
```

## Troubleshooting

### Common Issues

1. **Container won't start**
   ```bash
   # Check logs
   docker-compose logs qgenda-scheduler
   
   # Verify .env file exists and is configured
   ls -la .env
   ```

2. **Permission errors**
   ```bash
   # Fix log directory permissions
   docker-compose exec qgenda-scheduler chown -R www-data:www-data /var/www/html/logs
   ```

3. **Cron not running**
   ```bash
   # Check cron status
   docker-compose exec qgenda-scheduler service cron status
   
   # Restart cron
   docker-compose exec qgenda-scheduler service cron restart
   ```

4. **Email not sending**
   ```bash
   # Test SMTP connectivity
   docker-compose exec qgenda-scheduler telnet smtp.gmail.com 587
   
   # Check email configuration
   docker-compose exec qgenda-scheduler php scheduler.php --test-email=test@example.com
   ```

5. **API connection issues**
   ```bash
   # Test API connectivity
   docker-compose exec qgenda-scheduler curl -v https://api.qgenda.com
   
   # Validate configuration
   docker-compose exec qgenda-scheduler php scheduler.php --validate-config
   ```

### Development Mode

For development, modify docker-compose.yml:
```yaml
services:
  qgenda-scheduler:
    # ... existing config
    volumes:
      - ./:/var/www/html  # Mount entire source code
      - ./logs:/var/www/html/logs
    environment:
      - LOG_LEVEL=DEBUG
```

## Scaling and Load Balancing

### Multiple Instances
```yaml
# docker-compose.yml for load balancing
services:
  qgenda-scheduler:
    # ... existing config
    scale: 3  # Run 3 instances
    
  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
    volumes:
      - ./nginx.conf:/etc/nginx/nginx.conf
    depends_on:
      - qgenda-scheduler
```

### External Database
```yaml
# Use external MySQL/PostgreSQL
services:
  qgenda-scheduler:
    environment:
      - DB_HOST=external-db.company.com
      - DB_PORT=3306
    # Remove local mysql service
```

## Integration with CI/CD

### GitHub Actions Example
```yaml
name: Deploy Qgenda Scheduler
on:
  push:
    branches: [main]
jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v2
      - name: Deploy to production
        run: |
          docker-compose pull
          docker-compose up -d --force-recreate
```

---

## Support

- **Logs**: Check `logs/` directory in the container
- **Health Check**: http://localhost:8080/admin.php
- **Container Status**: `docker-compose ps`
- **Resource Usage**: `docker stats qgenda-scheduler`

For additional help, review the container logs and the troubleshooting section above.
