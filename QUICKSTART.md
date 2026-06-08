# Quick Start Guide

Get the Cloud File Storage system running locally in 10 minutes.

## Prerequisites

- PHP 7.4+
- MySQL 5.7+
- Node.js 14+
- npm
- Composer

## Local Development Setup

### 1. Clone or Extract Project

```bash
cd Cloud-File-storage
```

### 2. Database Setup

```bash
# Create database
mysql -u root -p << EOF
CREATE DATABASE cloud_file_storage;
USE cloud_file_storage;
SOURCE backend/database/schema.sql;
EOF

# Create test user
mysql -u root -p cloud_file_storage << EOF
-- Password: admin123
INSERT INTO users (username, email, password_hash, first_name, last_name, is_active)
VALUES ('admin', 'admin@test.com', '\$2y\$10\$8tZfAV9Dw1E5S8qK0P3X7OZLT0qIZL7fAY6P7N8qK0P3X7OZLT0qIZ', 'Admin', 'User', 1);

INSERT INTO roles (name, description)
VALUES ('admin', 'Administrator');

INSERT INTO user_roles (user_id, role_id)
VALUES (1, 1);

INSERT INTO departments (name, description)
VALUES ('Default', 'Default department for testing');

INSERT INTO google_folders (name, description, department_id)
VALUES ('Root Folder', 'Root folder for testing', 1);
EOF
```

### 3. Backend Setup

```bash
cd backend

# Install dependencies
composer install

# Create .env file
cp .env.example .env

# Edit .env - minimum config for local development:
# DB_HOST=localhost
# DB_NAME=cloud_file_storage
# DB_USER=root
# DB_PASSWORD=
# JWT_SECRET=dev-secret-key-change-in-production
# GOOGLE_SERVICE_ACCOUNT_JSON=/path/to/service-account.json (optional for local testing)
# GOOGLE_ROOT_FOLDER_ID=your-folder-id (optional for local testing)
```

### 4. Start Backend Server

```bash
# From backend/ directory
php -S localhost:8000 -t public/

# Server runs at: http://localhost:8000/api
```

### 5. Frontend Setup

```bash
cd frontend

# Install dependencies
npm install

# Create .env file
cp .env.example .env

# Edit .env if needed:
# REACT_APP_API_URL=http://localhost:8000/api
```

### 6. Start Frontend Development Server

```bash
# From frontend/ directory
npm start

# App runs at: http://localhost:3000
# Auto-opens in browser
```

## Testing Credentials

Use these to log in:

```
Username: admin
Password: admin123
```

## Common Development Tasks

### Add a New API Endpoint

1. Add method to `backend/src/Api.php`:

```php
private function handleNewFeature($action, $id, $body) {
    switch ($action) {
        case 'list':
            $items = $this->db->fetchAll('SELECT * FROM table');
            return $this->respond(['items' => $items]);
        default:
            return $this->respondError('Unknown action', 404);
    }
}
```

2. Add route in `route()` method:

```php
case 'newfeature':
    return $this->handleNewFeature($action, $id, $body);
```

3. Call from frontend:

```javascript
// In frontend/src/api.js
export const newFeature = {
  list: () => api.get('/newfeature/list'),
};

// In component
import { newFeature } from './api';
const response = await newFeature.list();
```

### Add a New React Component

1. Create file in `frontend/src/components/`:

```javascript
// frontend/src/components/MyComponent.js
import React from 'react';
import '../styles/MyComponent.scss';

const MyComponent = ({ data }) => {
  return <div className="my-component">{data}</div>;
};

export default MyComponent;
```

2. Add SCSS styling:

```scss
// frontend/src/styles/MyComponent.scss
.my-component {
  padding: 20px;
  background-color: white;
}
```

3. Import and use in page:

```javascript
import MyComponent from '../components/MyComponent';
// Then in JSX: <MyComponent data={value} />
```

### Modify Database Schema

1. Update `backend/database/schema.sql`
2. Create migration in `backend/database/migrations/`:

```sql
-- backend/database/migrations/001_initial_schema.sql
-- Describe what changed
ALTER TABLE users ADD COLUMN new_field VARCHAR(255);
```

3. Apply to local database:

```bash
mysql -u root -p cloud_file_storage < backend/database/migrations/001_initial_schema.sql
```

### Add Authentication to New Endpoints

All protected endpoints need:

```php
// In Api.php route() method
$this->authenticate(); // Call before accessing protected routes
```

## API Testing

### Test with cURL

```bash
# Login
curl -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin123"}'

# Copy the token from response
TOKEN="your-token-here"

# Test protected endpoint
curl -X GET http://localhost:8000/api/me \
  -H "Authorization: Bearer $TOKEN"
```

### Test with Postman

1. Import base URL: `http://localhost:8000/api`
2. Create requests for each endpoint
3. For protected endpoints, add header:
   - Key: `Authorization`
   - Value: `Bearer <your-token>`

## Troubleshooting

### Can't connect to MySQL

```bash
# Check MySQL is running
mysql -u root -p -e "SELECT 1;"

# Create user if needed
mysql -u root -p << EOF
GRANT ALL PRIVILEGES ON cloud_file_storage.* TO 'cloud_user'@'localhost' IDENTIFIED BY 'password';
FLUSH PRIVILEGES;
EOF
```

### Frontend can't connect to backend

1. Check backend is running: `curl http://localhost:8000/api/me`
2. Check CORS in frontend `.env`:
   - `REACT_APP_API_URL=http://localhost:8000/api`
3. Check browser console for errors

### JWT Token Issues

- Token expires after 24 hours
- Clear localStorage and login again:
  ```javascript
  localStorage.clear();
  ```

### Google Drive Integration Issues

- Service account JSON not needed for local testing
- Can test file operations by mocking Google API response
- Set `GOOGLE_SERVICE_ACCOUNT_JSON` to test with real Google Drive

## Build for Production

### Backend

```bash
cd backend
composer install --no-dev
# Keep entire backend/ directory
```

### Frontend

```bash
cd frontend
npm run build
# dist/ folder ready to upload to web server
```

## Project Structure

```
Cloud-File-storage/
├── backend/
│   ├── src/              # PHP classes
│   │   ├── Api.php
│   │   ├── Auth.php
│   │   ├── Database.php
│   │   ├── GoogleDrive.php
│   │   ├── Permissions.php
│   │   └── ActivityLog.php
│   ├── public/
│   │   └── index.php     # API entry point
│   ├── database/
│   │   └── schema.sql    # Database schema
│   ├── config.php
│   ├── composer.json
│   └── .env.example
│
├── frontend/
│   ├── src/
│   │   ├── components/   # React components
│   │   ├── pages/        # Page components
│   │   ├── styles/       # SCSS files
│   │   ├── api.js        # API client
│   │   ├── App.js        # Main app component
│   │   └── index.js      # Entry point
│   ├── public/
│   │   └── index.html
│   ├── package.json
│   └── .env.example
│
├── README.md             # Overview
├── ARCHITECTURE.md       # System design
├── DEPLOYMENT.md         # Production deployment
└── QUICKSTART.md         # This file
```

## Next Steps

1. ✅ Complete local development setup
2. 📝 Read ARCHITECTURE.md for system overview
3. 🔑 Set up Google Drive service account (optional)
4. 🚀 Follow DEPLOYMENT.md for production
5. 📚 Check README.md for full documentation

## Help

**For issues:**
- Check ARCHITECTURE.md for how things work
- Review DEPLOYMENT.md for server-specific issues
- Check API responses in browser console
- Review server error logs in `backend/error_log`

**For Google Drive:**
- Get service account: https://console.cloud.google.com
- Enable Drive API: https://console.cloud.google.com/apis
- Share folder with service account email

Happy coding! 🚀
