# Cloud File Storage System

A custom file management system that allows users to access Google Drive folders without needing Google accounts. Built with PHP/Laravel backend and React frontend.

## Features

- **Custom Authentication**: Users login with custom credentials (not Google)
- **Role-Based Access Control**: Department and role-based permissions
- **Google Drive Integration**: Files stored in Google Drive via service account
- **File Management**: Upload, download, create folders, delete files
- **Activity Logging**: Track all user actions
- **Multi-Department Support**: Organize users and access by department

## Project Structure

```
Cloud-File-storage/
├── backend/               # PHP/Laravel API
│   ├── src/             # PHP classes
│   ├── database/        # Database schema
│   ├── public/          # Web entry point
│   ├── config.php       # Configuration
│   └── composer.json    # PHP dependencies
├── frontend/            # React web application
│   ├── src/            # React components
│   ├── public/         # Static files
│   └── package.json    # Node dependencies
└── README.md          # This file
```

## Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Node.js 14+ and npm
- Google Cloud Service Account with Drive API enabled
- cPanel hosting (for production deployment)

## Backend Setup

### 1. Install PHP Dependencies

```bash
cd backend
composer install
```

### 2. Configure Environment Variables

```bash
cp .env.example .env
```

Edit `.env` with your configuration:

```env
DB_HOST=localhost
DB_NAME=cloud_file_storage
DB_USER=root
DB_PASSWORD=your_password
JWT_SECRET=your-secret-key
GOOGLE_SERVICE_ACCOUNT_JSON=/path/to/service-account-key.json
GOOGLE_ROOT_FOLDER_ID=your-root-folder-id
APP_URL=http://yourdomain.com
CORS_ORIGIN=http://yourdomain.com
```

### 3. Set Up Database

```bash
# Login to MySQL
mysql -u root -p

# Create database and import schema
CREATE DATABASE cloud_file_storage;
USE cloud_file_storage;
SOURCE backend/database/schema.sql;
```

### 4. Create Admin User (Optional)

Insert initial admin user into database:

```sql
INSERT INTO users (username, email, password_hash, first_name, last_name, is_active) 
VALUES ('admin', 'admin@company.com', '$2y$10$...', 'Admin', 'User', 1);

INSERT INTO roles (name, description) 
VALUES ('admin', 'Administrator');
```

## Frontend Setup

### 1. Install Dependencies

```bash
cd frontend
npm install
```

### 2. Configure Environment

```bash
cp .env.example .env
```

Edit `.env`:

```env
REACT_APP_API_URL=http://yourdomain.com/api
```

### 3. Build for Production

```bash
npm run build
```

## Google Drive Service Account Setup

1. Go to [Google Cloud Console](https://console.cloud.google.com)
2. Create a new project
3. Enable Google Drive API
4. Create a Service Account
5. Generate a JSON key file
6. Share your Google Drive root folder with the service account email
7. Set `GOOGLE_SERVICE_ACCOUNT_JSON` to the path of the JSON key
8. Set `GOOGLE_ROOT_FOLDER_ID` to your root folder ID

## Deployment on cPanel

### 1. Upload Files

Upload the `backend` and `frontend` directories to your cPanel hosting:

```bash
backend/     → /public_html/api/
frontend/build/ → /public_html/
```

### 2. Set Permissions

```bash
chmod 755 backend/
chmod 644 backend/public/index.php
chmod 755 backend/src/
```

### 3. Update .htaccess

Ensure the backend `.htaccess` file is properly configured for routing.

### 4. Create Database via cPanel

- Use cPanel's "MySQL Databases" to create the database
- Import the schema from `backend/database/schema.sql`

### 5. Configure PHP

Set PHP version to 7.4+ in cPanel's "MultiPHP Manager"

### 6. Environment Variables

Create `.env` file in the `backend/` directory with appropriate values for your server.

## API Endpoints

### Authentication

- `POST /api/auth/login` - Login user
- `POST /api/auth/register` - Register new user
- `GET /api/me` - Get current user

### Folders

- `GET /api/folders/list` - List user's accessible folders
- `GET /api/folders/get/:id` - Get folder contents
- `POST /api/folders/create/:parentId` - Create new folder

### Files

- `POST /api/files/upload/:folderId` - Upload file
- `DELETE /api/files/delete/:fileId` - Delete file

### Permissions

- `POST /api/permissions/grant` - Grant access to folder
- `DELETE /api/permissions/revoke/:accessId` - Revoke access

### Activities

- `GET /api/activities/list` - Get user activities

## Database Schema

### Users Table
- Stores user credentials and information
- Links to departments

### Departments Table
- Organizational departments
- Used for grouping users and permissions

### Roles Table
- Define user roles (admin, viewer, editor, etc.)
- Assigned to users for granular permissions

### Google Folders Table
- Mirrors Google Drive folder structure
- Tracks parent-child relationships

### Folder Access Table
- Controls who can access which folders
- Supports user, role, and department-level access

### File Metadata Table
- Caches file information from Google Drive
- Improves performance and enables searching

### Activity Logs Table
- Audit trail of all user actions

## Security Considerations

1. **JWT Tokens**: Secure token-based authentication
2. **Password Hashing**: Uses bcrypt for password storage
3. **CORS**: Restricted to specified origins
4. **Permission Checking**: All file operations verified server-side
5. **Service Account**: Only the server accesses Google Drive API
6. **Environment Variables**: Sensitive data stored in .env files

## Development

### Running Locally

**Backend:**
```bash
cd backend
php -S localhost:8000 -t public/
```

**Frontend:**
```bash
cd frontend
npm start
```

### Running Tests

```bash
# Frontend tests
cd frontend
npm test

# Backend tests (implement as needed)
cd backend
./vendor/bin/phpunit
```

## Troubleshooting

### Database Connection Error
- Verify MySQL is running
- Check `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` in `.env`

### Google Drive API Error
- Verify service account JSON file path is correct
- Ensure service account has access to the root folder
- Check API is enabled in Google Cloud Console

### CORS Error
- Update `CORS_ORIGIN` in `.env` to match your frontend URL
- Ensure backend CORS headers are being sent

### Permission Denied
- Check database permissions table
- Verify folder access is properly configured
- Check user role assignments

## Support

For issues or questions, please refer to the API documentation or contact your system administrator.

## License

This project is proprietary and for internal company use only.
