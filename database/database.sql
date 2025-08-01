-- Employee Time Tracking System (ETTS) Database
-- 7-Eleven Theme

CREATE DATABASE IF NOT EXISTS etts_7eleven;
USE etts_7eleven;

-- Users table (employees and managers)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('employee', 'manager') DEFAULT 'employee',
    department VARCHAR(100),
    hire_date DATE,
    hourly_rate DECIMAL(10,2) DEFAULT 0.00,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Time records table
CREATE TABLE time_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    date DATE NOT NULL,
    time_in TIME,
    time_out TIME,
    break_start TIME,
    break_end TIME,
    total_hours DECIMAL(4,2) DEFAULT 0.00,
    overtime_hours DECIMAL(4,2) DEFAULT 0.00,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES users(employee_id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_date (employee_id, date)
);

-- Shift schedules table
CREATE TABLE shift_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    date DATE NOT NULL,
    shift_start TIME NOT NULL,
    shift_end TIME NOT NULL,
    break_duration INT DEFAULT 30, -- in minutes
    created_by VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES users(employee_id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(employee_id),
    UNIQUE KEY unique_employee_schedule (employee_id, date)
);

-- Absences table
CREATE TABLE absences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    absence_date DATE NOT NULL,
    absence_type ENUM('sick', 'vacation', 'personal', 'emergency', 'unpaid') NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES users(employee_id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(employee_id)
);

-- Overtime records table
CREATE TABLE overtime_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    date DATE NOT NULL,
    overtime_hours DECIMAL(4,2) NOT NULL,
    reason TEXT,
    rate_multiplier DECIMAL(3,2) DEFAULT 1.5,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES users(employee_id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(employee_id)
);

-- Insert default admin user
INSERT INTO users (employee_id, first_name, last_name, email, password, role, department, hire_date, hourly_rate) 
VALUES 
('EMP001', 'Admin', 'Manager', 'admin@7eleven.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', 'Management', '2024-01-01', 25.00),
('EMP002', 'John', 'Doe', 'john.doe@7eleven.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'Sales', '2024-01-15', 15.00),
('EMP003', 'Jane', 'Smith', 'jane.smith@7eleven.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 'Sales', '2024-02-01', 15.00);

-- Insert sample shift schedules
INSERT INTO shift_schedules (employee_id, date, shift_start, shift_end, created_by) VALUES
('EMP002', CURDATE(), '08:00:00', '16:00:00', 'EMP001'),
('EMP003', CURDATE(), '16:00:00', '24:00:00', 'EMP001'),
('EMP002', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '16:00:00', 'EMP001'),
('EMP003', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00', '24:00:00', 'EMP001');
