-- ==================================================
-- DATABASE: exdoubts_edu
-- ==================================================
DROP DATABASE IF EXISTS exdoubts_edu;

CREATE DATABASE exdoubts_edu CHARACTER
SET
    utf8mb4 COLLATE utf8mb4_unicode_ci;

USE exdoubts_edu;

-- ==================================================
-- TABLE: academic_years
-- ==================================================
CREATE TABLE
    academic_years (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(50) NOT NULL,
        start_date DATE,
        end_date DATE,
        is_active TINYINT DEFAULT 0,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: settings
-- ==================================================
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,

    -- Dynamic key-value
    setting_key   VARCHAR(150) NOT NULL UNIQUE,
    setting_value TEXT NULL,

    -- Optional grouping (future use)
    setting_group VARCHAR(100) DEFAULT 'general',

    -- Status flags
    is_active  TINYINT(1) DEFAULT 1,
    is_deleted TINYINT(1) DEFAULT 0,

    -- Audit fields
    created_by INT NULL,
    updated_by INT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE = InnoDB;


-- ==================================================
-- TABLE: roles
-- ==================================================
CREATE TABLE
    roles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) UNIQUE NOT NULL,
        permissions JSON,
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: staff
-- ==================================================
CREATE TABLE
    staff (
        id INT AUTO_INCREMENT PRIMARY KEY,
        role_id INT NOT NULL,
        staff_code VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE,
        mobile VARCHAR(15),
        dob DATE,
        gender ENUM ('Male', 'Female', 'Other'),
        father_name VARCHAR(100),
        mother_name VARCHAR(100),
        qualification VARCHAR(100),
        experience_years INT,
        joining_date DATE,
        govt_id_type VARCHAR(30),
        govt_id_number VARCHAR(50),
        address TEXT,
        photo VARCHAR(255),
        password VARCHAR(255) NOT NULL,
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (role_id) REFERENCES roles (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: staff_attendance
-- ==================================================
CREATE TABLE
    staff_attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        staff_id INT NOT NULL,
        attendance_date DATE NOT NULL,
        status ENUM ('Present', 'Absent', 'Late', 'Half Day', 'Leave'),
        check_in_time TIME,
        check_out_time TIME,
        remark VARCHAR(255),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (staff_id) REFERENCES staff (id),
        UNIQUE KEY uniq_staff_att (staff_id, attendance_date)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: classes
-- ==================================================
CREATE TABLE
    classes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_name VARCHAR(50) NOT NULL,
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: sections
-- ==================================================
CREATE TABLE
    sections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        section_name VARCHAR(20) NOT NULL,
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (class_id) REFERENCES classes (id),
        UNIQUE KEY uniq_section (class_id, section_name)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: subjects
-- ==================================================
CREATE TABLE
    subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        subject_name VARCHAR(100) NOT NULL,
        subject_code VARCHAR(20),
        type ENUM ('Theory', 'Practical') DEFAULT 'Theory',
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: class_subjects
-- ==================================================
CREATE TABLE
    class_subjects (
        id INT AUTO_INCREMENT PRIMARY KEY,
        class_id INT NOT NULL,
        subject_id INT NOT NULL,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (class_id) REFERENCES classes (id),
        FOREIGN KEY (subject_id) REFERENCES subjects (id),
        UNIQUE KEY uniq_class_subject (class_id, subject_id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: timetables
-- ==================================================
CREATE TABLE
    timetables (
        id INT AUTO_INCREMENT PRIMARY KEY,
        academic_year_id INT NOT NULL,
        class_id INT NOT NULL,
        section_id INT NOT NULL,
        subject_id INT NOT NULL,
        staff_id INT NOT NULL,
        day_name ENUM (
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday'
        ),
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        room_number VARCHAR(20),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (academic_year_id) REFERENCES academic_years (id),
        FOREIGN KEY (class_id) REFERENCES classes (id),
        FOREIGN KEY (section_id) REFERENCES sections (id),
        FOREIGN KEY (subject_id) REFERENCES subjects (id),
        FOREIGN KEY (staff_id) REFERENCES staff (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: guardians
-- ==================================================
CREATE TABLE
    guardians (
        id INT AUTO_INCREMENT PRIMARY KEY,
        father_name VARCHAR(100),
        father_mobile VARCHAR(15),
        father_occupation VARCHAR(100),
        mother_name VARCHAR(100),
        mother_mobile VARCHAR(15),
        mother_occupation VARCHAR(100),
        guardian_name VARCHAR(100),
        guardian_mobile VARCHAR(15),
        guardian_occupation VARCHAR(100),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: students
-- ==================================================
CREATE TABLE
    students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        guardian_id INT,
        admission_no VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        father_name VARCHAR(100),
        mother_name VARCHAR(100),
        dob DATE,
        gender ENUM ('Male', 'Female', 'Other'),
        religion VARCHAR(50),
        category VARCHAR(50),
        email VARCHAR(100),
        mobile VARCHAR(15),
        govt_id_type VARCHAR(30),
        govt_id_number VARCHAR(50),
        blood_group VARCHAR(10),
        photo VARCHAR(255),
        password VARCHAR(255),
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (guardian_id) REFERENCES guardians (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: student_sessions
-- ==================================================
CREATE TABLE
    student_sessions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        academic_year_id INT NOT NULL,
        class_id INT NOT NULL,
        section_id INT NOT NULL,
        roll_no VARCHAR(20),
        promotion_status ENUM ('Studying', 'Promoted', 'Failed') DEFAULT 'Studying',
        is_active TINYINT DEFAULT 1,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students (id),
        FOREIGN KEY (academic_year_id) REFERENCES academic_years (id),
        FOREIGN KEY (class_id) REFERENCES classes (id),
        FOREIGN KEY (section_id) REFERENCES sections (id),
        UNIQUE KEY uniq_student_year (student_id, academic_year_id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: student_attendance
-- ==================================================
CREATE TABLE
    student_attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_session_id INT NOT NULL,
        attendance_date DATE NOT NULL,
        status ENUM (
            'Present',
            'Absent',
            'Late',
            'Half Day',
            'Holiday'
        ),
        remark VARCHAR(255),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_session_id) REFERENCES student_sessions (id),
        FOREIGN KEY (created_by) REFERENCES staff (id),
        UNIQUE KEY uniq_student_att (student_session_id, attendance_date)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: exams
-- ==================================================
CREATE TABLE
    exams (
        id INT AUTO_INCREMENT PRIMARY KEY,
        academic_year_id INT NOT NULL,
        name VARCHAR(100) NOT NULL,
        start_date DATE,
        end_date DATE,
        is_active TINYINT DEFAULT 1,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (academic_year_id) REFERENCES academic_years (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: exam_schedules
-- ==================================================
CREATE TABLE
    exam_schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        exam_id INT NOT NULL,
        class_id INT NOT NULL,
        subject_id INT NOT NULL,
        exam_date DATE,
        start_time TIME,
        duration_minutes INT,
        max_marks DECIMAL(5, 2),
        pass_marks DECIMAL(5, 2),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (exam_id) REFERENCES exams (id),
        FOREIGN KEY (class_id) REFERENCES classes (id),
        FOREIGN KEY (subject_id) REFERENCES subjects (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: marks
-- ==================================================
CREATE TABLE
    marks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        exam_schedule_id INT NOT NULL,
        student_session_id INT NOT NULL,
        obtained_marks DECIMAL(5, 2),
        remark VARCHAR(100),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (exam_schedule_id) REFERENCES exam_schedules (id),
        FOREIGN KEY (student_session_id) REFERENCES student_sessions (id),
        UNIQUE KEY uniq_marks (exam_schedule_id, student_session_id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: fee_groups
-- ==================================================
CREATE TABLE
    fee_groups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100),
        description TEXT,
        is_active TINYINT DEFAULT 1,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP -- Correction: removed extra comma before closing bracket
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: fee_masters
-- ==================================================
CREATE TABLE
    fee_masters (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fee_group_id INT,
        class_id INT,
        academic_year_id INT,
        amount DECIMAL(10, 2),
        due_date DATE,
        is_active TINYINT DEFAULT 1,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (fee_group_id) REFERENCES fee_groups (id),
        FOREIGN KEY (class_id) REFERENCES classes (id),
        FOREIGN KEY (academic_year_id) REFERENCES academic_years (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: fee_collections
-- ==================================================
CREATE TABLE
    fee_collections (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_session_id INT,
        fee_master_id INT,
        discount DECIMAL(10, 2) DEFAULT 0,
        fine DECIMAL(10, 2) DEFAULT 0,
        paid_amount DECIMAL(10, 2) DEFAULT 0,
        status ENUM ('Unpaid', 'Partial', 'Paid'),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_session_id) REFERENCES student_sessions (id),
        FOREIGN KEY (fee_master_id) REFERENCES fee_masters (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: fee_payments
-- ==================================================
CREATE TABLE
    fee_payments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fee_collection_id INT,
        amount_paid DECIMAL(10, 2),
        payment_mode ENUM ('Cash', 'Cheque', 'Online', 'UPI'),
        transaction_id VARCHAR(100),
        payment_date DATE,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (fee_collection_id) REFERENCES fee_collections (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: books
-- ==================================================
CREATE TABLE
    books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(200),
        author VARCHAR(100),
        isbn VARCHAR(50),
        quantity INT DEFAULT 1,
        rack_number VARCHAR(20),
        is_active TINYINT DEFAULT 1,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP -- Correction: removed extra comma before closing bracket
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: book_issues
-- ==================================================
CREATE TABLE
    book_issues (
        id INT AUTO_INCREMENT PRIMARY KEY,
        book_id INT,
        student_session_id INT,
        issue_date DATE,
        due_date DATE,
        return_date DATE,
        status ENUM ('Issued', 'Returned', 'Lost'),
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (book_id) REFERENCES books (id),
        FOREIGN KEY (student_session_id) REFERENCES student_sessions (id)
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: religions
-- ==================================================
CREATE TABLE
    religions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) UNIQUE NOT NULL,
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP -- Correction: removed extra comma before closing bracket
    ) ENGINE = InnoDB;

-- ==================================================
-- TABLE: categories
-- ==================================================
CREATE TABLE
    categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) UNIQUE NOT NULL,
        is_active TINYINT DEFAULT 1,
        is_deleted TINYINT DEFAULT 0,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP -- Correction: removed extra comma before closing bracket
    ) ENGINE = InnoDB;

-- ==================================================
-- DUMMY TABLES FOR FOREIGN KEYS (Required for student_details)
-- ==================================================
-- Correction: Added transport_routes and hostels tables because they were being referenced by student_details
CREATE TABLE
    transport_routes (id INT AUTO_INCREMENT PRIMARY KEY) ENGINE = InnoDB;

CREATE TABLE
    hostels (id INT AUTO_INCREMENT PRIMARY KEY) ENGINE = InnoDB;

-- ==================================================
-- TABLE: student_details
-- ==================================================
CREATE TABLE
    student_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL UNIQUE,
        height_cm DECIMAL(5, 2),
        weight_kg DECIMAL(5, 2),
        identification_mark TEXT,
        medical_history TEXT,
        current_address TEXT,
        current_city VARCHAR(100),
        current_state VARCHAR(100),
        current_pincode VARCHAR(10),
        permanent_address TEXT,
        permanent_city VARCHAR(100),
        permanent_state VARCHAR(100),
        permanent_pincode VARCHAR(10),
        previous_school_name VARCHAR(200),
        previous_class_name VARCHAR(50),
        previous_academic_year VARCHAR(20),
        tc_number VARCHAR(50),
        tc_date DATE,
        bank_account_no VARCHAR(50),
        bank_ifsc VARCHAR(20),
        bank_name VARCHAR(100),
        route_id INT,
        hostel_id INT,
        created_by INT,
        updated_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
        FOREIGN KEY (route_id) REFERENCES transport_routes (id),
        FOREIGN KEY (hostel_id) REFERENCES hostels (id),
        FOREIGN KEY (created_by) REFERENCES staff (id),
        FOREIGN KEY (updated_by) REFERENCES staff (id)
    ) ENGINE = InnoDB;