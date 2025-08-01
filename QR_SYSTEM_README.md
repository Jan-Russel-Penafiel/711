# QR Code Approval System

## Overview
The QR Code Approval System replaces manual time record approvals with a modern QR code scanning solution. Employees generate QR codes for their time tracking actions, and managers scan these codes using their device cameras for instant approval.

## Features

### For Employees
- **QR Code Generation**: Generate secure QR codes for:
  - Clock In
  - Clock Out  
  - Break Start
  - Break End
- **Real-time Display**: View QR codes with countdown timers
- **Auto-expiry**: QR codes expire after 5 minutes for security
- **Instant Feedback**: Immediate confirmation when manager scans

### For Managers
- **Camera-based Scanner**: Use device camera to scan employee QR codes
- **Employee Information**: View employee details before approval
- **Approve/Reject**: Option to approve or reject each scan
- **Scan History**: View recent QR scan activities
- **Real-time Processing**: Instant time record updates

## Installation

1. **Run Database Updates**:
   ```
   Navigate to: http://localhost/711/database/install_qr.php
   Click "Install QR Code System"
   ```

2. **Delete Installation File** (for security):
   ```
   Delete: database/install_qr.php
   ```

## Usage

### Employee Workflow
1. Go to Employee Dashboard
2. Click "Generate [Action] QR" button (Clock In, Clock Out, etc.)
3. Show QR code to manager
4. Wait for manager approval
5. Receive confirmation

### Manager Workflow
1. Go to Manager → QR Scanner
2. Click "Start Camera"
3. Scan employee's QR code
4. Review employee information
5. Click "Approve" or "Reject"
6. System processes action automatically

## Technical Details

### Database Changes
- **New Table**: `qr_approvals` - Stores QR tokens and scan records
- **Enhanced Table**: `time_records` - Added QR approval tracking fields
- **Indexes**: Added for better performance

### Security Features
- **Token Expiry**: QR codes expire after 5 minutes
- **Unique Tokens**: Each QR code uses a unique SHA-256 token
- **Manager Verification**: Only managers can scan and approve
- **Audit Trail**: All scans logged with timestamps

### Browser Requirements
- **Modern Browser**: Chrome, Firefox, Safari, Edge (latest versions)
- **Camera Access**: Required for QR scanning
- **JavaScript**: Must be enabled
- **HTTPS**: Recommended for camera access (especially mobile)

## File Structure

```
employee/
├── dashboard.php          # Updated with QR generation
├── qr_handler.php         # QR generation and processing

manager/
├── qr-scanner.php         # New QR scanning interface
├── dashboard.php          # Updated navigation
└── approvals.php          # Updated navigation

database/
├── qr_updates.sql         # Database schema updates
└── install_qr.php         # Installation script
```

## API Endpoints

### QR Handler (`employee/qr_handler.php`)
- `POST action=generate_qr` - Generate QR code for employee
- `POST action=scan_qr` - Process manager QR scan
- `POST action=get_employee_info` - Get employee details

## Troubleshooting

### Camera Issues
- **Permission Denied**: Grant camera permission in browser
- **No Camera**: Ensure device has working camera
- **HTTPS Required**: Some browsers require HTTPS for camera access

### QR Code Issues
- **Expired Code**: QR codes expire after 5 minutes, generate new one
- **Invalid Format**: Ensure QR code is from the system
- **Network Error**: Check internet connection

### Browser Compatibility
- **Outdated Browser**: Update to latest version
- **JavaScript Disabled**: Enable JavaScript
- **Mobile Issues**: Use mobile-friendly browser

## Future Enhancements

- **Offline Support**: Cache QR codes for offline scanning
- **Bulk Approval**: Scan multiple QR codes in sequence
- **Mobile App**: Dedicated mobile app for scanning
- **Advanced Analytics**: QR usage statistics and reports
- **Geolocation**: Location-based QR validation

## Support

For technical support or feature requests, contact your system administrator.
