# Deployment Guide

Complete guide for deploying Cloud File Storage on cPanel shared hosting.

## Pre-Deployment Checklist

- [ ] PHP 7.4+ installed on server
- [ ] MySQL database created
- [ ] Service account JSON key obtained from Google
- [ ] Domain configured and pointing to server
- [ ] SSL certificate installed
- [ ] cPanel access credentials ready

## Step-by-Step Deployment

### 1. Prepare Backend

**Local machine:**

```bash
# Build backend (nothing to build, but verify structure)
cd backend
composer install --no-dev

# Create .env file with production values
cp .env.example .env
# Edit .env with production configuration
```

**Production values to set:**
- `DB_HOST`: Your MySQL hostname (usually localhost)
- `DB_NAME`: Your database name
- `DB_USER`: Your MySQL user
- `DB_PASSWORD`: Your MySQL password
- `JWT_SECRET`: Generate a strong random string (use: `openssl rand -base64 32`)
- `GOOGLE_SERVICE_ACCOUNT_JSON`: `/home/username/service-account.json` (absolute path)
- `GOOGLE_ROOT_FOLDER_ID`: Your root folder ID from Google Drive
- `APP_URL`: `https://yourdomain.com`
- `CORS_ORIGIN`: `https://yourdomain.com`

### 2. Prepare Frontend

**Local machine:**

```bash
cd frontend

# Create .env file
cp .env.example .env

# Set API URL (use your domain)
echo "REACT_APP_API_URL=https://yourdomain.com/api" > .env

# Build for production
npm run build
```

### 3. Upload to cPanel

Using cPanel File Manager or FTP:

**Backend files:**
```
backend/src/              → /public_html/api/src/
backend/public/index.php  → /public_html/api/public/index.php
backend/.htaccess         → /public_html/api/.htaccess
backend/config.php        → /public_html/api/config.php
backend/.env              → /public_html/api/.env (keep permissions restricted)
backend/vendor/           → /public_html/api/vendor/
backend/database/         → /public_html/api/database/ (for reference)
```

**Frontend files:**
```
frontend/build/*  → /public_html/
```

**Service account JSON:**
```
service-account.json → /home/username/service-account.json
```

### 4. Set Permissions

**Via SSH or cPanel Terminal:**

```bash
# Navigate to home directory
cd ~

# Backend permissions
chmod 755 public_html/api/
chmod 644 public_html/api/public/index.php
chmod 755 public_html/api/src/
chmod 755 public_html/api/vendor/
chmod 644 public_html/api/.env
chmod 644 public_html/api/config.php

# Frontend permissions
chmod 755 public_html/
chmod 644 public_html/*.html
chmod 644 public_html/*.js
chmod 644 public_html/*.css
chmod 755 public_html/static/

# Service account JSON (accessible only to web server)
chmod 600 service-account.json
chmod 644 ~/.bashrc  # Reset if needed
```

### 5. Create Database

**Via cPanel MySQL Databases:**

1. Go to cPanel → MySQL Databases
2. Create new database (e.g., `username_cloud_storage`)
3. Create database user
4. Add user to database with ALL privileges
5. Note the database name and credentials

**Import schema:**

1. Go to phpMyAdmin
2. Select your new database
3. Click "Import"
4. Upload `backend/database/schema.sql`
5. Click "Go"

### 6. Update Backend Configuration

**SSH into server:**

```bash
# Edit .env file
nano ~/public_html/api/.env
```

Update with your production values:

```env
DB_HOST=localhost
DB_NAME=username_cloud_storage
DB_USER=username_dbuser
DB_PASSWORD=your_secure_password
JWT_SECRET=your_generated_secret_key_here
GOOGLE_SERVICE_ACCOUNT_JSON=/home/username/service-account.json
GOOGLE_ROOT_FOLDER_ID=your_google_folder_id
APP_URL=https://yourdomain.com
CORS_ORIGIN=https://yourdomain.com
```

### 7. Configure PHP

**Via cPanel:**

1. Go to "MultiPHP Manager"
2. Select `/public_html/api/` directory
3. Choose PHP 7.4 or higher
4. Click "Apply"

**Or via .htaccess in `/public_html/api/.htaccess`:**

```apache
AddType application/x-httpd-php74 .php
```

### 8. Create Initial Admin User

**Via phpMyAdmin or SSH:**

```sql
-- Generate password hash (use online bcrypt generator or PHP CLI)
-- Example: bcrypt hash of 'admin123'

INSERT INTO users (username, email, password_hash, first_name, last_name, is_active, created_at)
VALUES (
  'admin',
  'admin@company.com',
  '$2y$10$...',  -- bcrypt hash of password
  'Admin',
  'User',
  1,
  NOW()
);

-- Create admin role
INSERT INTO roles (name, description)
VALUES ('admin', 'Administrator');

-- Get the role ID
SELECT id FROM roles WHERE name = 'admin';

-- Assign admin role to user (replace {user_id} and {role_id})
INSERT INTO user_roles (user_id, role_id)
VALUES ({user_id}, {role_id});
```

**To generate bcrypt hash via PHP:**

```bash
# SSH into server
php -r "echo password_hash('password123', PASSWORD_BCRYPT) . PHP_EOL;"
```

### 9. Test API

```bash
# Test backend is accessible
curl -X GET https://yourdomain.com/api/auth/login

# Should return error about missing credentials (which is OK)
# This means the API is accessible
```

### 10. Set Up Frontend Redirect

**Create/update `/public_html/.htaccess`:**

```apache
<IfModule mod_rewrite.c>
  RewriteEngine On
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteCond %{REQUEST_URI} !^/api/
  RewriteRule ^ index.html [QSA,L]
</IfModule>
```

This redirects all non-API requests to React (for client-side routing).

### 11. Enable HTTPS

1. Go to cPanel → AutoSSL
2. Run AutoSSL to install free SSL certificate
3. Or install your own certificate under "Install an SSL Certificate"

### 12. Test Application

1. Visit `https://yourdomain.com` in your browser
2. You should see the login page
3. Log in with admin credentials created in Step 8
4. Test folder creation and file upload

## Post-Deployment

### Monitor Logs

**Access error logs:**

```bash
# PHP errors
tail -f ~/public_html/api/error_log

# Check cPanel error logs
# Go to cPanel → Error Log (or Error Logs)
```

### Set Up Automated Backups

```bash
# SSH commands to create backup script
cd ~
mkdir -p backups

# Create backup script
cat > backup.sh << 'EOF'
#!/bin/bash
BACKUP_DIR="$HOME/backups"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="username_cloud_storage"
DB_USER="username_dbuser"
DB_PASS="your_password"

# Backup database
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > "$BACKUP_DIR/db_$DATE.sql"

# Backup files
tar -czf "$BACKUP_DIR/files_$DATE.tar.gz" \
  public_html/api/ \
  service-account.json

# Keep only last 10 backups
cd "$BACKUP_DIR"
ls -t | tail -n +11 | xargs rm -f

echo "Backup completed: $DATE"
EOF

chmod +x backup.sh

# Schedule daily backup (via cron)
# Go to cPanel → Cron Jobs
# Add: 0 2 * * * /home/username/backup.sh
```

## Troubleshooting Deployment

### 502 Bad Gateway

- Check if backend is accessible: `curl https://yourdomain.com/api/me`
- Verify PHP version is 7.4+
- Check server error logs

### 404 on API calls

- Verify `.htaccess` in `/public_html/api/` exists and is correct
- Check `mod_rewrite` is enabled: cPanel → Module Validators

### Database connection failed

- Verify credentials in `.env`
- Check MySQL is running
- Ensure database user has proper privileges

### Google Drive API errors

- Verify service account JSON path in `.env` is absolute
- Check service account has access to root folder
- Ensure Google Drive API is enabled

### CORS errors

- Verify `CORS_ORIGIN` in `.env` matches your domain
- Check headers are being sent: `curl -I https://yourdomain.com/api/me`

## Production Best Practices

1. **Secure .env file**: Restrict access to `.env` file
2. **Rotate secrets**: Periodically change `JWT_SECRET`
3. **Monitor logs**: Regularly check error logs
4. **Update dependencies**: Keep PHP and packages updated
5. **Backup regularly**: Daily automated backups
6. **Use HTTPS**: Always use SSL/TLS
7. **Rate limiting**: Implement rate limiting for login attempts
8. **Audit logs**: Review activity logs regularly

## Maintenance

### Regular Tasks

- Check server disk space
- Monitor database size
- Review error logs
- Test backups
- Update SSL certificates
- Verify database integrity

### Scheduled Maintenance

```bash
# Database optimization (monthly)
mysql -u username_dbuser -p database_name
OPTIMIZE TABLE users, departments, roles, ...;

# Clean old logs (quarterly)
DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

## Rollback Procedure

If something goes wrong:

```bash
# Restore from backup
cd ~/backups

# Extract file backup
tar -xzf files_20240101_020000.tar.gz

# Restore database
mysql -u username_dbuser -p database_name < db_20240101_020000.sql

# Restart services
# Usually automatic on cPanel, or contact hosting provider
```

## Support

For deployment issues:
- Check cPanel documentation
- Review server error logs
- Consult Google Cloud documentation for API issues
- Contact hosting provider for server issues
