<?php

namespace CloudFileStorage;

class Permissions {
    private $db;

    public function __construct(Database $db) {
        $this->db = $db;
    }

    public function canViewFolder($userId, $folderId) {
        return $this->checkPermission($userId, $folderId, ['view', 'edit', 'admin']);
    }

    public function canEditFolder($userId, $folderId) {
        return $this->checkPermission($userId, $folderId, ['edit', 'admin']);
    }

    public function canAdminFolder($userId, $folderId) {
        return $this->checkPermission($userId, $folderId, ['admin']);
    }

    private function checkPermission($userId, $folderId, $allowedLevels) {
        $user = $this->db->fetch('SELECT * FROM users WHERE id = ?', [$userId]);

        if (!$user) {
            return false;
        }

        // Check direct user access
        $access = $this->db->fetch(
            'SELECT permission_level FROM folder_access WHERE folder_id = ? AND user_id = ?',
            [$folderId, $userId]
        );

        if ($access && in_array($access['permission_level'], $allowedLevels)) {
            return true;
        }

        // Check role-based access
        if ($user['department_id']) {
            $roleAccess = $this->db->fetch(
                'SELECT fa.permission_level FROM folder_access fa
                 JOIN user_roles ur ON ur.role_id = fa.role_id
                 WHERE fa.folder_id = ? AND ur.user_id = ?',
                [$folderId, $userId]
            );

            if ($roleAccess && in_array($roleAccess['permission_level'], $allowedLevels)) {
                return true;
            }
        }

        // Check department-based access
        if ($user['department_id']) {
            $deptAccess = $this->db->fetch(
                'SELECT permission_level FROM folder_access WHERE folder_id = ? AND department_id = ?',
                [$folderId, $user['department_id']]
            );

            if ($deptAccess && in_array($deptAccess['permission_level'], $allowedLevels)) {
                return true;
            }
        }

        return false;
    }

    public function grantAccess($folderId, $userId = null, $roleId = null, $departmentId = null, $level = 'view') {
        if (!$userId && !$roleId && !$departmentId) {
            throw new \Exception('At least one of userId, roleId, or departmentId must be provided');
        }

        return $this->db->insert('folder_access', [
            'folder_id' => $folderId,
            'user_id' => $userId,
            'role_id' => $roleId,
            'department_id' => $departmentId,
            'permission_level' => $level,
        ]);
    }

    public function revokeAccess($accessId) {
        $this->db->delete('folder_access', 'id = ?', [$accessId]);
    }

    public function getUserFolders($userId) {
        $user = $this->db->fetch('SELECT * FROM users WHERE id = ?', [$userId]);

        if (!$user) {
            return [];
        }

        $sql = '
            SELECT DISTINCT gf.* FROM google_folders gf
            LEFT JOIN folder_access fa ON gf.id = fa.folder_id
            LEFT JOIN user_roles ur ON ur.user_id = ?
            WHERE
                (fa.user_id = ?) OR
                (fa.role_id = ur.role_id) OR
                (fa.department_id = ?)
            ORDER BY gf.name
        ';

        return $this->db->fetchAll($sql, [$userId, $userId, $user['department_id']]);
    }

    public function createRole($name, $description = null) {
        return $this->db->insert('roles', [
            'name' => $name,
            'description' => $description,
        ]);
    }

    public function assignRoleToUser($userId, $roleId) {
        return $this->db->insert('user_roles', [
            'user_id' => $userId,
            'role_id' => $roleId,
        ]);
    }

    public function getUserRoles($userId) {
        return $this->db->fetchAll(
            'SELECT r.* FROM roles r JOIN user_roles ur ON r.id = ur.role_id WHERE ur.user_id = ?',
            [$userId]
        );
    }
}
