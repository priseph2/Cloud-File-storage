<?php

namespace CloudFileStorage;

class ActivityLog {
    private $db;

    public function __construct(Database $db) {
        $this->db = $db;
    }

    public function log($userId, $action, $resourceType = null, $resourceId = null, $details = null) {
        return $this->db->insert('activity_logs', [
            'user_id' => $userId,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'details' => $details ? json_encode($details) : null,
        ]);
    }

    public function getActivities($filters = [], $limit = 100, $offset = 0) {
        $sql = 'SELECT * FROM activity_logs WHERE 1=1';
        $params = [];

        if (isset($filters['user_id'])) {
            $sql .= ' AND user_id = ?';
            $params[] = $filters['user_id'];
        }

        if (isset($filters['action'])) {
            $sql .= ' AND action = ?';
            $params[] = $filters['action'];
        }

        if (isset($filters['resource_type'])) {
            $sql .= ' AND resource_type = ?';
            $params[] = $filters['resource_type'];
        }

        $sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->fetchAll($sql, $params);
    }
}
