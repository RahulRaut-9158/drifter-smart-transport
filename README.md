# Drifter — Smart Transport & Logistics Platform

> **Live Hosted Website:** [https://drifter-smarttranspo.infinityfreeapp.com](https://drifter-smarttranspo.infinityfreeapp.com)  
> **GitHub Repository:** [https://github.com/RahulRaut-9158/drifter-smart-transport](https://github.com/RahulRaut-9158/drifter-smart-transport)

Drifter is an all-in-one Smart Transport & Logistics Web Platform built for India's transportation ecosystem. It connects customers, vehicle owners, and logistics providers across freight transport, travel, courier, relocation, and ride-sharing services.

---

## 🌟 Modules & Features

| Module | Features & Capabilities |
| :--- | :--- |
| 🚗 **Ride Sharing** | Search rides by source, destination & date; offer empty seats; transaction-safe booking with instant seat decrement; passenger & driver cancellation. |
| 🚚 **Freight Transport** | Commercial transport vehicle booking for goods; dynamic cost estimation based on distance (km) and vehicle rate; driver vehicle listing. |
| 🧳 **Passenger Travel** | Passenger and rental vehicle booking with pickup/drop locations, scheduling, and verified driver listings. |
| 📦 **Courier Services** | Directory of registered parcel providers; support for same-day, next-day, standard, and international shipments; request tracking. |
| 🏠 **Packers & Movers** | Relocation services for 1BHK, 2BHK, 3BHK, Villas, and Offices; full-service packing and moving options. |
| 🛡️ **Admin Dashboard** | Real-time KPI overview (revenue, booking trends, user counts, vehicle availability); user toggle (ban/unban); support message inbox. |
| 👤 **Customer Portal** | Customer booking history, ride management, status indicators, and profile settings. |
| 🚙 **Owner & Company Portals** | Vehicle listing management, fleet availability toggling, company profiles, and service catalogue setup. |

---

## 👥 Testing Accounts (For Real Users & Reviewers)

Use these pre-configured test credentials to test all user roles on the live platform:

| Role | Username | Password | Access URL |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `drifter_admin` | `Admin@Drifter2025!` | `/admin/index.php` |
| **Customer** | `testcustomer` | `password` | `/front/dashboard_customer.php` |
| **Vehicle Owner** | `testowner` | `password` | `/front/your_vehicle_info.php` |
| **Logistics Company** | `testcompany` | `password` | `/courier/company_info.php` |

*(You can also sign up for a new account anytime on the [Sign Up page](https://drifter-smarttranspo.infinityfreeapp.com/front/signup.php))*

---

## 🔒 Security & Architecture

- **Database Prepared Statements:** Strict parameter binding (`mysqli::prepare` and `PDO::prepare`) across all queries to prevent SQL Injection.
- **CSRF Defense & Session Security:** Unique cryptographic token verification on authentication forms and automatic session ID regeneration on login.
- **Password Protection:** Passwords securely hashed using standard Bcrypt (`PASSWORD_DEFAULT`).
- **Protected File Uploads:** Upload directories (`transport/uploads/`, `travel/uploads/`, `courier/uploads/`, `move/uploads/`) validate file extensions, randomize filenames, and include dedicated `.htaccess` rules disabling server-side script execution (`php_flag engine off`).
- **HTTP Security Headers:** `.htaccess` applies `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and `X-XSS-Protection`.

---

## 🚀 Continuous Deployment (CI/CD)

The project includes an automated GitHub Actions deployment workflow at `.github/workflows/deploy.yml`.

### How It Works:
1. When you commit and push changes to the `main` branch on GitHub:
   ```bash
   git add .
   git commit -m "Update feature"
   git push origin main
   ```
2. GitHub Actions automatically connects to your hosting server via secure FTPS (`ftpupload.net`).
3. Only changed files are synchronized directly into `htdocs/`.
4. **The website stays live and working seamlessly with zero downtime while updates roll out.**

### GitHub Secrets Required:
To enable automated deployment on GitHub, configure these in **Repository Settings → Secrets and variables → Actions**:
- `FTP_USERNAME`: `if0_41679582`
- `FTP_PASSWORD`: *Your InfinityFree Account Password*

---

## 💻 Local Setup Guide (XAMPP)

1. Clone or place this repository inside your XAMPP `htdocs` directory:
   ```bash
   git clone https://github.com/RahulRaut-9158/drifter-smart-transport.git C:/xampp/htdocs/Drifter
   ```
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/` and import `db_setup.sql`.
4. Open `http://localhost/Drifter/` in your browser.

---

## 🌐 Free Production Hosting Setup (InfinityFree)

1. Sign up on [InfinityFree](https://www.infinityfree.com/) and create a free account.
2. In cPanel → **MySQL Databases**, create database `if0_41679582_drifter`.
3. Open **phpMyAdmin** for that database and import `db_setup_infinityfree.sql`.
4. Enter your InfinityFree account password in `config.php` (or `.env`).
5. Upload files to `htdocs/` via FTP or let GitHub Actions deploy automatically.
