# Training Enquiry, Admission & Batch Management System

A comprehensive, hybrid training management system designed to streamline the student lifecycle—from initial enquiry and counseling to formal admission, fee tracking, and automated batch allocation.

## 🚀 Overview

This system bridges the gap between flexible lead capture and robust academic management. It uses a **Hybrid Architecture** combining **Google Sheets** for real-time enquiry logging and **MySQL** for high-integrity transactional data like admissions and fee payments.

## ✨ Key Features

- **Dynamic Enquiry Form**: Professional, responsive web form with multi-step validation and real-time sync to Google Sheets.
- **Admin Dashboard**: A glassmorphism-inspired interface for managing leads, staff, and admissions.
- **Automated Workflow**:
    - **Status Promotion**: One-click "Promotion" of leads to official student records.
    - **Auto-Allocation**: Intelligent batch assignment based on course preference and capacity.
    - **Fee Tracking**: Real-time monitoring of installments, paid amounts, and outstanding balances.
- **Smart Communication**:
    - Automated follow-up alerts via Email and SMS.
    - Integrated multi-channel communication engine.
- **Student Verification**: Secure "OTP-less" verification system for admitted students to complete their technical registration.
- **Reporting & Printing**: Generate professional, printable admission and enquiry forms with student photos and signatures.

## 🛠️ Technology Stack

- **Frontend**: HTML5, Vanilla CSS3 (Glassmorphism), JavaScript (ES6+)
- **Backend**: PHP 8+, MySQL
- **Integration**: Google Apps Script API, Google Sheets, Fast2SMS Gateway
- **Styling**: Custom CSS Variables (Light/Dark Mode Support)

## 📦 Installation & Setup

### Prerequisites
- Web Server (Apache/Nginx)
- PHP 7.4+
- MySQL Database
- Google Account (for Sheets integration)

### Setup Steps

1. **Clone the Repository**
   ```bash
   git clone https://github.com/[YOUR_USERNAME]/Training-Management-System.git
   cd Training-Management-System
   ```

2. **Database Configuration**
   - Import the `database_setup.sql` file into your MySQL database.
   - Update `db_connect.php` with your database credentials.

3. **Google Sheets Sync**
   - Deploy the provided `Code.gs` script as a Web App in Google Apps Script.
   - Copy the Deployment URL and paste it into `config.php` as `SCRIPT_URL`.

4. **Environment Tweaks**
   - Ensure the `images/uploads/` directory has write permissions.
   - Configure your SMS/Email keys in `communications.php`.

5. **Run Locally**
   ```bash
   php -S localhost:8000
   ```

## 📂 Project Structure

- `/images`: Student photos, signatures, and UI assets.
- `admin_api.php`: Core API handling all dashboard operations.
- `registration.php`: Multi-step student registration portal.
- `communications.php`: Centralized communication engine.
- `followup_alerts.php`: Automated lead follow-up logic.
- `database_setup.sql`: Complete MySQL schema.

## 🛡️ License

Distributed under the MIT License. See `LICENSE` for more information.

---
*Developed during Internship - [Your Name]*
