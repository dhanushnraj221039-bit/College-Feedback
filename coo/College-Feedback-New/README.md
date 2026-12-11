# College Feedback Management System (`College-Feedback-New`)

A complete, responsive, core PHP & MySQL prototype for collecting, managing, and analyzing college course and faculty feedback with separate Student and Administrator portals.

## Technology Stack

- **Frontend:** HTML5, CSS3 (custom Blue & White Academic Theme), Vanilla JavaScript
- **Backend:** Core PHP 8.2+ (PDO with Prepared Statements, `password_hash()` / `password_verify()`, CSRF protection, strict session isolation)
- **Database:** MySQL / MariaDB (`college_feedback_new`)
- **Local Server:** XAMPP (Apache + MariaDB/MySQL)

---

## Demo Login Credentials

### Administrator Portal
- **URL:** `http://localhost/College-Feedback-New/admin/login.php`
- **Username:** `admin` (or Email: `admin@apextech.edu`)
- **Password:** `Admin@123`

### Student Portal
- **URL:** `http://localhost/College-Feedback-New/student/login.php`
- **Password for all sample students:** `Student@123`
- **Sample Students:**
  | Roll Number | Student Name | Department | Semester | Status |
  |---|---|---|---|---|
  | `24CSE001` | Aarav Mehta | CSE | 5 | 0 submitted (ideal for live demo) |
  | `24CSE002` | Diya Patel | CSE | 5 | 1 pre-loaded demo sample (`CS501`) |
  | `24ECE001` | Rohan Verma | ECE | 5 | 0 submitted (ideal for live demo) |
  | `24ECE002` | Sneha Iyer | ECE | 3 | 1 pre-loaded demo sample (`EC301`) |

> **Note on Sample Feedback Data:** Any pre-seeded feedback rows in `database/college_feedback_new.sql` have `is_demo = 1` and are visibly tagged **Demo Sample** in the Admin Dashboard, Submitted Feedback Explorer, and Reports so demonstration data is never mistaken for real student submissions.

---

## XAMPP Setup Instructions

1. **Start XAMPP Services:**
   Open **XAMPP Control Panel** and start **Apache** and **MySQL**.

2. **Project Folder Placement:**
   Ensure the project folder `College-Feedback-New` is located in `C:\xampp\htdocs\College-Feedback-New` (a matching copy is also kept in your workspace folder).

3. **Create & Seed the Database:**
   - Open **phpMyAdmin** (`http://localhost/phpmyadmin`) or run via MySQL CLI.
   - Import `database/college_feedback_new.sql` (this creates database `college_feedback_new`, all 9 normalized tables with foreign keys, and the sample seed data).

   Or via command prompt:
   ```cmd
   C:\xampp\mysql\bin\mysql.exe -u root < "C:\xampp\htdocs\College-Feedback-New\database\college_feedback_new.sql"
   ```

4. **Database Connection Config (`config/database.php`):**
   Default XAMPP settings are pre-configured:
   - Host: `127.0.0.1` (Port `3306`)
   - Database: `college_feedback_new`
   - User: `root`
   - Password: `""` (empty)

5. **Open in Browser:**
   - Main Landing Page: `http://localhost/College-Feedback-New/`
   - Student Login: `http://localhost/College-Feedback-New/student/login.php`
   - Admin Login: `http://localhost/College-Feedback-New/admin/login.php`

---

## Features Implemented

### Student Portal
1. **Student Login & Logout:** Roll Number or Email + Bcrypt password authentication.
2. **Student Dashboard:** Personalized greeting, completion progress bar, assigned semester subjects, and receipt history.
3. **Subject & Faculty Selection:** Filter by department/semester, quick dropdown selector, or visual course cards showing assigned faculty.
4. **Feedback Form:** Interactive 1–5 rating cards across configurable parameters (Subject Knowledge, Communication Skills, Teaching Method, Time Management, Doubt Clarification, Overall Performance) with live average calculation and optional comments.
5. **Duplicate Prevention:** Blocks duplicate evaluations for the same student, subject, faculty, and active feedback period at both PHP transaction and MySQL `UNIQUE KEY` levels.
6. **Submission Confirmation:** Instant receipt view showing confirmation ID, average rating, parameter breakdown, and comments.

### Admin Portal
1. **Dashboard:** Live counts (Students, Faculty, Subjects, Feedback), Faculty Rating Overview, Parameter Averages, and Recent Submissions.
2. **Department Management:** Add, Edit, and Safe-Delete departments.
3. **Student Management:** Search, filter by department/semester, register students, edit profiles/passwords, and delete records.
4. **Faculty Management:** Search, filter, add/edit/delete teaching staff with live subject & rating metrics.
5. **Subject Management:** Map courses to departments, semesters, and faculty with search/filter controls.
6. **Feedback Parameter & Period Management:** Add, edit, reorder, enable/disable parameters, and update the active feedback period.
7. **Submitted Feedback Explorer:** Filter by faculty, subject, department, period, data origin (Live vs Demo), or comment keyword, with full per-parameter inspection.
8. **Feedback Reports:** Faculty-wise & Subject-wise average tables, parameter breakdowns, qualitative comment digest, **Print Feedback Report** (`@media print`), and **Export CSV**.
9. **Change Password & Logout:** Secure password update using `password_verify()` and `password_hash()`.

---

## Project Structure

```text
College-Feedback-New/
├── index.php
├── README.md
├── config/
│   ├── app.php
│   └── database.php
├── database/
│   └── college_feedback_new.sql
├── includes/
│   ├── auth.php
│   ├── functions.php
│   ├── icons.php
│   ├── admin_layout_start.php
│   ├── admin_layout_end.php
│   ├── student_layout_start.php
│   └── student_layout_end.php
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── student/
│   ├── login.php
│   ├── dashboard.php
│   ├── select_feedback.php
│   ├── feedback_form.php
│   ├── confirmation.php
│   └── logout.php
└── admin/
    ├── login.php
    ├── dashboard.php
    ├── departments.php
    ├── students.php
    ├── faculty.php
    ├── subjects.php
    ├── parameters.php
    ├── feedback_list.php
    ├── reports.php
    ├── change_password.php
    └── logout.php
```
