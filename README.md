# TCC Treasury System

**Development of an Institutional Financial Transaction Management System for Managing Student Transactions in the Treasury Department** — Talisay City College.

A semi-automated system with a centralized database for recording, tracking and retrieving student financial transactions, verifying clearance and generating financial reports (all printable as PDF). It replaces the manual records / Excel files of the Treasury Office.

## Setup (XAMPP)

1. Start **Apache** and **MySQL** in XAMPP.
2. Check `config/env.php` (defaults: database `tcc_treasury_system`, user `root`, no password).
3. Create the database and demo data:
   ```
   C:\xampp\php\php.exe database\install.php
   ```
   Options: `--fresh` (drop and recreate everything), `--no-demo` (only the admin account and settings, no sample data).
4. Open <http://localhost/treasury-system-tcc/>

## Demo logins

| Role | Username | Password |
|------|----------|----------|
| Administrator | `admin` | `admin123` |
| Treasury | `treasury` (or `cashier`) | `treasury123` |
| Student | Student No., e.g. `2025-00101` | `student123` |

Change these before real use (Admin › Treasury & Admin Staff / Students › Password).

## The three dashboards

- **Administrator** — oversight of the whole system: collections, receivables, recent activity; manages student and staff accounts, courses, school terms, fee types, announcements, office settings and the activity log. Has read-only access to transactions, balances and reports (it cannot post or void money — separation of duties).
- **Treasury** — manages the balances: accepts payments (auto-numbered Official Receipts), assesses fees (one student or a whole course/year), adds discounts, voids receipts with a reason, verifies and issues clearances, and produces financial reports.
- **Student** — sees only their own balance, statement of account, payment history/receipts and clearance status, with PDF downloads.

## Rules the system enforces

- Balance = previous balances + assessed − discounts − posted payments; it is calculated, never typed in.
- OR numbers are unique and sequential; receipts are never deleted — a void keeps the record and the reason.
- A clearance can only be issued when the balance is zero (term assessed); it is revoked automatically if a balance reappears.
- Every action is written to the activity log; every form is CSRF-protected; accounts lock after 5 failed sign-ins in 15 minutes.

## Stack

PHP 8.2 (own lightweight MVC, same architecture as the TCC grading system), MySQL/MariaDB with PDO, no Composer and no CDN. PDFs are produced by a built-in dependency-free PDF writer (`app/Services/Pdf`).
