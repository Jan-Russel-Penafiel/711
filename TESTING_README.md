# Authentication Testing Suite

This directory contains comprehensive testing tools for the 7-Eleven Employee Time Tracking System authentication flow.

## Test Files Created

### 1. `test_login_signup_dashboard.php` - Comprehensive Backend Test
A complete PHP script that tests all authentication components:

**What it tests:**
- ✅ Database connectivity
- ✅ User registration (signup) process
- ✅ Login authentication and password verification
- ✅ Session management and security
- ✅ Role-based access control (manager vs employee)
- ✅ Dashboard redirection logic
- ✅ Error handling scenarios
- ✅ Security validations (invalid emails, non-existent users, inactive accounts)

**How to run:**
```bash
php test_login_signup_dashboard.php
```

**Expected output:** All tests should pass with a 100% success rate.

### 2. `test_auth_interface.html` - Interactive Web Testing Interface
A beautiful web-based testing interface for manual and automated testing:

**Features:**
- 🎯 Quick action buttons for common test scenarios
- 📝 Manual test forms for custom credentials
- 📊 Real-time test results and logging
- 🔗 Quick navigation links to all auth pages
- 💳 Pre-filled demo credentials

**How to access:**
Open in browser: `http://localhost/711/test_auth_interface.html`

**Test scenarios available:**
- Manager login test
- Employee login test
- Signup process test
- Invalid login handling
- Session checking
- Logout functionality

### 3. `test_session_check.php` - Session Status Endpoint
A simple endpoint to check current session status:

**Usage:**
- Direct access: `http://localhost/711/test_session_check.php`
- Returns plain text with current session information
- Used by the web interface for session testing

## Demo Credentials

The system comes with these pre-configured demo accounts:

### Manager Account
- **Email:** `admin@7eleven.com`
- **Password:** `password`
- **Expected Dashboard:** Manager Dashboard (`/manager/dashboard.php`)

### Employee Account
- **Email:** `john.doe@7eleven.com`
- **Password:** `password`
- **Expected Dashboard:** Employee Dashboard (`/employee/dashboard.php`)

## Testing Workflow

### 1. Backend Testing (Automated)
```bash
# Run comprehensive backend tests
php test_login_signup_dashboard.php
```

### 2. Frontend Testing (Manual/Interactive)
1. Open `http://localhost/711/test_auth_interface.html` in browser
2. Use quick action buttons or manual forms
3. Verify results in the test results panel
4. Check dashboard redirections by clicking navigation links

### 3. End-to-End Testing
1. Test signup with new account
2. Login with created account
3. Verify dashboard access based on role
4. Test logout functionality
5. Test invalid login scenarios

## What Each Test Validates

### Authentication Flow Tests
1. **Signup Process:**
   - Form validation (required fields, email format, password matching)
   - Duplicate email prevention
   - Employee ID generation
   - Password hashing
   - Database insertion

2. **Login Process:**
   - Email/password validation
   - User lookup in database
   - Password verification
   - Session creation
   - Role-based redirection

3. **Session Management:**
   - Session variable setting
   - Login status checking
   - Role verification
   - Session persistence

4. **Security Tests:**
   - Invalid credentials rejection
   - Non-existent user handling
   - Inactive user filtering
   - SQL injection prevention (via prepared statements)

### Dashboard Redirection Tests
- **Manager Role:** Should redirect to `/manager/dashboard.php`
- **Employee Role:** Should redirect to `/employee/dashboard.php`
- **File Existence:** Verify dashboard files exist
- **Access Control:** Verify role-based access restrictions

## Troubleshooting

### Common Issues

1. **Database Connection Errors:**
   - Verify XAMPP MySQL is running
   - Check database credentials in `config/config.php`
   - Ensure `etts_7eleven` database exists

2. **Session Warnings:**
   - Some warnings about session headers are normal in CLI testing
   - Web-based tests should not show these warnings

3. **Permission Errors:**
   - Ensure web server has read/write access to session directory
   - Check file permissions on PHP files

### Expected Test Results

**Backend Test (`test_login_signup_dashboard.php`):**
- All 8 test categories should pass
- Success rate should be 100%
- No fatal errors should occur

**Web Interface Test (`test_auth_interface.html`):**
- Login tests should show successful redirects
- Signup should create new users successfully
- Invalid credentials should be properly rejected
- Session checks should show active sessions after login

## Security Notes

- Test accounts are created and cleaned up automatically
- Passwords are properly hashed using PHP's `password_hash()`
- All database queries use prepared statements
- Session security follows PHP best practices
- Input sanitization is implemented

## Next Steps

After running these tests successfully:

1. **Production Testing:**
   - Test with real user accounts
   - Verify email validation in production
   - Test password reset functionality (if implemented)

2. **Performance Testing:**
   - Test with multiple concurrent users
   - Monitor database performance under load
   - Test session cleanup and expiration

3. **Security Testing:**
   - Penetration testing for authentication bypasses
   - Brute force protection testing
   - Session hijacking prevention validation

## Maintenance

Run these tests:
- After any authentication-related code changes
- Before deploying to production
- Weekly as part of regression testing
- When troubleshooting authentication issues

---

**Created:** July 31, 2025  
**Last Updated:** July 31, 2025  
**Version:** 1.0
