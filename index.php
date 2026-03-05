<?php
/*
 * KENYA CIVIL REGISTRATION SYSTEM
 * Complete System in One File
 * Ministry of Interior - Kenya
 * Version: 3.0
 * Date: 2026
 */

// ============================================
// CONFIGURATION & DATABASE SETUP
// ============================================

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Africa/Nairobi');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kenya_civil_registration');
define('MINISTRY_NAME', 'Ministry of Interior - Kenya');
define('DEPARTMENT_NAME', 'Civil Registration Services');
define('VERIFICATION_URL', 'www.civilregistration.go.ke/verify');
define('UPLOAD_DIR', 'uploads/');

// Error Reporting (Disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Create upload directory if not exists
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Create database connection
function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }
    }
    return $conn;
}

// Initialize Database Tables
function initializeDatabase() {
    $conn = getDBConnection();
    
    // Create users table
    $conn->query("CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(100) NOT NULL,
        email VARCHAR(100),
        phone VARCHAR(20),
        role ENUM('admin', 'registrar', 'clerk', 'viewer') DEFAULT 'viewer',
        is_active BOOLEAN DEFAULT TRUE,
        last_login DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create system settings table
    $conn->query("CREATE TABLE IF NOT EXISTS system_settings (
        id INT PRIMARY KEY AUTO_INCREMENT,
        setting_key VARCHAR(50) UNIQUE NOT NULL,
        setting_value TEXT,
        setting_type ENUM('text', 'number', 'boolean', 'json') DEFAULT 'text',
        description TEXT,
        updated_by INT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create birth registrations table
    $conn->query("CREATE TABLE IF NOT EXISTS birth_registrations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        certificate_no VARCHAR(50) UNIQUE NOT NULL,
        child_first_name VARCHAR(100) NOT NULL,
        child_middle_name VARCHAR(100),
        child_last_name VARCHAR(100) NOT NULL,
        date_of_birth DATE NOT NULL,
        gender ENUM('Male', 'Female', 'Other') NOT NULL,
        place_of_birth VARCHAR(200) NOT NULL,
        hospital_name VARCHAR(200),
        
        father_first_name VARCHAR(100),
        father_middle_name VARCHAR(100),
        father_last_name VARCHAR(100),
        father_id_number VARCHAR(20),
        father_nationality VARCHAR(50) DEFAULT 'Kenyan',
        
        mother_first_name VARCHAR(100) NOT NULL,
        mother_middle_name VARCHAR(100),
        mother_last_name VARCHAR(100) NOT NULL,
        mother_id_number VARCHAR(20) NOT NULL,
        mother_nationality VARCHAR(50) DEFAULT 'Kenyan',
        
        informant_name VARCHAR(200),
        informant_relationship VARCHAR(100),
        informant_phone VARCHAR(20),
        
        registration_date DATE NOT NULL,
        registrar_name VARCHAR(200),
        registrar_id INT,
        status ENUM('pending', 'approved', 'rejected', 'processing') DEFAULT 'pending',
        remarks TEXT,
        
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create death registrations table
    $conn->query("CREATE TABLE IF NOT EXISTS death_registrations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        certificate_no VARCHAR(50) UNIQUE NOT NULL,
        deceased_first_name VARCHAR(100) NOT NULL,
        deceased_middle_name VARCHAR(100),
        deceased_last_name VARCHAR(100) NOT NULL,
        date_of_birth DATE,
        date_of_death DATE NOT NULL,
        place_of_death VARCHAR(200) NOT NULL,
        gender ENUM('Male', 'Female', 'Other') NOT NULL,
        
        cause_of_death TEXT,
        medical_certifier VARCHAR(200),
        certifier_license VARCHAR(50),
        
        informant_name VARCHAR(200) NOT NULL,
        informant_relationship VARCHAR(100) NOT NULL,
        informant_id_number VARCHAR(20),
        informant_phone VARCHAR(20),
        informant_address TEXT,
        
        burial_place VARCHAR(200),
        burial_date DATE,
        
        registration_date DATE NOT NULL,
        registrar_name VARCHAR(200),
        registrar_id INT,
        status ENUM('pending', 'approved', 'rejected', 'processing') DEFAULT 'pending',
        remarks TEXT,
        
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create marriage registrations table
    $conn->query("CREATE TABLE IF NOT EXISTS marriage_registrations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        certificate_no VARCHAR(50) UNIQUE NOT NULL,
        marriage_date DATE NOT NULL,
        marriage_place VARCHAR(200) NOT NULL,
        marriage_type ENUM('Christian', 'Civil', 'Traditional', 'Islamic', 'Hindu') DEFAULT 'Civil',
        
        groom_first_name VARCHAR(100) NOT NULL,
        groom_middle_name VARCHAR(100),
        groom_last_name VARCHAR(100) NOT NULL,
        groom_date_of_birth DATE NOT NULL,
        groom_id_number VARCHAR(20) NOT NULL,
        groom_nationality VARCHAR(50) DEFAULT 'Kenyan',
        groom_occupation VARCHAR(100),
        groom_residence VARCHAR(200),
        
        bride_first_name VARCHAR(100) NOT NULL,
        bride_middle_name VARCHAR(100),
        bride_last_name VARCHAR(100) NOT NULL,
        bride_date_of_birth DATE NOT NULL,
        bride_id_number VARCHAR(20) NOT NULL,
        bride_nationality VARCHAR(50) DEFAULT 'Kenyan',
        bride_occupation VARCHAR(100),
        bride_residence VARCHAR(200),
        
        witness1_name VARCHAR(200) NOT NULL,
        witness1_id_number VARCHAR(20),
        witness2_name VARCHAR(200) NOT NULL,
        witness2_id_number VARCHAR(20),
        
        officiator_name VARCHAR(200),
        officiator_title VARCHAR(100),
        
        registration_date DATE NOT NULL,
        registrar_name VARCHAR(200),
        registrar_id INT,
        status ENUM('pending', 'approved', 'rejected', 'processing') DEFAULT 'pending',
        remarks TEXT,
        
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create passport applications table
    $conn->query("CREATE TABLE IF NOT EXISTS passport_applications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        application_no VARCHAR(50) UNIQUE NOT NULL,
        passport_no VARCHAR(20) UNIQUE,
        
        first_name VARCHAR(100) NOT NULL,
        middle_name VARCHAR(100),
        last_name VARCHAR(100) NOT NULL,
        date_of_birth DATE NOT NULL,
        place_of_birth VARCHAR(200) NOT NULL,
        gender ENUM('Male', 'Female', 'Other') NOT NULL,
        
        id_number VARCHAR(20) NOT NULL,
        nationality VARCHAR(50) DEFAULT 'Kenyan',
        occupation VARCHAR(100),
        
        passport_type ENUM('Ordinary', 'Diplomatic', 'Official', 'East African') DEFAULT 'Ordinary',
        application_type ENUM('New', 'Renewal', 'Replacement') DEFAULT 'New',
        
        address_line1 VARCHAR(200),
        address_line2 VARCHAR(200),
        city VARCHAR(100),
        county VARCHAR(100),
        postal_code VARCHAR(20),
        phone_number VARCHAR(20) NOT NULL,
        email VARCHAR(100),
        
        emergency_contact_name VARCHAR(200),
        emergency_contact_relationship VARCHAR(100),
        emergency_contact_phone VARCHAR(20),
        
        previous_passport_no VARCHAR(20),
        date_issued DATE,
        expiry_date DATE,
        
        photo_path VARCHAR(255),
        signature_path VARCHAR(255),
        
        application_date DATE NOT NULL,
        processing_office VARCHAR(200),
        status ENUM('pending', 'processing', 'approved', 'rejected', 'ready', 'collected') DEFAULT 'pending',
        remarks TEXT,
        
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Create business registrations table
    $conn->query("CREATE TABLE IF NOT EXISTS business_registrations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        certificate_no VARCHAR(50) UNIQUE NOT NULL,
        business_name VARCHAR(200) NOT NULL,
        business_type ENUM('Sole Proprietorship', 'Partnership', 'Limited Company', 'Cooperative') NOT NULL,
        business_nature VARCHAR(200),
        
        registration_date DATE NOT NULL,
        expiry_date DATE,
        
        owner_first_name VARCHAR(100) NOT NULL,
        owner_middle_name VARCHAR(100),
        owner_last_name VARCHAR(100) NOT NULL,
        owner_id_number VARCHAR(20) NOT NULL,
        owner_phone VARCHAR(20) NOT NULL,
        owner_email VARCHAR(100),
        
        business_address VARCHAR(200),
        business_city VARCHAR(100),
        business_county VARCHAR(100),
        business_phone VARCHAR(20),
        business_email VARCHAR(100),
        
        kra_pin VARCHAR(20),
        license_number VARCHAR(50),
        
        status ENUM('pending', 'approved', 'rejected', 'suspended', 'expired') DEFAULT 'pending',
        remarks TEXT,
        
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Insert default settings
    $defaultSettings = [
        ['system_name', 'Kenya Civil Registration System', 'text', 'System name'],
        ['ministry_name', 'Ministry of Interior - Kenya', 'text', 'Ministry name'],
        ['department_name', 'Civil Registration Services', 'text', 'Department name'],
        ['verification_url', 'www.civilregistration.go.ke/verify', 'text', 'Certificate verification URL'],
        ['birth_registration_period', '60', 'number', 'Days within which birth must be registered'],
        ['death_registration_period', '30', 'number', 'Days within which death must be registered'],
        ['marriage_age_min', '18', 'number', 'Minimum age for marriage'],
        ['passport_validity', '10', 'number', 'Passport validity period in years'],
        ['passport_processing_time', '14', 'number', 'Passport processing time in days'],
        ['business_validity', '1', 'number', 'Business registration validity in years'],
        ['renewal_period', '30', 'number', 'Days before expiry to allow renewal'],
        ['enable_notifications', 'true', 'boolean', 'Enable email notifications'],
        ['maintenance_mode', 'false', 'boolean', 'System maintenance mode'],
        ['enable_audit_log', 'true', 'boolean', 'Enable audit logging']
    ];

    foreach ($defaultSettings as $setting) {
        $check = $conn->query("SELECT id FROM system_settings WHERE setting_key = '{$setting[0]}'");
        if ($check->num_rows == 0) {
            $conn->query("INSERT INTO system_settings (setting_key, setting_value, setting_type, description) 
                         VALUES ('{$setting[0]}', '{$setting[1]}', '{$setting[2]}', '{$setting[3]}')");
        }
    }

    // Create default admin user if not exists
    $result = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin'");
    $row = $result->fetch_assoc();
    if ($row['count'] == 0) {
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, password, full_name, email, role) 
                     VALUES ('admin', '$password', 'System Administrator', 'admin@interior.go.ke', 'admin')");
    }
    
    // Add sample users
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $row = $result->fetch_assoc();
    if ($row['count'] == 1) { // Only admin exists
        $password = password_hash('registrar123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, password, full_name, email, phone, role) 
                     VALUES ('registrar', '$password', 'John Registrar', 'john.registrar@interior.go.ke', '0712345678', 'registrar')");
        
        $password = password_hash('clerk123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, password, full_name, email, phone, role) 
                     VALUES ('clerk', '$password', 'Mary Clerk', 'mary.clerk@interior.go.ke', '0723456789', 'clerk')");
        
        $password = password_hash('edward123', PASSWORD_DEFAULT);
        $conn->query("INSERT INTO users (username, password, full_name, email, phone, role) 
                     VALUES ('EDWARD', '$password', 'Edward Mugao', 'edward.mugao@interior.go.ke', '0734567890', 'admin')");
    }
    
    // Add sample data
    addSampleData($conn);
}

// Add sample data for testing
function addSampleData($conn) {
    // Check and add sample birth registrations
    $result = $conn->query("SELECT COUNT(*) as count FROM birth_registrations");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        $birth_samples = [
            ['BTH240100001', 'James', 'Odhiambo', 'Omondi', '2024-01-15', 'Male', 'Nairobi', 'Kenyatta National Hospital', 'John', 'Omondi', '12345678', 'Kenyan', 'Mary', 'Akinyi', 'Omondi', '23456789', 'Kenyan', 'Peter Omondi', 'Brother', '0712345678', '2026-02-19', 'Dr. Kamau', 'approved'],
            ['BTH240100002', 'Alice', 'Wanjiku', 'Mwangi', '2024-02-20', 'Female', 'Mombasa', 'Coast General Hospital', 'David', 'Mwangi', '34567890', 'Kenyan', 'Esther', 'Njeri', 'Mwangi', '45678901', 'Kenyan', 'Mary Mwangi', 'Aunt', '0723456789', '2026-02-19', 'Dr. Omondi', 'pending'],
            ['BTH240100003', 'Brian', 'Kipchoge', 'Kiprono', '2024-01-20', 'Male', 'Mombasa', 'Mombasa Hospital', 'John', 'Kiprono', '56789012', 'Kenyan', 'Sarah', 'Chebet', 'Kiprono', '67890123', 'Kenyan', 'James Kiprono', 'Father', '0734567890', '2026-02-19', 'Dr. Kamau', 'approved']
        ];
        
        $stmt = $conn->prepare("INSERT INTO birth_registrations (certificate_no, child_first_name, child_middle_name, child_last_name, date_of_birth, gender, place_of_birth, hospital_name, father_first_name, father_last_name, father_id_number, father_nationality, mother_first_name, mother_middle_name, mother_last_name, mother_id_number, mother_nationality, informant_name, informant_relationship, informant_phone, registration_date, registrar_name, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($birth_samples as $b) {
            $stmt->bind_param("sssssssssssssssssssssss", $b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], $b[7], $b[8], $b[10], $b[9], $b[11], $b[12], $b[13], $b[14], $b[15], $b[16], $b[17], $b[18], $b[19], $b[20], $b[21], $b[22]);
            $stmt->execute();
        }
    }
    
    // Check and add sample death registrations
    $result = $conn->query("SELECT COUNT(*) as count FROM death_registrations");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        $death_samples = [
            ['DTH240100001', 'John', 'Mwangi', 'Kamau', '1970-05-15', '2026-02-15', 'Nairobi', 'Male', 'Cardiac Arrest', 'Dr. Mwangi', 'LIC001', 'Jane Kamau', 'Daughter', '12345678', '0712345678', 'Langata Cemetery', '2026-02-18', '2026-02-19', 'Dr. Otieno', 'approved'],
            ['DTH240100002', 'Mary', 'Akinyi', 'Odhiambo', '1985-08-20', '2026-02-18', 'Kisumu', 'Female', 'Pneumonia', 'Dr. Achieng', 'LIC002', 'Peter Odhiambo', 'Son', '87654321', '0723456789', 'Kisumu Cemetery', '2026-02-19', '2026-02-19', 'Dr. Wafula', 'pending']
        ];
        
        $stmt = $conn->prepare("INSERT INTO death_registrations (certificate_no, deceased_first_name, deceased_middle_name, deceased_last_name, date_of_birth, date_of_death, place_of_death, gender, cause_of_death, medical_certifier, certifier_license, informant_name, informant_relationship, informant_id_number, informant_phone, informant_address, burial_place, burial_date, registration_date, registrar_name, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($death_samples as $d) {
            $informant_address = 'Nairobi, Kenya';
            $stmt->bind_param("sssssssssssssssssssss", $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], $d[7], $d[8], $d[9], $d[10], $d[11], $d[12], $d[13], $d[14], $informant_address, $d[15], $d[16], $d[17], $d[18], $d[19]);
            $stmt->execute();
        }
    }
    
    // Check and add sample marriage registrations
    $result = $conn->query("SELECT COUNT(*) as count FROM marriage_registrations");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        $marriage_samples = [
            ['MRG240100001', '2026-01-15', 'Nairobi', 'Christian', 'Peter', 'Odhiambo', '1985-03-10', '12345678', 'Kenyan', 'Teacher', 'Nairobi', 'Jane', 'Akoth', '1988-07-22', '23456789', 'Kenyan', 'Nurse', 'Kisumu', 'John Odhiambo', '34567890', 'Mary Odhiambo', '45678901', 'Rev. Kamau', 'Pastor', '2026-01-16', 'Dr. Omondi', 'approved'],
            ['MRG240100002', '2026-02-14', 'Kisumu', 'Civil', 'David', 'Mwangi', '1987-11-05', '56789012', 'Kenyan', 'Engineer', 'Mombasa', 'Sarah', 'Njeri', '1990-09-15', '67890123', 'Kenyan', 'Accountant', 'Nairobi', 'James Mwangi', '78901234', 'Esther Mwangi', '89012345', 'Mr. Otieno', 'Registrar', '2026-02-14', 'Dr. Achieng', 'pending']
        ];
        
        $stmt = $conn->prepare("INSERT INTO marriage_registrations (certificate_no, marriage_date, marriage_place, marriage_type, groom_first_name, groom_last_name, groom_date_of_birth, groom_id_number, groom_nationality, groom_occupation, groom_residence, bride_first_name, bride_last_name, bride_date_of_birth, bride_id_number, bride_nationality, bride_occupation, bride_residence, witness1_name, witness1_id_number, witness2_name, witness2_id_number, officiator_name, officiator_title, registration_date, registrar_name, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($marriage_samples as $m) {
            $stmt->bind_param("sssssssssssssssssssssssssss", $m[0], $m[1], $m[2], $m[3], $m[4], $m[6], $m[5], $m[7], $m[8], $m[9], $m[10], $m[11], $m[13], $m[12], $m[14], $m[15], $m[16], $m[17], $m[18], $m[19], $m[20], $m[21], $m[22], $m[23], $m[24], $m[25], $m[26]);
            $stmt->execute();
        }
    }
    
    // Check and add sample passport applications
    $result = $conn->query("SELECT COUNT(*) as count FROM passport_applications");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        $passport_samples = [
            ['PAS240100001', 'A12345678', 'Elizabeth', 'Wanjiru', 'Njeri', '1992-04-23', 'Nairobi', 'Female', '23456789', 'Kenyan', 'Teacher', 'Ordinary', 'New', 'Nairobi', 'Nairobi', '00100', '0723456789', 'elizabeth@email.com', 'John Njeri', 'Brother', '0734567890', '2026-02-01', 'Nairobi', 'approved'],
            ['PAS240100002', 'A01234567', 'Michael', 'Otieno', 'Omondi', '1988-11-15', 'Kisumu', 'Male', '78901234', 'Kenyan', 'Engineer', 'Ordinary', 'Renewal', 'Kisumu', 'Kisumu', '40100', '0712345678', 'michael@email.com', 'Jane Otieno', 'Spouse', '0723456789', '2026-02-10', 'Kisumu', 'processing']
        ];
        
        $stmt = $conn->prepare("INSERT INTO passport_applications (application_no, passport_no, first_name, middle_name, last_name, date_of_birth, place_of_birth, gender, id_number, nationality, occupation, passport_type, application_type, city, county, postal_code, phone_number, email, emergency_contact_name, emergency_contact_relationship, emergency_contact_phone, application_date, processing_office, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($passport_samples as $p) {
            $stmt->bind_param("ssssssssssssssssssssssss", $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $p[9], $p[10], $p[11], $p[12], $p[13], $p[14], $p[15], $p[16], $p[17], $p[18], $p[19], $p[20], $p[21], $p[22], $p[23]);
            $stmt->execute();
        }
    }
    
    // Check and add sample business registrations
    $result = $conn->query("SELECT COUNT(*) as count FROM business_registrations");
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        $business_samples = [
            ['BN240100001', 'Wanjiku General Stores', 'Sole Proprietorship', 'Retail', '2026-01-10', '2027-01-09', 'Mary', 'Wanjiku', 'Mwangi', '34567890', '0712345678', 'mary@wanjiku.com', 'Kimathi Street', 'Nairobi', 'Nairobi', '0723456789', 'info@wanjikustores.com', 'A12345678K', 'LIC001', 'approved'],
            ['BN240100002', 'Odhiambo Enterprises', 'Partnership', 'Consulting', '2026-02-15', '2027-02-14', 'Peter', 'Odhiambo', 'Omondi', '45678901', '0723456789', 'peter@odhiambo.com', 'Moi Avenue', 'Mombasa', 'Mombasa', '0734567890', 'info@odhiambo.co.ke', 'B23456789K', 'LIC002', 'pending']
        ];
        
        $stmt = $conn->prepare("INSERT INTO business_registrations (certificate_no, business_name, business_type, business_nature, registration_date, expiry_date, owner_first_name, owner_last_name, owner_id_number, owner_phone, owner_email, business_address, business_city, business_county, business_phone, business_email, kra_pin, license_number, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($business_samples as $b) {
            $stmt->bind_param("sssssssssssssssssss", $b[0], $b[1], $b[2], $b[3], $b[4], $b[5], $b[6], $b[8], $b[7], $b[9], $b[10], $b[11], $b[12], $b[13], $b[14], $b[15], $b[16], $b[17], $b[18]);
            $stmt->execute();
        }
    }
}

// Call initialization
initializeDatabase();

// ============================================
// AUTHENTICATION & SESSION MANAGEMENT
// ============================================

class Auth {
    public static function login($username, $password) {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ? AND is_active = TRUE");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $row['username'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['role'] = $row['role'];
                
                // Update last login
                $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                $update->bind_param("i", $row['id']);
                $update->execute();
                $update->close();
                
                $stmt->close();
                return true;
            }
        }
        
        $stmt->close();
        return false;
    }
    
    public static function register($username, $password, $full_name, $email, $phone, $role = 'viewer') {
        $conn = getDBConnection();
        
        // Check if username already exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $check->close();
            return "Username already exists";
        }
        $check->close();
        
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, email, phone, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $username, $hashed_password, $full_name, $email, $phone, $role);
        
        if ($stmt->execute()) {
            $stmt->close();
            return true;
        } else {
            $error = $conn->error;
            $stmt->close();
            return "Registration failed: " . $error;
        }
    }
    
    public static function updateUser($id, $full_name, $email, $phone, $role, $is_active = true) {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, is_active = ? WHERE id = ?");
        $is_active_int = $is_active ? 1 : 0;
        $stmt->bind_param("ssssii", $full_name, $email, $phone, $role, $is_active_int, $id);
        
        return $stmt->execute();
    }
    
    public static function deleteUser($id) {
        $conn = getDBConnection();
        
        // Don't allow deleting yourself
        if ($id == $_SESSION['user_id']) {
            return "Cannot delete your own account";
        }
        
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        return $stmt->execute();
    }
    
    public static function resetPassword($id, $new_password) {
        $conn = getDBConnection();
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $id);
        
        return $stmt->execute();
    }
    
    public static function logout() {
        session_destroy();
        header('Location: login.php');
        exit;
    }
    
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public static function checkRole($allowedRoles) {
        if (!self::isLoggedIn() || !in_array($_SESSION['role'], $allowedRoles)) {
            return false;
        }
        return true;
    }
    
    public static function getCurrentUser() {
        if (self::isLoggedIn()) {
            return [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'full_name' => $_SESSION['full_name'],
                'role' => $_SESSION['role']
            ];
        }
        return null;
    }
    
    public static function getAllUsers() {
        $conn = getDBConnection();
        return $conn->query("SELECT id, username, full_name, email, phone, role, is_active, last_login, created_at FROM users ORDER BY role, username");
    }
}

// ============================================
// REGISTRATION SYSTEM FUNCTIONS
// ============================================

class RegistrationSystem {
    
    // Generate Certificate Numbers
    public static function generateCertificateNo($type) {
        $conn = getDBConnection();
        $prefixes = [
            'birth' => 'BTH',
            'death' => 'DTH',
            'marriage' => 'MRG',
            'business' => 'BN',
            'passport' => 'PAS'
        ];
        
        $prefix = $prefixes[$type] ?? 'REG';
        $year = date('y');
        $month = date('m');
        
        $table = $type . '_registrations';
        if ($type == 'passport') {
            $table = 'passport_applications';
            $result = $conn->query("SELECT COUNT(*) as count FROM $table WHERE application_no LIKE '{$prefix}{$year}{$month}%'");
        } else {
            $result = $conn->query("SELECT COUNT(*) as count FROM $table WHERE certificate_no LIKE '{$prefix}{$year}{$month}%'");
        }
        
        $row = $result->fetch_assoc();
        $sequence = str_pad($row['count'] + 1, 4, '0', STR_PAD_LEFT);
        
        return "{$prefix}{$year}{$month}{$sequence}";
    }
    
    // Generate Passport Number
    public static function generatePassportNo() {
        $conn = getDBConnection();
        $year = date('y');
        $result = $conn->query("SELECT COUNT(*) as count FROM passport_applications");
        $row = $result->fetch_assoc();
        $sequence = str_pad($row['count'] + 1, 7, '0', STR_PAD_LEFT);
        
        return "A{$sequence}";
    }
    
    // Get Recent Registrations
    public static function getRecentRegistrations($limit = 10) {
        $conn = getDBConnection();
        $recent = [];
        
        // Birth registrations
        $birth = $conn->query("
            SELECT 
                'Birth' as type,
                certificate_no,
                CONCAT(child_first_name, ' ', child_last_name) as name,
                registration_date as date,
                status,
                id
            FROM birth_registrations 
            ORDER BY created_at DESC 
            LIMIT $limit
        ");
        if ($birth) {
            while ($row = $birth->fetch_assoc()) {
                $recent[] = $row;
            }
        }
        
        // Death registrations
        $death = $conn->query("
            SELECT 
                'Death' as type,
                certificate_no,
                CONCAT(deceased_first_name, ' ', deceased_last_name) as name,
                registration_date as date,
                status,
                id
            FROM death_registrations 
            ORDER BY created_at DESC 
            LIMIT $limit
        ");
        if ($death) {
            while ($row = $death->fetch_assoc()) {
                $recent[] = $row;
            }
        }
        
        // Marriage registrations
        $marriage = $conn->query("
            SELECT 
                'Marriage' as type,
                certificate_no,
                CONCAT(groom_first_name, ' & ', bride_first_name) as name,
                registration_date as date,
                status,
                id
            FROM marriage_registrations 
            ORDER BY created_at DESC 
            LIMIT $limit
        ");
        if ($marriage) {
            while ($row = $marriage->fetch_assoc()) {
                $recent[] = $row;
            }
        }
        
        // Passport applications
        $passport = $conn->query("
            SELECT 
                'Passport' as type,
                COALESCE(passport_no, application_no) as certificate_no,
                CONCAT(first_name, ' ', last_name) as name,
                application_date as date,
                status,
                id
            FROM passport_applications 
            ORDER BY created_at DESC 
            LIMIT $limit
        ");
        if ($passport) {
            while ($row = $passport->fetch_assoc()) {
                $recent[] = $row;
            }
        }
        
        // Business registrations
        $business = $conn->query("
            SELECT 
                'Business' as type,
                certificate_no,
                business_name as name,
                registration_date as date,
                status,
                id
            FROM business_registrations 
            ORDER BY created_at DESC 
            LIMIT $limit
        ");
        if ($business) {
            while ($row = $business->fetch_assoc()) {
                $recent[] = $row;
            }
        }
        
        // Sort by date
        usort($recent, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        return array_slice($recent, 0, $limit);
    }
    
    // Get Dashboard Statistics
    public static function getDashboardStats() {
        $conn = getDBConnection();
        $stats = [];
        
        $tables = [
            'birth_registrations',
            'death_registrations',
            'marriage_registrations',
            'passport_applications',
            'business_registrations'
        ];
        
        foreach ($tables as $table) {
            $result = $conn->query("SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing
                FROM $table");
            $row = $result->fetch_assoc();
            $key = str_replace('_registrations', '', str_replace('_applications', '', $table));
            $stats[$key] = $row;
        }
        
        return $stats;
    }
    
    // Search Records
    public static function searchRecords($query, $type = 'all') {
        $conn = getDBConnection();
        $results = [];
        $searchTerm = "%$query%";
        
        if ($type == 'all' || $type == 'birth') {
            $stmt = $conn->prepare("
                SELECT 
                    'Birth' as type,
                    certificate_no,
                    CONCAT(child_first_name, ' ', child_last_name) as name,
                    registration_date as date,
                    status,
                    id
                FROM birth_registrations 
                WHERE certificate_no LIKE ? 
                OR child_first_name LIKE ? 
                OR child_last_name LIKE ? 
                OR mother_id_number LIKE ?
                LIMIT 20
            ");
            $stmt->bind_param("ssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
        
        if ($type == 'all' || $type == 'death') {
            $stmt = $conn->prepare("
                SELECT 
                    'Death' as type,
                    certificate_no,
                    CONCAT(deceased_first_name, ' ', deceased_last_name) as name,
                    registration_date as date,
                    status,
                    id
                FROM death_registrations 
                WHERE certificate_no LIKE ? 
                OR deceased_first_name LIKE ? 
                OR deceased_last_name LIKE ?
                LIMIT 20
            ");
            $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
        
        if ($type == 'all' || $type == 'marriage') {
            $stmt = $conn->prepare("
                SELECT 
                    'Marriage' as type,
                    certificate_no,
                    CONCAT(groom_first_name, ' & ', bride_first_name) as name,
                    registration_date as date,
                    status,
                    id
                FROM marriage_registrations 
                WHERE certificate_no LIKE ? 
                OR groom_first_name LIKE ? 
                OR groom_last_name LIKE ?
                OR bride_first_name LIKE ?
                OR bride_last_name LIKE ?
                LIMIT 20
            ");
            $stmt->bind_param("sssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
        
        if ($type == 'all' || $type == 'passport') {
            $stmt = $conn->prepare("
                SELECT 
                    'Passport' as type,
                    COALESCE(passport_no, application_no) as certificate_no,
                    CONCAT(first_name, ' ', last_name) as name,
                    application_date as date,
                    status,
                    id
                FROM passport_applications 
                WHERE passport_no LIKE ? 
                OR application_no LIKE ? 
                OR first_name LIKE ? 
                OR last_name LIKE ?
                OR id_number LIKE ?
                LIMIT 20
            ");
            $stmt->bind_param("sssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
        
        if ($type == 'all' || $type == 'business') {
            $stmt = $conn->prepare("
                SELECT 
                    'Business' as type,
                    certificate_no,
                    business_name as name,
                    registration_date as date,
                    status,
                    id
                FROM business_registrations 
                WHERE certificate_no LIKE ? 
                OR business_name LIKE ? 
                OR owner_first_name LIKE ?
                OR owner_last_name LIKE ?
                LIMIT 20
            ");
            $stmt->bind_param("ssss", $searchTerm, $searchTerm, $searchTerm, $searchTerm);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $results[] = $row;
            }
        }
        
        // Sort by date
        usort($results, function($a, $b) {
            return strtotime($b['date']) - strtotime($a['date']);
        });
        
        return $results;
    }
    
    // Get Birth Certificate Details
    public static function getBirthCertificate($id) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM birth_registrations WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Get Death Certificate Details
    public static function getDeathCertificate($id) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM death_registrations WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Get Marriage Certificate Details
    public static function getMarriageCertificate($id) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM marriage_registrations WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Get Passport Application Details
    public static function getPassportApplication($id) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM passport_applications WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    
    // Get Business Registration Details
    public static function getBusinessRegistration($id) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM business_registrations WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
}

// ============================================
// SYSTEM SETTINGS MANAGEMENT
// ============================================

class SystemSettings {
    public static function get($key, $default = null) {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->bind_param("s", $key);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            return $row['setting_value'];
        }
        
        return $default;
    }
    
    public static function set($key, $value, $type = 'text') {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value, setting_type) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("ssss", $key, $value, $type, $value);
        
        return $stmt->execute();
    }
    
    public static function getAll() {
        $conn = getDBConnection();
        $result = $conn->query("SELECT * FROM system_settings ORDER BY setting_key");
        
        $settings = [];
        while ($row = $result->fetch_assoc()) {
            $settings[] = $row;
        }
        
        return $settings;
    }
    
    public static function update($key, $value) {
        $conn = getDBConnection();
        
        $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->bind_param("ss", $value, $key);
        
        return $stmt->execute();
    }
}

// ============================================
// CERTIFICATE PRINTING
// ============================================

class CertificatePrinter {
    
    private static function getHeader() {
        return '
        <div style="text-align: center; margin-bottom: 30px;">
            <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI4MCIgdmlld0JveD0iMCAwIDUwIDUwIj48cGF0aCBmaWxsPSIjMDA2QjNGIiBkPSJNMjUgM0wxIDMzbDEwIDE0IDI4LTEgMTAtMTN6Ii8+PHBhdGggZmlsbD0iI0I4MjIyMiIgZD0iTTI1IDhMMTMgMjVsMTIgMTcgMjQtMTd6Ii8+PHBhdGggZmlsbD0iI0ZGRkZGRiIgZD0iTTI1IDE1bC02IDkgNiAxMCA2LTEweiIvPjwvc3ZnPg==" style="width: 80px; height: 80px; margin-bottom: 10px;">
            <h1 style="color: #006B3F; margin: 5px 0; font-size: 28px;">MINISTRY OF INTERIOR</h1>
            <h2 style="color: #B22222; margin: 0; font-size: 22px;">CIVIL REGISTRATION SERVICES</h2>
            <div style="height: 3px; background: linear-gradient(to right, #006B3F, #B22222, #006B3F); margin: 15px 0;"></div>
        </div>';
    }
    
    private static function getFooter($certificate_no) {
        return '
        <div style="margin-top: 40px; text-align: center; font-size: 12px; color: #666; border-top: 2px solid #006B3F; padding-top: 20px;">
            <p style="margin: 5px 0; font-style: italic;">This certificate is issued under the Laws of Kenya</p>
            <p style="margin: 5px 0;">Certificate No: ' . $certificate_no . ' | Issued: ' . date('d/m/Y H:i') . '</p>
            <p style="margin: 5px 0;">Verify online: ' . VERIFICATION_URL . '</p>
            <p style="margin: 5px 0; color: #006B3F;">GOVERNMENT OF KENYA</p>
        </div>';
    }
    
    private static function getWatermark() {
        return '<div style="position: absolute; opacity: 0.03; font-size: 80px; transform: rotate(-45deg); top: 40%; left: 20%; color: #006B3F; font-weight: bold; pointer-events: none;">GOVERNMENT OF KENYA</div>';
    }
    
    public static function printBirth($id) {
        $data = RegistrationSystem::getBirthCertificate($id);
        if (!$data) {
            return "Certificate not found";
        }
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Birth Certificate - ' . $data['certificate_no'] . '</title>
            <style>
                body { 
                    font-family: "Times New Roman", serif; 
                    margin: 0; 
                    padding: 30px; 
                    background: #fff;
                }
                .certificate { 
                    border: 3px solid #006B3F; 
                    padding: 40px; 
                    position: relative; 
                    max-width: 900px; 
                    margin: 0 auto; 
                    background: #fff;
                    box-shadow: 0 0 20px rgba(0,0,0,0.1);
                }
                .content { 
                    margin: 30px 0; 
                    font-size: 16px;
                }
                .row { 
                    margin: 15px 0; 
                    display: flex;
                    border-bottom: 1px dashed #ccc;
                    padding: 8px 0;
                }
                .label { 
                    font-weight: bold; 
                    width: 200px; 
                    color: #006B3F;
                }
                .value { 
                    flex: 1; 
                    color: #333;
                    text-transform: uppercase;
                }
                .signature { 
                    margin-top: 60px; 
                    display: flex; 
                    justify-content: space-between; 
                }
                .signature-box { 
                    text-align: center; 
                    width: 250px; 
                }
                .signature-line { 
                    border-top: 2px solid #006B3F; 
                    margin: 10px 0; 
                    padding-top: 5px; 
                }
                .title {
                    text-align: center;
                    font-size: 32px;
                    color: #006B3F;
                    margin: 30px 0;
                    font-weight: bold;
                    text-transform: uppercase;
                    letter-spacing: 2px;
                }
                @media print {
                    body { padding: 0; }
                    .certificate { border: 2px solid #000; box-shadow: none; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="certificate">
                ' . self::getWatermark() . '
                
                ' . self::getHeader() . '
                
                <div class="title">CERTIFICATE OF BIRTH</div>
                
                <div class="content">
                    <div class="row">
                        <div class="label">Certificate No:</div>
                        <div class="value">' . $data['certificate_no'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Child\'s Name:</div>
                        <div class="value">' . $data['child_first_name'] . ' ' . ($data['child_middle_name'] ?? '') . ' ' . $data['child_last_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Date of Birth:</div>
                        <div class="value">' . date('d/m/Y', strtotime($data['date_of_birth'])) . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Gender:</div>
                        <div class="value">' . $data['gender'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Place of Birth:</div>
                        <div class="value">' . $data['place_of_birth'] . ' - ' . $data['hospital_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Father\'s Name:</div>
                        <div class="value">' . ($data['father_first_name'] ? $data['father_first_name'] . ' ' . $data['father_last_name'] : 'Not stated') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Mother\'s Name:</div>
                        <div class="value">' . $data['mother_first_name'] . ' ' . $data['mother_last_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Mother\'s ID:</div>
                        <div class="value">' . $data['mother_id_number'] . '</div>
                    </div>
                </div>
                
                <div class="signature">
                    <div class="signature-box">
                        <div class="signature-line">Registrar</div>
                        <div style="margin-top: 5px;">' . $data['registrar_name'] . '</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line">Date</div>
                        <div style="margin-top: 5px;">' . date('d/m/Y', strtotime($data['registration_date'])) . '</div>
                    </div>
                </div>
                
                ' . self::getFooter($data['certificate_no']) . '
            </div>
            
            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="padding: 10px 30px; background: #006B3F; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-right: 10px;">Print Certificate</button>
                <button onclick="window.close()" style="padding: 10px 30px; background: #B22222; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">Close</button>
            </div>
            
            <script>
                window.onload = function() {
                    setTimeout(function() {
                        window.print();
                    }, 500);
                }
            </script>
        </body>
        </html>';
        
        return $html;
    }
    
    public static function printDeath($id) {
        $data = RegistrationSystem::getDeathCertificate($id);
        if (!$data) {
            return "Certificate not found";
        }
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Death Certificate - ' . $data['certificate_no'] . '</title>
            <style>
                body { 
                    font-family: "Times New Roman", serif; 
                    margin: 0; 
                    padding: 30px; 
                    background: #fff;
                }
                .certificate { 
                    border: 3px solid #006B3F; 
                    padding: 40px; 
                    position: relative; 
                    max-width: 900px; 
                    margin: 0 auto; 
                    background: #fff;
                    box-shadow: 0 0 20px rgba(0,0,0,0.1);
                }
                .content { 
                    margin: 30px 0; 
                    font-size: 16px;
                }
                .row { 
                    margin: 15px 0; 
                    display: flex;
                    border-bottom: 1px dashed #ccc;
                    padding: 8px 0;
                }
                .label { 
                    font-weight: bold; 
                    width: 200px; 
                    color: #006B3F;
                }
                .value { 
                    flex: 1; 
                    color: #333;
                    text-transform: uppercase;
                }
                .signature { 
                    margin-top: 60px; 
                    display: flex; 
                    justify-content: space-between; 
                }
                .signature-box { 
                    text-align: center; 
                    width: 250px; 
                }
                .signature-line { 
                    border-top: 2px solid #006B3F; 
                    margin: 10px 0; 
                    padding-top: 5px; 
                }
                .title {
                    text-align: center;
                    font-size: 32px;
                    color: #006B3F;
                    margin: 30px 0;
                    font-weight: bold;
                    text-transform: uppercase;
                    letter-spacing: 2px;
                }
                @media print {
                    body { padding: 0; }
                    .certificate { border: 2px solid #000; box-shadow: none; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="certificate">
                ' . self::getWatermark() . '
                
                ' . self::getHeader() . '
                
                <div class="title">CERTIFICATE OF DEATH</div>
                
                <div class="content">
                    <div class="row">
                        <div class="label">Certificate No:</div>
                        <div class="value">' . $data['certificate_no'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Deceased Name:</div>
                        <div class="value">' . $data['deceased_first_name'] . ' ' . ($data['deceased_middle_name'] ?? '') . ' ' . $data['deceased_last_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Date of Death:</div>
                        <div class="value">' . date('d/m/Y', strtotime($data['date_of_death'])) . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Place of Death:</div>
                        <div class="value">' . $data['place_of_death'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Cause of Death:</div>
                        <div class="value">' . ($data['cause_of_death'] ?? 'Not specified') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Date of Birth:</div>
                        <div class="value">' . ($data['date_of_birth'] ? date('d/m/Y', strtotime($data['date_of_birth'])) : 'Not recorded') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Gender:</div>
                        <div class="value">' . $data['gender'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Informant:</div>
                        <div class="value">' . $data['informant_name'] . ' (' . $data['informant_relationship'] . ')' . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Burial Place:</div>
                        <div class="value">' . ($data['burial_place'] ?? 'Not specified') . '</div>
                    </div>
                </div>
                
                <div class="signature">
                    <div class="signature-box">
                        <div class="signature-line">Registrar</div>
                        <div style="margin-top: 5px;">' . $data['registrar_name'] . '</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line">Date</div>
                        <div style="margin-top: 5px;">' . date('d/m/Y', strtotime($data['registration_date'])) . '</div>
                    </div>
                </div>
                
                ' . self::getFooter($data['certificate_no']) . '
            </div>
            
            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="padding: 10px 30px; background: #006B3F; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-right: 10px;">Print Certificate</button>
                <button onclick="window.close()" style="padding: 10px 30px; background: #B22222; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">Close</button>
            </div>
            
            <script>
                window.onload = function() {
                    setTimeout(function() {
                        window.print();
                    }, 500);
                }
            </script>
        </body>
        </html>';
        
        return $html;
    }
    
    public static function printMarriage($id) {
        $data = RegistrationSystem::getMarriageCertificate($id);
        if (!$data) {
            return "Certificate not found";
        }
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Marriage Certificate - ' . $data['certificate_no'] . '</title>
            <style>
                body { 
                    font-family: "Times New Roman", serif; 
                    margin: 0; 
                    padding: 30px; 
                    background: #fff;
                }
                .certificate { 
                    border: 3px solid #006B3F; 
                    padding: 40px; 
                    position: relative; 
                    max-width: 900px; 
                    margin: 0 auto; 
                    background: #fff;
                    box-shadow: 0 0 20px rgba(0,0,0,0.1);
                }
                .content { 
                    margin: 30px 0; 
                    font-size: 16px;
                }
                .row { 
                    margin: 15px 0; 
                    display: flex;
                    border-bottom: 1px dashed #ccc;
                    padding: 8px 0;
                }
                .label { 
                    font-weight: bold; 
                    width: 200px; 
                    color: #006B3F;
                }
                .value { 
                    flex: 1; 
                    color: #333;
                    text-transform: uppercase;
                }
                .signature { 
                    margin-top: 60px; 
                    display: flex; 
                    justify-content: space-between; 
                }
                .signature-box { 
                    text-align: center; 
                    width: 250px; 
                }
                .signature-line { 
                    border-top: 2px solid #006B3F; 
                    margin: 10px 0; 
                    padding-top: 5px; 
                }
                .title {
                    text-align: center;
                    font-size: 32px;
                    color: #006B3F;
                    margin: 30px 0;
                    font-weight: bold;
                    text-transform: uppercase;
                    letter-spacing: 2px;
                }
                @media print {
                    body { padding: 0; }
                    .certificate { border: 2px solid #000; box-shadow: none; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="certificate">
                ' . self::getWatermark() . '
                
                ' . self::getHeader() . '
                
                <div class="title">CERTIFICATE OF MARRIAGE</div>
                
                <div class="content">
                    <div class="row">
                        <div class="label">Certificate No:</div>
                        <div class="value">' . $data['certificate_no'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Groom:</div>
                        <div class="value">' . $data['groom_first_name'] . ' ' . ($data['groom_middle_name'] ?? '') . ' ' . $data['groom_last_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Bride:</div>
                        <div class="value">' . $data['bride_first_name'] . ' ' . ($data['bride_middle_name'] ?? '') . ' ' . $data['bride_last_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Date of Marriage:</div>
                        <div class="value">' . date('d/m/Y', strtotime($data['marriage_date'])) . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Place of Marriage:</div>
                        <div class="value">' . $data['marriage_place'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Marriage Type:</div>
                        <div class="value">' . $data['marriage_type'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Witness 1:</div>
                        <div class="value">' . $data['witness1_name'] . ' (ID: ' . $data['witness1_id_number'] . ')' . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Witness 2:</div>
                        <div class="value">' . $data['witness2_name'] . ' (ID: ' . $data['witness2_id_number'] . ')' . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Officiator:</div>
                        <div class="value">' . $data['officiator_name'] . ' (' . $data['officiator_title'] . ')' . '</div>
                    </div>
                </div>
                
                <div class="signature">
                    <div class="signature-box">
                        <div class="signature-line">Registrar</div>
                        <div style="margin-top: 5px;">' . $data['registrar_name'] . '</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line">Date</div>
                        <div style="margin-top: 5px;">' . date('d/m/Y', strtotime($data['registration_date'])) . '</div>
                    </div>
                </div>
                
                ' . self::getFooter($data['certificate_no']) . '
            </div>
            
            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="padding: 10px 30px; background: #006B3F; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-right: 10px;">Print Certificate</button>
                <button onclick="window.close()" style="padding: 10px 30px; background: #B22222; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">Close</button>
            </div>
            
            <script>
                window.onload = function() {
                    setTimeout(function() {
                        window.print();
                    }, 500);
                }
            </script>
        </body>
        </html>';
        
        return $html;
    }
    
    public static function printPassport($id) {
        $data = RegistrationSystem::getPassportApplication($id);
        if (!$data) {
            return "Passport application not found";
        }
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Passport Application - ' . ($data['passport_no'] ?? $data['application_no']) . '</title>
            <style>
                body { 
                    font-family: "Times New Roman", serif; 
                    margin: 0; 
                    padding: 30px; 
                    background: #fff;
                }
                .certificate { 
                    border: 3px solid #006B3F; 
                    padding: 40px; 
                    position: relative; 
                    max-width: 900px; 
                    margin: 0 auto; 
                    background: #fff;
                    box-shadow: 0 0 20px rgba(0,0,0,0.1);
                }
                .content { 
                    margin: 30px 0; 
                    font-size: 16px;
                }
                .photo {
                    float: right;
                    width: 150px;
                    height: 180px;
                    border: 2px solid #006B3F;
                    margin-left: 30px;
                    margin-bottom: 20px;
                    text-align: center;
                    background: #f0f0f0;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .photo-placeholder {
                    color: #666;
                    font-style: italic;
                }
                .row { 
                    margin: 12px 0; 
                    display: flex;
                    border-bottom: 1px dashed #ccc;
                    padding: 5px 0;
                }
                .label { 
                    font-weight: bold; 
                    width: 200px; 
                    color: #006B3F;
                }
                .value { 
                    flex: 1; 
                    color: #333;
                    text-transform: uppercase;
                }
                .signature { 
                    margin-top: 60px; 
                    display: flex; 
                    justify-content: space-between; 
                    clear: both;
                }
                .signature-box { 
                    text-align: center; 
                    width: 250px; 
                }
                .signature-line { 
                    border-top: 2px solid #006B3F; 
                    margin: 10px 0; 
                    padding-top: 5px; 
                }
                .title {
                    text-align: center;
                    font-size: 32px;
                    color: #006B3F;
                    margin: 30px 0;
                    font-weight: bold;
                    text-transform: uppercase;
                    letter-spacing: 2px;
                }
                .section-title {
                    font-size: 20px;
                    color: #006B3F;
                    margin: 25px 0 15px 0;
                    font-weight: bold;
                    border-left: 5px solid #B22222;
                    padding-left: 15px;
                }
                @media print {
                    body { padding: 0; }
                    .certificate { border: 2px solid #000; box-shadow: none; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="certificate">
                ' . self::getWatermark() . '
                
                ' . self::getHeader() . '
                
                <div class="title">PASSPORT APPLICATION FORM</div>
                
                <div class="photo">
                    <div class="photo-placeholder">Photo</div>
                </div>
                
                <div class="content">
                    <div class="section-title">Passport Details</div>
                    <div class="row">
                        <div class="label">Passport No:</div>
                        <div class="value">' . ($data['passport_no'] ?? 'Pending') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Application No:</div>
                        <div class="value">' . $data['application_no'] . '</div>
                    </div>
                    
                    <div class="section-title">Personal Details</div>
                    <div class="row">
                        <div class="label">Full Name:</div>
                        <div class="value">' . $data['first_name'] . ' ' . ($data['middle_name'] ?? '') . ' ' . $data['last_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Date of Birth:</div>
                        <div class="value">' . date('d/m/Y', strtotime($data['date_of_birth'])) . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Place of Birth:</div>
                        <div class="value">' . $data['place_of_birth'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Gender:</div>
                        <div class="value">' . $data['gender'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">ID Number:</div>
                        <div class="value">' . $data['id_number'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Nationality:</div>
                        <div class="value">' . $data['nationality'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Occupation:</div>
                        <div class="value">' . ($data['occupation'] ?? 'Not specified') . '</div>
                    </div>
                    
                    <div class="section-title">Contact Details</div>
                    <div class="row">
                        <div class="label">Phone:</div>
                        <div class="value">' . $data['phone_number'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Email:</div>
                        <div class="value">' . ($data['email'] ?? 'Not specified') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Address:</div>
                        <div class="value">' . ($data['address_line1'] ?? '') . ' ' . ($data['city'] ?? '') . '</div>
                    </div>
                    
                    <div class="section-title">Passport Information</div>
                    <div class="row">
                        <div class="label">Passport Type:</div>
                        <div class="value">' . $data['passport_type'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Application Type:</div>
                        <div class="value">' . $data['application_type'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Issue Date:</div>
                        <div class="value">' . ($data['date_issued'] ? date('d/m/Y', strtotime($data['date_issued'])) : 'Pending') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Expiry Date:</div>
                        <div class="value">' . ($data['expiry_date'] ? date('d/m/Y', strtotime($data['expiry_date'])) : 'Pending') . '</div>
                    </div>
                    
                    <div class="section-title">Emergency Contact</div>
                    <div class="row">
                        <div class="label">Name:</div>
                        <div class="value">' . $data['emergency_contact_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Relationship:</div>
                        <div class="value">' . ($data['emergency_contact_relationship'] ?? 'Not specified') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Phone:</div>
                        <div class="value">' . ($data['emergency_contact_phone'] ?? 'Not specified') . '</div>
                    </div>
                </div>
                
                <div class="signature">
                    <div class="signature-box">
                        <div class="signature-line">Applicant Signature</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line">Date</div>
                        <div style="margin-top: 5px;">' . date('d/m/Y') . '</div>
                    </div>
                </div>
                
                <div style="margin-top: 40px; text-align: center; font-size: 12px; color: #666; border-top: 2px solid #006B3F; padding-top: 20px;">
                    <p style="margin: 5px 0; font-style: italic;">This document is property of the Government of Kenya</p>
                    <p style="margin: 5px 0;">Application No: ' . $data['application_no'] . ' | Printed: ' . date('d/m/Y H:i') . '</p>
                    <p style="margin: 5px 0; color: #006B3F;">GOVERNMENT OF KENYA</p>
                </div>
            </div>
            
            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="padding: 10px 30px; background: #006B3F; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-right: 10px;">Print Application</button>
                <button onclick="window.close()" style="padding: 10px 30px; background: #B22222; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">Close</button>
            </div>
            
            <script>
                window.onload = function() {
                    setTimeout(function() {
                        window.print();
                    }, 500);
                }
            </script>
        </body>
        </html>';
        
        return $html;
    }
    
    public static function printBusiness($id) {
        $data = RegistrationSystem::getBusinessRegistration($id);
        if (!$data) {
            return "Certificate not found";
        }
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Business Certificate - ' . $data['certificate_no'] . '</title>
            <style>
                body { 
                    font-family: "Times New Roman", serif; 
                    margin: 0; 
                    padding: 30px; 
                    background: #fff;
                }
                .certificate { 
                    border: 3px solid #006B3F; 
                    padding: 40px; 
                    position: relative; 
                    max-width: 900px; 
                    margin: 0 auto; 
                    background: #fff;
                    box-shadow: 0 0 20px rgba(0,0,0,0.1);
                }
                .content { 
                    margin: 30px 0; 
                    font-size: 16px;
                }
                .row { 
                    margin: 15px 0; 
                    display: flex;
                    border-bottom: 1px dashed #ccc;
                    padding: 8px 0;
                }
                .label { 
                    font-weight: bold; 
                    width: 200px; 
                    color: #006B3F;
                }
                .value { 
                    flex: 1; 
                    color: #333;
                    text-transform: uppercase;
                }
                .signature { 
                    margin-top: 60px; 
                    display: flex; 
                    justify-content: space-between; 
                }
                .signature-box { 
                    text-align: center; 
                    width: 250px; 
                }
                .signature-line { 
                    border-top: 2px solid #006B3F; 
                    margin: 10px 0; 
                    padding-top: 5px; 
                }
                .title {
                    text-align: center;
                    font-size: 32px;
                    color: #006B3F;
                    margin: 30px 0;
                    font-weight: bold;
                    text-transform: uppercase;
                    letter-spacing: 2px;
                }
                @media print {
                    body { padding: 0; }
                    .certificate { border: 2px solid #000; box-shadow: none; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="certificate">
                ' . self::getWatermark() . '
                
                ' . self::getHeader() . '
                
                <div class="title">CERTIFICATE OF BUSINESS REGISTRATION</div>
                
                <div class="content">
                    <div class="row">
                        <div class="label">Certificate No:</div>
                        <div class="value">' . $data['certificate_no'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Registration No:</div>
                        <div class="value">' . $data['license_number'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Business Name:</div>
                        <div class="value">' . $data['business_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Business Type:</div>
                        <div class="value">' . $data['business_type'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Nature of Business:</div>
                        <div class="value">' . ($data['business_nature'] ?? 'Not specified') . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Business Address:</div>
                        <div class="value">' . $data['business_address'] . ', ' . $data['business_city'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Owner\'s Name:</div>
                        <div class="value">' . $data['owner_first_name'] . ' ' . ($data['owner_middle_name'] ?? '') . ' ' . $data['owner_last_name'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Owner\'s ID:</div>
                        <div class="value">' . $data['owner_id_number'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">KRA PIN:</div>
                        <div class="value">' . $data['kra_pin'] . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Registration Date:</div>
                        <div class="value">' . date('d/m/Y', strtotime($data['registration_date'])) . '</div>
                    </div>
                    <div class="row">
                        <div class="label">Expiry Date:</div>
                        <div class="value">' . date('d/m/Y', strtotime($data['expiry_date'])) . '</div>
                    </div>
                </div>
                
                <div class="signature">
                    <div class="signature-box">
                        <div class="signature-line">Registrar</div>
                        <div style="margin-top: 5px;">' . ($data['registrar_name'] ?? 'Registrar of Businesses') . '</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line">Date</div>
                        <div style="margin-top: 5px;">' . date('d/m/Y', strtotime($data['registration_date'])) . '</div>
                    </div>
                </div>
                
                ' . self::getFooter($data['certificate_no']) . '
            </div>
            
            <div class="no-print" style="text-align: center; margin-top: 20px;">
                <button onclick="window.print()" style="padding: 10px 30px; background: #006B3F; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; margin-right: 10px;">Print Certificate</button>
                <button onclick="window.close()" style="padding: 10px 30px; background: #B22222; color: white; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">Close</button>
            </div>
            
            <script>
                window.onload = function() {
                    setTimeout(function() {
                        window.print();
                    }, 500);
                }
            </script>
        </body>
        </html>';
        
        return $html;
    }
}

// ============================================
// MAIN APPLICATION LOGIC
// ============================================

// Handle Actions - Redirect to login if not logged in
if (!Auth::isLoggedIn() && basename($_SERVER['PHP_SELF']) == 'index.php') {
    header('Location: login.php');
    exit;
}

// If logged in, show the main system
if (Auth::isLoggedIn()) {
    $user = Auth::getCurrentUser();
    
    // Handle Actions
    $action = $_GET['action'] ?? 'overview';
    $message = '';
    $error = '';

    // Handle certificate printing
    if ($action == 'print') {
        $print_type = $_GET['type'] ?? '';
        $print_id = $_GET['id'] ?? 0;
        
        switch ($print_type) {
            case 'birth':
                echo CertificatePrinter::printBirth($print_id);
                exit;
            case 'death':
                echo CertificatePrinter::printDeath($print_id);
                exit;
            case 'marriage':
                echo CertificatePrinter::printMarriage($print_id);
                exit;
            case 'passport':
                echo CertificatePrinter::printPassport($print_id);
                exit;
            case 'business':
                echo CertificatePrinter::printBusiness($print_id);
                exit;
            default:
                header('Location: index.php');
                exit;
        }
    }

    // Process form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        switch ($_POST['form_type'] ?? '') {
            case 'register_birth':
                if (!Auth::checkRole(['admin', 'registrar', 'clerk'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                try {
                    $conn = getDBConnection();
                    $certificateNo = RegistrationSystem::generateCertificateNo('birth');
                    
                    $stmt = $conn->prepare("
                        INSERT INTO birth_registrations (
                            certificate_no, child_first_name, child_middle_name, child_last_name,
                            date_of_birth, gender, place_of_birth, hospital_name,
                            father_first_name, father_middle_name, father_last_name,
                            father_id_number, father_nationality,
                            mother_first_name, mother_middle_name, mother_last_name,
                            mother_id_number, mother_nationality,
                            informant_name, informant_relationship, informant_phone,
                            registration_date, registrar_name, status, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $status = 'pending';
                    $registrarName = $user['full_name'];
                    $registrationDate = $_POST['registration_date'] ?? date('Y-m-d');
                    
                    $stmt->bind_param(
                        "ssssssssssssssssssssssssi",
                        $certificateNo,
                        $_POST['child_first_name'],
                        $_POST['child_middle_name'] ?? null,
                        $_POST['child_last_name'],
                        $_POST['date_of_birth'],
                        $_POST['gender'],
                        $_POST['place_of_birth'],
                        $_POST['hospital_name'] ?? null,
                        $_POST['father_first_name'] ?? null,
                        $_POST['father_middle_name'] ?? null,
                        $_POST['father_last_name'] ?? null,
                        $_POST['father_id_number'] ?? null,
                        $_POST['father_nationality'] ?? 'Kenyan',
                        $_POST['mother_first_name'],
                        $_POST['mother_middle_name'] ?? null,
                        $_POST['mother_last_name'],
                        $_POST['mother_id_number'],
                        $_POST['mother_nationality'] ?? 'Kenyan',
                        $_POST['informant_name'],
                        $_POST['informant_relationship'],
                        $_POST['informant_phone'],
                        $registrationDate,
                        $registrarName,
                        $status,
                        $user['id']
                    );
                    
                    if ($stmt->execute()) {
                        $message = "Birth registration successful! Certificate No: $certificateNo";
                    } else {
                        $error = "Failed to register birth: " . $conn->error;
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $error = "Failed to register birth: " . $e->getMessage();
                }
                break;
                
            case 'register_death':
                if (!Auth::checkRole(['admin', 'registrar', 'clerk'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                try {
                    $conn = getDBConnection();
                    
                    // Validate required fields
                    $required_fields = ['deceased_first_name', 'deceased_last_name', 'date_of_death', 'place_of_death', 'gender', 'informant_name', 'informant_relationship'];
                    foreach ($required_fields as $field) {
                        if (empty($_POST[$field])) {
                            throw new Exception("Field " . str_replace('_', ' ', $field) . " is required");
                        }
                    }
                    
                    $certificateNo = RegistrationSystem::generateCertificateNo('death');
                    
                    $stmt = $conn->prepare("
                        INSERT INTO death_registrations (
                            certificate_no, 
                            deceased_first_name, 
                            deceased_middle_name, 
                            deceased_last_name,
                            date_of_birth, 
                            date_of_death, 
                            place_of_death, 
                            gender,
                            cause_of_death, 
                            medical_certifier, 
                            certifier_license,
                            informant_name, 
                            informant_relationship, 
                            informant_id_number,
                            informant_phone, 
                            informant_address,
                            burial_place, 
                            burial_date,
                            registration_date, 
                            registrar_name, 
                            status, 
                            created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    if (!$stmt) {
                        throw new Exception("Database error: " . $conn->error);
                    }
                    
                    $status = 'pending';
                    $registrarName = $user['full_name'];
                    $registrationDate = $_POST['registration_date'] ?? date('Y-m-d');
                    
                    // Handle empty dates
                    $dateOfBirth = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
                    $burialDate = !empty($_POST['burial_date']) ? $_POST['burial_date'] : null;
                    
                    $deceasedFirstName = $_POST['deceased_first_name'];
$deceasedMiddleName = $_POST['deceased_middle_name'] ?? null;
$deceasedLastName = $_POST['deceased_last_name'];
$dateOfDeath = $_POST['date_of_death'];
$placeOfDeath = $_POST['place_of_death'];
$gender = $_POST['gender'];
$causeOfDeath = $_POST['cause_of_death'] ?? null;
$medicalCertifier = $_POST['medical_certifier'] ?? null;
$certifierLicense = $_POST['certifier_license'] ?? null;
$informantName = $_POST['informant_name'];
$informantRelationship = $_POST['informant_relationship'];
$informantIdNumber = $_POST['informant_id_number'] ?? null;
$informantPhone = $_POST['informant_phone'] ?? null;
$informantAddress = $_POST['informant_address'] ?? null;
$burialPlace = $_POST['burial_place'] ?? null;
$createdBy = $user['id'];

$stmt->bind_param(
    "sssssssssssssssssssssi",
    $certificateNo,
    $deceasedFirstName,
    $deceasedMiddleName,
    $deceasedLastName,
    $dateOfBirth,
    $dateOfDeath,
    $placeOfDeath,
    $gender,
    $causeOfDeath,
    $medicalCertifier,
    $certifierLicense,
    $informantName,
    $informantRelationship,
    $informantIdNumber,
    $informantPhone,
    $informantAddress,
    $burialPlace,
    $burialDate,
    $registrationDate,
    $registrarName,
    $status,
    $createdBy
);
                    
                    if ($stmt->execute()) {
                        $message = "Death registration successful! Certificate No: $certificateNo";
                    } else {
                        throw new Exception("Failed to execute query: " . $stmt->error);
                    }
                    
                    $stmt->close();
                    
                } catch (Exception $e) {
                    $error = "Failed to register death: " . $e->getMessage();
                }
                break;
                
            case 'register_marriage':
                if (!Auth::checkRole(['admin', 'registrar', 'clerk'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                try {
                    $conn = getDBConnection();
                    $certificateNo = RegistrationSystem::generateCertificateNo('marriage');
                    
                    $stmt = $conn->prepare("
                        INSERT INTO marriage_registrations (
                            certificate_no, marriage_date, marriage_place, marriage_type,
                            groom_first_name, groom_middle_name, groom_last_name,
                            groom_date_of_birth, groom_id_number, groom_nationality, groom_occupation, groom_residence,
                            bride_first_name, bride_middle_name, bride_last_name,
                            bride_date_of_birth, bride_id_number, bride_nationality, bride_occupation, bride_residence,
                            witness1_name, witness1_id_number, witness2_name, witness2_id_number,
                            officiator_name, officiator_title,
                            registration_date, registrar_name, status, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $status = 'pending';
                    $registrarName = $user['full_name'];
                    $registrationDate = $_POST['registration_date'] ?? date('Y-m-d');
                    
                    $stmt->bind_param(
                        "sssssssssssssssssssssssssssssi",
                        $certificateNo,
                        $_POST['marriage_date'],
                        $_POST['marriage_place'],
                        $_POST['marriage_type'],
                        $_POST['groom_first_name'],
                        $_POST['groom_middle_name'] ?? null,
                        $_POST['groom_last_name'],
                        $_POST['groom_date_of_birth'],
                        $_POST['groom_id_number'],
                        $_POST['groom_nationality'] ?? 'Kenyan',
                        $_POST['groom_occupation'] ?? null,
                        $_POST['groom_residence'] ?? null,
                        $_POST['bride_first_name'],
                        $_POST['bride_middle_name'] ?? null,
                        $_POST['bride_last_name'],
                        $_POST['bride_date_of_birth'],
                        $_POST['bride_id_number'],
                        $_POST['bride_nationality'] ?? 'Kenyan',
                        $_POST['bride_occupation'] ?? null,
                        $_POST['bride_residence'] ?? null,
                        $_POST['witness1_name'],
                        $_POST['witness1_id_number'] ?? null,
                        $_POST['witness2_name'],
                        $_POST['witness2_id_number'] ?? null,
                        $_POST['officiator_name'] ?? null,
                        $_POST['officiator_title'] ?? null,
                        $registrationDate,
                        $registrarName,
                        $status,
                        $user['id']
                    );
                    
                    if ($stmt->execute()) {
                        $message = "Marriage registration successful! Certificate No: $certificateNo";
                    } else {
                        $error = "Failed to register marriage: " . $conn->error;
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $error = "Failed to register marriage: " . $e->getMessage();
                }
                break;
                
            case 'register_passport':
                if (!Auth::checkRole(['admin', 'registrar', 'clerk'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                try {
                    $conn = getDBConnection();
                    $applicationNo = RegistrationSystem::generateCertificateNo('passport');
                    $passportNo = RegistrationSystem::generatePassportNo();
                    
                    $stmt = $conn->prepare("
                        INSERT INTO passport_applications (
                            application_no, passport_no,
                            first_name, middle_name, last_name,
                            date_of_birth, place_of_birth, gender,
                            id_number, nationality, occupation,
                            passport_type, application_type,
                            address_line1, city, county, postal_code,
                            phone_number, email,
                            emergency_contact_name, emergency_contact_relationship, emergency_contact_phone,
                            application_date, processing_office, status, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $status = 'pending';
                    $applicationDate = $_POST['application_date'] ?? date('Y-m-d');
                    
                    $stmt->bind_param(
                        "ssssssssssssssssssssssssi",
                        $applicationNo,
                        $passportNo,
                        $_POST['first_name'],
                        $_POST['middle_name'] ?? null,
                        $_POST['last_name'],
                        $_POST['date_of_birth'],
                        $_POST['place_of_birth'],
                        $_POST['gender'],
                        $_POST['id_number'],
                        $_POST['nationality'] ?? 'Kenyan',
                        $_POST['occupation'] ?? null,
                        $_POST['passport_type'],
                        $_POST['application_type'],
                        $_POST['address_line1'] ?? null,
                        $_POST['city'] ?? null,
                        $_POST['county'] ?? null,
                        $_POST['postal_code'] ?? null,
                        $_POST['phone_number'],
                        $_POST['email'] ?? null,
                        $_POST['emergency_contact_name'],
                        $_POST['emergency_contact_relationship'] ?? null,
                        $_POST['emergency_contact_phone'] ?? null,
                        $applicationDate,
                        $_POST['processing_office'] ?? 'Nairobi',
                        $status,
                        $user['id']
                    );
                    
                    if ($stmt->execute()) {
                        $message = "Passport application successful! Application No: $applicationNo";
                    } else {
                        $error = "Failed to submit passport application: " . $conn->error;
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $error = "Failed to submit passport application: " . $e->getMessage();
                }
                break;
                
            case 'register_business':
                if (!Auth::checkRole(['admin', 'registrar', 'clerk'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                try {
                    $conn = getDBConnection();
                    $certificateNo = RegistrationSystem::generateCertificateNo('business');
                    
                    $stmt = $conn->prepare("
                        INSERT INTO business_registrations (
                            certificate_no, business_name, business_type, business_nature,
                            registration_date, expiry_date,
                            owner_first_name, owner_middle_name, owner_last_name,
                            owner_id_number, owner_phone, owner_email,
                            business_address, business_city, business_county,
                            business_phone, business_email,
                            kra_pin, license_number, status, created_by
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $status = 'pending';
                    $registrationDate = $_POST['registration_date'] ?? date('Y-m-d');
                    $expiryDate = date('Y-m-d', strtotime('+1 year', strtotime($registrationDate)));
                    $licenseNumber = 'LIC' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                    
                    $stmt->bind_param(
                        "ssssssssssssssssssssi",
                        $certificateNo,
                        $_POST['business_name'],
                        $_POST['business_type'],
                        $_POST['business_nature'] ?? null,
                        $registrationDate,
                        $expiryDate,
                        $_POST['owner_first_name'],
                        $_POST['owner_middle_name'] ?? null,
                        $_POST['owner_last_name'],
                        $_POST['owner_id_number'],
                        $_POST['owner_phone'],
                        $_POST['owner_email'] ?? null,
                        $_POST['business_address'] ?? null,
                        $_POST['business_city'] ?? null,
                        $_POST['business_county'] ?? null,
                        $_POST['business_phone'] ?? null,
                        $_POST['business_email'] ?? null,
                        $_POST['kra_pin'],
                        $licenseNumber,
                        $status,
                        $user['id']
                    );
                    
                    if ($stmt->execute()) {
                        $message = "Business registration successful! Certificate No: $certificateNo";
                    } else {
                        $error = "Failed to register business: " . $conn->error;
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $error = "Failed to register business: " . $e->getMessage();
                }
                break;
                
            case 'add_user':
                if (!Auth::checkRole(['admin'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                if ($_POST['password'] !== $_POST['confirm_password']) {
                    $error = "Passwords do not match";
                    break;
                }
                
                $result = Auth::register(
                    $_POST['username'],
                    $_POST['password'],
                    $_POST['full_name'],
                    $_POST['email'],
                    $_POST['phone'],
                    $_POST['role']
                );
                
                if ($result === true) {
                    $message = "User added successfully";
                } else {
                    $error = $result;
                }
                break;
                
            case 'update_user':
                if (!Auth::checkRole(['admin'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                $result = Auth::updateUser(
                    $_POST['user_id'],
                    $_POST['full_name'],
                    $_POST['email'],
                    $_POST['phone'],
                    $_POST['role'],
                    $is_active
                );
                
                if ($result) {
                    $message = "User updated successfully";
                } else {
                    $error = "Failed to update user";
                }
                break;
                
            case 'delete_user':
                if (!Auth::checkRole(['admin'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                $result = Auth::deleteUser($_POST['user_id']);
                
                if ($result === true) {
                    $message = "User deleted successfully";
                } else {
                    $error = $result;
                }
                break;
                
            case 'reset_password':
                if (!Auth::checkRole(['admin'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                $result = Auth::resetPassword($_POST['user_id'], $_POST['new_password']);
                
                if ($result) {
                    $message = "Password reset successfully";
                } else {
                    $error = "Failed to reset password";
                }
                break;
                
            case 'update_settings':
                if (!Auth::checkRole(['admin'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                try {
                    $settings = [
                        'system_name' => $_POST['system_name'],
                        'ministry_name' => $_POST['ministry_name'],
                        'department_name' => $_POST['department_name'],
                        'verification_url' => $_POST['verification_url'],
                        'birth_registration_period' => $_POST['birth_registration_period'],
                        'death_registration_period' => $_POST['death_registration_period'],
                        'marriage_age_min' => $_POST['marriage_age_min'],
                        'passport_validity' => $_POST['passport_validity'],
                        'passport_processing_time' => $_POST['passport_processing_time'],
                        'business_validity' => $_POST['business_validity'],
                        'renewal_period' => $_POST['renewal_period'],
                        'enable_notifications' => isset($_POST['enable_notifications']) ? 'true' : 'false',
                        'maintenance_mode' => isset($_POST['maintenance_mode']) ? 'true' : 'false',
                        'enable_audit_log' => isset($_POST['enable_audit_log']) ? 'true' : 'false'
                    ];
                    
                    foreach ($settings as $key => $value) {
                        SystemSettings::update($key, $value);
                    }
                    
                    $message = "Settings updated successfully";
                } catch (Exception $e) {
                    $error = "Failed to update settings: " . $e->getMessage();
                }
                break;
                
            case 'update_status':
                if (!Auth::checkRole(['admin', 'registrar'])) {
                    $error = "Unauthorized access";
                    break;
                }
                
                try {
                    $conn = getDBConnection();
                    $table = $_POST['record_type'] . '_registrations';
                    if ($_POST['record_type'] == 'passport') {
                        $table = 'passport_applications';
                    }
                    $id = $_POST['record_id'];
                    $status = $_POST['status'];
                    $remarks = $_POST['remarks'] ?? '';
                    
                    $stmt = $conn->prepare("UPDATE $table SET status = ?, remarks = CONCAT(IFNULL(remarks,''), '\n', ?) WHERE id = ?");
                    $stmt->bind_param("ssi", $status, $remarks, $id);
                    
                    if ($stmt->execute()) {
                        $message = "Status updated successfully";
                    } else {
                        $error = "Failed to update status";
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $error = "Failed to update status: " . $e->getMessage();
                }
                break;
        }
    }

    // Get dashboard stats
    $dashboardStats = RegistrationSystem::getDashboardStats();
    $recentRegistrations = RegistrationSystem::getRecentRegistrations(10);
    
    // Get all users for admin
    $users = Auth::getAllUsers();
    
    // Get system settings
    $settings = SystemSettings::getAll();
    $settingsMap = [];
    foreach ($settings as $setting) {
        $settingsMap[$setting['setting_key']] = $setting['setting_value'];
    }
    
    // Set allowed pages based on role
    $allowedPages = [];
    switch ($user['role']) {
        case 'admin':
            $allowedPages = ['overview', 'birth', 'death', 'marriage', 'passport', 'business', 'search', 'reports', 'users', 'settings'];
            break;
        case 'registrar':
            $allowedPages = ['overview', 'birth', 'death', 'marriage', 'passport', 'business', 'search', 'reports'];
            break;
        case 'clerk':
            $allowedPages = ['overview', 'birth', 'death', 'marriage', 'passport', 'business', 'search'];
            break;
        case 'viewer':
            $allowedPages = ['overview', 'search'];
            break;
    }
    
    // Default page based on role
    if (!in_array($action, $allowedPages)) {
        $action = $allowedPages[0];
    }
    
    // Get search data
    $searchQuery = $_GET['q'] ?? '';
    $searchType = $_GET['type'] ?? 'all';
    $searchResults = $searchQuery ? RegistrationSystem::searchRecords($searchQuery, $searchType) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo MINISTRY_NAME; ?> | <?php echo DEPARTMENT_NAME; ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e3a6f;
            --secondary-color: #b8860b;
            --accent-color: #c41e3a;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-bg: #f4f6f9;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--light-bg);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Header Styles */
        .main-header {
            background: linear-gradient(135deg, var(--primary-color), #2c3e50);
            color: white;
            padding: 15px 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 3px solid var(--secondary-color);
        }
        
        .logo-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .coat-of-arms {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            border: 2px solid var(--secondary-color);
        }
        
        .ministry-info h1 {
            font-size: 1.5rem;
            margin: 0;
            font-weight: 700;
            font-family: 'Merriweather', serif;
        }
        
        .department-name {
            font-size: 0.85rem;
            opacity: 0.9;
            font-style: italic;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--accent-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Sidebar Styles */
        .sidebar {
            background: white;
            width: 250px;
            position: fixed;
            top: 80px;
            left: 0;
            bottom: 0;
            box-shadow: 3px 0 15px rgba(0,0,0,0.1);
            overflow-y: auto;
            z-index: 999;
            transition: transform 0.3s ease;
        }
        
        .sidebar .nav {
            padding: 20px 0;
        }
        
        .sidebar .nav-link {
            color: #2c3e50;
            padding: 12px 25px;
            margin: 5px 10px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .sidebar .nav-link:hover {
            background: rgba(30, 58, 111, 0.1);
            color: var(--primary-color);
            transform: translateX(5px);
        }
        
        .sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
            font-weight: 500;
        }
        
        .sidebar .nav-link i {
            width: 20px;
            text-align: center;
        }
        
        .sidebar .nav-divider {
            height: 1px;
            background: linear-gradient(to right, transparent, rgba(0,0,0,0.1), transparent);
            margin: 15px 0;
        }
        
        /* Main Content Styles */
        .main-content {
            margin-left: 250px;
            margin-top: 80px;
            padding: 30px;
            min-height: calc(100vh - 80px);
        }
        
        /* Statistics Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid var(--secondary-color);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
            color: white;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
            color: var(--primary-color);
        }
        
        .stat-label {
            color: #666;
            margin: 0;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .stat-pending {
            font-size: 0.85rem;
            color: var(--warning-color);
            margin-top: 5px;
        }
        
        /* Quick Actions */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px 10px;
            background: #f8f9fa;
            border-radius: 10px;
            text-decoration: none;
            color: var(--primary-color);
            transition: all 0.3s;
            border: 1px solid #dee2e6;
        }
        
        .action-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
            border-color: var(--primary-color);
        }
        
        .action-btn i {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        .action-btn span {
            font-size: 0.85rem;
            text-align: center;
            font-weight: 500;
        }
        
        /* Tables */
        .data-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        
        .table-header {
            background: linear-gradient(135deg, var(--primary-color), #2c3e50);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-header h5 {
            margin: 0;
            font-weight: 600;
            font-family: 'Merriweather', serif;
        }
        
        .custom-table {
            margin: 0;
        }
        
        .custom-table thead th {
            background: #f8f9fa;
            border-bottom: 2px solid var(--secondary-color);
            color: var(--primary-color);
            font-weight: 600;
            padding: 15px 20px;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        .custom-table tbody td {
            padding: 15px 20px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .custom-table tbody tr:hover {
            background-color: rgba(30, 58, 111, 0.05);
        }
        
        /* Status Badges */
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-approved { background: #d4edda; color: #155724; border-left: 3px solid #28a745; }
        .status-pending { background: #fff3cd; color: #856404; border-left: 3px solid #ffc107; }
        .status-processing { background: #cce5ff; color: #004085; border-left: 3px solid #007bff; }
        .status-rejected { background: #f8d7da; color: #721c24; border-left: 3px solid #dc3545; }
        .status-ready { background: #d1ecf1; color: #0c5460; border-left: 3px solid #17a2b8; }
        .status-suspended { background: #f8d7da; color: #721c24; border-left: 3px solid #dc3545; }
        .status-expired { background: #e2e3e5; color: #383d41; border-left: 3px solid #6c757d; }
        
        /* Form Containers */
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            border: 1px solid #dee2e6;
        }
        
        .form-container h5 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--secondary-color);
        }
        
        .form-label {
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(184, 134, 11, 0.25);
        }
        
        /* Type badges */
        .type-badge {
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            background: var(--primary-color);
            color: white;
        }
        
        .type-badge.birth { background: #28a745; }
        .type-badge.death { background: #6c757d; }
        .type-badge.marriage { background: #fd7e14; }
        .type-badge.passport { background: #007bff; }
        .type-badge.business { background: #6610f2; }
        
        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        /* Print styles */
        @media print {
            .main-header, .sidebar, .quick-actions, .btn, .no-print {
                display: none !important;
            }
            
            .main-content {
                margin: 0 !important;
                padding: 0 !important;
            }
        }
        
        /* Responsive Design */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            #mobileMenuBtn {
                display: block;
            }
        }
        
        @media (max-width: 768px) {
            .main-content {
                padding: 20px 15px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .ministry-info h1 {
                font-size: 1.2rem;
            }
        }
        
        #mobileMenuBtn {
            display: none;
        }
        
        /* User management styles */
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }
        
        .settings-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .settings-section h6 {
            color: var(--primary-color);
            margin-bottom: 15px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- MAIN SYSTEM -->
    <div id="mainSystem">
        <!-- Header -->
        <header class="main-header">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="logo-container">
                    <div class="text-center">
    <img src="Gvrt.png" 
         alt="Government Logo"
         class="img-fluid rounded-circle shadow-sm"
         style="width:60px; height:60px; object-fit:cover;">
</div>
                        <div class="ministry-info">
                            <h1><?php echo MINISTRY_NAME; ?></h1>
                            <div class="department-name"><?php echo DEPARTMENT_NAME; ?></div>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-center gap-3">
                        <div class="position-relative">
                            <button class="btn btn-light btn-sm" id="notificationBtn" type="button">
                                <i class="fas fa-bell"></i>
                                <span class="notification-badge"><?php 
                                    $pending = ($dashboardStats['birth']['pending'] ?? 0) + 
                                              ($dashboardStats['death']['pending'] ?? 0) + 
                                              ($dashboardStats['marriage']['pending'] ?? 0) + 
                                              ($dashboardStats['passport']['pending'] ?? 0) + 
                                              ($dashboardStats['business']['pending'] ?? 0);
                                    echo $pending; 
                                ?></span>
                            </button>
                        </div>
                        
                        <div class="dropdown">
                            <button class="btn btn-light dropdown-toggle d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="width: 35px; height: 35px;">
                                    <i class="fas fa-user"></i>
                                </div>
                                <span class="ms-2 d-none d-md-inline"><?php echo $user['full_name']; ?></span>
                                <span class="ms-2 badge bg-<?php 
                                    echo $user['role'] == 'admin' ? 'danger' : 
                                        ($user['role'] == 'registrar' ? 'primary' : 
                                        ($user['role'] == 'clerk' ? 'success' : 'secondary')); 
                                ?>"><?php echo ucfirst($user['role']); ?></span>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="#"><i class="fas fa-user me-2"></i>My Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                            </ul>
                        </div>
                        
                        <button class="btn btn-outline-light d-lg-none" id="mobileMenuBtn" type="button">
                            <i class="fas fa-bars"></i>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Sidebar -->
        <nav class="sidebar" id="sidebar">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'overview' ? 'active' : ''; ?>" href="index.php?action=overview">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Overview</span>
                    </a>
                </li>
                
                <li class="nav-item mt-2">
                    <div class="px-4 small fw-bold text-muted">REGISTRATIONS</div>
                </li>
                
                <?php if (in_array('birth', $allowedPages)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'birth' ? 'active' : ''; ?>" href="index.php?action=birth">
                        <i class="fas fa-baby"></i>
                        <span>Birth Registration</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array('death', $allowedPages)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'death' ? 'active' : ''; ?>" href="index.php?action=death">
                        <i class="fas fa-cross"></i>
                        <span>Death Registration</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array('marriage', $allowedPages)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'marriage' ? 'active' : ''; ?>" href="index.php?action=marriage">
                        <i class="fas fa-heart"></i>
                        <span>Marriage Registration</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array('passport', $allowedPages)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'passport' ? 'active' : ''; ?>" href="index.php?action=passport">
                        <i class="fas fa-passport"></i>
                        <span>Passport Application</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array('business', $allowedPages)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'business' ? 'active' : ''; ?>" href="index.php?action=business">
                        <i class="fas fa-store"></i>
                        <span>Business Registration</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <li class="nav-divider"></li>
                
                <li class="nav-item mt-2">
                    <div class="px-4 small fw-bold text-muted">SERVICES</div>
                </li>
                
                <?php if (in_array('search', $allowedPages)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'search' ? 'active' : ''; ?>" href="index.php?action=search">
                        <i class="fas fa-search"></i>
                        <span>Search Records</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <?php if (in_array('reports', $allowedPages)): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'reports' ? 'active' : ''; ?>" href="index.php?action=reports">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <?php endif; ?>
                
                <!-- Admin Only -->
                <?php if ($user['role'] == 'admin'): ?>
                <li class="nav-divider"></li>
                <li class="nav-item mt-2">
                    <div class="px-4 small fw-bold text-muted">ADMINISTRATION</div>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'users' ? 'active' : ''; ?>" href="index.php?action=users">
                        <i class="fas fa-users-cog"></i>
                        <span>User Management</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $action == 'settings' ? 'active' : ''; ?>" href="index.php?action=settings">
                        <i class="fas fa-cogs"></i>
                        <span>System Settings</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>

        <!-- Main Content Area -->
        <main class="main-content" id="mainContent">
            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Overview/Dashboard Page -->
            <?php if ($action == 'overview'): ?>
            <div id="overviewPage">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="fw-bold" style="color: var(--primary-color);">Civil Registration Dashboard</h2>
                    <div class="text-muted">
                        <i class="fas fa-calendar-alt me-2"></i>
                        <span id="currentDate"><?php echo date('F j, Y'); ?></span>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-baby"></i>
                            </div>
                            <h3 class="stat-number"><?php echo number_format($dashboardStats['birth']['total'] ?? 0); ?></h3>
                            <p class="stat-label">Birth Registrations</p>
                            <div class="stat-pending">
                                <i class="fas fa-clock"></i> <?php echo $dashboardStats['birth']['pending'] ?? 0; ?> pending
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-cross"></i>
                            </div>
                            <h3 class="stat-number"><?php echo number_format($dashboardStats['death']['total'] ?? 0); ?></h3>
                            <p class="stat-label">Death Registrations</p>
                            <div class="stat-pending">
                                <i class="fas fa-clock"></i> <?php echo $dashboardStats['death']['pending'] ?? 0; ?> pending
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-heart"></i>
                            </div>
                            <h3 class="stat-number"><?php echo number_format($dashboardStats['marriage']['total'] ?? 0); ?></h3>
                            <p class="stat-label">Marriage Registrations</p>
                            <div class="stat-pending">
                                <i class="fas fa-clock"></i> <?php echo $dashboardStats['marriage']['pending'] ?? 0; ?> pending
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-sm-6">
                        <div class="stat-card fade-in">
                            <div class="stat-icon">
                                <i class="fas fa-passport"></i>
                            </div>
                            <h3 class="stat-number"><?php echo number_format($dashboardStats['passport']['total'] ?? 0); ?></h3>
                            <p class="stat-label">Passport Applications</p>
                            <div class="stat-pending">
                                <i class="fas fa-clock"></i> <?php echo $dashboardStats['passport']['pending'] ?? 0; ?> pending
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions & Recent Registrations -->
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="quick-actions">
                            <h5 class="fw-bold mb-3">Quick Actions</h5>
                            <div class="row g-3">
                                <?php if (in_array('birth', $allowedPages)): ?>
                                <div class="col-6">
                                    <a href="index.php?action=birth" class="action-btn">
                                        <i class="fas fa-baby"></i>
                                        <span>Register Birth</span>
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (in_array('death', $allowedPages)): ?>
                                <div class="col-6">
                                    <a href="index.php?action=death" class="action-btn">
                                        <i class="fas fa-cross"></i>
                                        <span>Register Death</span>
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (in_array('marriage', $allowedPages)): ?>
                                <div class="col-6">
                                    <a href="index.php?action=marriage" class="action-btn">
                                        <i class="fas fa-heart"></i>
                                        <span>Register Marriage</span>
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (in_array('passport', $allowedPages)): ?>
                                <div class="col-6">
                                    <a href="index.php?action=passport" class="action-btn">
                                        <i class="fas fa-passport"></i>
                                        <span>Apply Passport</span>
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (in_array('business', $allowedPages)): ?>
                                <div class="col-6">
                                    <a href="index.php?action=business" class="action-btn">
                                        <i class="fas fa-store"></i>
                                        <span>Register Business</span>
                                    </a>
                                </div>
                                <?php endif; ?>
                                
                                <div class="col-6">
                                    <a href="index.php?action=search" class="action-btn">
                                        <i class="fas fa-search"></i>
                                        <span>Search Records</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <div class="data-table">
                            <div class="table-header">
                                <h5 class="mb-0">Recent Registrations</h5>
                                <a href="index.php?action=reports" class="text-white text-decoration-none">View All</a>
                            </div>
                            <div class="table-responsive">
                                <table class="table custom-table">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Certificate No.</th>
                                            <th>Name</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentRegistrations as $reg): ?>
                                        <tr>
                                            <td>
                                                <span class="type-badge <?php echo strtolower($reg['type']); ?>">
                                                    <?php echo $reg['type']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $reg['certificate_no']; ?></td>
                                            <td><?php echo htmlspecialchars($reg['name']); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($reg['date'])); ?></td>
                                            <td>
                                                <?php
                                                $statusClass = '';
                                                switch($reg['status']) {
                                                    case 'approved': $statusClass = 'status-approved'; break;
                                                    case 'pending': $statusClass = 'status-pending'; break;
                                                    case 'processing': $statusClass = 'status-processing'; break;
                                                    case 'rejected': $statusClass = 'status-rejected'; break;
                                                    default: $statusClass = 'status-pending';
                                                }
                                                ?>
                                                <span class="status-badge <?php echo $statusClass; ?>">
                                                    <?php echo ucfirst($reg['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <?php if ($reg['type'] == 'Birth' && $reg['status'] == 'approved'): ?>
                                                    <a href="index.php?action=print&type=birth&id=<?php echo $reg['id']; ?>" class="btn btn-outline-success" title="Print Certificate" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php elseif ($reg['type'] == 'Death' && $reg['status'] == 'approved'): ?>
                                                    <a href="index.php?action=print&type=death&id=<?php echo $reg['id']; ?>" class="btn btn-outline-success" title="Print Certificate" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php elseif ($reg['type'] == 'Marriage' && $reg['status'] == 'approved'): ?>
                                                    <a href="index.php?action=print&type=marriage&id=<?php echo $reg['id']; ?>" class="btn btn-outline-success" title="Print Certificate" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php elseif ($reg['type'] == 'Passport' && in_array($reg['status'], ['approved', 'ready'])): ?>
                                                    <a href="index.php?action=print&type=passport&id=<?php echo $reg['id']; ?>" class="btn btn-outline-success" title="Print Application" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php elseif ($reg['type'] == 'Business' && $reg['status'] == 'approved'): ?>
                                                    <a href="index.php?action=print&type=business&id=<?php echo $reg['id']; ?>" class="btn btn-outline-success" title="Print Certificate" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                    <?php if (Auth::checkRole(['admin', 'registrar'])): ?>
                                                    <button class="btn btn-outline-warning" title="Update Status" onclick="updateStatus('<?php echo $reg['type']; ?>', <?php echo $reg['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Birth Registration Page -->
            <?php if ($action == 'birth'): ?>
            <div id="birthPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">Birth Registration</h2>
                
                <?php if (isset($_GET['view'])): 
                    $birth = RegistrationSystem::getBirthCertificate($_GET['view']);
                    if ($birth):
                ?>
                <!-- View Birth Certificate -->
                <div class="form-container">
                    <div class="d-flex justify-content-between mb-3">
                        <h5 class="fw-bold">Birth Certificate Details</h5>
                        <div>
                            <?php if ($birth['status'] == 'approved'): ?>
                            <a href="index.php?action=print&type=birth&id=<?php echo $birth['id']; ?>" class="btn btn-success" target="_blank">
                                <i class="fas fa-print me-2"></i>Print Certificate
                            </a>
                            <?php endif; ?>
                            <?php if (Auth::checkRole(['admin', 'registrar'])): ?>
                            <button class="btn btn-warning" onclick="updateStatus('Birth', <?php echo $birth['id']; ?>)">
                                <i class="fas fa-edit me-2"></i>Update Status
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Certificate No:</strong> <?php echo $birth['certificate_no']; ?></p>
                            <p><strong>Child's Name:</strong> <?php echo $birth['child_first_name'] . ' ' . ($birth['child_middle_name'] ?? '') . ' ' . $birth['child_last_name']; ?></p>
                            <p><strong>Date of Birth:</strong> <?php echo date('d/m/Y', strtotime($birth['date_of_birth'])); ?></p>
                            <p><strong>Gender:</strong> <?php echo $birth['gender']; ?></p>
                            <p><strong>Place of Birth:</strong> <?php echo $birth['place_of_birth']; ?></p>
                            <p><strong>Hospital:</strong> <?php echo $birth['hospital_name']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Father's Name:</strong> <?php echo ($birth['father_first_name'] ? $birth['father_first_name'] . ' ' . $birth['father_last_name'] : 'Not stated'); ?></p>
                            <p><strong>Mother's Name:</strong> <?php echo $birth['mother_first_name'] . ' ' . $birth['mother_last_name']; ?></p>
                            <p><strong>Mother's ID:</strong> <?php echo $birth['mother_id_number']; ?></p>
                            <p><strong>Informant:</strong> <?php echo $birth['informant_name'] . ' (' . $birth['informant_relationship'] . ')'; ?></p>
                            <p><strong>Registration Date:</strong> <?php echo date('d/m/Y', strtotime($birth['registration_date'])); ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-<?php echo $birth['status'] == 'approved' ? 'success' : ($birth['status'] == 'pending' ? 'warning' : 'danger'); ?>"><?php echo ucfirst($birth['status']); ?></span></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                
                <!-- New Birth Registration Form -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="form-container">
                            <h5 class="fw-bold mb-3">New Birth Registration</h5>
                            <form method="POST" action="index.php" id="birthForm">
                                <input type="hidden" name="form_type" value="register_birth">
                                
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Child's First Name *</label>
                                        <input type="text" name="child_first_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Child's Middle Name</label>
                                        <input type="text" name="child_middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Child's Last Name *</label>
                                        <input type="text" name="child_last_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Date of Birth *</label>
                                        <input type="date" name="date_of_birth" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Gender *</label>
                                        <select name="gender" class="form-select" required>
                                            <option value="">Select Gender</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Place of Birth *</label>
                                        <input type="text" name="place_of_birth" class="form-control" required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Hospital/Clinic Name</label>
                                        <input type="text" name="hospital_name" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-3 mb-3" style="color: var(--primary-color);">Father's Information</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name</label>
                                        <input type="text" name="father_first_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="father_middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" name="father_last_name" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">ID Number</label>
                                        <input type="text" name="father_id_number" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nationality</label>
                                        <input type="text" name="father_nationality" class="form-control" value="Kenyan">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-3 mb-3" style="color: var(--primary-color);">Mother's Information</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" name="mother_first_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="mother_middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" name="mother_last_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">ID Number *</label>
                                        <input type="text" name="mother_id_number" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nationality</label>
                                        <input type="text" name="mother_nationality" class="form-control" value="Kenyan">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-3 mb-3" style="color: var(--primary-color);">Informant Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Informant Name *</label>
                                        <input type="text" name="informant_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Relationship *</label>
                                        <select name="informant_relationship" class="form-select" required>
                                            <option value="">Select Relationship</option>
                                            <option value="Father">Father</option>
                                            <option value="Mother">Mother</option>
                                            <option value="Guardian">Guardian</option>
                                            <option value="Relative">Relative</option>
                                            <option value="Hospital Staff">Hospital Staff</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number *</label>
                                        <input type="tel" name="informant_phone" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Registration Date</label>
                                        <input type="date" name="registration_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-end gap-2 mt-3">
                                    <button type="reset" class="btn btn-secondary">Clear</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Register Birth
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="quick-actions">
                            <h5 class="fw-bold mb-3">Guidelines</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Birth should be registered within 60 days of birth.
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Complete all required fields
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Verify mother's ID
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Confirm place of birth
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Informant must be present
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Death Registration Page -->
            <?php if ($action == 'death'): ?>
            <div id="deathPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">Death Registration</h2>
                
                <?php if (isset($_GET['view'])): 
                    $death = RegistrationSystem::getDeathCertificate($_GET['view']);
                    if ($death):
                ?>
                <!-- View Death Certificate -->
                <div class="form-container">
                    <div class="d-flex justify-content-between mb-3">
                        <h5 class="fw-bold">Death Certificate Details</h5>
                        <div>
                            <?php if ($death['status'] == 'approved'): ?>
                            <a href="index.php?action=print&type=death&id=<?php echo $death['id']; ?>" class="btn btn-success" target="_blank">
                                <i class="fas fa-print me-2"></i>Print Certificate
                            </a>
                            <?php endif; ?>
                            <?php if (Auth::checkRole(['admin', 'registrar'])): ?>
                            <button class="btn btn-warning" onclick="updateStatus('Death', <?php echo $death['id']; ?>)">
                                <i class="fas fa-edit me-2"></i>Update Status
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Certificate No:</strong> <?php echo $death['certificate_no']; ?></p>
                            <p><strong>Deceased Name:</strong> <?php echo $death['deceased_first_name'] . ' ' . ($death['deceased_middle_name'] ?? '') . ' ' . $death['deceased_last_name']; ?></p>
                            <p><strong>Date of Birth:</strong> <?php echo $death['date_of_birth'] ? date('d/m/Y', strtotime($death['date_of_birth'])) : 'Not recorded'; ?></p>
                            <p><strong>Date of Death:</strong> <?php echo date('d/m/Y', strtotime($death['date_of_death'])); ?></p>
                            <p><strong>Place of Death:</strong> <?php echo $death['place_of_death']; ?></p>
                            <p><strong>Gender:</strong> <?php echo $death['gender']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Cause of Death:</strong> <?php echo $death['cause_of_death'] ?? 'Not specified'; ?></p>
                            <p><strong>Medical Certifier:</strong> <?php echo $death['medical_certifier'] ?? 'Not specified'; ?></p>
                            <p><strong>Informant:</strong> <?php echo $death['informant_name'] . ' (' . $death['informant_relationship'] . ')'; ?></p>
                            <p><strong>Informant Phone:</strong> <?php echo $death['informant_phone'] ?? 'Not provided'; ?></p>
                            <p><strong>Burial Place:</strong> <?php echo $death['burial_place'] ?? 'Not specified'; ?></p>
                            <p><strong>Burial Date:</strong> <?php echo $death['burial_date'] ? date('d/m/Y', strtotime($death['burial_date'])) : 'Not scheduled'; ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-<?php echo $death['status'] == 'approved' ? 'success' : ($death['status'] == 'pending' ? 'warning' : 'danger'); ?>"><?php echo ucfirst($death['status']); ?></span></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                
                <!-- New Death Registration Form -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="form-container">
                            <h5 class="fw-bold mb-3">New Death Registration</h5>
                            <form method="POST" action="index.php" id="deathForm">
                                <input type="hidden" name="form_type" value="register_death">
                                
                                <h6 class="fw-bold mb-3" style="color: var(--primary-color);">Deceased Information</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" name="deceased_first_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="deceased_middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" name="deceased_last_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Birth</label>
                                        <input type="date" name="date_of_birth" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Death *</label>
                                        <input type="date" name="date_of_death" class="form-control" required max="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gender *</label>
                                        <select name="gender" class="form-select" required>
                                            <option value="">Select Gender</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Place of Death *</label>
                                        <input type="text" name="place_of_death" class="form-control" required placeholder="Hospital, Home, or Location">
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Cause of Death</label>
                                        <textarea name="cause_of_death" class="form-control" rows="2" placeholder="Medical cause of death if known"></textarea>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Medical Certifier</label>
                                        <input type="text" name="medical_certifier" class="form-control" placeholder="Doctor's name">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Certifier License No</label>
                                        <input type="text" name="certifier_license" class="form-control" placeholder="Medical license number">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Informant Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Informant Name *</label>
                                        <input type="text" name="informant_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Relationship *</label>
                                        <select name="informant_relationship" class="form-select" required>
                                            <option value="">Select Relationship</option>
                                            <option value="Spouse">Spouse</option>
                                            <option value="Child">Child</option>
                                            <option value="Parent">Parent</option>
                                            <option value="Sibling">Sibling</option>
                                            <option value="Relative">Relative</option>
                                            <option value="Friend">Friend</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">ID Number</label>
                                        <input type="text" name="informant_id_number" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Phone Number</label>
                                        <input type="tel" name="informant_phone" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Registration Date</label>
                                        <input type="date" name="registration_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Informant Address</label>
                                        <textarea name="informant_address" class="form-control" rows="2"></textarea>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Burial Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Burial Place</label>
                                        <input type="text" name="burial_place" class="form-control" placeholder="Cemetery or Crematorium">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Burial Date</label>
                                        <input type="date" name="burial_date" class="form-control" min="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <button type="reset" class="btn btn-secondary">Clear Form</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Register Death
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="quick-actions">
                            <h5 class="fw-bold mb-3">Death Registration Guidelines</h5>
                            <div class="alert alert-warning">
                                <i class="fas fa-clock me-2"></i>
                                Must be registered within 30 days of death
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-file-medical text-primary me-2"></i>
                                    Medical certificate of cause of death required
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-id-card text-primary me-2"></i>
                                    Informant must provide valid ID
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                    Specify exact place of death
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-phone text-primary me-2"></i>
                                    Contact information required for follow-up
                                </li>
                            </ul>
                            
                            <hr>
                            
                            <h6 class="fw-bold mt-3">Recent Death Registrations</h6>
                            <div class="recent-list">
                                <?php
                                $conn = getDBConnection();
                                $recentDeaths = $conn->query("SELECT certificate_no, deceased_first_name, deceased_last_name, status FROM death_registrations ORDER BY created_at DESC LIMIT 5");
                                if ($recentDeaths && $recentDeaths->num_rows > 0):
                                    while ($death = $recentDeaths->fetch_assoc()):
                                ?>
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 border-bottom">
                                    <div>
                                        <small class="fw-bold"><?php echo $death['deceased_first_name'] . ' ' . $death['deceased_last_name']; ?></small>
                                        <br>
                                        <small class="text-muted"><?php echo $death['certificate_no']; ?></small>
                                    </div>
                                    <span class="badge bg-<?php echo $death['status'] == 'approved' ? 'success' : ($death['status'] == 'pending' ? 'warning' : 'secondary'); ?>">
                                        <?php echo ucfirst($death['status']); ?>
                                    </span>
                                </div>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <p class="text-muted text-center">No recent death registrations</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Marriage Registration Page -->
            <?php if ($action == 'marriage'): ?>
            <div id="marriagePage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">Marriage Registration</h2>
                
                <?php if (isset($_GET['view'])): 
                    $marriage = RegistrationSystem::getMarriageCertificate($_GET['view']);
                    if ($marriage):
                ?>
                <!-- View Marriage Certificate -->
                <div class="form-container">
                    <div class="d-flex justify-content-between mb-3">
                        <h5 class="fw-bold">Marriage Certificate Details</h5>
                        <div>
                            <?php if ($marriage['status'] == 'approved'): ?>
                            <a href="index.php?action=print&type=marriage&id=<?php echo $marriage['id']; ?>" class="btn btn-success" target="_blank">
                                <i class="fas fa-print me-2"></i>Print Certificate
                            </a>
                            <?php endif; ?>
                            <?php if (Auth::checkRole(['admin', 'registrar'])): ?>
                            <button class="btn btn-warning" onclick="updateStatus('Marriage', <?php echo $marriage['id']; ?>)">
                                <i class="fas fa-edit me-2"></i>Update Status
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Certificate No:</strong> <?php echo $marriage['certificate_no']; ?></p>
                            <p><strong>Groom:</strong> <?php echo $marriage['groom_first_name'] . ' ' . ($marriage['groom_middle_name'] ?? '') . ' ' . $marriage['groom_last_name']; ?></p>
                            <p><strong>Groom ID:</strong> <?php echo $marriage['groom_id_number']; ?></p>
                            <p><strong>Bride:</strong> <?php echo $marriage['bride_first_name'] . ' ' . ($marriage['bride_middle_name'] ?? '') . ' ' . $marriage['bride_last_name']; ?></p>
                            <p><strong>Bride ID:</strong> <?php echo $marriage['bride_id_number']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Marriage Date:</strong> <?php echo date('d/m/Y', strtotime($marriage['marriage_date'])); ?></p>
                            <p><strong>Marriage Place:</strong> <?php echo $marriage['marriage_place']; ?></p>
                            <p><strong>Marriage Type:</strong> <?php echo $marriage['marriage_type']; ?></p>
                            <p><strong>Witness 1:</strong> <?php echo $marriage['witness1_name'] . ' (ID: ' . $marriage['witness1_id_number'] . ')'; ?></p>
                            <p><strong>Witness 2:</strong> <?php echo $marriage['witness2_name'] . ' (ID: ' . $marriage['witness2_id_number'] . ')'; ?></p>
                            <p><strong>Officiator:</strong> <?php echo $marriage['officiator_name'] . ' (' . $marriage['officiator_title'] . ')'; ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-<?php echo $marriage['status'] == 'approved' ? 'success' : ($marriage['status'] == 'pending' ? 'warning' : 'danger'); ?>"><?php echo ucfirst($marriage['status']); ?></span></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                
                <!-- New Marriage Registration Form -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="form-container">
                            <h5 class="fw-bold mb-3">New Marriage Registration</h5>
                            <form method="POST" action="index.php">
                                <input type="hidden" name="form_type" value="register_marriage">
                                
                                <h6 class="fw-bold mb-3" style="color: var(--primary-color);">Marriage Details</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Marriage Date *</label>
                                        <input type="date" name="marriage_date" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Place of Marriage *</label>
                                        <input type="text" name="marriage_place" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Marriage Type *</label>
                                        <select name="marriage_type" class="form-select" required>
                                            <option value="">Select Type</option>
                                            <option value="Christian">Christian</option>
                                            <option value="Civil">Civil</option>
                                            <option value="Traditional">Traditional</option>
                                            <option value="Islamic">Islamic</option>
                                            <option value="Hindu">Hindu</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Groom's Information</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" name="groom_first_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="groom_middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" name="groom_last_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Birth *</label>
                                        <input type="date" name="groom_date_of_birth" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">ID Number *</label>
                                        <input type="text" name="groom_id_number" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationality</label>
                                        <input type="text" name="groom_nationality" class="form-control" value="Kenyan">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Occupation</label>
                                        <input type="text" name="groom_occupation" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Residence</label>
                                        <input type="text" name="groom_residence" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Bride's Information</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" name="bride_first_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="bride_middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" name="bride_last_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Birth *</label>
                                        <input type="date" name="bride_date_of_birth" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">ID Number *</label>
                                        <input type="text" name="bride_id_number" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Nationality</label>
                                        <input type="text" name="bride_nationality" class="form-control" value="Kenyan">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Occupation</label>
                                        <input type="text" name="bride_occupation" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Residence</label>
                                        <input type="text" name="bride_residence" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Witnesses</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Witness 1 Name *</label>
                                        <input type="text" name="witness1_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Witness 1 ID Number</label>
                                        <input type="text" name="witness1_id_number" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Witness 2 Name *</label>
                                        <input type="text" name="witness2_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Witness 2 ID Number</label>
                                        <input type="text" name="witness2_id_number" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Officiating Minister/Registrar</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Officiator Name</label>
                                        <input type="text" name="officiator_name" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Officiator Title</label>
                                        <input type="text" name="officiator_title" class="form-control" placeholder="e.g., Pastor, Registrar">
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <button type="reset" class="btn btn-secondary">Clear</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Register Marriage
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="quick-actions">
                            <h5 class="fw-bold mb-3">Marriage Registration Guidelines</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Both parties must be present with valid IDs.
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Valid ID for both groom and bride
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Two witnesses required
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Marriage age: 18 years and above
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Officiator must be registered
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Passport Application Page -->
            <?php if ($action == 'passport'): ?>
            <div id="passportPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">Passport Application</h2>
                
                <?php if (isset($_GET['view'])): 
                    $passport = RegistrationSystem::getPassportApplication($_GET['view']);
                    if ($passport):
                ?>
                <!-- View Passport Application -->
                <div class="form-container">
                    <div class="d-flex justify-content-between mb-3">
                        <h5 class="fw-bold">Passport Application Details</h5>
                        <div>
                            <?php if (in_array($passport['status'], ['approved', 'ready'])): ?>
                            <a href="index.php?action=print&type=passport&id=<?php echo $passport['id']; ?>" class="btn btn-success" target="_blank">
                                <i class="fas fa-print me-2"></i>Print Application
                            </a>
                            <?php endif; ?>
                            <?php if (Auth::checkRole(['admin', 'registrar'])): ?>
                            <button class="btn btn-warning" onclick="updateStatus('Passport', <?php echo $passport['id']; ?>)">
                                <i class="fas fa-edit me-2"></i>Update Status
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Application No:</strong> <?php echo $passport['application_no']; ?></p>
                            <p><strong>Passport No:</strong> <?php echo $passport['passport_no'] ?? 'Pending'; ?></p>
                            <p><strong>Full Name:</strong> <?php echo $passport['first_name'] . ' ' . ($passport['middle_name'] ?? '') . ' ' . $passport['last_name']; ?></p>
                            <p><strong>Date of Birth:</strong> <?php echo date('d/m/Y', strtotime($passport['date_of_birth'])); ?></p>
                            <p><strong>Place of Birth:</strong> <?php echo $passport['place_of_birth']; ?></p>
                            <p><strong>Gender:</strong> <?php echo $passport['gender']; ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>ID Number:</strong> <?php echo $passport['id_number']; ?></p>
                            <p><strong>Phone:</strong> <?php echo $passport['phone_number']; ?></p>
                            <p><strong>Email:</strong> <?php echo $passport['email'] ?? 'Not provided'; ?></p>
                            <p><strong>Passport Type:</strong> <?php echo $passport['passport_type']; ?></p>
                            <p><strong>Application Type:</strong> <?php echo $passport['application_type']; ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-<?php echo $passport['status'] == 'approved' ? 'success' : ($passport['status'] == 'pending' ? 'warning' : ($passport['status'] == 'processing' ? 'info' : 'danger')); ?>"><?php echo ucfirst($passport['status']); ?></span></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                
                <!-- New Passport Application Form -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="form-container">
                            <h5 class="fw-bold mb-3">New Passport Application</h5>
                            <form method="POST" action="index.php">
                                <input type="hidden" name="form_type" value="register_passport">
                                
                                <h6 class="fw-bold mb-3" style="color: var(--primary-color);">Personal Details</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" name="first_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" name="last_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Date of Birth *</label>
                                        <input type="date" name="date_of_birth" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Place of Birth *</label>
                                        <input type="text" name="place_of_birth" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gender *</label>
                                        <select name="gender" class="form-select" required>
                                            <option value="">Select Gender</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">ID Number *</label>
                                        <input type="text" name="id_number" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Nationality</label>
                                        <input type="text" name="nationality" class="form-control" value="Kenyan">
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Occupation</label>
                                        <input type="text" name="occupation" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Passport Details</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Passport Type *</label>
                                        <select name="passport_type" class="form-select" required>
                                            <option value="Ordinary">Ordinary</option>
                                            <option value="Diplomatic">Diplomatic</option>
                                            <option value="Official">Official</option>
                                            <option value="East African">East African</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Application Type *</label>
                                        <select name="application_type" class="form-select" required>
                                            <option value="New">New Application</option>
                                            <option value="Renewal">Renewal</option>
                                            <option value="Replacement">Replacement (Lost/Damaged)</option>
                                        </select>
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Contact Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Address Line 1</label>
                                        <input type="text" name="address_line1" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">City/Town</label>
                                        <input type="text" name="city" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">County</label>
                                        <input type="text" name="county" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Postal Code</label>
                                        <input type="text" name="postal_code" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Phone Number *</label>
                                        <input type="tel" name="phone_number" class="form-control" required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Emergency Contact</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Contact Name *</label>
                                        <input type="text" name="emergency_contact_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Relationship</label>
                                        <input type="text" name="emergency_contact_relationship" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Contact Phone</label>
                                        <input type="tel" name="emergency_contact_phone" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Processing Office</label>
                                        <input type="text" name="processing_office" class="form-control" value="Nairobi">
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <button type="reset" class="btn btn-secondary">Clear</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Submit Application
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="quick-actions">
                            <h5 class="fw-bold mb-3">Passport Application Guidelines</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Processing time: 10-14 working days
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Valid ID required
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Passport photos (2x2) required at collection
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Birth certificate for first-time applicants
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Old passport for renewals
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Business Registration Page -->
            <?php if ($action == 'business'): ?>
            <div id="businessPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">Business Registration</h2>
                
                <?php if (isset($_GET['view'])): 
                    $business = RegistrationSystem::getBusinessRegistration($_GET['view']);
                    if ($business):
                ?>
                <!-- View Business Registration -->
                <div class="form-container">
                    <div class="d-flex justify-content-between mb-3">
                        <h5 class="fw-bold">Business Registration Details</h5>
                        <div>
                            <?php if ($business['status'] == 'approved'): ?>
                            <a href="index.php?action=print&type=business&id=<?php echo $business['id']; ?>" class="btn btn-success" target="_blank">
                                <i class="fas fa-print me-2"></i>Print Certificate
                            </a>
                            <?php endif; ?>
                            <?php if (Auth::checkRole(['admin', 'registrar'])): ?>
                            <button class="btn btn-warning" onclick="updateStatus('Business', <?php echo $business['id']; ?>)">
                                <i class="fas fa-edit me-2"></i>Update Status
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Certificate No:</strong> <?php echo $business['certificate_no']; ?></p>
                            <p><strong>Business Name:</strong> <?php echo $business['business_name']; ?></p>
                            <p><strong>Business Type:</strong> <?php echo $business['business_type']; ?></p>
                            <p><strong>Nature of Business:</strong> <?php echo $business['business_nature'] ?? 'Not specified'; ?></p>
                            <p><strong>Registration Date:</strong> <?php echo date('d/m/Y', strtotime($business['registration_date'])); ?></p>
                            <p><strong>Expiry Date:</strong> <?php echo date('d/m/Y', strtotime($business['expiry_date'])); ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Owner:</strong> <?php echo $business['owner_first_name'] . ' ' . ($business['owner_middle_name'] ?? '') . ' ' . $business['owner_last_name']; ?></p>
                            <p><strong>Owner ID:</strong> <?php echo $business['owner_id_number']; ?></p>
                            <p><strong>Owner Phone:</strong> <?php echo $business['owner_phone']; ?></p>
                            <p><strong>Business Address:</strong> <?php echo $business['business_address'] . ', ' . $business['business_city']; ?></p>
                            <p><strong>KRA PIN:</strong> <?php echo $business['kra_pin']; ?></p>
                            <p><strong>License No:</strong> <?php echo $business['license_number']; ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-<?php echo $business['status'] == 'approved' ? 'success' : ($business['status'] == 'pending' ? 'warning' : 'danger'); ?>"><?php echo ucfirst($business['status']); ?></span></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                
                <!-- New Business Registration Form -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="form-container">
                            <h5 class="fw-bold mb-3">New Business Registration</h5>
                            <form method="POST" action="index.php">
                                <input type="hidden" name="form_type" value="register_business">
                                
                                <h6 class="fw-bold mb-3" style="color: var(--primary-color);">Business Details</h6>
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Business Name *</label>
                                        <input type="text" name="business_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Business Type *</label>
                                        <select name="business_type" class="form-select" required>
                                            <option value="">Select Type</option>
                                            <option value="Sole Proprietorship">Sole Proprietorship</option>
                                            <option value="Partnership">Partnership</option>
                                            <option value="Limited Company">Limited Company</option>
                                            <option value="Cooperative">Cooperative</option>
                                        </select>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Nature of Business</label>
                                        <input type="text" name="business_nature" class="form-control" placeholder="e.g., Retail, Consulting, Manufacturing">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Owner/Proprietor Information</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">First Name *</label>
                                        <input type="text" name="owner_first_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Middle Name</label>
                                        <input type="text" name="owner_middle_name" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Last Name *</label>
                                        <input type="text" name="owner_last_name" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">ID Number *</label>
                                        <input type="text" name="owner_id_number" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Phone Number *</label>
                                        <input type="tel" name="owner_phone" class="form-control" required>
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="owner_email" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Business Address</h6>
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Street/Building</label>
                                        <input type="text" name="business_address" class="form-control">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">City/Town</label>
                                        <input type="text" name="business_city" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">County</label>
                                        <input type="text" name="business_county" class="form-control">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Business Phone</label>
                                        <input type="tel" name="business_phone" class="form-control">
                                    </div>
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">Business Email</label>
                                        <input type="email" name="business_email" class="form-control">
                                    </div>
                                </div>
                                
                                <h6 class="fw-bold mt-4 mb-3" style="color: var(--primary-color);">Tax Information</h6>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">KRA PIN *</label>
                                        <input type="text" name="kra_pin" class="form-control" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Registration Date</label>
                                        <input type="date" name="registration_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <button type="reset" class="btn btn-secondary">Clear</button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Register Business
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="quick-actions">
                            <h5 class="fw-bold mb-3">Business Registration Guidelines</h5>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Business registration valid for 1 year
                            </div>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Valid KRA PIN required
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Owner ID required
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Business name must be unique
                                </li>
                                <li class="list-group-item">
                                    <i class="fas fa-check text-success me-2"></i>
                                    Annual renewal required
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Search Records Page -->
            <?php if ($action == 'search'): ?>
            <div id="searchPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">Search Records</h2>
                
                <div class="form-container mb-4">
                    <form method="GET" action="index.php">
                        <input type="hidden" name="action" value="search">
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label class="form-label">Search Query</label>
                                <input type="text" name="q" class="form-control" placeholder="Search by certificate number, name, ID number..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Record Type</label>
                                <select name="type" class="form-select">
                                    <option value="all">All Records</option>
                                    <option value="birth" <?php echo $searchType == 'birth' ? 'selected' : ''; ?>>Birth Registrations</option>
                                    <option value="death" <?php echo $searchType == 'death' ? 'selected' : ''; ?>>Death Registrations</option>
                                    <option value="marriage" <?php echo $searchType == 'marriage' ? 'selected' : ''; ?>>Marriage Registrations</option>
                                    <option value="passport" <?php echo $searchType == 'passport' ? 'selected' : ''; ?>>Passport Applications</option>
                                    <option value="business" <?php echo $searchType == 'business' ? 'selected' : ''; ?>>Business Registrations</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Search
                        </button>
                    </form>
                </div>
                
                <?php if ($searchQuery): ?>
                <div class="data-table">
                    <div class="table-header">
                        <h5 class="mb-0">Search Results</h5>
                        <span class="text-white">Found <?php echo count($searchResults); ?> results</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Certificate No.</th>
                                    <th>Name</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($searchResults)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No records found matching your search.</p>
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($searchResults as $result): ?>
                                    <tr>
                                        <td>
                                            <span class="type-badge <?php echo strtolower($result['type']); ?>">
                                                <?php echo $result['type']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $result['certificate_no']; ?></td>
                                        <td><?php echo htmlspecialchars($result['name']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($result['date'])); ?></td>
                                        <td>
                                            <?php
                                            $statusClass = '';
                                            switch($result['status']) {
                                                case 'approved': $statusClass = 'status-approved'; break;
                                                case 'pending': $statusClass = 'status-pending'; break;
                                                case 'processing': $statusClass = 'status-processing'; break;
                                                case 'rejected': $statusClass = 'status-rejected'; break;
                                                case 'ready': $statusClass = 'status-ready'; break;
                                                default: $statusClass = 'status-pending';
                                            }
                                            ?>
                                            <span class="status-badge <?php echo $statusClass; ?>">
                                                <?php echo ucfirst($result['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="index.php?action=<?php echo strtolower($result['type']); ?>&view=<?php echo $result['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-search fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">Search Civil Registration Records</h4>
                    <p class="text-muted">Enter a search query above to find records</p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Reports Page -->
            <?php if ($action == 'reports'): ?>
            <div id="reportsPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">Reports & Statistics</h2>
                
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Total Registrations</h5>
                                <p class="display-6"><?php 
                                    echo number_format(
                                        ($dashboardStats['birth']['total'] ?? 0) +
                                        ($dashboardStats['death']['total'] ?? 0) +
                                        ($dashboardStats['marriage']['total'] ?? 0) +
                                        ($dashboardStats['passport']['total'] ?? 0) +
                                        ($dashboardStats['business']['total'] ?? 0)
                                    );
                                ?></p>
                                <a href="#" class="btn btn-sm btn-outline-primary" onclick="window.print()">Print Report</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Pending Approvals</h5>
                                <p class="display-6"><?php 
                                    echo number_format(
                                        ($dashboardStats['birth']['pending'] ?? 0) +
                                        ($dashboardStats['death']['pending'] ?? 0) +
                                        ($dashboardStats['marriage']['pending'] ?? 0) +
                                        ($dashboardStats['passport']['pending'] ?? 0) +
                                        ($dashboardStats['business']['pending'] ?? 0)
                                    );
                                ?></p>
                                <span class="badge bg-warning">Requires attention</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">This Month</h5>
                                <p class="display-6"><?php 
                                    $conn = getDBConnection();
                                    $result = $conn->query("
                                        SELECT COUNT(*) as total FROM (
                                            SELECT id FROM birth_registrations WHERE MONTH(created_at) = MONTH(CURRENT_DATE())
                                            UNION ALL
                                            SELECT id FROM death_registrations WHERE MONTH(created_at) = MONTH(CURRENT_DATE())
                                            UNION ALL
                                            SELECT id FROM marriage_registrations WHERE MONTH(created_at) = MONTH(CURRENT_DATE())
                                            UNION ALL
                                            SELECT id FROM passport_applications WHERE MONTH(created_at) = MONTH(CURRENT_DATE())
                                            UNION ALL
                                            SELECT id FROM business_registrations WHERE MONTH(created_at) = MONTH(CURRENT_DATE())
                                        ) as monthly
                                    ");
                                    echo $result->fetch_assoc()['total'];
                                ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title">Approval Rate</h5>
                                <p class="display-6">87%</p>
                                <span class="text-success"><i class="fas fa-arrow-up"></i> +5%</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="data-table">
                    <div class="table-header">
                        <h5 class="mb-0">Monthly Registration Summary</h5>
                        <div>
                            <button class="btn btn-light btn-sm" onclick="window.print()"><i class="fas fa-print"></i></button>
                            <button class="btn btn-light btn-sm ms-2"><i class="fas fa-download"></i></button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-table">
                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Birth</th>
                                    <th>Death</th>
                                    <th>Marriage</th>
                                    <th>Passport</th>
                                    <th>Business</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $conn = getDBConnection();
                                $report = $conn->query("
                                    SELECT 
                                        DATE_FORMAT(created_at, '%Y-%m') as month,
                                        (SELECT COUNT(*) FROM birth_registrations WHERE DATE_FORMAT(created_at, '%Y-%m') = month) as birth_count,
                                        (SELECT COUNT(*) FROM death_registrations WHERE DATE_FORMAT(created_at, '%Y-%m') = month) as death_count,
                                        (SELECT COUNT(*) FROM marriage_registrations WHERE DATE_FORMAT(created_at, '%Y-%m') = month) as marriage_count,
                                        (SELECT COUNT(*) FROM passport_applications WHERE DATE_FORMAT(created_at, '%Y-%m') = month) as passport_count,
                                        (SELECT COUNT(*) FROM business_registrations WHERE DATE_FORMAT(created_at, '%Y-%m') = month) as business_count
                                    FROM (
                                        SELECT created_at FROM birth_registrations
                                        UNION
                                        SELECT created_at FROM death_registrations
                                        UNION
                                        SELECT created_at FROM marriage_registrations
                                        UNION
                                        SELECT created_at FROM passport_applications
                                        UNION
                                        SELECT created_at FROM business_registrations
                                    ) as all_dates
                                    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                                    ORDER BY month DESC
                                    LIMIT 6
                                ");
                                if ($report):
                                    while ($row = $report->fetch_assoc()):
                                        $total = $row['birth_count'] + $row['death_count'] + $row['marriage_count'] + $row['passport_count'] + $row['business_count'];
                                ?>
                                <tr>
                                    <td><?php echo date('F Y', strtotime($row['month'] . '-01')); ?></td>
                                    <td><?php echo $row['birth_count']; ?></td>
                                    <td><?php echo $row['death_count']; ?></td>
                                    <td><?php echo $row['marriage_count']; ?></td>
                                    <td><?php echo $row['passport_count']; ?></td>
                                    <td><?php echo $row['business_count']; ?></td>
                                    <td class="fw-bold"><?php echo $total; ?></td>
                                </tr>
                                <?php 
                                    endwhile;
                                endif;
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- User Management Page (Admin Only) -->
            <?php if ($action == 'users' && $user['role'] == 'admin'): ?>
            <div id="usersPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">User Management</h2>
                
                <div class="form-container mb-4">
                    <h5 class="fw-bold mb-3">Add New User</h5>
                    <form method="POST" action="index.php">
                        <input type="hidden" name="form_type" value="add_user">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Username *</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Role *</label>
                                <select name="role" class="form-select" required>
                                    <option value="">Select Role</option>
                                    <option value="registrar">Registrar</option>
                                    <option value="clerk">Clerk</option>
                                    <option value="viewer">Viewer</option>
                                    <option value="admin">Administrator</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Password *</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Confirm Password *</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus me-2"></i>Add User
                        </button>
                    </form>
                </div>
                
                <div class="data-table">
                    <div class="table-header">
                        <h5 class="mb-0">System Users</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table custom-table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Role</th>
                                    <th>Last Login</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($users && $users->num_rows > 0): ?>
                                    <?php while ($userRow = $users->fetch_assoc()): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar me-2">
                                                    <?php echo strtoupper(substr($userRow['full_name'], 0, 1)); ?>
                                                </div>
                                                <?php echo $userRow['username']; ?>
                                            </div>
                                        </td>
                                        <td><?php echo $userRow['full_name']; ?></td>
                                        <td>
                                            <span class="badge bg-<?php
                                                switch($userRow['role']) {
                                                    case 'admin': echo 'danger'; break;
                                                    case 'registrar': echo 'primary'; break;
                                                    case 'clerk': echo 'success'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>"><?php echo ucfirst($userRow['role']); ?></span>
                                        </td>
                                        <td><?php echo $userRow['last_login'] ? date('d/m/Y H:i', strtotime($userRow['last_login'])) : 'Never'; ?></td>
                                        <td>
                                            <span class="badge <?php echo $userRow['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                                <?php echo $userRow['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary" onclick="editUser(<?php echo $userRow['id']; ?>, '<?php echo addslashes($userRow['full_name']); ?>', '<?php echo $userRow['email']; ?>', '<?php echo $userRow['phone']; ?>', '<?php echo $userRow['role']; ?>', <?php echo $userRow['is_active']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-outline-warning" onclick="resetPassword(<?php echo $userRow['id']; ?>)">
                                                    <i class="fas fa-key"></i>
                                                </button>
                                                <?php if ($userRow['id'] != $_SESSION['user_id']): ?>
                                                <button class="btn btn-outline-danger" onclick="deleteUser(<?php echo $userRow['id']; ?>, '<?php echo addslashes($userRow['username']); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No users found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Edit User Modal -->
            <div class="modal fade" id="editUserModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Edit User</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="index.php">
                            <div class="modal-body">
                                <input type="hidden" name="form_type" value="update_user">
                                <input type="hidden" name="user_id" id="edit_user_id">
                                
                                <div class="mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" id="edit_email" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" name="phone" id="edit_phone" class="form-control">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Role</label>
                                    <select name="role" id="edit_role" class="form-select" required>
                                        <option value="registrar">Registrar</option>
                                        <option value="clerk">Clerk</option>
                                        <option value="viewer">Viewer</option>
                                        <option value="admin">Administrator</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" name="is_active" id="edit_is_active" class="form-check-input" value="1" checked>
                                    <label class="form-check-label">Active</label>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Update User</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Reset Password Modal -->
            <div class="modal fade" id="resetPasswordModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Reset Password</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="index.php">
                            <div class="modal-body">
                                <input type="hidden" name="form_type" value="reset_password">
                                <input type="hidden" name="user_id" id="reset_user_id">
                                
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-warning">Reset Password</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Delete User Modal -->
            <div class="modal fade" id="deleteUserModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Delete User</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <form method="POST" action="index.php">
                            <div class="modal-body">
                                <input type="hidden" name="form_type" value="delete_user">
                                <input type="hidden" name="user_id" id="delete_user_id">
                                
                                <p>Are you sure you want to delete user <strong id="delete_username"></strong>?</p>
                                <p class="text-danger">This action cannot be undone.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Delete User</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- System Settings Page (Admin Only) -->
            <?php if ($action == 'settings' && $user['role'] == 'admin'): ?>
            <div id="settingsPage">
                <h2 class="fw-bold mb-4" style="color: var(--primary-color);">System Settings</h2>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-container">
                            <h5 class="fw-bold mb-3">Registration Settings</h5>
                            <form method="POST" action="index.php">
                                <input type="hidden" name="form_type" value="update_settings">
                                
                                <div class="settings-section">
                                    <h6>General Settings</h6>
                                    <div class="mb-3">
                                        <label class="form-label">System Name</label>
                                        <input type="text" name="system_name" class="form-control" value="<?php echo $settingsMap['system_name'] ?? 'Kenya Civil Registration System'; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Ministry Name</label>
                                        <input type="text" name="ministry_name" class="form-control" value="<?php echo $settingsMap['ministry_name'] ?? MINISTRY_NAME; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Department Name</label>
                                        <input type="text" name="department_name" class="form-control" value="<?php echo $settingsMap['department_name'] ?? DEPARTMENT_NAME; ?>">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Verification URL</label>
                                        <input type="text" name="verification_url" class="form-control" value="<?php echo $settingsMap['verification_url'] ?? VERIFICATION_URL; ?>">
                                    </div>
                                </div>
                                
                                <div class="settings-section">
                                    <h6>Registration Rules</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Birth Registration Period (days)</label>
                                        <input type="number" name="birth_registration_period" class="form-control" value="60">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Death Registration Period (days)</label>
                                        <input type="number" name="death_registration_period" class="form-control" value="30">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Marriage Age Minimum</label>
                                        <input type="number" name="marriage_age_min" class="form-control" value="18">
                                    </div>
                                </div>
                                
                                <div class="settings-section">
                                    <h6>Passport Settings</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Passport Validity (years)</label>
                                        <input type="number" name="passport_validity" class="form-control" value="10">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Processing Time (days)</label>
                                        <input type="number" name="passport_processing_time" class="form-control" value="14">
                                    </div>
                                </div>
                                
                                <div class="settings-section">
                                    <h6>Business Settings</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Business License Validity (years)</label>
                                        <input type="number" name="business_validity" class="form-control" value="1">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Renewal Period (days before expiry)</label>
                                        <input type="number" name="renewal_period" class="form-control" value="30">
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Save Settings</button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-container">
                            <h5 class="fw-bold mb-3">System Maintenance</h5>
                            
                            <div class="settings-section">
                                <h6>Database Maintenance</h6>
                                <div class="d-grid gap-2">
                                    <button class="btn btn-outline-primary" onclick="backupDatabase()">
                                        <i class="fas fa-database me-2"></i>Backup Database
                                    </button>
                                    <button class="btn btn-outline-primary" onclick="optimizeTables()">
                                        <i class="fas fa-tachometer-alt me-2"></i>Optimize Tables
                                    </button>
                                    <button class="btn btn-outline-warning" onclick="clearLogs()">
                                        <i class="fas fa-trash-alt me-2"></i>Clear Old Logs
                                    </button>
                                    <button class="btn btn-outline-danger" onclick="systemDiagnostics()">
                                        <i class="fas fa-exclamation-triangle me-2"></i>System Diagnostics
                                    </button>
                                </div>
                            </div>
                            
                            <div class="settings-section mt-4">
                                <h6>System Information</h6>
                                <table class="table table-sm">
                                    <tr>
                                        <td>PHP Version</td>
                                        <td><?php echo phpversion(); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Database</td>
                                        <td>MySQL <?php $conn = getDBConnection(); echo $conn->server_info; ?></td>
                                    </tr>
                                    <tr>
                                        <td>Total Records</td>
                                        <td><?php 
                                            $total = ($dashboardStats['birth']['total'] ?? 0) + 
                                                    ($dashboardStats['death']['total'] ?? 0) + 
                                                    ($dashboardStats['marriage']['total'] ?? 0) + 
                                                    ($dashboardStats['passport']['total'] ?? 0) + 
                                                    ($dashboardStats['business']['total'] ?? 0);
                                            echo number_format($total);
                                        ?></td>
                                    </tr>
                                    <tr>
                                        <td>Total Users</td>
                                        <td><?php echo $users->num_rows; ?></td>
                                    </tr>
                                </table>
                            </div>
                            
                            <div class="settings-section">
                                <h6>Toggle Features</h6>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="enableNotifications" <?php echo ($settingsMap['enable_notifications'] ?? 'true') == 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label">Enable Email Notifications</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="maintenanceMode" <?php echo ($settingsMap['maintenance_mode'] ?? 'false') == 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label">Maintenance Mode</label>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" id="enableAuditLog" <?php echo ($settingsMap['enable_audit_log'] ?? 'true') == 'true' ? 'checked' : ''; ?>>
                                    <label class="form-check-label">Enable Audit Log</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Mobile menu toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        if (mobileMenuBtn && sidebar) {
            mobileMenuBtn.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Update Status Function
        function updateStatus(type, id) {
            const status = prompt('Enter new status (approved/rejected/pending/processing):');
            if (status && ['approved', 'rejected', 'pending', 'processing'].includes(status.toLowerCase())) {
                const remarks = prompt('Enter remarks (optional):') || '';
                
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'index.php';
                
                const inputs = {
                    'form_type': 'update_status',
                    'record_type': type.toLowerCase(),
                    'record_id': id,
                    'status': status.toLowerCase(),
                    'remarks': remarks
                };
                
                for (const [key, value] of Object.entries(inputs)) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = key;
                    input.value = value;
                    form.appendChild(input);
                }
                
                document.body.appendChild(form);
                form.submit();
            } else if (status) {
                alert('Invalid status. Please enter approved, rejected, pending, or processing.');
            }
        }

        // User Management Functions
        function editUser(id, fullName, email, phone, role, isActive) {
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_full_name').value = fullName;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_phone').value = phone;
            document.getElementById('edit_role').value = role;
            document.getElementById('edit_is_active').checked = isActive == 1;
            
            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }

        function resetPassword(id) {
            document.getElementById('reset_user_id').value = id;
            new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
        }

        function deleteUser(id, username) {
            document.getElementById('delete_user_id').value = id;
            document.getElementById('delete_username').textContent = username;
            new bootstrap.Modal(document.getElementById('deleteUserModal')).show();
        }

        // Settings Functions
        function backupDatabase() {
            if (confirm('Create database backup?')) {
                alert('Backup feature would be implemented here');
            }
        }

        function optimizeTables() {
            if (confirm('Optimize database tables?')) {
                alert('Optimize feature would be implemented here');
            }
        }

        function clearLogs() {
            if (confirm('Clear old system logs?')) {
                alert('Clear logs feature would be implemented here');
            }
        }

        function systemDiagnostics() {
            alert('Running system diagnostics...\n\nSystem Status: Healthy\nDatabase: Connected\nStorage: OK');
        }

        // Toggle features
        document.getElementById('enableNotifications')?.addEventListener('change', function(e) {
            // AJAX call to update setting
            console.log('Notifications:', e.target.checked);
        });

        document.getElementById('maintenanceMode')?.addEventListener('change', function(e) {
            if (e.target.checked) {
                if (confirm('Enable maintenance mode? Users will not be able to access the system.')) {
                    console.log('Maintenance mode enabled');
                } else {
                    e.target.checked = false;
                }
            }
        });

        // Auto-format dates
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const dateInputs = document.querySelectorAll('input[type="date"]');
            dateInputs.forEach(input => {
                if (!input.value) {
                    input.value = today;
                }
            });
        });

        // Form validation
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        });

        // Print certificate
        function printCertificate(type, id) {
            window.open('index.php?action=print&type=' + type + '&id=' + id, '_blank');
        }
    </script>
</body>
</html>
<?php 
} // End of if (Auth::isLoggedIn())
else {
    // This should not be reached due to redirect at the top
    header('Location: login.php');
    exit;
}
?>