# Quick Start Guide

## ⚡ 5-Minute Setup

### 1. Database Setup
```sql
-- Open phpMyAdmin: http://localhost/phpmyadmin
-- 1. Create database named: personal_app
-- 2. Import database_schema.sql file
-- 3. Done! You'll have admin/admin credentials
```

### 2. Access Application
```
URL: http://localhost/personal_app/login.php
Username: admin
Password: admin
```

### 3. Start Using
- **Dashboard**: View today's tasks and followups
- **Tasks**: Create and manage sales/work tasks
- **Credentials**: Store card numbers, passwords safely
- **Documents**: Organize important documents

---

## 🔄 Common Tasks

### Add a New Task
1. Click "New Task" on Dashboard
2. Fill in task name, company, details
3. Add phone numbers and emails (comma-separated)
4. Set next followup date and time
5. Click "Create Task"

### Add Followup
1. Go to Tasks → View a task
2. Scroll to "Add Followup" form
3. Enter date, time, and details
4. Click "Add Followup"

### Save Credentials
1. Click "Add Credential" on Dashboard
2. Enter name (e.g., "SBI Debit Card")
3. Fill in card details
4. Add URLs and remarks
5. Click "Save Credential"

### Change Password
1. Click on Username (top right) → Change Password
2. Enter current and new password
3. Click "Change Password"

---

## 📱 Mobile API Quick Reference

### Base URL
```
http://localhost/personal_app/api/
```

### Login
```bash
curl -X POST http://localhost/personal_app/api/auth_api.php?action=login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin"}'
```

### Get Tasks
```bash
curl http://localhost/personal_app/api/task_api.php?action=list
```

### Get Dashboard Stats
```bash
curl http://localhost/personal_app/api/dashboard_api.php?action=stats
```

---

## 🛠️ Troubleshooting

| Issue | Solution |
|-------|----------|
| Blank page | Check config.php DB credentials |
| 404 error | Ensure Apache rewrite is enabled |
| Upload fails | Set uploads/ folder permissions to 755 |
| API 401 error | Login first via /login.php |

---

## 📋 File Locations

| File | Purpose |
|------|---------|
| config/config.php | Database connection |
| database_schema.sql | Create tables & add sample data |
| login.php | Login page |
| dashboard.php | Main dashboard |
| pages/task.php | Task management |
| pages/credential.php | Credential management |
| pages/document.php | Document management |
| api/auth_api.php | Authentication API |
| api/task_api.php | Task API |

---

## 🔑 Default Credentials
```
Username: admin
Password: admin
```

**Change this password immediately after first login!**

---

## 📞 Quick Support

**Database Issue?**
- Check MySQL is running
- Verify config/config.php settings
- Re-import database_schema.sql

**Login Issue?**
- Verify username exists in users table
- Password should match (case-sensitive)
- Clear browser cookies if needed

**Styling Issue?**
- Hard refresh: Ctrl+Shift+R (Windows)
- Check assets/css/ folder exists
- Clear browser cache

---

## ✅ Next Steps

1. ✅ Login with admin/admin
2. ✅ Change your password in Profile
3. ✅ Add some tasks
4. ✅ Create credentials for important accounts
5. ✅ Upload important documents
6. ✅ Test API endpoints for mobile app

---

**Need more help?** See README.md for detailed documentation.
