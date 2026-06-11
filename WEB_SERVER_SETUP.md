# Web Server Configuration Guide

Your docroot is `/d/work`. This guide explains how to set up the Document Processing API.

## Current Setup

- **Docroot:** `/d/work`
- **Project Path:** `/d/work/upwork/document-processing-api`
- **Public Folder:** `/d/work/upwork/document-processing-api/public`

## Apache Configuration

### Option 1: Update Apache DocumentRoot (Recommended)

Edit your Apache configuration (`httpd.conf` or vhost config):

```apache
<VirtualHost *:80>
    ServerName localhost
    ServerAlias localhost
    
    # Point to the public folder
    DocumentRoot "d:/work/upwork/document-processing-api/public"
    
    <Directory "d:/work/upwork/document-processing-api/public">
        Options Indexes FollowSymLinks MultiViews
        AllowOverride All
        Require all granted
        
        # Rewrite rules for Symfony routing
        <IfModule mod_rewrite.c>
            RewriteEngine On
            RewriteCond %{REQUEST_FILENAME} !-f
            RewriteCond %{REQUEST_FILENAME} !-d
            RewriteRule ^(.*)$ index.php [QSA,L]
        </IfModule>
    </Directory>
    
    # Error and Access logs
    ErrorLog "logs/document-api-error.log"
    CustomLog "logs/document-api-access.log" combined
</VirtualHost>
```

Then restart Apache:
```bash
# Windows
net stop Apache2.4
net start Apache2.4

# Or use Apache Service Monitor
```

### Option 2: Using .htaccess (If you can't modify httpd.conf)

The `.htaccess` file in `/d/work/upwork/document-processing-api/public/` handles routing.

Make sure Apache has these modules enabled:
- mod_rewrite
- mod_deflate
- mod_negotiation

Check in `httpd.conf`:
```apache
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule deflate_module modules/mod_deflate.so
LoadModule negotiation_module modules/mod_negotiation.so
```

## Nginx Configuration

If using Nginx, create a server block:

```nginx
server {
    listen 80;
    server_name localhost;
    
    # Point to the public folder
    root d:/work/upwork/document-processing-api/public;
    
    index index.php;
    
    # Handle all requests through index.php
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    # PHP-FPM configuration
    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
    
    # Deny access to sensitive files
    location ~ /\. {
        deny all;
    }
}
```

## PHP Built-in Server (For Development)

If you're using PHP's built-in server:

```bash
# Navigate to project public folder
cd d:/work/upwork/document-processing-api/public

# Start server on port 8000
php -S localhost:8000
```

Then access:
```
http://localhost:8000/documents
```

## Accessing Your Application

### After Apache/Nginx Setup

With proper server configuration, access:

```
# Web Dashboard
http://localhost/documents
http://localhost/documents/1

# API Endpoints
http://localhost/api/documents
http://localhost/api/documents/upload
http://localhost/api/documents/1
http://localhost/api/documents/1/process
```

### Current Docroot Setup

If you're keeping docroot at `/d/work`, access via full path:

```
http://localhost/upwork/document-processing-api/public/documents
```

## Troubleshooting

### 404 Not Found

**Problem:** Getting 404 error

**Solutions:**
1. Verify DocumentRoot points to `public/` folder
2. Check `.htaccess` is in public/ folder
3. Verify mod_rewrite is enabled in Apache
4. Restart web server after changes

### 403 Forbidden

**Problem:** Getting 403 error

**Solutions:**
1. Check folder permissions (should be 755)
2. Verify Apache/Nginx user has read permissions
3. Check `<Directory>` section has `Require all granted`

### Blank Page or No Content

**Problem:** Page loads but shows nothing

**Solutions:**
1. Check error logs:
   - Apache: `logs/error.log`
   - Nginx: `/var/log/nginx/error.log`
2. Enable PHP error reporting in `.env.local`:
   ```
   APP_DEBUG=true
   APP_ENV=dev
   ```
3. Check `vendor/autoload.php` exists (run `composer install`)

### Route Not Working

**Problem:** Route exists but returns 404

**Solutions:**
1. Verify routes are configured in `config/routes.yaml`
2. Check controller action exists
3. Run `php bin/console debug:router` (if bin/console exists)
4. Clear cache: `rm -rf var/cache/*`

## Permission Issues

If you get permission errors, ensure proper permissions:

```bash
# Linux/Mac
chmod 755 d:/work/upwork/document-processing-api/public
chmod 755 d:/work/upwork/document-processing-api/uploads
chmod 755 d:/work/upwork/document-processing-api/var

# Windows (if needed)
icacls "d:\work\upwork\document-processing-api\public" /grant Everyone:F
```

## Recommended Setup

For best results:

1. **Update Apache/Nginx** to point DocumentRoot to `public/` folder
2. **Use virtual host** for easier management
3. **Enable mod_rewrite** in Apache
4. **Set proper permissions** on folders
5. **Use .env.local** for local configuration

## Security

⚠️ **Important:** Always protect sensitive files:

- Don't expose `.env.local` to web
- Don't expose `vendor/` folder
- Don't expose `config/` folder (except public files)
- Only serve content from `public/` folder
- Disable directory listing: `Options -Indexes`

The `.htaccess` file and DocumentRoot configuration handle this automatically.

## Testing

After setup, test with:

```bash
# Using curl
curl http://localhost/documents

# Or open in browser
http://localhost/documents
```

Should show the dashboard with upload and search functionality.
