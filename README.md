# Personal App - Complete Documentation

A modern PHP/MySQL personal management application for managing Tasks, User ID & Passwords, and Documents with a beautiful responsive dashboard and mobile API support.

---

## 🎯 Features

### Core Modules
1. **Task Management**
   - Create, View, Edit, Delete tasks
   - Multiple phone numbers and emails per task
   - Task status tracking (Open, WIP, Won, Drop, Complete)
   - Task types (Hot, Warm, Cold)
   - Followup scheduling and history
   - Location tracking

2. **User ID & Password Management**
   - Secure storage of card numbers, passwords, and credentials
   - Support for multiple URLs per credential
   - Card information with expiry and CVV
   - Encrypted storage option

3. **Document Management**
   - Upload and organize documents
   - Document types and numbering
   - Nominee and address information
   - File attachments with remarks
   - URL linking

4. **Dashboard**
   - Today's task list
   - Today's followup list
   - Quick statistics
   - Fast navigation

5. **User Management**
   - User registration and login
   - Profile management
   - Change password functionality
   - Session management

### Technical Features
- **Modern UI**: Bootstrap 5 with custom styling
- **Responsive Design**: Works on mobile, tablet, and desktop
- **RESTful APIs**: Full API support for mobile apps
- **Security**: MD5 hashing, input sanitization
- **Database**: MySQL with proper relationships
- **Form Validation**: Client and server-side validation

---

## 📋 Database Schema

### Tables Overview

#### users
```sql
id, username, password, name, email, mobile, address, 
created_at, updated_at, last_login, profile_picture
```

#### tasks
```sql
id, user_id, name, company_name, status, type, requirements, 
location, next_followup_date, next_followup_time, 
followup_count, created_at, updated_at
```

#### task_phone_numbers
```sql
id, task_id, phone_number, created_at
```

#### task_email_ids
```sql
id, task_id, email_id, created_at
```

#### task_attachments
```sql
id, task_id, name, file_path, remarks, created_at
```

#### task_followup_history
```sql
id, task_id, followup_date, details, created_at
```

#### user_credentials
```sql
id, user_id, name, card_number, exp_date, cvv, 
address, mobile_number, remarks, is_encrypted, 
created_at, updated_at
```

#### credential_urls
```sql
id, credential_id, url, created_at
```

#### credential_attachments
```sql
id, credential_id, name, file_path, remarks, created_at
```

#### documents
```sql
id, user_id, name, type, number, nominee, 
address, mobile, remarks, url, created_at, updated_at
```

#### document_attachments
```sql
id, document_id, name, file_path, remarks, created_at
```

---

## 🚀 Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache with mod_rewrite enabled
- Browser with JavaScript enabled

### Step 1: Download and Extract
```bash
# The project is located at:
c:\xampp_8.2\htdocs\personal_app
```

### Step 2: Create Database
1. Open phpMyAdmin (http://localhost/phpmyadmin)
2. Click "New" to create new database
3. Database name: `personal_app`
4. Collation: `utf8mb4_unicode_ci`
5. Click "Create"

### Step 3: Import Database Schema
1. Go to the newly created `personal_app` database
2. Click "Import" tab
3. Select `database_schema.sql` from the project root
4. Click "Go" to import tables and sample data

### Step 4: Configure Database Connection
Edit `config/config.php`:
```php
define('DB_SERVER', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Your MySQL password
define('DB_NAME', 'personal_app');
```

### Step 5: Access the Application
```
Web: http://localhost/personal_app/login.php
```

### Step 6: Login
```
Username: admin
Password: admin
```

---

## 👥 User Management

### Default Admin Account
- **Username**: admin
- **Password**: admin

### Create New User (Via Database)
```sql
INSERT INTO users (username, password, name, email, mobile, address) 
VALUES ('username', '21232f297a57a5a743894a0e4a801fc3', 'Full Name', 'email@example.com', '9999999999', 'Address');
```

The password is MD5 hashed. MD5 of "password" = `5f4dcc3b5aa765d61d8327deb882cf99`

---

## 📱 Mobile API Documentation

### API Base URL
```
http://localhost/personal_app/api/
```

### Authentication API (`auth_api.php`)

#### Login
```
POST /api/auth_api.php?action=login
Content-Type: application/json

{
  "username": "admin",
  "password": "admin"
}

Response:
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user_id": 1,
    "username": "admin",
    "name": "Admin User",
    "email": "admin@personal.app",
    "mobile": "9999999999"
  },
  "timestamp": "2026-03-17 10:30:00"
}
```

#### Logout
```
GET /api/auth_api.php?action=logout

Response:
{
  "success": true,
  "message": "Logout successful"
}
```

#### Check Session
```
GET /api/auth_api.php?action=check-session

Response:
{
  "success": true,
  "message": "Session valid",
  "data": {
    "user_id": 1,
    "username": "admin",
    "name": "Admin User"
  }
}
```

#### Change Password
```
POST /api/auth_api.php?action=change-password

{
  "old_password": "admin",
  "new_password": "newpassword123"
}

Response:
{
  "success": true,
  "message": "Password changed successfully"
}
```

---

### Task API (`task_api.php`)

#### Get All Tasks
```
GET /api/task_api.php?action=list&status=Open

Query Parameters:
- status (optional): Open, WIP, Won, Drop, Complete

Response:
{
  "success": true,
  "message": "Tasks retrieved",
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "name": "Task Name",
      "company_name": "Company",
      "status": "Open",
      "type": "Hot",
      "requirements": "Requirements text",
      "location": "Office Location",
      "next_followup_date": "2026-03-20",
      "next_followup_time": "10:00:00",
      "followup_count": 2,
      "created_at": "2026-03-17 10:00:00"
    }
  ]
}
```

#### Get Single Task
```
GET /api/task_api.php?action=get&id=1

Response:
{
  "success": true,
  "message": "Task retrieved",
  "data": {
    "id": 1,
    "name": "Task Name",
    "company_name": "Company",
    "status": "Open",
    "type": "Hot",
    "phones": ["9999999999", "8888888888"],
    "emails": ["email@example.com"]
  }
}
```

#### Create Task
```
POST /api/task_api.php?action=create

{
  "name": "New Task",
  "company_name": "Company Name",
  "status": "Open",
  "type": "Hot",
  "requirements": "Task requirements",
  "location": "Location",
  "next_followup_date": "2026-03-20",
  "next_followup_time": "10:00:00",
  "phones": ["9999999999", "8888888888"],
  "emails": ["email@example.com"]
}

Response: (HTTP 201)
{
  "success": true,
  "message": "Task created successfully",
  "data": {
    "task_id": 2
  }
}
```

#### Update Task
```
PUT /api/task_api.php?action=update

{
  "task_id": 1,
  "name": "Updated Task Name",
  "status": "WIP"
}

Response:
{
  "success": true,
  "message": "Task updated successfully"
}
```

#### Delete Task
```
DELETE /api/task_api.php?action=delete&id=1

Response:
{
  "success": true,
  "message": "Task deleted successfully"
}
```

#### Add Followup
```
POST /api/task_api.php?action=add-followup

{
  "task_id": 1,
  "followup_date": "2026-03-20 10:00:00",
  "details": "Followup details"
}

Response: (HTTP 201)
{
  "success": true,
  "message": "Followup added successfully"
}
```

---

### Credential API (`credential_api.php`)

#### Get All Credentials
```
GET /api/credential_api.php?action=list

Response:
{
  "success": true,
  "message": "Credentials retrieved",
  "data": [
    {
      "id": 1,
      "name": "SBI Debit Card",
      "mobile": "9999999999",
      "created_at": "2026-03-17 10:00:00"
    }
  ]
}
```

#### Get Single Credential
```
GET /api/credential_api.php?action=get&id=1

Response:
{
  "success": true,
  "message": "Credential retrieved",
  "data": {
    "id": 1,
    "name": "SBI Debit Card",
    "card_number": "4111111111111111",
    "exp_date": "12/26",
    "cvv": "123",
    "address": "Address",
    "mobile_number": "9999999999",
    "remarks": "Notes",
    "urls": ["https://example.com"]
  }
}
```

#### Create Credential
```
POST /api/credential_api.php?action=create

{
  "name": "SBI Debit Card",
  "card_number": "4111111111111111",
  "exp_date": "12/26",
  "cvv": "123",
  "address": "Address",
  "mobile": "9999999999",
  "remarks": "Notes",
  "urls": ["https://example.com"]
}

Response: (HTTP 201)
{
  "success": true,
  "message": "Credential saved successfully",
  "data": {
    "credential_id": 1
  }
}
```

#### Update Credential
```
PUT /api/credential_api.php?action=update

{
  "credential_id": 1,
  "name": "Updated Name"
}

Response:
{
  "success": true,
  "message": "Credential updated successfully"
}
```

#### Delete Credential
```
DELETE /api/credential_api.php?action=delete&id=1

Response:
{
  "success": true,
  "message": "Credential deleted successfully"
}
```

---

### Document API (`document_api.php`)

#### Get All Documents
```
GET /api/document_api.php?action=list&type=Passport

Query Parameters:
- type (optional): Filter by document type

Response:
{
  "success": true,
  "message": "Documents retrieved",
  "data": [
    {
      "id": 1,
      "name": "Passport",
      "type": "Passport",
      "number": "ABC123456",
      "nominee": "Name",
      "mobile": "9999999999"
    }
  ]
}
```

#### Get Single Document
```
GET /api/document_api.php?action=get&id=1

Response:
{
  "success": true,
  "message": "Document retrieved",
  "data": {
    "id": 1,
    "name": "Passport",
    "type": "Passport",
    "number": "ABC123456",
    "nominee": "Name",
    "address": "Address",
    "mobile": "9999999999",
    "remarks": "Notes",
    "url": "https://example.com",
    "attachments": [
      {
        "id": 1,
        "name": "Passport Scan",
        "file_url": "http://localhost/personal_app/uploads/documents/...",
        "remarks": "Front page"
      }
    ]
  }
}
```

#### Create Document
```
POST /api/document_api.php?action=create

{
  "name": "Passport",
  "type": "Passport",
  "number": "ABC123456",
  "nominee": "Name",
  "address": "Address",
  "mobile": "9999999999",
  "remarks": "Notes",
  "url": "https://example.com"
}

Response: (HTTP 201)
{
  "success": true,
  "message": "Document created successfully",
  "data": {
    "document_id": 1
  }
}
```

#### Update Document
```
PUT /api/document_api.php?action=update

{
  "doc_id": 1,
  "name": "Updated Name"
}

Response:
{
  "success": true,
  "message": "Document updated successfully"
}
```

#### Delete Document
```
DELETE /api/document_api.php?action=delete&id=1

Response:
{
  "success": true,
  "message": "Document deleted successfully"
}
```

---

### Dashboard API (`dashboard_api.php`)

#### Get Statistics
```
GET /api/dashboard_api.php?action=stats

Response:
{
  "success": true,
  "message": "Dashboard stats",
  "data": {
    "total_tasks": 10,
    "open_tasks": 3,
    "wip_tasks": 2,
    "won_tasks": 4,
    "drop_tasks": 1,
    "total_credentials": 5,
    "total_documents": 8
  }
}
```

#### Get Today's Tasks
```
GET /api/dashboard_api.php?action=today-tasks

Response:
{
  "success": true,
  "message": "Today tasks",
  "data": [
    {
      "id": 1,
      "name": "Task Name",
      "next_followup_time": "10:00:00"
    }
  ]
}
```

#### Get Today's Followups
```
GET /api/dashboard_api.php?action=today-followups

Response:
{
  "success": true,
  "message": "Today followups",
  "data": [...]
}
```

#### Get Pending Followups
```
GET /api/dashboard_api.php?action=pending-followups

Response:
{
  "success": true,
  "message": "Pending followups",
  "data": [...]
}
```

---

## 📂 Project Structure

```
personal_app/
├── api/
│   ├── auth_api.php          # Authentication API
│   ├── task_api.php          # Task CRUD API
│   ├── credential_api.php    # Credential CRUD API
│   ├── document_api.php      # Document CRUD API
│   └── dashboard_api.php     # Dashboard API
├── assets/
│   ├── css/
│   │   ├── bootstrap.min.css # Bootstrap 5
│   │   └── style.css         # Custom styling
│   ├── js/
│   │   ├── bootstrap.bundle.min.js
│   │   └── main.js           # Main JavaScript utilities
│   └── img/
├── config/
│   └── config.php            # Database configuration
├── includes/
│   ├── header.php            # Top navigation
│   ├── footer.php            # Footer
│   └── functions.php         # Utility functions
├── pages/
│   ├── task.php              # Task management
│   ├── credential.php        # Credential management
│   ├── document.php          # Document management
│   ├── profile.php           # User profile
│   └── change-password.php   # Change password
├── uploads/                  # File uploads directory
├── login.php                 # Login page
├── logout.php                # Logout handler
├── dashboard.php             # Main dashboard
├── database_schema.sql       # Database schema
└── README.md                 # This file
```

---

## 🔒 Security Features

1. **Password Hashing**: MD5 hashing for passwords (consider upgrading to bcrypt for production)
2. **Input Sanitization**: All user inputs are sanitized using `real_escape_string`
3. **Session Management**: Automatic session timeout after 30 minutes
4. **CSRF Protection**: Form-based operations only accept POST requests
5. **Access Control**: Login required for all protected pages
6. **File Upload Validation**: Max file size and type restrictions

---

## ⚙️ Configuration

### Database Connection (`config/config.php`)
```php
define('DB_SERVER', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'personal_app');
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('BASE_URL', 'http://localhost/personal_app/');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
```

---

## 🎨 Themes & Customization

### Color Scheme
Edit `assets/css/style.css`:
```css
:root {
    --primary-color: #667eea;
    --secondary-color: #764ba2;
    --success-color: #10b981;
    --danger-color: #ef4444;
    --warning-color: #f59e0b;
    --info-color: #3b82f6;
}
```

---

## 🐛 Troubleshooting

### Database Connection Error
- Ensure MySQL service is running
- Check DB_SERVER, DB_USER, DB_PASS, DB_NAME in config.php
- Verify user has privileges on the database

### Login Not Working
- Check username and password are correct
- Verify users table has data
- Check if password hash is correct (MD5 of password)

### File Upload Issues
- Check `uploads/` directory permissions (755)
- Ensure PHP max_upload_size is sufficient
- Verify file type restrictions

### APIs Returning Errors
- Check session is active: GET `/api/auth_api.php?action=check-session`
- Verify Content-Type header is `application/json`
- Check request method (GET, POST, PUT, DELETE)

---

## 📞 Support

For issues and questions:
1. Check the database_schema.sql for table structure
2. Review config/config.php for configuration
3. Check browser console for JavaScript errors
4. Enable PHP error logging to see backend errors

---

## 📝 License

This is a personal project. Feel free to modify and distribute as needed.

---

## 🎓 Learning Resources

- PHP: https://www.php.net/manual/
- MySQL: https://dev.mysql.com/doc/
- Bootstrap 5: https://getbootstrap.com/docs/5.0/
- REST APIs: https://restfulapi.net/

---

## ✨ Future Enhancements

- [ ] bcrypt password hashing
- [ ] Two-factor authentication
- [ ] Data encryption at rest
- [ ] Mobile app (React Native/Flutter)
- [ ] Email notifications
- [ ] Advanced search and filters
- [ ] Data export (PDF, Excel)
- [ ] Recurring tasks
- [ ] Team collaboration
- [ ] Analytics dashboard

---

**Last Updated**: March 17, 2026  
**Version**: 1.0  
**Status**: Ready for Development
