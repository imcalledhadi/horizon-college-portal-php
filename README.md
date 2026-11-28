# Horizon College Portal - Role-Based Academic Management System 🎓

A multi-role **Academic & Campus Management Portal** built with **PHP (PDO)** and **MySQL**, supporting **Admin**, **Faculty**, **Student**, **Parent**, and **Online Admissions** workflows.

## ✨ Modules

- **Admin Portal (`admin.php`):** Manage students, faculty, courses, admissions, and system resets.
- **Faculty Portal (`faculty.php`):** Course management, grading, and attendance tracking.
- **Student Portal (`student.php`):** Academic records, schedules, and portal dashboard.
- **Parent Portal (`parent.php`):** Student progress and fee/attendance visibility.
- **Admissions (`admission.php`):** Online student admission application & automated SMTP email notifications (`mailer.php`).

## 🛠️ Tech Stack & Versions

- **Backend:** **PHP `8.2.12`** (PDO with prepared statements)
- **Database:** **MariaDB `10.4.32`** / MySQL (dumped via phpMyAdmin `5.2.1`, `portal_database.sql`)
- **Email:** Configurable SMTP (`mail_config.php`)

## 🚀 Setup

1. Create a MySQL database `portal_database` and import `portal_database.sql`.
2. Update `db.php` and `mail_config.php` with your local/production database and SMTP credentials.
3. Serve via Apache/XAMPP or `php -S localhost:8000`.

## 🖼️ Screenshots

| Portal Login / Home | Admin / Faculty Dashboard | Student / Parent View |
| :---: | :---: | :---: |
| ![Portal 1](screenshots/Screenshot%202026-11-28%20203020.png) | ![Portal 2](screenshots/Screenshot%202026-11-28%20203501.png) | ![Portal 3](screenshots/Screenshot%202026-11-28%20203541.png) |

## 👤 Author

- **Muhammad Abdul Hadi** - [Portfolio](https://abdulhadi-portfolio.web.app/) · [GitHub](https://github.com/imcalledhadi) · [LinkedIn](https://www.linkedin.com/in/imcalledhadi/)
