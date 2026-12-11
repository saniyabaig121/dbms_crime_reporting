<<<<<<< HEAD
# CrimeGuard Portal — Crime Reporting System

A complete, beginner-friendly **B.Tech CSE College Project** built with **PHP 8 (PDO)**, **MySQL**, **Python**, **HTML5**, **CSS3**, **JavaScript**, **Bootstrap 5**, and **Chart.js**.

---

## 1. Project Folder Structure

All files are located inside `c:\xampp\htdocs\dbms_mini\`:

```text
dbms_mini/
├── config/
│   └── database.php              # PDO MySQL connection, BASE_URL & upload settings
├── includes/
│   ├── auth.php                  # Session security, login check, role guard, CSRF & XSS helpers
│   ├── functions.php             # Complaint code generator, file upload, logs & notifications
│   ├── analytics_helper.php      # PHP <-> Python JSON API / CLI integration bridge
│   ├── header.php                # Shared Bootstrap 5 header & top navigation bar
│   ├── sidebar.php               # Role-based sidebar menu (Citizen / Officer / Admin)
│   └── footer.php                # Shared footer, Bootstrap JS & Chart.js loader
├── assets/
│   ├── css/style.css             # Dark navy, white & blue theme + print styles
│   ├── js/main.js                # Form validation, live AJAX tracking & AJAX status updates
│   ├── images/logo.svg           # Police shield SVG logo
│   └── uploads/                  # Uploaded evidence images (secured via .htaccess & index.php)
├── citizen/
│   ├── dashboard.php             # Citizen summary stats, recent complaints & alerts
│   ├── submit_complaint.php      # Submit crime report, anonymous mode & image upload
│   ├── my_complaints.php         # Search by ID, filter by status, category & date
│   ├── view_complaint.php        # View own complaint, evidence & investigation timeline
│   ├── notifications.php         # View and mark notifications as read
│   └── profile.php               # Update profile details & password
├── officer/
│   ├── dashboard.php             # Officer workload summary & recent assigned cases
│   ├── assigned_complaints.php   # View & filter ONLY complaints assigned to this officer
│   ├── view_complaint.php        # Case details, evidence & status/remarks update form
│   └── update_status_ajax.php    # JSON endpoint for AJAX officer status updates
├── admin/
│   ├── dashboard.php             # Command center stats + 4 Chart.js visualizations
│   ├── manage_complaints.php     # Search, filter & inspect all complaints
│   ├── view_complaint.php        # Assign/reassign complaints to police officers
│   ├── manage_officers.php       # Add, edit & activate/deactivate police officers
│   ├── manage_citizens.php       # View & manage citizen accounts
│   ├── manage_categories.php     # Add, edit & delete crime categories
│   └── analytics.php             # Detailed Python analytics tables & JSON output viewer
├── python_service/
│   ├── analyze_crimes.py         # Python script computing crime stats from JSON
│   └── api_server.py             # Optional HTTP JSON API server (127.0.0.1:5000)
├── reports/
│   └── complaint_report.php      # Print-friendly single case & summary reports
├── schema.sql                    # Complete MySQL database schema (7 tables) & sample data
├── index.php                     # Public landing page & quick complaint tracker
├── login.php                     # Secure multi-role login page
├── register.php                  # Citizen registration page
├── logout.php                    # Safe session termination
├── track_complaint.php           # Public/AJAX complaint status tracker by ID
└── README.md                     # Setup guide & viva preparation notes
```

---

## 2. Exact XAMPP Setup Instructions

1. **Install / Open XAMPP Control Panel**.
2. Place this project folder inside `C:\xampp\htdocs\dbms_mini` (already configured here).
3. Start **Apache** and **MySQL** in the XAMPP Control Panel.
4. Open your browser and visit:
   `http://localhost/dbms_mini/`

---

## 3. How to Create and Import the Database

### Option A: Using phpMyAdmin (Recommended for Beginners)
1. Open `http://localhost/phpmyadmin` in your browser.
2. Click **Import** in the top menu.
3. Click **Choose File** and select `C:\xampp\htdocs\dbms_mini\schema.sql`.
4. Click **Go / Import** at the bottom.
5. Verify that the database **`crime_reporting_system`** appears with **7 tables**:
   `users`, `crime_types`, `complaints`, `evidence`, `assignments`, `status_logs`, `notifications`.

### Option B: Using MySQL Command Line
```powershell
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\dbms_mini\schema.sql
```

---

## 4. Python Analytics Setup

The Python module uses **only Python's built-in standard library** (`json`, `sys`, `collections`, `datetime`, `http.server`), so **no `pip install` packages are needed**.

### Automatic Mode (Zero Extra Steps)
When you open the Admin Dashboard (`admin/dashboard.php`) or `admin/analytics.php`, PHP automatically exports the complaint records from MySQL as JSON and sends them to `python_service/analyze_crimes.py`, receiving back the computed JSON analytics.

### Optional Dedicated HTTP JSON API Mode
To demonstrate client-server JSON API communication live during your viva:
```powershell
cd C:\xampp\htdocs\dbms_mini\python_service
python api_server.py
```
PHP (`includes/analytics_helper.php`) automatically detects `http://127.0.0.1:5000/analyze`, sends a `POST` request with the MySQL complaints JSON, and displays `Python HTTP JSON API (127.0.0.1:5000)` on the Admin Dashboard.

---

## 5. Sample Login Credentials

| Role | Email | Password |
| :--- | :--- | :--- |
| **Admin** | `admin@crimereport.gov` | `Admin@123` |
| **Police Officer 1** | `officer1@crimereport.gov` | `Officer@123` |
| **Police Officer 2** | `officer2@crimereport.gov` | `Officer@123` |
| **Citizen 1** | `citizen1@example.com` | `Citizen@123` |
| **Citizen 2** | `citizen2@example.com` | `Citizen@123` |

Sample tracking IDs ready to test: `CR-2026-0001` through `CR-2026-0008`.

---

## 6. Security Features Implemented

- **Password Hashing:** `password_hash()` (bcrypt) on registration/officer creation and `password_verify()` on login.
- **SQL Injection Prevention:** 100% PDO prepared statements (`prepare()` + `execute()`) with `ATTR_EMULATE_PREPARES = false`.
- **XSS Prevention:** All dynamic outputs escaped via `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- **CSRF Protection:** `generateCsrfToken()`, `csrfField()`, and `verifyCsrfToken()` using `hash_equals()` on every state-changing form and AJAX POST.
- **Session & Role-Based Access Control (RBAC):** `session_regenerate_id(true)` on login, strict `requireRole(['citizen'|'officer'|'admin'])`, and ownership checks (`user_id` for citizens, `officer_id` for police officers).
- **Secure Evidence Upload:** Checks file size (max 2 MB), extension (`jpg`, `jpeg`, `png`, `webp`), true MIME type (`finfo`), generates random filenames (`bin2hex(random_bytes(16))`), and blocks script execution in `assets/uploads/.htaccess`.

---

## 7. Viva Explanation Guide (Key Functions)

1. **`getDBConnection()` (`config/database.php`)**
   Creates a single shared PDO connection to MySQL with exceptions enabled (`ERRMODE_EXCEPTION`) and associative array fetch mode.
2. **`requireRole(array $allowedRoles)` (`includes/auth.php`)**
   Checks if the user is logged in via `$_SESSION['user_id']` and verifies that `$_SESSION['user_role']` matches the allowed role(s); otherwise redirects to login or their own dashboard.
3. **`generateComplaintCode(PDO $pdo)` (`includes/functions.php`)**
   Queries the latest complaint code for the current year (`CR-2026-%`), increments the numeric suffix, and pads it to 4 digits (`CR-2026-0009`).
4. **`handleEvidenceUpload(array $file)` (`includes/functions.php`)**
   Validates upload error status, 2 MB size limit, allowed extension, and actual binary MIME type using `finfo`, then stores the file with a cryptographically random filename.
5. **`getPythonCrimeAnalytics(PDO $pdo)` (`includes/analytics_helper.php`)**
   Fetches complaint records from MySQL via PDO, encodes them as JSON, calls the Python JSON API (`http://127.0.0.1:5000/analyze`) or falls back to `python_service/analyze_crimes.py`, and returns the decoded statistics for Chart.js.
6. **`analyze_crime_data(complaints)` (`python_service/analyze_crimes.py`)**
   Uses Python `Counter` and `datetime` to compute total complaints, resolution percentage, month-wise counts, category counts, status breakdown, and the highest-crime hotspot area.
#   c r i m e _ r e p o r t i n g _ s y s t e m  
 
=======
# dbms_crime_reporting
A web-based Crime Reporting System that enables citizens to report and track complaints,police officers to manage investigations, and administrators to monitor crime records through data analytics
>>>>>>> 3591b80e0aed2e418919c968daec3c0c4add58cb
