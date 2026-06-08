<?php

namespace CloudFileStorage;

class Api {
    private $db;
    private $auth;
    private $googleDrive;
    private $permissions;
    private $activityLog;
    private $currentUser;

    public function __construct($config) {
        // Initialize database
        $this->db = Database::getInstance($config['database']);

        // Initialize services
        $this->auth = new Auth($this->db, $config['jwt_secret']);
        $this->permissions = new Permissions($this->db);
        $this->activityLog = new ActivityLog($this->db);

        // Google Drive initialization
        if ($config['google_drive']['service_account_json']) {
            $this->googleDrive = new GoogleDrive(
                $this->db,
                $config['google_drive']['service_account_json'],
                $config['google_drive']['root_folder_id']
            );
        }
    }

    public function authenticate() {
        try {
            $token = $this->auth->getTokenFromRequest();
            $this->currentUser = $this->auth->getCurrentUser($token);

            if (!$this->currentUser) {
                throw new \Exception('User not found');
            }
        } catch (\Exception $e) {
            $this->respondError('Unauthorized: ' . $e->getMessage(), 401);
        }
    }

    public function route($method, $path, $body = null) {
        $parts = explode('/', trim($path, '/'));
        $resource = $parts[0] ?? null;
        $action = $parts[1] ?? null;
        $id = $parts[2] ?? null;

        try {
            // Public routes
            if ($resource === 'auth') {
                return $this->handleAuth($action, $body);
            }

            // Protected routes
            $this->authenticate();

            switch ($resource) {
                case 'folders':
                    return $this->handleFolders($action, $id, $body);
                case 'files':
                    return $this->handleFiles($action, $id, $body);
                case 'users':
                    return $this->handleUsers($action, $id, $body);
                case 'permissions':
                    return $this->handlePermissions($action, $id, $body);
                case 'activities':
                    return $this->handleActivities($action, $id);
                case 'me':
                    return $this->respond(['user' => $this->currentUser]);
                default:
                    return $this->respondError('Route not found', 404);
            }
        } catch (\Exception $e) {
            return $this->respondError($e->getMessage(), 400);
        }
    }

    private function handleAuth($action, $body) {
        switch ($action) {
            case 'login':
                $token = $this->auth->login($body['username'], $body['password']);
                return $this->respond(['token' => $token]);

            case 'register':
                $userId = $this->auth->register(
                    $body['username'],
                    $body['email'],
                    $body['password'],
                    $body['first_name'] ?? '',
                    $body['last_name'] ?? '',
                    $body['department_id'] ?? null
                );
                return $this->respond(['user_id' => $userId]);

            default:
                return $this->respondError('Unknown action', 404);
        }
    }

    private function handleFolders($action, $id, $body) {
        switch ($action) {
            case 'list':
                $folders = $this->permissions->getUserFolders($this->currentUser['id']);
                return $this->respond(['folders' => $folders]);

            case 'get':
                if (!$id) return $this->respondError('Folder ID required', 400);
                if (!$this->permissions->canViewFolder($this->currentUser['id'], $id)) {
                    return $this->respondError('Access denied', 403);
                }
                $folder = $this->db->fetch('SELECT * FROM google_folders WHERE id = ?', [$id]);
                $files = $this->googleDrive->listFiles($folder['google_folder_id']);
                return $this->respond(['folder' => $folder, 'files' => $files]);

            case 'create':
                if (!$id) return $this->respondError('Parent folder ID required', 400);
                if (!$this->permissions->canEditFolder($this->currentUser['id'], $id)) {
                    return $this->respondError('Access denied', 403);
                }

                $parent = $this->db->fetch('SELECT * FROM google_folders WHERE id = ?', [$id]);
                $newFolder = $this->googleDrive->createFolder($parent['google_folder_id'], $body['name']);

                $folderId = $this->db->insert('google_folders', [
                    'google_folder_id' => $newFolder->getId(),
                    'parent_id' => $id,
                    'name' => $body['name'],
                ]);

                $this->activityLog->log($this->currentUser['id'], 'create_folder', 'folder', $folderId);
                return $this->respond(['folder_id' => $folderId, 'google_folder_id' => $newFolder->getId()]);

            default:
                return $this->respondError('Unknown action', 404);
        }
    }

    private function handleFiles($action, $id, $body) {
        switch ($action) {
            case 'upload':
                if (!$id) return $this->respondError('Folder ID required', 400);
                if (!$this->permissions->canEditFolder($this->currentUser['id'], $id)) {
                    return $this->respondError('Access denied', 403);
                }

                $folder = $this->db->fetch('SELECT * FROM google_folders WHERE id = ?', [$id]);

                if (!isset($_FILES['file'])) {
                    return $this->respondError('No file provided', 400);
                }

                $file = $_FILES['file'];
                $uploadedFile = $this->googleDrive->uploadFile(
                    $folder['google_folder_id'],
                    $file['tmp_name'],
                    $file['name']
                );

                $fileId = $this->db->insert('file_metadata', [
                    'google_file_id' => $uploadedFile->getId(),
                    'folder_id' => $id,
                    'name' => $uploadedFile->getName(),
                    'mime_type' => $uploadedFile->getMimeType() ?? 'application/octet-stream',
                    'size' => $uploadedFile->getSize(),
                ]);

                $this->activityLog->log($this->currentUser['id'], 'upload_file', 'file', $fileId);
                return $this->respond(['file_id' => $fileId, 'google_file_id' => $uploadedFile->getId()]);

            case 'delete':
                if (!$id) return $this->respondError('File ID required', 400);

                $file = $this->db->fetch('SELECT * FROM file_metadata WHERE id = ?', [$id]);
                if (!$file) return $this->respondError('File not found', 404);

                if (!$this->permissions->canEditFolder($this->currentUser['id'], $file['folder_id'])) {
                    return $this->respondError('Access denied', 403);
                }

                $this->googleDrive->deleteFile($file['google_file_id']);
                $this->db->delete('file_metadata', 'id = ?', [$id]);

                $this->activityLog->log($this->currentUser['id'], 'delete_file', 'file', $id);
                return $this->respond(['success' => true]);

            default:
                return $this->respondError('Unknown action', 404);
        }
    }

    private function handleUsers($action, $id, $body) {
        switch ($action) {
            case 'list':
                $users = $this->db->fetchAll('SELECT id, username, email, first_name, last_name, department_id FROM users');
                return $this->respond(['users' => $users]);

            case 'get':
                if (!$id) return $this->respondError('User ID required', 400);
                $user = $this->db->fetch(
                    'SELECT id, username, email, first_name, last_name, department_id FROM users WHERE id = ?',
                    [$id]
                );
                return $this->respond(['user' => $user]);

            default:
                return $this->respondError('Unknown action', 404);
        }
    }

    private function handlePermissions($action, $id, $body) {
        switch ($action) {
            case 'grant':
                if (!$this->isAdmin()) {
                    return $this->respondError('Admin access required', 403);
                }

                $accessId = $this->permissions->grantAccess(
                    $body['folder_id'],
                    $body['user_id'] ?? null,
                    $body['role_id'] ?? null,
                    $body['department_id'] ?? null,
                    $body['permission_level'] ?? 'view'
                );

                $this->activityLog->log(
                    $this->currentUser['id'],
                    'grant_permission',
                    'folder',
                    $body['folder_id']
                );

                return $this->respond(['access_id' => $accessId]);

            case 'revoke':
                if (!$this->isAdmin()) {
                    return $this->respondError('Admin access required', 403);
                }

                $this->permissions->revokeAccess($id);
                $this->activityLog->log($this->currentUser['id'], 'revoke_permission', 'access', $id);
                return $this->respond(['success' => true]);

            default:
                return $this->respondError('Unknown action', 404);
        }
    }

    private function handleActivities($action, $id) {
        switch ($action) {
            case 'list':
                $activities = $this->activityLog->getActivities(
                    ['user_id' => $this->currentUser['id']],
                    50
                );
                return $this->respond(['activities' => $activities]);

            default:
                return $this->respondError('Unknown action', 404);
        }
    }

    private function isAdmin() {
        $roles = $this->permissions->getUserRoles($this->currentUser['id']);
        foreach ($roles as $role) {
            if ($role['name'] === 'admin') {
                return true;
            }
        }
        return false;
    }

    private function respond($data, $statusCode = 200) {
        http_response_code($statusCode);
        return json_encode($data);
    }

    private function respondError($message, $statusCode = 400) {
        http_response_code($statusCode);
        return json_encode(['error' => $message]);
    }
}
