# Production Deployment Guide

Complete guide for deploying Boganto Blog to production environment.

## 🎯 Prerequisites

- Linux server (Ubuntu 20.04+ or CentOS 8+)
- Root or sudo access
- Domain name with DNS configured
- SSL certificate (Let's Encrypt recommended)

## 📋 Production Readiness Checklist

### Before Deployment

- [ ] All tests passing
- [ ] Dependencies updated and audited
- [ ] Environment variables configured
- [ ] Database backups configured
- [ ] SSL certificate obtained
- [ ] NGINX installed and configured
- [ ] PHP 8.0+ installed with required extensions
- [ ] MySQL/MariaDB installed and secured
- [ ] Firewall configured (UFW or iptables)
- [ ] Monitoring setup (optional but recommended)

### After Deployment

- [ ] Test all core features
- [ ] Verify SSL/HTTPS working
- [ ] Check performance metrics
- [ ] Verify backups working
- [ ] Test error handling
- [ ] Review security logs

## 🚀 Deployment Methods

### Method 1: Traditional NGINX + PHP-FPM (Recommended)

#### 1. Server Setup

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install required packages
sudo apt install -y nginx php8.2-fpm php8.2-mysql php8.2-mbstring \
  php8.2-xml php8.2-curl php8.2-zip php8.2-gd mysql-server nodejs npm

# Install PM2 globally
sudo npm install -g pm2

# Secure MySQL
sudo mysql_secure_installation
```

#### 2. Database Setup

```bash
# Login to MySQL
sudo mysql -u root -p

# Create database and user
CREATE DATABASE boganto_blog CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'boganto_user'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON boganto_blog.* TO 'boganto_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import database schema
mysql -u boganto_user -p boganto_blog < backend/database.sql
```

#### 3. Application Deployment

```bash
# Create application directory
sudo mkdir -p /var/www/boganto
cd /var/www/boganto

# Clone or copy your application
git clone https://github.com/vikramjangid480/blog.git .

# Set ownership
sudo chown -R www-data:www-data /var/www/boganto
sudo chmod -R 755 /var/www/boganto

# Create uploads directory
sudo mkdir -p /var/www/boganto/uploads
sudo chown -R www-data:www-data /var/www/boganto/uploads
sudo chmod -R 755 /var/www/boganto/uploads

# Setup environment
cp .env.example .env
nano .env  # Configure production values

# Install dependencies
npm install
cd frontend
npm install
npm run build
cd ..
```

#### 4. NGINX Configuration

Create `/etc/nginx/sites-available/boganto`:

```nginx
# Main domain configuration
server {
    listen 80;
    listen [::]:80;
    server_name boganto.com www.boganto.com;
    
    # Redirect to HTTPS
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name boganto.com www.boganto.com;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/boganto.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/boganto.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;
    ssl_prefer_server_ciphers on;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 10m;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Content-Security-Policy "default-src 'self' https:; script-src 'self' 'unsafe-inline' 'unsafe-eval' https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: https:;" always;

    # Root directory
    root /var/www/boganto;
    index index.php index.html;

    # Logging
    access_log /var/log/nginx/boganto_access.log;
    error_log /var/log/nginx/boganto_error.log;

    # Client body size
    client_max_body_size 10M;

    # Frontend (Next.js) - served from /blog path
    location /blog {
        proxy_pass http://localhost:3000;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_cache_bypass $http_upgrade;
        proxy_read_timeout 86400;
    }

    # Backend API
    location /api {
        proxy_pass http://localhost:8000;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    # Uploads directory with caching
    location /uploads {
        alias /var/www/boganto/uploads;
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Static assets with caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Deny access to sensitive files
    location ~ /\.(?!well-known) {
        deny all;
    }

    location ~ /\.env {
        deny all;
    }

    # PHP fallback (if needed)
    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

Enable the site:

```bash
# Test NGINX configuration
sudo nginx -t

# Enable site
sudo ln -s /etc/nginx/sites-available/boganto /etc/nginx/sites-enabled/

# Reload NGINX
sudo systemctl reload nginx
```

#### 5. SSL Certificate Setup

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Obtain SSL certificate
sudo certbot --nginx -d boganto.com -d www.boganto.com

# Auto-renewal (already configured by certbot)
sudo certbot renew --dry-run
```

#### 6. Start Application with PM2

```bash
# Start services
cd /var/www/boganto
pm2 start ecosystem.config.js

# Save PM2 configuration
pm2 save

# Setup PM2 startup script
pm2 startup systemd
# Run the command it outputs

# Check status
pm2 status
pm2 logs
```

### Method 2: Docker Deployment

#### Docker Compose Configuration

Create `docker-compose.yml`:

```yaml
version: '3.8'

services:
  mysql:
    image: mysql:8.0
    container_name: boganto-mysql
    restart: always
    environment:
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
      MYSQL_DATABASE: ${DB_NAME}
      MYSQL_USER: ${DB_USER}
      MYSQL_PASSWORD: ${DB_PASSWORD}
    volumes:
      - mysql_data:/var/lib/mysql
      - ./backend/database.sql:/docker-entrypoint-initdb.d/init.sql
    ports:
      - "3306:3306"
    networks:
      - boganto-network

  backend:
    build:
      context: ./backend
      dockerfile: Dockerfile
    container_name: boganto-backend
    restart: always
    environment:
      DB_HOST: mysql
      DB_NAME: ${DB_NAME}
      DB_USER: ${DB_USER}
      DB_PASSWORD: ${DB_PASSWORD}
      APP_ENV: production
      APP_URL: ${APP_URL}
    volumes:
      - ./uploads:/var/www/html/uploads
    ports:
      - "8000:8000"
    depends_on:
      - mysql
    networks:
      - boganto-network

  frontend:
    build:
      context: ./frontend
      dockerfile: Dockerfile
    container_name: boganto-frontend
    restart: always
    environment:
      NEXT_PUBLIC_API_BASE_URL: ${NEXT_PUBLIC_API_BASE_URL}
      NODE_ENV: production
    ports:
      - "3000:3000"
    depends_on:
      - backend
    networks:
      - boganto-network

  nginx:
    image: nginx:alpine
    container_name: boganto-nginx
    restart: always
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx.conf:/etc/nginx/nginx.conf:ro
      - ./ssl:/etc/nginx/ssl:ro
      - ./uploads:/var/www/uploads:ro
    depends_on:
      - frontend
      - backend
    networks:
      - boganto-network

volumes:
  mysql_data:

networks:
  boganto-network:
    driver: bridge
```

Create `frontend/Dockerfile`:

```dockerfile
FROM node:20-alpine AS builder

WORKDIR /app

COPY package*.json ./
RUN npm ci

COPY . .
RUN npm run build

FROM node:20-alpine AS runner

WORKDIR /app

ENV NODE_ENV=production

COPY --from=builder /app/package*.json ./
RUN npm ci --only=production

COPY --from=builder /app/.next ./.next
COPY --from=builder /app/public ./public
COPY --from=builder /app/next.config.js ./

EXPOSE 3000

CMD ["npm", "start"]
```

Create `backend/Dockerfile`:

```dockerfile
FROM php:8.2-fpm-alpine

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Install additional tools
RUN apk add --no-cache nginx

WORKDIR /var/www/html

COPY . .

RUN chown -R www-data:www-data /var/www/html && \
    chmod -R 755 /var/www/html

EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "server.php"]
```

Deploy with Docker:

```bash
# Build and start services
docker-compose up -d

# View logs
docker-compose logs -f

# Stop services
docker-compose down
```

## 🔒 Security Hardening

### 1. Firewall Configuration

```bash
# UFW firewall
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow ssh
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

### 2. PHP Security

Edit `/etc/php/8.2/fpm/php.ini`:

```ini
expose_php = Off
display_errors = Off
log_errors = On
max_execution_time = 30
max_input_time = 60
memory_limit = 256M
post_max_size = 10M
upload_max_filesize = 5M
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
```

### 3. MySQL Security

```sql
-- Remove anonymous users
DELETE FROM mysql.user WHERE User='';

-- Remove remote root access
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');

-- Remove test database
DROP DATABASE IF EXISTS test;

FLUSH PRIVILEGES;
```

### 4. Rate Limiting (NGINX)

Add to NGINX configuration:

```nginx
# Rate limiting
limit_req_zone $binary_remote_addr zone=api:10m rate=10r/s;
limit_req_zone $binary_remote_addr zone=login:10m rate=5r/m;

server {
    # API rate limiting
    location /api {
        limit_req zone=api burst=20 nodelay;
        # ... rest of config
    }

    # Login rate limiting
    location /api/auth/login {
        limit_req zone=login burst=3 nodelay;
        # ... rest of config
    }
}
```

## 📊 Monitoring & Logging

### 1. PM2 Monitoring

```bash
# Install PM2 monitoring
pm2 install pm2-logrotate

# Configure log rotation
pm2 set pm2-logrotate:max_size 10M
pm2 set pm2-logrotate:retain 7
pm2 set pm2-logrotate:compress true
```

### 2. NGINX Logs

```bash
# View access logs
sudo tail -f /var/log/nginx/boganto_access.log

# View error logs
sudo tail -f /var/log/nginx/boganto_error.log

# Setup log rotation in /etc/logrotate.d/nginx
/var/log/nginx/*.log {
    daily
    missingok
    rotate 14
    compress
    delaycompress
    notifempty
    create 0640 www-data adm
    sharedscripts
    postrotate
        [ -f /var/run/nginx.pid ] && kill -USR1 `cat /var/run/nginx.pid`
    endscript
}
```

## 🔄 Backup Strategy

### Database Backups

Create `/usr/local/bin/backup-boganto-db.sh`:

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/boganto"
DB_NAME="boganto_blog"
DB_USER="boganto_user"
DB_PASS="YOUR_PASSWORD"

mkdir -p $BACKUP_DIR

# Dump database
mysqldump -u$DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Keep only last 7 days
find $BACKUP_DIR -name "db_*.sql.gz" -mtime +7 -delete

echo "Backup completed: $BACKUP_DIR/db_$DATE.sql.gz"
```

Setup cron job:

```bash
# Make script executable
sudo chmod +x /usr/local/bin/backup-boganto-db.sh

# Add to crontab
sudo crontab -e

# Add this line (daily backup at 2 AM)
0 2 * * * /usr/local/bin/backup-boganto-db.sh >> /var/log/boganto-backup.log 2>&1
```

### File Backups

```bash
# Backup uploads directory
tar -czf /var/backups/boganto/uploads_$(date +%Y%m%d).tar.gz /var/www/boganto/uploads
```

## 🚨 Troubleshooting

### Common Issues

**Issue 1**: 502 Bad Gateway
```bash
# Check if services are running
pm2 status
sudo systemctl status nginx
sudo systemctl status php8.2-fpm

# Check logs
pm2 logs
sudo tail -f /var/log/nginx/error.log
```

**Issue 2**: Permission Denied
```bash
# Fix ownership
sudo chown -R www-data:www-data /var/www/boganto
sudo chmod -R 755 /var/www/boganto
sudo chmod -R 777 /var/www/boganto/uploads
```

**Issue 3**: Database Connection Failed
```bash
# Test MySQL connection
mysql -u boganto_user -p boganto_blog

# Check MySQL status
sudo systemctl status mysql

# Check PHP MySQL extension
php -m | grep mysql
```

## 📈 Performance Optimization

### 1. Enable GZIP Compression

Add to NGINX http block:

```nginx
gzip on;
gzip_vary on;
gzip_proxied any;
gzip_comp_level 6;
gzip_types text/plain text/css text/xml text/javascript application/json application/javascript application/xml+rss application/rss+xml font/truetype font/opentype application/vnd.ms-fontobject image/svg+xml;
```

### 2. Enable Browser Caching

Already configured in NGINX for static assets.

### 3. Database Optimization

```sql
-- Add indexes for better performance
USE boganto_blog;

ALTER TABLE blogs ADD INDEX idx_slug (slug);
ALTER TABLE blogs ADD INDEX idx_category (category_id);
ALTER TABLE blogs ADD INDEX idx_created (created_at);
ALTER TABLE blogs ADD INDEX idx_status (status);

-- Analyze tables
ANALYZE TABLE blogs;
```

### 4. PHP-FPM Optimization

Edit `/etc/php/8.2/fpm/pool.d/www.conf`:

```ini
pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 20
pm.max_requests = 500
```

## 🎯 Post-Deployment Verification

```bash
# Test HTTPS
curl -I https://boganto.com

# Test API
curl https://boganto.com/api/categories

# Test frontend
curl https://boganto.com/blog

# Check SSL rating
# Visit: https://www.ssllabs.com/ssltest/

# Check security headers
curl -I https://boganto.com | grep -E "X-Frame-Options|X-Content-Type-Options|X-XSS-Protection"
```

## 📞 Support

For deployment issues, contact: vikramjangid480@gmail.com

---

**Last Updated**: November 2024  
**Version**: 1.0.0
