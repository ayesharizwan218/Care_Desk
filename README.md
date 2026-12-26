# CareDesk Hospital Management System

## Run with XAMPP (PHP 8+)
1. Copy `hospital_management` into your XAMPP `htdocs` directory (this installation uses `D:\xampp\htdocs\`).
2. Start Apache and MySQL.
3. Open http://localhost/phpmyadmin, Import, choose `database/database.sql`.
4. Open http://localhost/hospital_management/

Database settings are in `config/database.php`. Internet is needed for Bootstrap, icons and charts.

## Logins (password for all: Hospital@123)
admin@hms.test, doctor@hms.test, receptionist@hms.test, pharmacist@hms.test, laboratory@hms.test
Change these before any real use.

## Python practical
    cd practice
    python main.py

## Structure
config/ database, includes/ shared parts and module definitions, module.php all record screens,
index.php role dashboards, database/, uploads/, practice/

## Reports
Open a module, search a date (2026-12-26) or month (2026-12), then Print or CSV.

## Limits
- One shared module screen replaces separate role folders.
- Bill charges are columns (no bill_items); lab results are stored in lab_requests (no lab_results).
- Notifications are live dashboard counts, not a stored table.
- Bill charges are typed in, not pulled from pharmacy, lab or admissions.
- No separate patient/doctor profile pages, self-registration or doctor performance summary.
- Doctors see all patients' records. Double booking blocks the same exact time only.
- Coursework/demo build: not audited for real patient data.
