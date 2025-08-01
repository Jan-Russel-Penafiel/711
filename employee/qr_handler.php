<?php
require_once '../config/config.php';

/**
 * QR Code Handler for Employee Time Tracking
 */
class QRHandler {
    private $pdo;
    
    public function __construct() {
        $this->pdo = getDBConnection();
    }
    
    /**
     * Generate QR code for employee time action
     */
    public function generateQRCode($employeeId, $action) {
        // Generate unique token
        $token = hash('sha256', $employeeId . $action . time() . uniqid());
        
        // Set expiration (5 minutes from now)
        $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        
        try {
            // Clean up expired tokens
            $this->cleanupExpiredTokens();
            
            // Insert new QR token
            $stmt = $this->pdo->prepare("
                INSERT INTO qr_approvals (employee_id, record_type, qr_token, expires_at) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$employeeId, $action, $token, $expiresAt]);
            
            // Generate QR code data
            $qrData = [
                'token' => $token,
                'employee_id' => $employeeId,
                'action' => $action,
                'expires_at' => $expiresAt
            ];
            
            return $qrData;
            
        } catch (PDOException $e) {
            error_log("QR Generation Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Reject QR scan by manager
     */
    public function rejectQRScan($token, $managerId) {
        try {
            // Get QR approval record
            $stmt = $this->pdo->prepare("
                SELECT * FROM qr_approvals 
                WHERE qr_token = ? AND status = 'pending' AND expires_at > NOW()
            ");
            $stmt->execute([$token]);
            $qrRecord = $stmt->fetch();
            
            if (!$qrRecord) {
                return ['success' => false, 'message' => 'Invalid or expired QR code'];
            }
            
            // Mark QR as used (rejected)
            $stmt = $this->pdo->prepare("
                UPDATE qr_approvals 
                SET status = 'used', used_at = NOW(), manager_id = ? 
                WHERE id = ?
            ");
            $stmt->execute([$managerId, $qrRecord['id']]);
            
            return [
                'success' => true, 
                'message' => 'QR scan rejected. Employee ' . $qrRecord['record_type'] . ' request denied.',
                'employee_id' => $qrRecord['employee_id'],
                'action' => $qrRecord['record_type']
            ];
            
        } catch (PDOException $e) {
            error_log("QR Reject Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
    
    /**
     * Validate and process QR scan by manager
     */
    public function processQRScan($token, $managerId) {
        try {
            // Get QR approval record
            $stmt = $this->pdo->prepare("
                SELECT * FROM qr_approvals 
                WHERE qr_token = ? AND status = 'pending' AND expires_at > NOW()
            ");
            $stmt->execute([$token]);
            $qrRecord = $stmt->fetch();
            
            if (!$qrRecord) {
                return ['success' => false, 'message' => 'Invalid or expired QR code'];
            }
            
            // Mark QR as used
            $stmt = $this->pdo->prepare("
                UPDATE qr_approvals 
                SET status = 'used', used_at = NOW(), manager_id = ? 
                WHERE id = ?
            ");
            $stmt->execute([$managerId, $qrRecord['id']]);
            
            // Process the time action
            $result = $this->processTimeAction($qrRecord['employee_id'], $qrRecord['record_type'], $managerId);
            
            if ($result['success']) {
                return [
                    'success' => true, 
                    'message' => 'QR scan successful! Employee ' . $qrRecord['record_type'] . ' approved.',
                    'employee_id' => $qrRecord['employee_id'],
                    'action' => $qrRecord['record_type']
                ];
            } else {
                return $result;
            }
            
        } catch (PDOException $e) {
            error_log("QR Scan Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
    
    /**
     * Process time tracking action
     */
    private function processTimeAction($employeeId, $action, $managerId) {
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');
        
        try {
            // Get or create today's record
            $stmt = $this->pdo->prepare("SELECT * FROM time_records WHERE employee_id = ? AND date = ?");
            $stmt->execute([$employeeId, $today]);
            $todayRecord = $stmt->fetch();
            
            if (!$todayRecord) {
                $stmt = $this->pdo->prepare("INSERT INTO time_records (employee_id, date) VALUES (?, ?)");
                $stmt->execute([$employeeId, $today]);
                
                $stmt = $this->pdo->prepare("SELECT * FROM time_records WHERE employee_id = ? AND date = ?");
                $stmt->execute([$employeeId, $today]);
                $todayRecord = $stmt->fetch();
            }
            
            switch ($action) {
                case 'time_in':
                    if (!$todayRecord['time_in']) {
                        $stmt = $this->pdo->prepare("
                            UPDATE time_records 
                            SET time_in = ?, qr_approved_by = ?, qr_approved_at = NOW(), status = 'approved' 
                            WHERE id = ?
                        ");
                        $stmt->execute([$currentTime, $managerId, $todayRecord['id']]);
                        return ['success' => true, 'message' => 'Successfully clocked in!'];
                    } else {
                        return ['success' => false, 'message' => 'Employee already clocked in today'];
                    }
                    
                case 'time_out':
                    if ($todayRecord['time_in'] && !$todayRecord['time_out']) {
                        $totalHours = $this->calculateHours($todayRecord['time_in'], $currentTime);
                        $breakTime = 0;
                        if ($todayRecord['break_start'] && $todayRecord['break_end']) {
                            $breakTime = $this->calculateHours($todayRecord['break_start'], $todayRecord['break_end']);
                        }
                        $totalHours -= $breakTime;
                        
                        // Calculate overtime (over 8 hours)
                        $overtimeHours = max(0, $totalHours - 8);
                        
                        $stmt = $this->pdo->prepare("
                            UPDATE time_records 
                            SET time_out = ?, total_hours = ?, overtime_hours = ?, qr_approved_by = ?, qr_approved_at = NOW(), status = 'approved' 
                            WHERE id = ?
                        ");
                        $stmt->execute([$currentTime, $totalHours, $overtimeHours, $managerId, $todayRecord['id']]);
                        return ['success' => true, 'message' => 'Successfully clocked out!'];
                    } else {
                        return ['success' => false, 'message' => 'Employee needs to clock in first or already clocked out'];
                    }
                    
                case 'break_start':
                    if ($todayRecord['time_in'] && !$todayRecord['break_start']) {
                        $stmt = $this->pdo->prepare("
                            UPDATE time_records 
                            SET break_start = ?, qr_approved_by = ?, qr_approved_at = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$currentTime, $managerId, $todayRecord['id']]);
                        return ['success' => true, 'message' => 'Break started!'];
                    } else {
                        return ['success' => false, 'message' => 'Employee needs to clock in first or break already started'];
                    }
                    
                case 'break_end':
                    if ($todayRecord['break_start'] && !$todayRecord['break_end']) {
                        $stmt = $this->pdo->prepare("
                            UPDATE time_records 
                            SET break_end = ?, qr_approved_by = ?, qr_approved_at = NOW() 
                            WHERE id = ?
                        ");
                        $stmt->execute([$currentTime, $managerId, $todayRecord['id']]);
                        return ['success' => true, 'message' => 'Break ended!'];
                    } else {
                        return ['success' => false, 'message' => 'Employee needs to start break first or break already ended'];
                    }
                    
                default:
                    return ['success' => false, 'message' => 'Invalid action'];
            }
            
        } catch (PDOException $e) {
            error_log("Time Action Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Database error occurred'];
        }
    }
    
    /**
     * Calculate hours between two times
     */
    private function calculateHours($startTime, $endTime) {
        $start = new DateTime($startTime);
        $end = new DateTime($endTime);
        $interval = $start->diff($end);
        return $interval->h + ($interval->i / 60);
    }
    
    /**
     * Clean up expired QR tokens
     */
    private function cleanupExpiredTokens() {
        $stmt = $this->pdo->prepare("
            UPDATE qr_approvals 
            SET status = 'expired' 
            WHERE status = 'pending' AND expires_at <= NOW()
        ");
        $stmt->execute();
    }
    
    /**
     * Get employee info for QR display
     */
    public function getEmployeeInfo($employeeId) {
        $stmt = $this->pdo->prepare("
            SELECT employee_id, first_name, last_name, department 
            FROM users 
            WHERE employee_id = ?
        ");
        $stmt->execute([$employeeId]);
        return $stmt->fetch();
    }
}

// AJAX handler for QR operations
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $qrHandler = new QRHandler();
    $response = ['success' => false, 'message' => 'Invalid request'];
    
    // Log the received data for debugging
    error_log("QR Handler received: " . print_r($_POST, true));
    
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'generate_qr':
                if (isset($_POST['employee_id']) && isset($_POST['time_action'])) {
                    $result = $qrHandler->generateQRCode($_POST['employee_id'], $_POST['time_action']);
                    if ($result) {
                        $response = [
                            'success' => true, 
                            'qr_data' => json_encode($result),
                            'expires_at' => $result['expires_at']
                        ];
                    } else {
                        $response = ['success' => false, 'message' => 'Failed to generate QR code'];
                    }
                }
                break;
                
            case 'scan_qr':
                if (isset($_POST['qr_data']) && isset($_POST['manager_id'])) {
                    $qrData = json_decode($_POST['qr_data'], true);
                    $decision = $_POST['decision'] ?? 'approve';
                    
                    if ($qrData && isset($qrData['token'])) {
                        if ($decision === 'approve') {
                            $response = $qrHandler->processQRScan($qrData['token'], $_POST['manager_id']);
                        } else {
                            $response = $qrHandler->rejectQRScan($qrData['token'], $_POST['manager_id']);
                        }
                    } else {
                        $response = ['success' => false, 'message' => 'Invalid QR code data'];
                    }
                }
                break;
            case 'get_employee_info':
                if (isset($_POST['employee_id'])) {
                    $employee = $qrHandler->getEmployeeInfo($_POST['employee_id']);
                    if ($employee) {
                        $response = ['success' => true, 'employee' => $employee];
                    } else {
                        $response = ['success' => false, 'message' => 'Employee not found'];
                    }
                }
                break;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
?>
