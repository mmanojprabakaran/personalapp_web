# API Endpoints Reference

Base URL: `http://localhost/personal_app/api/`

---

## Authentication Endpoints

### POST - Login
```
Endpoint: auth_api.php?action=login
Method: POST
Body: 
{
  "username": "admin",
  "password": "admin"
}

Success Response (200):
{
  "success": true,
  "message": "Login successful",
  "data": {
    "user_id": 1,
    "username": "admin",
    "name": "Admin User",
    "email": "admin@personal.app",
    "mobile": "9999999999"
  }
}
```

### GET - Logout
```
Endpoint: auth_api.php?action=logout
Method: GET

Response:
{
  "success": true,
  "message": "Logout successful"
}
```

### GET - Check Session
```
Endpoint: auth_api.php?action=check-session
Method: GET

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
Auth Error (401):
{
  "success": false,
  "message": "Session expired"
}
```

### POST - Change Password
```
Endpoint: auth_api.php?action=change-password
Method: POST
Body:
{
  "old_password": "admin",
  "new_password": "newpassword"
}

Response:
{
  "success": true,
  "message": "Password changed successfully"
}
```

---

## Task Endpoints

### GET - List All Tasks
```
Endpoint: task_api.php?action=list&status=Open
Method: GET
Query Params:
  - status (optional): Open|WIP|Won|Drop|Complete

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Task Name",
      "company_name": "Company",
      "status": "Open",
      "type": "Hot",
      "next_followup_date": "2026-03-20"
    }
  ]
}
```

### GET - Get Single Task
```
Endpoint: task_api.php?action=get&id=1
Method: GET
Query Params:
  - id (required): Task ID

Response:
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Task Name",
    "phones": ["9999999999"],
    "emails": ["email@example.com"]
  }
}
```

### POST - Create Task
```
Endpoint: task_api.php?action=create
Method: POST
Body:
{
  "name": "New Task",
  "company_name": "Company",
  "status": "Open",
  "type": "Hot",
  "requirements": "Details",
  "location": "Location",
  "next_followup_date": "2026-03-20",
  "next_followup_time": "10:00:00",
  "phones": ["9999999999"],
  "emails": ["email@example.com"]
}

Response (201):
{
  "success": true,
  "data": {
    "task_id": 2
  }
}
```

### PUT - Update Task
```
Endpoint: task_api.php?action=update
Method: PUT
Body:
{
  "task_id": 1,
  "name": "Updated Name",
  "status": "WIP"
}

Response:
{
  "success": true,
  "message": "Task updated successfully"
}
```

### DELETE - Delete Task
```
Endpoint: task_api.php?action=delete&id=1
Method: DELETE

Response:
{
  "success": true,
  "message": "Task deleted successfully"
}
```

### POST - Add Followup
```
Endpoint: task_api.php?action=add-followup
Method: POST
Body:
{
  "task_id": 1,
  "followup_date": "2026-03-20 10:00:00",
  "details": "Followup details"
}

Response (201):
{
  "success": true,
  "message": "Followup added successfully"
}
```

---

## Credential Endpoints

### GET - List Credentials
```
Endpoint: credential_api.php?action=list
Method: GET

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "SBI Debit Card",
      "mobile": "9999999999",
      "created_at": "2026-03-17"
    }
  ]
}
```

### GET - Get Single Credential
```
Endpoint: credential_api.php?action=get&id=1
Method: GET

Response:
{
  "success": true,
  "data": {
    "id": 1,
    "name": "SBI Debit Card",
    "card_number": "4111111111111111",
    "exp_date": "12/26",
    "address": "Address",
    "urls": ["https://example.com"]
  }
}
```

### POST - Create Credential
```
Endpoint: credential_api.php?action=create
Method: POST
Body:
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

Response (201):
{
  "success": true,
  "data": {
    "credential_id": 1
  }
}
```

### PUT - Update Credential
```
Endpoint: credential_api.php?action=update
Method: PUT
Body:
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

### DELETE - Delete Credential
```
Endpoint: credential_api.php?action=delete&id=1
Method: DELETE

Response:
{
  "success": true,
  "message": "Credential deleted successfully"
}
```

---

## Document Endpoints

### GET - List Documents
```
Endpoint: document_api.php?action=list&type=Passport
Method: GET
Query Params:
  - type (optional): Filter by document type

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Passport",
      "type": "Passport",
      "number": "ABC123456",
      "nominee": "Name"
    }
  ]
}
```

### GET - Get Single Document
```
Endpoint: document_api.php?action=get&id=1
Method: GET

Response:
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Passport",
    "type": "Passport",
    "attachments": [
      {
        "id": 1,
        "name": "Passport Scan",
        "file_url": "http://localhost/.../file.pdf"
      }
    ]
  }
}
```

### POST - Create Document
```
Endpoint: document_api.php?action=create
Method: POST
Body:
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

Response (201):
{
  "success": true,
  "data": {
    "document_id": 1
  }
}
```

### PUT - Update Document
```
Endpoint: document_api.php?action=update
Method: PUT
Body:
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

### DELETE - Delete Document
```
Endpoint: document_api.php?action=delete&id=1
Method: DELETE

Response:
{
  "success": true,
  "message": "Document deleted successfully"
}
```

---

## Dashboard Endpoints

### GET - Statistics
```
Endpoint: dashboard_api.php?action=stats
Method: GET

Response:
{
  "success": true,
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

### GET - Today's Tasks
```
Endpoint: dashboard_api.php?action=today-tasks
Method: GET

Response:
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Task Name",
      "next_followup_time": "10:00:00"
    }
  ]
}
```

### GET - Today's Followups
```
Endpoint: dashboard_api.php?action=today-followups
Method: GET

Response:
{
  "success": true,
  "data": [...]
}
```

### GET - Pending Followups
```
Endpoint: dashboard_api.php?action=pending-followups
Method: GET

Response:
{
  "success": true,
  "data": [...]
}
```

---

## Error Responses

### 400 - Bad Request
```json
{
  "success": false,
  "message": "Task name is required",
  "code": 400
}
```

### 401 - Unauthorized
```json
{
  "success": false,
  "message": "Session expired",
  "code": 401
}
```

### 404 - Not Found
```json
{
  "success": false,
  "message": "Task not found",
  "code": 404
}
```

### 500 - Server Error
```json
{
  "success": false,
  "message": "Failed to create task",
  "code": 500
}
```

---

## HTTP Status Codes Used

| Code | Meaning |
|------|---------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 404 | Not Found |
| 500 | Server Error |

---

## Authentication

All API endpoints (except login) require an active session. 
After login, use the session for subsequent requests.

For mobile apps, consider implementing token-based authentication in production.

---

## Rate Limiting

No rate limiting currently implemented. Consider adding for production.

---

## Version

API Version: 1.0  
Last Updated: March 17, 2026
