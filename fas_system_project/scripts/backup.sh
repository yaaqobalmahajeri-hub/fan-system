#!/bin/bash

# FAS System - Backup Script
# This script performs comprehensive backup of the FAS system

set -e

# Configuration
BACKUP_DIR="/var/backups/fas"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
DB_NAME="fas_system"
DB_USER="fas_user"
RETENTION_DAYS=30
LOG_FILE="/var/log/fas-backup.log"

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Logging function
log() {
    echo -e "${GREEN}[$(date '+%Y-%m-%d %H:%M:%S')]${NC} $1" | tee -a "$LOG_FILE"
}

error() {
    echo -e "${RED}[$(date '+%Y-%m-%d %H:%M:%S')] ERROR:${NC} $1" | tee -a "$LOG_FILE"
}

warning() {
    echo -e "${YELLOW}[$(date '+%Y-%m-%d %H:%M:%S')] WARNING:${NC} $1" | tee -a "$LOG_FILE"
}

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
    error "Please run this script as root"
    exit 1
fi

# Create backup directory
mkdir -p "$BACKUP_DIR/$TIMESTAMP"
log "Created backup directory: $BACKUP_DIR/$TIMESTAMP"

# Function to backup database
backup_database() {
    log "Starting database backup..."
    
    # Check if database exists
    if ! mysql -u "$DB_USER" -p"$DB_PASSWORD" -e "USE $DB_NAME" 2>/dev/null; then
        error "Database $DB_NAME does not exist or access denied"
        return 1
    fi
    
    # Full database backup
    mysqldump -u "$DB_USER" -p"$DB_PASSWORD" \
        --single-transaction \
        --routines \
        --triggers \
        --events \
        --add-drop-database \
        --databases "$DB_NAME" \
        | gzip > "$BACKUP_DIR/$TIMESTAMP/database_backup.sql.gz"
    
    if [ $? -eq 0 ]; then
        log "Database backup completed successfully"
        
        # Calculate backup size
        DB_SIZE=$(du -h "$BACKUP_DIR/$TIMESTAMP/database_backup.sql.gz" | cut -f1)
        log "Database backup size: $DB_SIZE"
    else
        error "Database backup failed"
        return 1
    fi
}

# Function to backup uploaded files
backup_uploads() {
    log "Starting files backup..."
    
    UPLOAD_DIR="/var/www/html/storage/uploads"
    
    if [ -d "$UPLOAD_DIR" ]; then
        tar -czf "$BACKUP_DIR/$TIMESTAMP/uploads_backup.tar.gz" -C "$UPLOAD_DIR" .
        
        if [ $? -eq 0 ]; then
            log "Files backup completed successfully"
            
            # Calculate backup size
            FILES_SIZE=$(du -h "$BACKUP_DIR/$TIMESTAMP/uploads_backup.tar.gz" | cut -f1)
            log "Files backup size: $FILES_SIZE"
        else
            error "Files backup failed"
            return 1
        fi
    else
        warning "Upload directory not found: $UPLOAD_DIR"
        mkdir -p "$BACKUP_DIR/$TIMESTAMP"
        touch "$BACKUP_DIR/$TIMESTAMP/uploads_backup.tar.gz"
    fi
}

# Function to backup configuration files
backup_config() {
    log "Starting configuration backup..."
    
    CONFIG_FILES=(
        "/var/www/html/.env"
        "/var/www/html/config/app.php"
        "/etc/nginx/sites-available/fas"
        "/etc/php/8.2/fpm/php.ini"
        "/etc/mysql/mysql.conf.d/mysqld.cnf"
    )
    
    mkdir -p "$BACKUP_DIR/$TIMESTAMP/config"
    
    for config_file in "${CONFIG_FILES[@]}"; do
        if [ -f "$config_file" ]; then
            cp "$config_file" "$BACKUP_DIR/$TIMESTAMP/config/"
            log "Backed up: $config_file"
        else
            warning "Configuration file not found: $config_file"
        fi
    done
    
    # Create system info file
    cat > "$BACKUP_DIR/$TIMESTAMP/config/system_info.txt" << EOF
Backup Date: $(date)
System: $(uname -a)
PHP Version: $(php -v | head -n 1)
MySQL Version: $(mysql --version)
Nginx Version: $(nginx -v 2>&1)
Disk Usage: $(df -h / | tail -n 1)
Memory Usage: $(free -h | grep "Mem:")
EOF
    
    # Compress configuration files
    tar -czf "$BACKUP_DIR/$TIMESTAMP/config_backup.tar.gz" -C "$BACKUP_DIR/$TIMESTAMP" config/
    rm -rf "$BACKUP_DIR/$TIMESTAMP/config"
    
    log "Configuration backup completed"
}

# Function to backup SSL certificates
backup_ssl() {
    log "Starting SSL certificates backup..."
    
    SSL_DIR="/etc/nginx/ssl"
    
    if [ -d "$SSL_DIR" ]; then
        tar -czf "$BACKUP_DIR/$TIMESTAMP/ssl_backup.tar.gz" -C "$SSL_DIR" .
        log "SSL certificates backup completed"
    else
        warning "SSL directory not found: $SSL_DIR"
    fi
}

# Function to backup Redis data
backup_redis() {
    log "Starting Redis backup..."
    
    if command -v redis-cli &> /dev/null; then
        redis-cli BGSAVE > /dev/null 2>&1
        
        # Wait for backup to complete
        sleep 5
        
        # Find the latest dump file
        REDIS_DUMP=$(find /var/lib/redis -name "dump.rdb" -type f 2>/dev/null | head -n 1)
        
        if [ -f "$REDIS_DUMP" ]; then
            cp "$REDIS_DUMP" "$BACKUP_DIR/$TIMESTAMP/redis_dump.rdb"
            log "Redis backup completed"
        else
            warning "Redis dump file not found"
        fi
    else
        warning "Redis not installed or not accessible"
    fi
}

# Function to create backup manifest
create_manifest() {
    log "Creating backup manifest..."
    
    cat > "$BACKUP_DIR/$TIMESTAMP/manifest.json" << EOF
{
  "backup_id": "$TIMESTAMP",
  "backup_date": "$(date -Iseconds)",
  "backup_type": "full",
  "components": {
    "database": $(if [ -f "$BACKUP_DIR/$TIMESTAMP/database_backup.sql.gz" ]; then echo "true"; else echo "false"; fi),
    "uploads": $(if [ -f "$BACKUP_DIR/$TIMESTAMP/uploads_backup.tar.gz" ]; then echo "true"; else echo "false"; fi),
    "config": $(if [ -f "$BACKUP_DIR/$TIMESTAMP/config_backup.tar.gz" ]; then echo "true"; else echo "false"; fi),
    "ssl": $(if [ -f "$BACKUP_DIR/$TIMESTAMP/ssl_backup.tar.gz" ]; then echo "true"; else echo "false"; fi),
    "redis": $(if [ -f "$BACKUP_DIR/$TIMESTAMP/redis_dump.rdb" ]; then echo "true"; else echo "false"; fi)
  },
  "system_info": {
    "hostname": "$(hostname)",
    "kernel": "$(uname -r)",
    "php_version": "$(php -v | head -n 1 | cut -d ' ' -f 2)",
    "mysql_version": "$(mysql --version | awk '{print $5}')",
    "nginx_version": "$(nginx -v 2>&1 | awk '{print $3}')"
  },
  "checksums": {
    "database": "$(if [ -f "$BACKUP_DIR/$TIMESTAMP/database_backup.sql.gz" ]; then md5sum "$BACKUP_DIR/$TIMESTAMP/database_backup.sql.gz" | cut -d ' ' -f 1; else echo "null"; fi)",
    "uploads": "$(if [ -f "$BACKUP_DIR/$TIMESTAMP/uploads_backup.tar.gz" ]; then md5sum "$BACKUP_DIR/$TIMESTAMP/uploads_backup.tar.gz" | cut -d ' ' -f 1; else echo "null"; fi)"
  }
}
EOF

    log "Backup manifest created"
}

# Function to compress backup
compress_backup() {
    log "Compressing backup..."
    
    cd "$BACKUP_DIR"
    tar -czf "fas_backup_$TIMESTAMP.tar.gz" "$TIMESTAMP/"
    
    if [ $? -eq 0 ]; then
        log "Backup compressed successfully"
        
        # Calculate total backup size
        TOTAL_SIZE=$(du -h "fas_backup_$TIMESTAMP.tar.gz" | cut -f1)
        log "Total backup size: $TOTAL_SIZE"
        
        # Remove uncompressed backup
        rm -rf "$TIMESTAMP"
    else
        error "Failed to compress backup"
        return 1
    fi
}

# Function to upload to cloud storage
upload_to_cloud() {
    if [ -n "$AWS_S3_BUCKET" ]; then
        log "Uploading to AWS S3..."
        
        aws s3 cp "$BACKUP_DIR/fas_backup_$TIMESTAMP.tar.gz" \
            "s3://$AWS_S3_BUCKET/backups/" \
            --storage-class GLACIER_IR
        
        if [ $? -eq 0 ]; then
            log "Backup uploaded to S3 successfully"
            
            # Remove local backup after upload
            rm -f "$BACKUP_DIR/fas_backup_$TIMESTAMP.tar.gz"
        else
            error "Failed to upload to S3"
        fi
    else
        log "AWS S3 bucket not configured, skipping cloud upload"
    fi
}

# Function to clean old backups
cleanup_old_backups() {
    log "Cleaning up old backups..."
    
    # Clean local backups
    find "$BACKUP_DIR" -name "fas_backup_*.tar.gz" -type f -mtime +$RETENTION_DAYS -delete
    
    # Clean AWS S3 backups
    if [ -n "$AWS_S3_BUCKET" ]; then
        aws s3 ls "s3://$AWS_S3_BUCKET/backups/" | \
            awk '{print $4}' | \
            while read -r file; do
                FILE_DATE=$(echo "$file" | grep -o '[0-9]\{8\}_[0-9]\{6\}')
                if [ -n "$FILE_DATE" ]; then
                    FILE_AGE=$(( ($(date +%s) - $(date -d "${FILE_DATE:0:8}" +%s)) / 86400 ))
                    if [ $FILE_AGE -gt $RETENTION_DAYS ]; then
                        aws s3 rm "s3://$AWS_S3_BUCKET/backups/$file"
                    fi
                fi
            done
    fi
    
    log "Old backups cleaned up"
}

# Function to send notification
send_notification() {
    local status=$1
    local message=$2
    
    # Email notification
    if [ -n "$NOTIFICATION_EMAIL" ]; then
        echo "$message" | mail -s "FAS Backup $status" "$NOTIFICATION_EMAIL"
    fi
    
    # Slack notification
    if [ -n "$SLACK_WEBHOOK" ]; then
        curl -X POST -H 'Content-type: application/json' \
            --data "{\"text\":\"FAS Backup $status: $message\"}" \
            "$SLACK_WEBHOOK"
    fi
}

# Main backup function
main() {
    log "Starting FAS system backup..."
    log "Backup ID: $TIMESTAMP"
    
    # Load environment variables
    if [ -f "/var/www/html/.env" ]; then
        export $(cat "/var/www/html/.env" | xargs)
    fi
    
    # Perform backup steps
    backup_database
    backup_uploads
    backup_config
    backup_ssl
    backup_redis
    create_manifest
    compress_backup
    upload_to_cloud
    cleanup_old_backups
    
    # Calculate total time
    END_TIME=$(date +%s)
    TOTAL_TIME=$((END_TIME - START_TIME))
    
    log "Backup completed successfully in $TOTAL_TIME seconds"
    
    # Send success notification
    send_notification "SUCCESS" "Backup completed successfully. Backup ID: $TIMESTAMP"
}

# Error handling
trap 'error "Backup failed at line $LINENO"' ERR

# Start backup
START_TIME=$(date +%s)
main

exit 0