# Trust Tax Advisor - CRM & Service Management System

A comprehensive CRM system designed for CA/CS/Tax Consultant firms, optimized for cPanel shared hosting.

## 🏢 Firm Details

**Trust Tax Advisor**  
📍 426-A Vihav Trade Center, Vadodara, Gujarat 391410  
📞 +91 94285 15638  
✉️ hello@trusttaxadvisor.com

---

## 📋 Features

### User Roles
- **Super Admin**: Full system access, manage admins, settings, backups
- **Admin**: Dashboard, clients, staff, services, invoices, reports
- **Staff**: View assigned work, update stages, upload documents
- **Commission Agent**: Add leads, track referrals, view commissions
- **Client**: Login, upload docs, track status, download invoices

### Core Modules
- ✅ Client Management with PAN/GSTIN validation
- ✅ Service Request Workflow
- ✅ Dynamic Form Builder (JSON-based)
- ✅ GST Invoice Generation (CGST/SGST/IGST)
- ✅ Commission Tracking for Agents
- ✅ Document Upload System
- ✅ Role-based Access Control
- ✅ AJAX-powered Dynamic Updates

## 🚀 Installation on cPanel

### Step 1: Database Setup
1. Login to cPanel → phpMyAdmin
2. Create a new database
3. Import `database.sql` file
4. Note your database credentials

### Step 2: File Upload
1. Upload all files to your `public_html` folder
2. Set permissions:
   - Folders: 755
   - Files: 644
   - `uploads/`: 777 (for file uploads)

### Step 3: Configuration
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_cpanel_database_name');
define('DB_USER', 'your_cpanel_database_user');
define('DB_PASS', 'your_database_password');
define('BASE_URL', 'https://yourdomain.com/');
```

### Step 4: Default Login
- **URL**: `https://yourdomain.com/`
- **Email**: `admin@system.com`
- **Password**: `admin123`

⚠️ **Change default password immediately!**

## 📁 Directory Structure

```
/
├── admin/          # Admin panel
├── staff/          # Staff panel
├── client/         # Client portal
├── agent/          # Agent dashboard
├── api/            # AJAX endpoints
├── includes/       # Config & helpers
├── uploads/        # User files
└── assets/         # CSS/JS resources
```

## 🔐 Security Features

- Password hashing (bcrypt)
- CSRF token protection
- SQL injection prevention (PDO prepared statements)
- XSS protection (htmlspecialchars)
- Role-based access control
- Session security headers
- PAN/GSTIN validation

## 💰 GST Invoice System

Automatic calculation based on client location:
- **Intra-state**: CGST + SGST (split equally)
- **Inter-state**: IGST (full amount)

Invoice features:
- Auto-generated invoice numbers
- PDF-ready HTML format
- SAC code inclusion
- Payment status tracking

## 🛠️ Customization

### Add New Services
1. Login as Admin
2. Go to Services module
3. Click "Add Service"
4. Define:
   - Service name
   - SAC code
   - GST rate (%)
   - Base charges
   - Form fields (JSON schema)

### Customize Workflow Stages
Edit service stages in database or via admin panel:
- Lead Created
- Docs Pending
- Processing
- Completed

### Email Notifications
Configure SMTP in `includes/config.php` or use cPanel's native mail() function.

## 📊 Reports Available

- Revenue Report (Monthly/Yearly)
- GST Report (GSTR1 format)
- Commission Report (Agent-wise)
- Pending Payments
- Service Status Summary

## 🔧 API Endpoints

All APIs return JSON and require CSRF token for POST requests:

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/auth.php` | POST | Login/Logout |
| `/api/clients.php?action=list` | GET | Get all clients |
| `/api/clients.php?action=create` | POST | Add new client |
| `/api/services.php?action=recent` | GET | Recent services |
| `/api/services.php?action=update_stage` | POST | Update workflow |
| `/api/invoices.php?action=list` | GET | Get invoices |
| `/api/invoices.php?action=create` | POST | Generate invoice |

## 🎨 UI Framework

- **Bootstrap 5.3** - Responsive design
- **Font Awesome 6** - Icons
- **Chart.js** - Analytics charts
- Mobile-friendly sidebar layout

## ⚡ Performance Optimization

- MySQL indexed queries
- PDO persistent connections
- Lazy loading for large datasets
- Minimal server resource usage
- No Node.js dependency

## 📝 Database Tables

- `users` - System users
- `roles` - User roles
- `clients` - Client details
- `services` - Service catalog
- `service_requests` - Work orders
- `service_stages` - Workflow logs
- `invoices` - GST invoices
- `commissions` - Agent commissions
- `documents` - File uploads
- `settings` - System config

## 🆘 Troubleshooting

**Database Connection Error**
- Verify credentials in `config.php`
- Check if database user has proper permissions

**File Upload Not Working**
- Ensure `uploads/` folder has 777 permissions
- Check `upload_max_filesize` in php.ini

**Session Issues**
- Clear browser cookies
- Check session save path in php.ini

## 📞 Support

For customization or support, contact the development team.

---

**Version**: 1.0.0  
**License**: Proprietary  
**Compatible**: PHP 7.4+, MySQL 5.7+, cPanel Shared Hosting
