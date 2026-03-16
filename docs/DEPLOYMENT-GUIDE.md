# Panduan Deployment SIKADIS
## Sistem Informasi Kedisiplinan - Pengadilan Agama Penajam

**Versi:** 1.0.0
**Tanggal:** 17 Maret 2026
**Status:** Production Ready

---

## Daftar Isi

1. [Persyaratan Sistem](#1-persyaratan-sistem)
2. [Persiapan Server](#2-persiapan-server)
3. [Instalasi Aplikasi](#3-instalasi-aplikasi)
4. [Konfigurasi Database](#4-konfigurasi-database)
5. [Konfigurasi Environment](#5-konfigurasi-environment)
6. [Konfigurasi SSL/HTTPS](#6-konfigurasi-sslhttps)
7. [Deployment Production](#7-deployment-production)
8. [Post-Deployment](#8-post-deployment)
9. [Troubleshooting](#9-troubleshooting)

---

## 1. Persyaratan Sistem

### 1.1 Server Requirements

| Komponen | Minimum | Rekomendasi |
|----------|---------|-------------|
| **PHP** | 8.2+ | 8.3+ |
| **Composer** | 2.6+ | 2.7+ |
| **Node.js** | 18.x | 20.x LTS |
| **NPM/Yarn** | 9.x/1.22 | 10.x/1.22 |
| **Database** | MySQL 5.7 | MySQL 8.0 |
| **Web Server** | Nginx 1.18 | Nginx 1.24 |
| **OS** | Ubuntu 20.04 | Ubuntu 22.04 LTS |
| **Memory** | 2 GB | 4 GB+ |
| **Storage** | 20 GB | 50 GB+ SSD |

### 1.2 PHP Extensions

```bash
# Required PHP extensions
php8.3-fpm
php8.3-mysql
php8.3-xml
php8.3-mbstring
php8.3-curl
php8.3-zip
php8.3-gd
php8.3-bcmath
php8.3-intl
php8.3-redis  # Optional, for caching
```

### 1.3 Laravel Requirements

- Laravel 12.x
- OpenSSL PHP Extension
- PDO PHP Extension
- Tokenizer PHP Extension
- XML PHP Extension
- Ctype PHP Extension
- JSON PHP Extension
- BCMath PHP Extension

---

## 2. Persiapan Server

### 2.1 Update System

```bash
# Update package list
sudo apt update && sudo apt upgrade -y

# Install essential packages
sudo apt install -y curl wget git unzip software-properties-common
```

### 2.2 Install PHP 8.3

```bash
# Add PHP repository
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update

# Install PHP 8.3 with extensions
sudo apt install -y php8.3 php8.3-fpm php8.3-mysql php8.3-xml \
    php8.3-mbstring php8.3-curl php8.3-zip php8.3-gd \
    php8.3-bcmath php8.3-intl php8.3-redis

# Verify PHP version
php -v
```

### 2.3 Install Composer

```bash
# Download and install Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
sudo chmod +x /usr/local/bin/composer

# Verify installation
composer --version
```

### 2.4 Install Node.js

```bash
# Install Node.js 20.x LTS
curl -fsSL https://deb.nodesource.com/setup_20.x | sudo -E bash -
sudo apt install -y nodejs

# Verify installation
node -v
npm -v
```

### 2.5 Install MySQL 8.0

```bash
# Install MySQL Server
sudo apt install -y mysql-server

# Secure MySQL installation
sudo mysql_secure_installation

# Create database and user
sudo mysql -u root -p
```

```sql
-- Run in MySQL shell
CREATE DATABASE sikadis_production CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sikadis_user'@'localhost' IDENTIFIED BY 'strong_password_here';
GRANT ALL PRIVILEGES ON sikadis_production.* TO 'sikadis_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 2.6 Install Nginx

```bash
# Install Nginx
sudo apt install -y nginx

# Enable and start Nginx
sudo systemctl enable nginx
sudo systemctl start nginx

# Verify status
sudo systemctl status nginx
```

---

## 3. Instalasi Aplikasi

### 3.1 Clone Repository

```bash
# Navigate to web directory
cd /var/www

# Clone repository (or upload via FTP/SFTP)
git clone [repository-url] sikadis

# Navigate to application directory
cd sikadis

# Set permissions
sudo chown -R www-data:www-data /var/www/sikadis
sudo chmod -R 755 /var/www/sikadis
```

### 3.2 Install Dependencies

```bash
# Install PHP dependencies
composer install --optimize-autoloader --no-dev

# Install Node.js dependencies
npm ci

# Build frontend assets
npm run build
```

### 3.3 Environment Setup

```bash
# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate
```

---

## 4. Konfigurasi Database

### 4.1 Edit .env File

```bash
# Edit .env file
nano .env
```

```env
# Application
APP_NAME="SIKADIS - Pengadilan Agama Penajam"
APP_ENV=production
APP_KEY=base64:generated_key_here
APP_DEBUG=false
APP_TIMEZONE=Asia/Jakarta
APP_URL=https://sikadis.panajam.go.id

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sikadis_production
DB_USERNAME=sikadis_user
DB_PASSWORD=strong_password_here

# Session
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true

# Queue
QUEUE_CONNECTION=database

# Cache
CACHE_STORE=database

# Mail (for notifications)
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.go.id
MAIL_PORT=587
MAIL_USERNAME=noreply@panajam.go.id
MAIL_PASSWORD=mail_password_here
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@panajam.go.id"
MAIL_FROM_NAME="${APP_NAME}"
```

### 4.2 Run Migrations

```bash
# Run database migrations
php artisan migrate --force

# Seed initial data (roles, permissions, admin user)
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=AdminUserSeeder
php artisan db:seed --class=MasterDataSeeder
```

### 4.3 Storage Link

```bash
# Create symbolic link for storage
php artisan storage:link
```

---

## 5. Konfigurasi Environment

### 5.1 Optimize Application

```bash
# Optimize application for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Optimize Composer autoloader
composer install --optimize-autoloader --no-dev
```

### 5.2 Set File Permissions

```bash
# Set proper permissions
sudo chown -R www-data:www-data /var/www/sikadis
sudo find /var/www/sikadis -type f -exec chmod 644 {} \;
sudo find /var/www/sikadis -type d -exec chmod 755 {} \;

# Writable directories
sudo chmod -R 775 /var/www/sikadis/storage
sudo chmod -R 775 /var/www/sikadis/bootstrap/cache
```

---

## 6. Konfigurasi SSL/HTTPS

### 6.1 Install Certbot (Let's Encrypt)

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Obtain SSL certificate
sudo certbot --nginx -d sikadis.panajam.go.id

# Auto-renewal test
sudo certbot renew --dry-run
```

### 6.2 Force HTTPS

Tambahkan di `.env`:
```env
APP_URL=https://sikadis.panajam.go.id
```

---

## 7. Deployment Production

### 7.1 Nginx Configuration

Buat file konfigurasi Nginx:

```bash
sudo nano /etc/nginx/sites-available/sikadis
```

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name sikadis.panajam.go.id;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name sikadis.panajam.go.id;
    root /var/www/sikadis/public;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/sikadis.panajam.go.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/sikadis.panajam.go.id/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;
    ssl_session_cache shared:SSL:10m;
    ssl_session_timeout 1d;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline';" always;

    # Gzip Compression
    gzip on;
    gzip_vary on;
    gzip_min_length 1024;
    gzip_proxied any;
    gzip_types text/plain text/css text/xml application/javascript application/json application/xml;

    # Index file
    index index.php;

    # Logging
    access_log /var/log/nginx/sikadis-access.log;
    error_log /var/log/nginx/sikadis-error.log;

    # Main location
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP-FPM
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Deny access to hidden files
    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Static files caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### 7.2 Enable Site

```bash
# Enable site
sudo ln -s /etc/nginx/sites-available/sikadis /etc/nginx/sites-enabled/

# Test configuration
sudo nginx -t

# Reload Nginx
sudo systemctl reload nginx
```

### 7.3 PHP-FPM Configuration

Edit PHP-FPM pool configuration:

```bash
sudo nano /etc/php/8.3/fpm/pool.d/www.conf
```

```ini
[www]
user = www-data
group = www-data
listen = /run/php/php8.3-fpm.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 500
php_admin_value[memory_limit] = 256M
php_admin_value[upload_max_filesize] = 10M
php_admin_value[post_max_size] = 10M
php_admin_value[max_execution_time] = 60
```

```bash
# Restart PHP-FPM
sudo systemctl restart php8.3-fpm
```

---

## 8. Post-Deployment

### 8.1 Setup Queue Worker

Buat systemd service untuk queue worker:

```bash
sudo nano /etc/systemd/system/sikadis-queue.service
```

```ini
[Unit]
Description=SIKADIS Queue Worker
After=network.target

[Service]
User=www-data
Group=www-data
WorkingDirectory=/var/www/sikadis
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5s

[Install]
WantedBy=multi-user.target
```

```bash
# Enable and start queue worker
sudo systemctl daemon-reload
sudo systemctl enable sikadis-queue
sudo systemctl start sikadis-queue
```

### 8.2 Setup Scheduler (Cron)

```bash
# Edit crontab
sudo crontab -e -u www-data
```

```cron
* * * * * cd /var/www/sikadis && php artisan schedule:run >> /dev/null 2>&1
```

### 8.3 Setup Backup

Buat backup script:

```bash
sudo nano /usr/local/bin/sikadis-backup.sh
```

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/sikadis"
DB_NAME="sikadis_production"
DB_USER="sikadis_user"

# Create backup directory
mkdir -p $BACKUP_DIR

# Database backup
mysqldump -u $DB_USER -p'strong_password_here' $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Files backup
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/sikadis/storage

# Delete old backups (keep 30 days)
find $BACKUP_DIR -type f -mtime +30 -delete

echo "Backup completed: $DATE"
```

```bash
# Make executable
sudo chmod +x /usr/local/bin/sikadis-backup.sh

# Add to cron (daily at 2 AM)
sudo crontab -e
```

```cron
0 2 * * * /usr/local/bin/sikadis-backup.sh >> /var/log/sikadis-backup.log 2>&1
```

---

## 9. Troubleshooting

### 9.1 Permission Issues

```bash
# Fix storage permissions
sudo chmod -R 775 /var/www/sikadis/storage
sudo chmod -R 775 /var/www/sikadis/bootstrap/cache
sudo chown -R www-data:www-data /var/www/sikadis
```

### 9.2 Clear Cache

```bash
# Clear all cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Rebuild cache
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 9.3 Check Logs

```bash
# Application logs
tail -f /var/www/sikadis/storage/logs/laravel.log

# Nginx logs
tail -f /var/log/nginx/sikadis-error.log

# PHP-FPM logs
tail -f /var/log/php8.3-fpm/error.log
```

### 9.4 Database Connection Issues

```bash
# Test database connection
php artisan tinker
>>> DB::connection()->getPdo();
```

### 9.5 Reset Admin Password

```bash
php artisan tinker
>>> $user = App\Models\User::where('email', 'admin@panajam.go.id')->first();
>>> $user->password = Hash::make('new_password');
>>> $user->save();
```

---

## 10. Checklist Deployment

- [ ] Server requirements terpenuhi
- [ ] PHP 8.3+ dengan extensions terinstall
- [ ] MySQL 8.0 terinstall dan dikonfigurasi
- [ ] Nginx terinstall dan dikonfigurasi
- [ ] SSL certificate terinstall
- [ ] Repository di-clone ke server
- [ ] Composer dependencies terinstall
- [ ] Node.js dependencies terinstall dan build
- [ ] .env file dikonfigurasi
- [ ] Application key di-generate
- [ ] Database migrations dijalankan
- [ ] Seeders dijalankan
- [ ] Storage link dibuat
- [ ] Permissions diset dengan benar
- [ ] Nginx configuration dibuat
- [ ] PHP-FPM dikonfigurasi
- [ ] Queue worker dijalankan
- [ ] Scheduler cron disetup
- [ ] Backup script dikonfigurasi
- [ ] Monitoring dan logging disetup

---

## 11. Informasi Kontak Support

| Peran | Kontak |
|-------|--------|
| Technical Support | support@panajam.go.id |
| System Administrator | admin@panajam.go.id |
| Emergency | +62 XXX XXXX XXXX |

---

*Dokumen ini dibuat untuk deployment SIKADIS*
*Pengadilan Agama Penajam Paser Utara*
*Terakhir diperbarui: 17 Maret 2026*
