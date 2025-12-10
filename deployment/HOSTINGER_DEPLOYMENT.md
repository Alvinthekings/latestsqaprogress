# Hostinger Deployment Guide for Piggy Bank Laravel App

## 🚀 Hostinger Deployment Steps

### 1. **Upload Files**
1. Login to **Hostinger hPanel**
2. Go to **File Manager**
3. Navigate to: `public_html/piggy-bank/piggy/`
4. Upload ALL files from your local `deployment` folder

### 2. **Database Setup**
1. In hPanel, go to **Databases** → **MySQL Databases**
2. Create a new database: `u[your_user_id]_piggy_bank`
3. Create a database user: `u[your_user_id]_piggy_user`
4. Note down the database credentials

### 3. **Update Environment Configuration**
Edit the `.env` file on the server with your actual Hostinger database credentials:

```env
DB_HOST=localhost
DB_DATABASE=u123456789_piggy_bank  # Replace with your actual DB name
DB_USERNAME=u123456789_piggy_user  # Replace with your actual DB user
DB_PASSWORD=your_actual_password   # Replace with your actual DB password
```

### 4. **Set Document Root**
In Hostinger hPanel:
1. Go to **Advanced** → **Subdomains** or **Domains**
2. Set the document root to: `/public_html/piggy-bank/piggy/public`

### 5. **Run Database Migrations**
In **Terminal** (if available) or **File Manager**:
- Navigate to `/public_html/piggy-bank/piggy/`
- Run: `php artisan migrate --force`

### 6. **Set Permissions**
Ensure these folders have write permissions (755 or 775):
- `storage/`
- `bootstrap/cache/`

## 🔧 Hostinger-Specific Configuration

### Database Connection
- **Host**: `localhost` (not 127.0.0.1)
- **Database Name**: Usually starts with `u` followed by your user ID
- **Username**: Same pattern as database name
- **Password**: Set when creating the database

### Mail Configuration
If you want to use email features:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=587
MAIL_USERNAME=your_email@yourdomain.com
MAIL_PASSWORD=your_email_password
MAIL_ENCRYPTION=tls
```

### URL Configuration
Your app will be accessible at:
`https://srv1409-files.hstgr.io/fa27a582b3645390/files/public_html/piggy-bank/piggy/`

## ⚠️ Important Notes

1. **File Structure**: Make sure the `public` folder is your web root
2. **PHP Version**: Ensure PHP 8.1+ is enabled in Hostinger
3. **Composer**: If needed, use Hostinger's terminal to run `composer install`
4. **Cache**: Clear cache with `php artisan cache:clear` if issues occur

## 🐛 Troubleshooting

- **500 Error**: Check file permissions and `.htaccess`
- **Database Error**: Verify database credentials in `.env`
- **Missing Files**: Ensure all files uploaded correctly
- **SSL Issues**: Hostinger provides free SSL - enable it in hPanel