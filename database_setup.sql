-- Database: training_system
CREATE DATABASE IF NOT EXISTS training_system;
USE training_system;

-- Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('admin', 'staff') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Batches Table (Needs to exist before enquiries if we want foreign keys, though usually we keep it flexible)
CREATE TABLE IF NOT EXISTS batches (
    batch_id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    time_slot VARCHAR(100) NOT NULL,
    max_trainees INT DEFAULT 20,
    total_enrolled INT DEFAULT 0,
    status ENUM('Open', 'Full', 'Completed') DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Enquiries Table
CREATE TABLE IF NOT EXISTS enquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enquiry_id VARCHAR(50) NOT NULL UNIQUE,
    enrollment_no VARCHAR(50) UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    first_name VARCHAR(50),
    middle_name VARCHAR(50),
    surname VARCHAR(50),
    father_name VARCHAR(100),
    mother_name VARCHAR(100),
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    phone_home VARCHAR(15),
    dob DATE,
    gender ENUM('Male', 'Female', 'Other'),
    qualification VARCHAR(100),
    course VARCHAR(100),
    preferred_timing VARCHAR(100),
    category VARCHAR(20),
    address TEXT,
    reference VARCHAR(255),
    identity_doc VARCHAR(100),
    training_objective VARCHAR(255),
    status ENUM('New', 'Pending', 'Admitted', 'Not Interested') DEFAULT 'New',
    batch_id INT,
    submission_date DATE,
    photo_path VARCHAR(255),
    signature_path VARCHAR(255),
    is_direct_registration TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (batch_id) REFERENCES batches(batch_id) ON DELETE SET NULL
);

-- Admissions Table (Fee Tracking)
CREATE TABLE IF NOT EXISTS admissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrolment_no VARCHAR(50) NOT NULL UNIQUE,
    enquiry_id VARCHAR(50),
    student_name VARCHAR(100),
    admission_date DATE,
    total_fees DECIMAL(10, 2) DEFAULT 0.00,
    paid_fees DECIMAL(10, 2) DEFAULT 0.00,
    fee_status ENUM('Paid', 'Unpaid', 'Partial') DEFAULT 'Unpaid',
    is_registered TINYINT(1) DEFAULT 0,
    UNIQUE (enquiry_id),
    FOREIGN KEY (enquiry_id) REFERENCES enquiries(enquiry_id) ON DELETE CASCADE
);

-- Default Admin User (Password: admin123)
INSERT INTO admins (username, password, full_name, role) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin', 'admin')
ON DUPLICATE KEY UPDATE username=username;
