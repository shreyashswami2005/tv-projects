# TV Shop Management Website Deployment Guide

This guide will help you deploy your TV shop management website from local XAMPP to Hostinger hosting.

## Prerequisites
- Hostinger hosting account with PHP/MySQL support
- Domain name purchased and pointed to Hostinger
- Local XAMPP setup with working website

## Step 1: Prepare Production Environment

### 1.1 Purchase Hosting and Domain
- Go to Hostinger.com and purchase a hosting plan (Premium or Business recommended for PHP/MySQL)
- Purchase a domain name or use Hostinger's free domain
- Point the domain to Hostinger nameservers

### 1.2 Create Database
1. Log into Hostinger hPanel
2. Go to Databases > MySQL Databases
3. Create a new database
4. Note down the database name, username, password, and host (usually mysql.hostinger.com)

### 1.3 Export Local Database
1. Open phpMyAdmin in XAMPP (localhost/phpmyadmin)
2. Select your tv_project database
3. Go to Export tab
4. Choose "Quick" export method, SQL format
5. Click Go and save the .sql file

## Step 2: Update Configuration Files

### 2.1 Update config.php
Replace the placeholders in `config.php` with your actual database credentials:

```php
$servername = "mysql.hostinger.com";  // Your database host
$username   = "u123456789_youruser";  // Your database username
$password   = "yourpassword";         // Your database password
$database   = "u123456789_tv_project"; // Your database name
```

### 2.2 Update Android App (if deploying app)
In `android_app/MainActivity.java`, replace YOUR_DOMAIN with your actual domain:

```java
webView.loadUrl("https://yourdomain.com/tv_project/login.php");
```

## Step 3: Upload Files to Hostinger

### 3.1 Upload Website Files
1. Log into Hostinger File Manager or use FTP
2. Navigate to public_html directory
3. Upload the `tv_project_deployment.zip` file
4. Extract the zip file in public_html
5. The website will be accessible at yourdomain.com/tv_project/

### 3.2 Import Database
1. Go to Hostinger phpMyAdmin
2. Select your new database
3. Go to Import tab
4. Upload the exported .sql file from step 1.3
5. Click Go to import

## Step 4: Test Deployment

### 4.1 Test Website
- Visit yourdomain.com/tv_project/login.php
- Try logging in with existing credentials
- Test main features: inventory, sales, customers

### 4.2 Update Android App
- Rebuild the APK with updated domain
- Install on device and test

## Step 5: Post-Deployment Tasks

### 5.1 Security
- Change default passwords
- Enable SSL certificate in Hostinger
- Update .htaccess for security if needed

### 5.2 Backup
- Set up automatic backups in Hostinger
- Regularly export database

### 5.3 Monitoring
- Monitor error logs in Hostinger
- Check website uptime

## Troubleshooting

### Database Connection Issues
- Verify credentials in config.php
- Check if database exists and user has permissions
- Ensure host is correct (mysql.hostinger.com)

### File Upload Issues
- Check file permissions (755 for directories, 644 for files)
- Ensure all files were uploaded correctly
- Clear browser cache

### Android App Issues
- Verify domain is accessible via HTTPS
- Check network permissions in AndroidManifest.xml

## Support
If you encounter issues, check:
- Hostinger knowledge base
- PHP error logs in Hostinger
- Database connection logs

Your website should now be live at yourdomain.com/tv_project/
