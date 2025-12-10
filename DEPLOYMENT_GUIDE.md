# Piggy Bank Laravel App - Deployment Guide

## Pre-deployment Checklist

### 1. **Prepare Your Files for Upload**

First, create a deployment package by running these commands in your project directory:

```powershell
# Create a deployment directory
New-Item -ItemType Directory -Force -Path "deployment"

# Copy all necessary files (excluding development files)
robocopy . deployment /E /XD node_modules .git tests storage\logs storage\framework\cache storage\framework\sessions storage\framework\views vendor .vscode
```

### 2. **Upload Files to Your Server**

Upload the contents of the `deployment` folder to:
`https://srv1409-files.hstgr.io/fa27a582b3645390/files/public_html/piggy-bank/piggy/`

**Important File Structure on Server:**
```
piggy/
├── app/
├── bootstrap/
├── config/
├── database/
├── public/          # This should be the web root
├── resources/
├── routes/
├── storage/
├── vendor/
├── .env            # Use .env.production content
├── artisan
└── composer.json
```

### 3. **Server Configuration Steps**

#### A. **Set Document Root**
- Your web server's document root should point to: `piggy/public/`
- This means visitors accessing your domain will be served files from the `public` directory

#### B. **Environment Configuration**
1. Rename `.env.production` to `.env` on the server
2. Update the database credentials in `.env`:
   ```
   DB_HOST=your_server_db_host
   DB_DATABASE=your_database_name
   DB_USERNAME=your_db_username
   DB_PASSWORD=your_db_password
   ```

#### C. **Install Dependencies (if possible via SSH/terminal)**
```bash
# Navigate to your application directory
cd /path/to/piggy

# Install PHP dependencies
composer install --no-dev --optimize-autoloader

# Generate application key (if needed)
php artisan key:generate

# Run database migrations
php artisan migrate --force

# Clear and cache config
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

#### D. **Set Proper Permissions**
```bash
# Set storage and cache permissions
chmod -R 775 storage/
chmod -R 775 bootstrap/cache/
chown -R www-data:www-data storage/
chown -R www-data:www-data bootstrap/cache/
```

### 4. **Web Server Configuration**

#### For Apache (.htaccess in public folder):
```apache
<IfModule mod_rewrite.c>
    Options -MultiViews -Indexes
    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

#### For Nginx:
```nginx
server {
    listen 80;
    server_name srv1409-files.hstgr.io;
    root /path/to/piggy/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 5. **Database Setup**

1. Create a MySQL database on your server
2. Import your database structure:
   ```bash
   php artisan migrate --force
   ```
   Or manually import your SQL file if you have one.

### 6. **Testing Your Deployment**

After deployment, visit:
`https://srv1409-files.hstgr.io/fa27a582b3645390/files/public_html/piggy-bank/piggy/`

You should see your Laravel application running.

### 7. **Troubleshooting**

If you encounter issues:

1. **500 Internal Server Error**: Check file permissions and `.htaccess`
2. **Database Connection Error**: Verify database credentials in `.env`
3. **Missing Dependencies**: Ensure `vendor/` folder is uploaded or run `composer install`
4. **Cache Issues**: Clear cache with `php artisan cache:clear`

## Security Notes

- Ensure `.env` file is not publicly accessible
- Set `APP_DEBUG=false` in production
- Use strong database passwords
- Keep Laravel and dependencies updated