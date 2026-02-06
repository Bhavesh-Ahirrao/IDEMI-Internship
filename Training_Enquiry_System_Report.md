# Training Enquiry, Admission & Batch Management System

## Module 1: Requirement Analysis & System Design
**Duration:** 1–2 Days

### 1.1 Overview and Workflow Study
The initial phase of the project focused on a comprehensive analysis of the training department’s operational workflow. The objective was to understand the end-to-end process flow, commencing from the initial student enquiry to final admission, batch allocation, fee tracking, and post-course follow-up.

This requirement gathering involved studying existing manual procedures to identify bottlenecks and areas for automation. Key stages identified included:
1.  **Enquiry Handling:** capturing lead details from prospective students.
2.  **Counseling & Conversion:** Tracking follow-ups and converting enquiries into admissions.
3.  **Batch Allocation:** Assigning students to appropriate batches based on course preference and availability.
4.  **Fee Management:** monitoring installment payments and outstanding dues.

### 1.2 Data Field Identification
Based on the workflow analysis, the required data elements were categorized into four primary domains to ensure structured data management:

*   **Enquiry Details:** Student Name, Contact Number, Email ID, Qualification, Course Interested, Source of Enquiry, Status (New/Follow-up/Converted/Closed).
*   **Admission Details:** Date of Admission, Enrolment Number, Course Finalized, Total Fees, Discount Applied, Net Fees.
*   **Fees Management:** Payment Mode, Installment Dates, Amount Paid, Receipt Number, Balance Due.
*   **Batch Details:** Batch Code, Trainer Name, Start Date, Timings, Batch Status (Ongoing/Completed).

### 1.3 System Design & Database Structure
To provide a lightweight yet collaborative backend solution, **Google Sheets** was selected as the database storage system. The schema was designed to minimize redundancy and maintain data integrity. The structure comprises three core sheets:

1.  **Enquiry Sheet:** Acts as the primary repository for all incoming leads. It logs every form submission with timestamps.
2.  **Admission Sheet:** Stores records of converted students, linking back to their original enquiry where applicable.
3.  **Batch Master Sheet:** Maintains reference data for available courses, batch schedules, and trainer allocations.

### 1.4 Unique Identifier Logic
To uniquely identify records and facilitate efficient retrieval, specific formatting rules were defined:

*   **Enquiry ID:** Generated automatically upon form submission (e.g., `ENQ-YYYY-XXXX`, where `XXXX` is a sequential number).
*   **Enrolment Number:** Assigned upon admission (e.g., `STU-COURSE-YYYY-XXXX`) to track students throughout complete lifecycle.

### 1.5 Module 1 Deliverables

#### A. Requirement Summary
The system must support the complete lifecycle of a student from initial enquiry to course completion. It requires a centralized database (Google Sheets) to ensure data consistency and accessibility. The key functional requirements include:
*   **Enquiry Management:** Ability to capture and store student enquiries via a web form.
*   **Admission Processing:** Converting enquiries to admissions and generating unique Student IDs.
*   **Batch & Fee Tracking:** assigning students to batches and tracking fee payments.

#### B. Data Flow Diagram (DFD)
The following Level-0 DFD illustrates the high-level flow of information:

```mermaid
graph TD
    Student[Student/Candidate] -->|Submits Enquiry Form| WebSystem[Enquiry System]
    WebSystem -->|Validates Data| Script[Google Apps Script]
    Script -->|Generates Enquiry ID| DB[(Google Sheets Database)]
    Admin[Training Admin] -->|Reviews Enquiries| DB
    Admin -->|Assigns Batch & Confirms Admission| DB
    DB -->|Stores Admission Data| Admin
```

#### C. Google Sheet Schema
The backend database consists of the following structured sheets:

**1. Enquiry Sheet**
| Column Name | Data Type | Description |
| :--- | :--- | :--- |
| Timestamp | DateTime | Auto-recorded time of submission |
| Enquiry ID | String | Unique Key (e.g., ENQ-2024-001) |
| Full Name | String | Name of the candidate |
| Email | String | Contact email |
| Phone | String | Contact number |
| Course | String | Selected course |
| Preferred Batch | String | Preferred timing |
| Status | String | Default: 'New' |

**2. Admission Sheet**
| Column Name | Data Type | Description |
| :--- | :--- | :--- |
| Enrolment No | String | Unique Key (e.g., STU-PY-2024-001) |
| Enquiry ID | String | Foreign Key linking to Enquiry Sheet |
| Name | String | Student Name |
| Admission Date | Date | Date of fee payment |
| Total Fees | Number | Total course fee |
| Paid Amount | Number | Amount paid so far |
| Balance | Number | Remaining fees |

**3. Batch Master Sheet**
| Column Name | Data Type | Description |
| :--- | :--- | :--- |
| Batch Code | String | Unique Batch ID |
| Course Name | String | Name of the course |
| Trainer | String | Assigned Trainer |
| Start Date | Date | Batch start date |
| Timings | String | e.g., 10:00 AM - 12:00 PM |

---

## Module 2: Enquiry Form & Google Sheets Integration
**Duration:** 2–3 Days

### 2.1 Online Training Enquiry Form Development
This module focused on the development of a user-friendly, web-based enquiry form designed to capture essential student information efficiently. The interface was built to be responsive and accessible.

**Key Data Fields:**
*   **Personal Information:** Full Name, Email Address, Phone Number.
*   **Academic Interest:** Course Selection (dropdown), Preferred Batch Timing (Morning/Afternoon/Evening).
*   **Comments/Query:** Optional text area for specific questions.

### 2.2 Functional Implementation
*   **Dynamic Selection:** The Course and Batch fields were implemented as dropdown menus to standardize input and reduce data entry errors.
*   **Form Validation:** Client-side validation was enforced to ensure:
    *   Mandatory fields are not left blank.
    *   Phone numbers follow standard formats.
    *   Email addresses are valid.

### 2.3 Backend Integration with Google Sheets
A script-based integration (using Google Apps Script or compatible APIs) was established to connect the frontend web form with the Google Sheets backend.
*   **Real-time Data Storage:** Upon clicking "Submit", data is instantly transmitted and appended as a new row in the *Enquiry Sheet*.
*   **Auto-Generation of IDs:** The backend logic triggers a function to generate a unique **Enquiry ID** for the new record, ensuring no duplicates exist.

### 2.4 Module 2 Deliverables
*   **Functional Enquiry Form:** A deployed and accessible web form capable of accepting user inputs.
*   **Google Sheets Integration:** Verified successful data transfer from the web interface to the Google Sheet with correct field mapping and ID generation.

---

## Module 3: Admin Dashboard & System Logic
**Duration:** 3–4 Days

### 3.1 Overview
The **Admin Dashboard** serves as the central control hub for the training department. It bridges the gap between the initial data collection (Google Sheets) and the formal admission process (Local Database). The system employs a **Hybrid Database Architecture** to leverage the flexibility of cloud sheets for enquiry collection and the robustness of MySQL for transactional data (admissions and fees).

### 3.2 Key Features
1.  **Hybrid Data Synchronization:**
    *   **Source 1 (Google Sheets):** Fetches raw enquiries directly from the online form via Google Apps Script API.
    *   **Source 2 (Local MySQL):** Stores processed enquiries and admitted students.
    *   **Deduplication Logic:** The system automatically checks for duplicate records by comparing `Enquiry ID` across both sources, ensuring a unified view.

2.  **Enquiry Management:**
    *   **Status Tracking:** Admins can update statuses (New → Pending → Admitted → Not Interested).
    *   **Sorting & Filtering:** Enquiries are sorted by date (newest first) to prioritize recent leads.
    *   **Details View:** A "View Details" modal provides a comprehensive look at candidate data, including photos and signatures fetched from Google Drive.

3.  **Admission & Batch Management:**
    *   **Promotion Logic:** When an enquiry status is changed to "Admitted", the system automatically:
        1.  Copies the record from the temporary list to the permanent `enquiries` table in MySQL.
        2.  Generates a unique **Enrolment Number** (e.g., `STU-2024-B1-05`).
        3.  Creates a corresponding financial record in the `admissions` table.
    *   **Fee Tracking:** Monitors `Total Fees`, `Paid Amount`, and `Balance`. Status badges (`Paid`, `Unpaid`, `Partial`) provide quick visual indicators of financial standing.

### 3.3 Database Schema (Local MySQL)
The local database handles the critical data requiring referential integrity.

**1. Table: `enquiries` (Processed Records)**
| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | INT (PK) | Auto-incrementing primary key |
| `enquiry_id` | VARCHAR | Unique ID from Google Sheets |
| `full_name` | VARCHAR | Applicant Name |
| `status` | ENUM | 'New', 'Pending', 'Admitted', 'Not Interested' |
| `submission_date` | DATE | Date of initial enquiry |
| `enrollment_no` | VARCHAR | Assigned upon admission |

**2. Table: `admissions` (Financial Records)**
| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | INT (PK) | Unique Transaction ID |
| `enrolment_no` | VARCHAR | Unique Student ID |
| `enquiry_id` | VARCHAR | Foreign Key to Enquiries |
| `total_fees` | DECIMAL | Total course fee |
| `paid_fees` | DECIMAL | Amount received |
| `fee_status` | ENUM | 'Paid', 'Partial', 'Unpaid' |

### 3.4 Module 3 Deliverables
*   **Admin Dashboard UI:** A glassmorphism-styled interface with tabs for "Enquiries" and "Admissions".
*   **Sync Engine:** PHP-based logic (`admin_api.php`) to fetch, merge, and display data from disparate sources.
*   **Status Workflow:** Functional buttons to update status and trigger the admission process.

---

## Module 4: Authentication & Security Access
**Duration:** 1–2 Days

### 4.1 Access Control
To prevent unauthorized modification of sensitive student data, the system implements a secure authentication layer.

*   **Role-Based Access:** Only authorized personnel (Admins/Staff) can access the dashboard.
*   **Session Management:** Uses PHP Sessions (`session_start()`) to persist login state. Unauthenticated attempts to access `admin_dashboard.php` are redirected to the login page.

### 4.2 Security Measures
1.  **Password Hashing:** User passwords are not stored in plain text. (Note: Production implementation recommends `password_hash()` and `password_verify()`).
2.  **Input Sanitization:** All incoming data from forms (Login, Status Update) is sanitized to prevent Cross-Site Scripting (XSS).
3.  **Prepared Statements:** Database interactions use **PDO Prepared Statements** to eliminate the risk of SQL Injection attacks.

### 4.3 Module 4 Deliverables
*   **Login Page:** Secure entry point with validation for username/password.
*   **Signup Page:** Registration interface for new staff members.
*   **Logout Functionality:** Securely destroys the session to prevent session hijacking.
---

## Module 5: Real-time Communication & Follow-up Automation
**Duration:** 2–3 Days

### 5.1 Communication Engine
A centralized communication layer (`communications.php`) was implemented to handle outgoing notifications via multiple channels. This ensures that the system can reach students effectively through their preferred medium.
*   **Email Integration:** Utilizes Google Apps Script as a proxy to send professional emails via the institution's Gmail account.
*   **SMS Integration:** Connected to the Fast2SMS API gateway for instant mobile notifications.

### 5.2 Automated Follow-up Alerts
To maximize enquiry conversion, an automated follow-up system was developed:
*   **Overdue Detection:** The `followup_alerts.php` script scans the database daily to identify enquiries that haven't been contacted by their `next_follow_up_date`.
*   **Automated Dispatch:** For each identified record, the system automatically triggers an email/SMS reminder, logs the action in `communication_log.txt`, and increments the `follow_up_count`.

---

## Module 6: Final Integration & Verification
**Duration:** 1–2 Days

### 6.1 End-to-End Workflow Verification
The final phase involved rigorous testing of the integrated system to ensure data consistency across the hybrid architecture.

| Feature | Scenario | Status |
| :--- | :--- | :--- |
| **Enquiry Flow** | Web form submission → Google Sheets sync | ✅ Verified |
| **Data Promotion** | Update Google record to 'Admitted' → Local MySQL sync | ✅ Verified |
| **Student Portal** | Enquiry ID verification → Registration Page access | ✅ Verified |
| **Admission Flow** | Registration completion → Fee payment → Status Update | ✅ Verified |
| **Batch Allocation** | Full payment → Automated assignment to open batch | ✅ Verified |
| **Alert System** | Manual/Automated follow-up triggers | ✅ Verified |

### 6.2 Project Handover & Maintenance
*   **Configuration:** Centralized `config.php` for easy API key and URL management.
*   **Database Setup:** Included `database_setup.sql` and `setup_courses.php` for rapid environment deployment.
*   **Logging:** Maintenance of `communication_log.txt` and `promotion_error.log` for system health monitoring.
