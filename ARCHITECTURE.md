# System Architecture

## Overview

Cloud File Storage is a web-based file management system that provides a custom interface to Google Drive while handling authentication and permissions independently.

```
┌─────────────────────────────────────────────────────────────┐
│                     End Users' Browsers                      │
│                   (React Frontend App)                        │
└────────────────────────┬────────────────────────────────────┘
                         │
                    (HTTPS/REST)
                         │
        ┌────────────────┴────────────────┐
        │                                 │
        ▼                                 ▼
┌──────────────────┐              ┌──────────────────┐
│   API Server     │              │   Static Files   │
│  (PHP/Laravel)   │              │   (React Build)  │
│                  │              │                  │
│  - Auth Service  │              │  - index.html    │
│  - File Mgmt     │              │  - app.js        │
│  - Permissions   │              │  - styles.css    │
└────────┬─────────┘              └──────────────────┘
         │
    ┌────┴────────────────────────┐
    │                             │
    ▼                             ▼
┌─────────────────┐        ┌──────────────────┐
│  MySQL Database │        │  Google Drive API│
│                 │        │  (Service Acct)  │
│  - Users        │        │                  │
│  - Folders      │        │ - Store Files    │
│  - Permissions  │        │ - Manage Folders │
│  - Activities   │        │ - Share Files    │
└─────────────────┘        └──────────────────┘
```

## Components

### Frontend (React)

**Location**: `/frontend/`

Handles user interface and client-side logic:

- **LoginPage**: User authentication
- **RegisterPage**: New user registration
- **DashboardPage**: Main application interface
- **FileExplorer**: File/folder browsing and management
- **FileUploader**: File upload interface
- **ActivityPanel**: User activity tracking
- **API Client**: REST API communication

**Key Libraries**:
- React Router: Client-side navigation
- Axios: HTTP requests
- SCSS: Styling

**Flow**:
1. User loads app → checks for token in localStorage
2. If no token → redirect to login
3. If token exists → validate with backend
4. On login → store token in localStorage
5. All API requests include token in Authorization header

### Backend (PHP/Laravel-style)

**Location**: `/backend/`

Handles all business logic and data:

**Core Classes**:

1. **Database.php**
   - PDO connection to MySQL
   - Query helper methods
   - Singleton pattern for connection reuse

2. **Auth.php**
   - User registration and login
   - JWT token generation and validation
   - Password hashing with bcrypt

3. **GoogleDrive.php**
   - Service account authentication
   - File operations (list, upload, delete)
   - Folder synchronization
   - File sharing

4. **Permissions.php**
   - Check user access to folders
   - Grant/revoke permissions
   - Role and department-based access
   - Get user's accessible folders

5. **ActivityLog.php**
   - Record user actions
   - Query activity history
   - Audit trail

6. **Api.php**
   - Main API router
   - Request handling
   - Response formatting
   - Endpoint routing

**API Endpoints** (`/public/index.php`):

```
Authentication:
  POST   /auth/login       - User login
  POST   /auth/register    - User registration
  GET    /me               - Current user info

Folders:
  GET    /folders/list     - List accessible folders
  GET    /folders/get/:id  - Get folder contents
  POST   /folders/create/:id - Create new folder

Files:
  POST   /files/upload/:id - Upload file
  DELETE /files/delete/:id - Delete file

Permissions:
  POST   /permissions/grant  - Grant access
  DELETE /permissions/revoke/:id - Revoke access

Activities:
  GET    /activities/list  - Get user activities
```

### Database Schema

**8 Main Tables**:

1. **users**
   - id, username, email, password_hash
   - first_name, last_name, department_id
   - is_active, created_at, updated_at

2. **departments**
   - id, name, description
   - Used for grouping users and permissions

3. **roles**
   - id, name, description
   - Define roles like 'admin', 'viewer', 'editor'

4. **user_roles**
   - id, user_id, role_id
   - Many-to-many relationship

5. **google_folders**
   - id, google_folder_id, parent_id, name
   - department_id, created_at, updated_at
   - Mirrors Google Drive structure locally

6. **folder_access**
   - id, folder_id, user_id/role_id/department_id
   - permission_level (view, edit, admin)
   - Flexible permission assignment

7. **file_metadata**
   - id, google_file_id, folder_id, name
   - mime_type, size, created_by_email
   - Cache of file information

8. **activity_logs**
   - id, user_id, action, resource_type
   - resource_id, details, created_at
   - Audit trail of all actions

## Authentication Flow

```
1. User enters credentials
       ↓
2. Frontend: POST /auth/login {username, password}
       ↓
3. Backend: Auth.login()
   - Find user by username
   - Verify password with bcrypt
   - If valid → generate JWT token
       ↓
4. Frontend: Save token to localStorage
       ↓
5. Include token in all future requests:
   Authorization: Bearer <token>
       ↓
6. Backend: Verify token on each request
   - Decode JWT
   - Check expiration (24 hours)
   - Extract user_id and data
       ↓
7. If invalid → 401 response
   Frontend: Clear token → Redirect to login
```

## Permission Model

**Three-Level Permission System**:

1. **User-Level**
   - Direct access grant to specific user
   - Highest priority

2. **Role-Level**
   - User assigned to role
   - Role assigned to folder
   - Allows bulk permission management

3. **Department-Level**
   - All users in department get access
   - For department-wide folders

**Access Check Process**:

```
User requests folder access:
       ↓
Check user-level permission
  ├─ Found? → Return permission level
  └─ Not found? Continue
       ↓
Check role-level permission
  (for each role user belongs to)
  ├─ Found? → Return permission level
  └─ Not found? Continue
       ↓
Check department-level permission
  (if user has department)
  ├─ Found? → Return permission level
  └─ Not found? → DENIED
```

**Permission Levels**:
- `view`: Read-only access
- `edit`: Can modify files (upload/delete)
- `admin`: Full control (manage permissions)

## Google Drive Integration

**Service Account Flow**:

```
1. Company creates Google Cloud Service Account
2. Downloads JSON credentials key
3. Shares root folder with service account email
4. Backend stores JSON path in .env
       ↓
5. On API request needing Google Drive:
   - Backend loads service account JSON
   - Authenticates with Google API
   - Performs operation (list, upload, etc.)
   - Returns results to frontend
       ↓
6. No direct communication between frontend and Google
   → Users never log into Google
   → All access controlled by server
```

**File Operations**:

```
Upload:
  User → Frontend → Backend → Service Account → Google Drive

Download:
  User ← Frontend ← Backend ← Service Account ← Google Drive

Delete:
  Backend → Service Account → Google Drive

List:
  Backend queries Google Drive API
  Caches metadata in MySQL
  Returns to frontend
```

## Security Architecture

**Layers**:

1. **Transport Security**
   - HTTPS/TLS encryption
   - Prevents man-in-the-middle attacks

2. **Authentication**
   - JWT tokens with 24-hour expiration
   - Password hashing with bcrypt
   - Token validation on every request

3. **Authorization**
   - Permission checks before every operation
   - Database-driven access control
   - Role and department-based rules

4. **API Security**
   - CORS restricted to specified domains
   - Input validation on all endpoints
   - HTTP method restrictions (GET, POST, DELETE)

5. **Data Security**
   - Sensitive data in .env files
   - Service account JSON never exposed to client
   - Database passwords not in code
   - Activity logging for auditing

6. **Access Control**
   - Service account only accesses authorized Drive folder
   - Users can't access other users' folders
   - Department admins can't access other departments

## Scalability Considerations

**Current Design**:
- Single PHP backend
- Single MySQL database
- Session-less (JWT-based) for easy scaling

**Future Scaling**:
- Add caching layer (Redis) for frequent queries
- Database read replicas for reporting
- Load balancer for multiple backend instances
- CDN for frontend assets
- Message queue for heavy operations (background uploads)

## Error Handling

**Frontend**:
- Try-catch on all API calls
- User-friendly error messages
- Automatic logout on 401
- Form validation before submission

**Backend**:
- PDO exception handling
- JWT exception handling
- Google API exception handling
- HTTP status codes (400, 401, 403, 404, 500)
- JSON error responses

## Data Flow Example: File Upload

```
1. User selects file → FileUploader component
2. Creates FormData with file
3. POST /files/upload/{folderId}
   with Authorization header
   
4. Backend index.php receives request
   ├─ Parses routing
   ├─ Extracts token from headers
   ├─ Validates token → gets user_id
   
5. API.route() routes to handleFiles('upload')
   ├─ Gets folder from database
   ├─ Checks permission: canEditFolder()
   │  └─ Queries folder_access, user_roles
   ├─ If denied → 403 error
   
6. GoogleDrive.uploadFile()
   ├─ Loads service account JSON
   ├─ Authenticates with Google
   ├─ Uploads file to Google Drive
   ├─ Returns file metadata
   
7. Stores metadata in file_metadata table
8. Logs action in activity_logs
9. Returns JSON response to frontend

10. Frontend displays success message
    Updates file list in UI
```

## Deployment Considerations

**Development**:
- Local PHP server
- Local MySQL
- Frontend dev server (npm start)

**Production (cPanel)**:
- Backend in `/api` subdirectory
- Frontend built and served from root
- .htaccess rewriting for routing
- SSL/TLS enabled
- Environment variables in .env file
- Database credentials from cPanel MySQL

## Monitoring & Maintenance

**Logs to Monitor**:
- activity_logs table → user actions
- PHP error_log → backend errors
- Browser console → frontend errors
- Database size → disk usage

**Regular Tasks**:
- Database backups (daily)
- Log rotation (monthly cleanup)
- User session cleanup
- Permission audits

**Performance Optimization**:
- Database indexes on frequently queried columns
- File metadata caching
- JWT validation efficiency
- Google API rate limiting
