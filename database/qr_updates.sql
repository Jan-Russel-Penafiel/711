-- QR Code Approval System Updates
-- Add these to your existing database

-- QR approval records table
CREATE TABLE qr_approvals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    manager_id VARCHAR(20) NOT NULL,
    record_type ENUM('time_in', 'time_out', 'break_start', 'break_end') NOT NULL,
    record_id INT,
    qr_token VARCHAR(255) UNIQUE NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP NULL,
    status ENUM('pending', 'used', 'expired') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES users(employee_id) ON DELETE CASCADE,
    FOREIGN KEY (manager_id) REFERENCES users(employee_id) ON DELETE CASCADE,
    INDEX idx_qr_token (qr_token),
    INDEX idx_expires_at (expires_at)
);

-- Add QR approval requirement field to time_records
ALTER TABLE time_records 
ADD COLUMN requires_qr_approval BOOLEAN DEFAULT FALSE,
ADD COLUMN qr_approved_by VARCHAR(20) NULL,
ADD COLUMN qr_approved_at TIMESTAMP NULL;

-- Add indexes for better performance
CREATE INDEX idx_employee_date ON time_records(employee_id, date);
CREATE INDEX idx_status ON time_records(status);
