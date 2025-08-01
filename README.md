# 7-Eleven Employee Time Tracking System (ETTS)

A comprehensive web-based employee time tracking system built with PHP, MySQL, HTML, CSS, JavaScript, and Bootstrap featuring a 7-Eleven theme.

## Features

### 🔐 Authentication System
- **Secure Login/Sign Up**: Employee and manager authentication
- **Role-based Access**: Different dashboards for employees and managers
- **Session Management**: Secure session handling

### ⏰ Time Tracking
- **Clock In/Out**: Real-time time tracking with current time display
- **Break Management**: Track break start and end times
- **Automatic Calculations**: Total hours and overtime calculation
- **Daily Time Records (DTR)**: Comprehensive time record management

### 📅 Shift Scheduling
- **Manager Control**: Managers can create and modify schedules
- **Weekly View**: Visual calendar interface for schedule management
- **Employee Access**: Employees can view their upcoming schedules
- **Flexible Scheduling**: Support for various shift times and break durations

### 📊 Attendance Management
- **Real-time Tracking**: Live attendance monitoring
- **Status Updates**: Pending, approved, rejected record statuses
- **Comprehensive Records**: Detailed in/out times with break tracking

### 🏢 Employee Management
- **Employee Profiles**: Complete employee information management
- **Department Organization**: Organize employees by departments
- **Hourly Rate Management**: Track and manage employee pay rates
- **Status Control**: Active/inactive employee status management

### ✅ Manager Approval System
- **Time Record Approval**: Managers review and approve time records
- **Overtime Management**: Track and approve overtime hours
- **Absence Management**: Handle employee absence requests
- **Batch Processing**: Efficient approval workflow

### 📈 Reporting & Analytics
- **Department Reports**: Performance analytics by department
- **Employee Reports**: Individual employee performance tracking
- **Payroll Estimates**: Automatic payroll calculations
- **Visual Charts**: Interactive charts for data visualization
- **Export Capabilities**: Generate reports for payroll processing

## Technical Stack

- **Backend**: PHP (Non-OOP approach as requested)
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Framework**: Bootstrap 5
- **Icons**: Font Awesome 6
- **Charts**: Chart.js for data visualization

## Installation

### Prerequisites
- XAMPP (Apache + MySQL + PHP)
- Web browser

### Setup Instructions

1. **Download and Install XAMPP**
   - Download XAMPP from https://www.apachefriends.org/
   - Install and start Apache and MySQL services

2. **Clone/Copy the Project**
   ```bash
   # Copy the project files to
   C:\xampp\htdocs\711\
   ```

3. **Database Setup**
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database file: `database/database.sql`
   - Or manually run the SQL commands in the file

4. **Configuration**
   - Check `config/config.php` for database settings
   - Default settings should work with standard XAMPP installation

5. **Access the System**
   - Open browser and go to: `http://localhost/711/`
   - Use demo credentials to test the system

## Demo Credentials

### Manager Account
- **Email**: admin@7eleven.com
- **Password**: password

### Employee Account
- **Email**: john.doe@7eleven.com
- **Password**: password

## Project Structure

```
711/
├── assets/
│   ├── css/
│   │   └── style.css          # 7-Eleven themed styles
│   ├── js/
│   │   └── app.js             # JavaScript functionality
│   └── images/
│       └── logo.svg           # 7-Eleven logo
├── auth/
│   ├── login.php              # Login page
│   ├── signup.php             # Registration page
│   └── logout.php             # Logout handler
├── config/
│   └── config.php             # Configuration and database
├── database/
│   └── database.sql           # Database schema and sample data
├── employee/
│   ├── dashboard.php          # Employee dashboard
│   ├── time-records.php       # View time records
│   └── schedule.php           # View schedules
├── manager/
│   ├── dashboard.php          # Manager dashboard
│   ├── employees.php          # Employee management
│   ├── schedules.php          # Schedule management
│   ├── approvals.php          # Approval system
│   └── reports.php            # Reports and analytics
└── index.php                  # Main entry point
```

## Key Features Implementation

### 1. Daily Time Record (DTR) System
- Automatically generates DTR for each employee
- Captures precise in/out times
- Calculates total work hours minus break time
- Tracks overtime (hours over 8 per day)

### 2. Shift Scheduling
- Managers create schedules with start/end times
- Visual weekly calendar view
- Automatic conflict detection
- Employee schedule visibility

### 3. Approval Workflow
- Three-tier status system (pending/approved/rejected)
- Manager oversight for all time records
- Overtime approval process
- Absence management system

### 4. Real-time Updates
- Live clock display
- Auto-refreshing dashboards
- Instant status updates
- Real-time attendance tracking

### 5. Comprehensive Reporting
- Employee performance metrics
- Department analytics
- Payroll calculation assistance
- Visual data representation

## Security Features

- Password hashing with PHP's password_hash()
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- Session security with HTTP-only cookies
- Role-based access control

## Browser Compatibility

- Chrome (recommended)
- Firefox
- Safari
- Edge
- Internet Explorer 11+

## Support

For technical support or questions about the system:

1. Check the demo credentials and ensure database is properly imported
2. Verify XAMPP services are running
3. Check browser console for JavaScript errors
4. Ensure proper file permissions

## Future Enhancements

- Mobile responsive design improvements
- Email notifications for approvals
- Advanced reporting features
- Integration with payroll systems
- API development for mobile apps

## License

This project is developed for educational and demonstration purposes. The 7-Eleven theme and logo are used for educational purposes only and remain property of their respective owners.

---

**Built with ❤️ for efficient employee time management**
