# PowerShell Script to Prepare Laravel Deployment Package
# Run this script in your project root directory

Write-Host "Preparing Laravel deployment package..." -ForegroundColor Green

# Create deployment directory
$deploymentPath = ".\deployment"
if (Test-Path $deploymentPath) {
    Remove-Item $deploymentPath -Recurse -Force
    Write-Host "Removed existing deployment directory" -ForegroundColor Yellow
}
New-Item -ItemType Directory -Force -Path $deploymentPath | Out-Null

# Copy application files (excluding development/cache files)
Write-Host "Copying application files..." -ForegroundColor Blue

# Copy main directories and files
$itemsToCopy = @(
    "app",
    "bootstrap", 
    "config",
    "database",
    "public",
    "resources",
    "routes",
    "storage",
    "artisan",
    "composer.json",
    "composer.lock"
)

foreach ($item in $itemsToCopy) {
    if (Test-Path $item) {
        Copy-Item $item $deploymentPath -Recurse -Force
        Write-Host "✓ Copied $item" -ForegroundColor Green
    }
}

# Copy production environment file
if (Test-Path ".env.production") {
    Copy-Item ".env.production" "$deploymentPath\.env" -Force
    Write-Host "✓ Copied .env.production as .env" -ForegroundColor Green
}

# Create necessary directories if they don't exist
$necessaryDirs = @(
    "$deploymentPath\storage\app\public",
    "$deploymentPath\storage\framework\cache",
    "$deploymentPath\storage\framework\sessions", 
    "$deploymentPath\storage\framework\views",
    "$deploymentPath\storage\logs"
)

foreach ($dir in $necessaryDirs) {
    if (!(Test-Path $dir)) {
        New-Item -ItemType Directory -Force -Path $dir | Out-Null
        Write-Host "✓ Created directory: $dir" -ForegroundColor Green
    }
}

# Clear any existing cache/logs
Get-ChildItem "$deploymentPath\storage\logs" -Include *.log -File -Recurse | Remove-Item -Force -ErrorAction SilentlyContinue
Get-ChildItem "$deploymentPath\storage\framework\cache" -File -Recurse | Remove-Item -Force -ErrorAction SilentlyContinue
Get-ChildItem "$deploymentPath\storage\framework\sessions" -File -Recurse | Remove-Item -Force -ErrorAction SilentlyContinue
Get-ChildItem "$deploymentPath\storage\framework\views" -File -Recurse | Remove-Item -Force -ErrorAction SilentlyContinue

Write-Host "`nCleared cache and log files" -ForegroundColor Yellow

# Check if vendor directory exists
if (Test-Path "vendor") {
    Write-Host "`nFound vendor directory. Copying..." -ForegroundColor Blue
    Copy-Item "vendor" $deploymentPath -Recurse -Force
    Write-Host "✓ Copied vendor directory" -ForegroundColor Green
} else {
    Write-Host "`nWARNING: vendor directory not found!" -ForegroundColor Red
    Write-Host "You'll need to run 'composer install --no-dev --optimize-autoloader' on the server" -ForegroundColor Yellow
}

# Create a .htaccess file for the public directory
$htaccessContent = @"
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
"@

$htaccessContent | Out-File -FilePath "$deploymentPath\public\.htaccess" -Encoding UTF8 -Force
Write-Host "✓ Created .htaccess file in public directory" -ForegroundColor Green

Write-Host "`n=================================" -ForegroundColor Cyan
Write-Host "DEPLOYMENT PACKAGE READY!" -ForegroundColor Green
Write-Host "=================================" -ForegroundColor Cyan
Write-Host "Location: $deploymentPath" -ForegroundColor Blue
Write-Host "`nNext steps:" -ForegroundColor Yellow
Write-Host "1. Upload the contents of the deployment folder to your server" -ForegroundColor White
Write-Host "2. Point your web server document root to the public directory" -ForegroundColor White  
Write-Host "3. Configure your database settings in the .env file" -ForegroundColor White
Write-Host "4. Run composer install --no-dev --optimize-autoloader on the server" -ForegroundColor White
Write-Host "5. Run php artisan migrate --force to set up the database" -ForegroundColor White
Write-Host "`nServer URL will be:" -ForegroundColor White
Write-Host "https://srv1409-files.hstgr.io/fa27a582b3645390/files/public_html/piggy-bank/piggy/" -ForegroundColor Green