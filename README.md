# 🏨 Hostel Visitor Management System
### QR-Based Digital Visitor Pass System for XAMPP + PHP + MySQL

---

## 📁 Project Folder Structure

```
hostel_vms/
├── admin/
│   ├── index.php        ← Admin dashboard
│   └── export.php       ← CSV export
├── assets/
│   ├── css/style.css    ← Custom styles
│   └── js/main.js       ← Client-side logic
├── config/
│   └── db.php           ← DB connection + all constants (CONFIGURE THIS)
├── includes/
│   ├── functions.php    ← All helper functions
│   ├── header.php       ← Shared HTML header
│   └── footer.php       ← Shared HTML footer
├── passes/              ← Generated visitor pass images (auto-created)
│   └── index.php        ← Directory access denied
├── qr/                  ← Generated QR code images (auto-created)
│   └── index.php        ← Directory access denied
├── vendor/              ← PHPMailer goes here (see below)
├── index.php            ← Visitor Registration Form (Gate Office)
├── process.php          ← Form POST handler
├── success.php          ← Post-registration success page + pass preview
├── verify.php           ← QR scan target / Check-Out page
├── database.sql         ← Database + table creation script
└── README.md            ← This file
```

---

## ⚡ Quick Setup (XAMPP)

### Step 1 — Copy to XAMPP

```
C:\xampp\htdocs\hostel_vms\
```

Or on Linux/macOS XAMPP:
```
/opt/lampp/htdocs/hostel_vms/
```

### Step 2 — Create the Database

1. Open your browser → `http://localhost/phpmyadmin`
2. Click **Import** → Choose file → select `database.sql` → Click **Go**

OR run in MySQL CLI:
```bash
mysql -u root -p < database.sql
```

This creates:
- Database: `hostel_visitors`
- Table: `visitors` (all required fields)
- Table: `admin_users` (default admin account)

---

### Step 3 — Configure `config/db.php`

Open `config/db.php` and set:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');            // Your MySQL password (empty by default in XAMPP)
define('DB_NAME', 'hostel_visitors');

define('HOSTEL_NAME', 'Sri Venkateswara Hostel');   // ← Change hostel name
define('BASE_URL',    'http://localhost/hostel_vms'); // ← No trailing slash
```

---

### Step 4 — Install PHPMailer

**Option A: Composer (Recommended)**

```bash
cd C:\xampp\htdocs\hostel_vms
composer require phpmailer/phpmailer
```

**Option B: Manual**

1. Download from: https://github.com/PHPMailer/PHPMailer/releases
2. Extract and copy the `src/` folder to:
   ```
   vendor/phpmailer/phpmailer/src/
   ```
   Required files:
   - `src/PHPMailer.php`
   - `src/SMTP.php`
   - `src/Exception.php`

---

### Step 5 — Configure Email (Gmail SMTP)

In `config/db.php`:

```php
define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_USERNAME', 'your_email@gmail.com');
define('MAIL_PASSWORD', 'your_16_char_app_password');  // Gmail App Password
define('MAIL_PORT',     587);
define('MAIL_FROM',     'your_email@gmail.com');
```

#### How to get a Gmail App Password:

1. Go to your Google Account → Security
2. Enable **2-Step Verification** (required)
3. Search for **App passwords**
4. Create a new app password for "Mail" / "Other"
5. Copy the 16-character password → paste in `MAIL_PASSWORD`

> **Note:** If email fails, the system still works — the pass is generated and saved.
> Email errors are logged to PHP error log.

---

### Step 6 — Enable URL fopen or cURL (for QR API)

The QR code is fetched from `api.qrserver.com`. Ensure one of:

- `allow_url_fopen = On` in `php.ini`, OR
- cURL extension enabled (default in XAMPP)

If neither works, a placeholder QR with the Visitor ID text is created via GD.

---

### Step 7 — Run!

Open browser:
```
http://localhost/hostel_vms/
```

| URL | Purpose |
|-----|---------|
| `http://localhost/hostel_vms/` | Visitor Registration (Gate Office) |
| `http://localhost/hostel_vms/admin/` | Admin Dashboard |
| `http://localhost/hostel_vms/verify.php?id=VIS2026-001` | QR Verification / Check-Out |

---

## 🔒 Security Features

| Feature | Implementation |
|---------|---------------|
| SQL Injection | PDO Prepared Statements throughout |
| XSS | `htmlspecialchars()` on all output |
| Input Validation | Server-side PHP + client-side JS |
| Phone Validation | Regex: `/^(\+91\|0)?[6-9]\d{9}$/` |
| Duplicate Prevention | Active entry check per register number |
| Directory Access | `index.php` in `/qr/` and `/passes/` |
| Visitor ID Validation | Regex before DB queries |

---

## ⚙️ System Flow

```
Gate Staff fills Registration Form (index.php)
         │
         ▼
process.php validates inputs
         │
         ├──▶ generateVisitorId()    → VIS2026-001
         ├──▶ INSERT into DB
         ├──▶ generateQRCode()       → /qr/VIS2026-001.png
         ├──▶ generateVisitorPass()  → /passes/VIS2026-001.png
         └──▶ sendVisitorEmail()     → Email with pass attached
         │
         ▼
success.php  (shows pass preview + download)
         │
         ▼
Parent scans QR at exit gate
         │
         ▼
verify.php → Checks status & validity
    ├── Checked In + valid    → ✅ Check Out, show green page
    ├── Checked In + expired  → ❌ Mark Expired, show red page
    └── Checked Out           → ℹ Already checked out
```

---

## 📊 Admin Dashboard Features

- **Today's stats**: Total, Active, Checked Out, Expired
- **Filter by date**: View any day's visitors
- **Filter by status**: Checked In / Checked Out / Expired
- **Search**: By Visitor ID
- **Manual Check-Out**: Button per active visitor
- **Download Pass**: Per-visitor PNG download
- **CSV Export**: All filtered data with BOM for Excel
- **Auto-refresh**: Countdown every 60 seconds
- **Pagination**: 20 per page

---

## 🎨 Visitor Pass Contents (GD Image)

Generated at `passes/VISITOR_ID.png`:

```
╔══════════════════════════════╗
║  SRI VENKATESWARA HOSTEL     ║
║      VISITOR PASS            ║
║   [VIS2026-001]              ║
╠══════════════════════════════╣
║ Parent Name  │ Rajesh Kumar  ║
║ Phone        │ 9876543210   ║
║ Email        │ r@mail.com   ║
║ No. Visitors │ 2            ║
║ Student Name │ Arun Kumar   ║
║ Register No. │ 2021CS001    ║
║ Hostel Block │ Block A      ║
║ Purpose      │ Personal     ║
║ Entry Time   │ 10:00 AM     ║
║ Valid Until  │ 01:00 PM     ║
╠══════════════════════════════╣
║         [QR CODE]            ║
║   Scan to verify/check-out  ║
╠══════════════════════════════╣
║ ⚠ PASS VALID 3 HOURS ONLY ⚠ ║
╚══════════════════════════════╝
```

---

## 🔧 Troubleshooting

| Problem | Solution |
|---------|---------|
| DB connection failed | Check `config/db.php` credentials |
| QR not generating | Enable cURL or `allow_url_fopen` in php.ini |
| Pass image blank | Ensure GD extension is enabled in php.ini |
| Email not sending | Check Gmail App Password; view PHP error log |
| PHPMailer not found | Install via Composer or manual (Step 4) |
| Passes/QR dir error | Ensure `htdocs/hostel_vms/` is writable |
| `allow_url_fopen` | Edit `C:\xampp\php\php.ini` → restart Apache |

---

## 📦 Dependencies

| Library | Version | Purpose |
|---------|---------|---------|
| Bootstrap | 5.3.3 | UI framework (CDN) |
| Bootstrap Icons | 1.11.3 | Icons (CDN) |
| PHPMailer | 6.x | Email sending |
| QR Server API | — | QR code generation (free) |
| PHP GD | built-in | Visitor pass image generation |
| PDO / PDO_MySQL | built-in | Database queries |

---

## 📝 Visitor ID Format

```
VIS2026-001
│   │    │
│   │    └── Sequential 3-digit number (resets per year)
│   └──────── 4-digit year
└──────────── Prefix
```

---

*Hostel Visitor Management System — Built with PHP, MySQL, Bootstrap 5*
