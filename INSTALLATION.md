# 🚀 Installation Guide - Trust Tax Advisor CRM

## Quick Start for cPanel Shared Hosting

### Step 1: Database Setup (5 minutes)

1. **Login to cPanel** → phpMyAdmin
2. **Create Database:**
   - Go to "MySQL Databases"
   - Create new database: `trusttax_crm`
   - Create user: `trusttax_user` with strong password
   - Add user to database with ALL PRIVILEGES

3. **Import Schema:**
   - Open phpMyAdmin → Select `trusttax_crm`
   - Click "Import" tab
   - Upload `/database.sql` file
   - Click "Go"

### Step 2: File Upload (3 minutes)

1. **Upload Files:**
   - Use cPanel File Manager or FTP
   - Upload all files to `public_html/` folder
   
2. **Set Permissions:**
   ```bash
   # Folders
   chmod 755 admin/ staff/ client/ agent/ api/ includes/
   
   # Files
   chmod 644 *.php .htaccess
   
   # Uploads folder (critical!)
   chmod 777 uploads/
   ```

### Step 3: Configuration (2 minutes)

Edit `/includes/config.php`:

```php
// Database Settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'trusttax_crm');      // Your DB name
define('DB_USER', 'trusttax_user');     // Your DB user
define('DB_PASS', 'your_strong_password');

// Base URL (change to your domain)
define('BASE_URL', 'https://yourdomain.com/');
```

### Step 4: Test Login

**URL:** `https://yourdomain.com/`

**Default Credentials:**
- Email: `admin@system.com`
- Password: `admin123`

⚠️ **IMPORTANT:** Change password immediately after first login!

---

## 📋 Post-Installation Checklist

### 1. Update Firm Details
Edit `/includes/config.php`:
```php
define('FIRM_GSTIN', '24YOURACTUALGSTIN');
define('FIRM_PAN', 'YOURACTUALPAN');
```

### 2. Create Staff Accounts
- Login as Admin
- Go to Staff module
- Add staff members with roles

### 3. Configure Services
- Add your service catalog
- Set SAC codes and GST rates
- Define workflow stages

### 4. Setup Email (Optional)
For SMTP emails, install PHPMailer or configure cPanel email settings.

---

## 🔧 Troubleshooting

### Database Connection Error
```
Solution: Verify credentials in config.php match cPanel MySQL settings
```

### Permission Denied on Uploads
```
Solution: chmod 777 uploads/ folder
```

### Session Issues
```
Solution: Clear browser cookies, check cPanel PHP version (7.4+)
```

### CSRF Token Error
```
Solution: Ensure session_start() is called before any output
```

---

## 📞 Support

For assistance, contact:
- **Email:** hello@trusttaxadvisor.com
- **Phone:** +91 94285 15638

---

**System Requirements:**
- PHP 7.4 or higher
- MySQL 5.7 or higher / MariaDB 10.3+
- cPanel with phpMyAdmin access
- mod_rewrite enabled (for .htaccess)

**Tested On:**
- ✅ cPanel Shared Hosting
- ✅ PHP 7.4, 8.0, 8.1, 8.2
- ✅ MySQL 5.7, 8.0
- ✅ MariaDB 10.3+
