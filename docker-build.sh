#!/bin/bash

# Qgenda Scheduler - Docker Build and Deploy Script
# Usage: ./docker-build.sh [command]
# Commands: build, start, stop, restart, logs, test, clean

set -e

PROJECT_NAME="qgenda-scheduler"
COMPOSE_FILE="docker-compose.yml"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Helper functions
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check if Docker is running
check_docker() {
    if ! docker info > /dev/null 2>&1; then
        log_error "Docker is not running. Please start Docker Desktop/Engine."
        exit 1
    fi
}

# Check if .env file exists
check_env() {
    if [ ! -f ".env" ]; then
        log_warning ".env file not found!"
        if [ -f ".env.docker" ]; then
            log_info "Copying .env.docker to .env"
            cp .env.docker .env
            log_warning "Please edit .env file with your actual credentials before starting!"
        else
            log_error "No environment configuration found. Please create .env file."
            exit 1
        fi
    fi
}

# Build the application
build() {
    log_info "Building Qgenda Scheduler Docker image..."
    check_docker
    check_env
    
    docker-compose build --no-cache
    log_success "Build completed successfully!"
}

# Start the application
start() {
    log_info "Starting Qgenda Scheduler..."
    check_docker
    check_env
    
    docker-compose up -d
    
    # Wait for container to be ready
    log_info "Waiting for container to be ready..."
    sleep 10
    
    # Check if container is running
    if docker-compose ps | grep -q "Up"; then
        log_success "Application started successfully!"
        log_info "Web interface: http://localhost:8080/admin.php"
        log_info "View logs with: $0 logs"
    else
        log_error "Failed to start application. Check logs with: $0 logs"
        exit 1
    fi
}

# Stop the application
stop() {
    log_info "Stopping Qgenda Scheduler..."
    check_docker
    
    docker-compose down
    log_success "Application stopped successfully!"
}

# Restart the application
restart() {
    log_info "Restarting Qgenda Scheduler..."
    stop
    sleep 2
    start
}

# View logs
logs() {
    check_docker
    
    if [ "$2" = "-f" ] || [ "$2" = "--follow" ]; then
        docker-compose logs -f
    else
        docker-compose logs --tail=50
    fi
}

# Test the application
test() {
    log_info "Testing Qgenda Scheduler configuration..."
    check_docker
    
    # Check if container is running
    if ! docker-compose ps | grep -q "Up"; then
        log_error "Application is not running. Start it first with: $0 start"
        exit 1
    fi
    
    # Test configuration
    log_info "Validating configuration..."
    if docker-compose exec -T qgenda-scheduler php scheduler.php --validate-config; then
        log_success "Configuration validation passed!"
    else
        log_error "Configuration validation failed!"
        return 1
    fi
    
    # Test email (if provided)
    if [ ! -z "$2" ]; then
        log_info "Sending test email to: $2"
        if docker-compose exec -T qgenda-scheduler php scheduler.php --test-email="$2"; then
            log_success "Test email sent successfully!"
        else
            log_error "Failed to send test email!"
            return 1
        fi
    else
        log_info "To test email, run: $0 test your_email@example.com"
    fi
}

# Clean up Docker resources
clean() {
    log_warning "This will remove all Docker containers, images, and volumes for this project!"
    read -p "Are you sure? (y/N): " -n 1 -r
    echo
    if [[ $REPLY =~ ^[Yy]$ ]]; then
        log_info "Cleaning up Docker resources..."
        
        # Stop and remove containers
        docker-compose down -v --remove-orphans 2>/dev/null || true
        
        # Remove images
        docker rmi $(docker images -q "$PROJECT_NAME*") 2>/dev/null || true
        
        # Clean up unused resources
        docker system prune -f
        
        log_success "Cleanup completed!"
    else
        log_info "Cleanup cancelled."
    fi
}

# Show status
status() {
    check_docker
    
    log_info "Qgenda Scheduler Status:"
    docker-compose ps
    
    echo
    log_info "Container Resource Usage:"
    docker stats qgenda-scheduler --no-stream 2>/dev/null || log_warning "Container not running"
    
    echo
    log_info "Recent Log Entries:"
    docker-compose logs --tail=5 2>/dev/null || log_warning "No logs available"
}

# Show help
help() {
    echo "Qgenda Scheduler - Docker Management Script"
    echo
    echo "Usage: $0 [command] [options]"
    echo
    echo "Commands:"
    echo "  build              Build the Docker image"
    echo "  start              Start the application"
    echo "  stop               Stop the application"
    echo "  restart            Restart the application"
    echo "  logs [-f]          View logs (use -f to follow)"
    echo "  test [email]       Test configuration and optionally send test email"
    echo "  status             Show application status"
    echo "  clean              Clean up all Docker resources (destructive)"
    echo "  help               Show this help message"
    echo
    echo "Examples:"
    echo "  $0 start                           # Start the application"
    echo "  $0 test admin@example.com          # Test with email"
    echo "  $0 logs -f                         # Follow logs in real-time"
    echo
}

# Main script logic
case "${1:-help}" in
    build)
        build
        ;;
    start)
        start
        ;;
    stop)
        stop
        ;;
    restart)
        restart
        ;;
    logs)
        logs "$@"
        ;;
    test)
        test "$@"
        ;;
    status)
        status
        ;;
    clean)
        clean
        ;;
    help|--help|-h)
        help
        ;;
    *)
        log_error "Unknown command: $1"
        echo
        help
        exit 1
        ;;
esac
