<?php

namespace CloudFileStorage;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Auth {
    private $db;
    private $secret;

    public function __construct(Database $db, $secret) {
        $this->db = $db;
        $this->secret = $secret;
    }

    public function register($username, $email, $password, $first_name, $last_name, $department_id = null) {
        $user = $this->db->fetch(
            'SELECT id FROM users WHERE username = ? OR email = ?',
            [$username, $email]
        );

        if ($user) {
            throw new \Exception('Username or email already exists');
        }

        $password_hash = password_hash($password, PASSWORD_BCRYPT);

        $user_id = $this->db->insert('users', [
            'username' => $username,
            'email' => $email,
            'password_hash' => $password_hash,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'department_id' => $department_id,
        ]);

        return $user_id;
    }

    public function login($username, $password) {
        $user = $this->db->fetch(
            'SELECT * FROM users WHERE username = ? AND is_active = TRUE',
            [$username]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new \Exception('Invalid credentials');
        }

        return $this->generateToken($user);
    }

    public function generateToken($user) {
        $issuedAt = time();
        $expire = $issuedAt + (24 * 60 * 60); // 24 hours

        $payload = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'user_id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'department_id' => $user['department_id'],
        ];

        return JWT::encode($payload, $this->secret, 'HS256');
    }

    public function validateToken($token) {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, 'HS256'));
            return (array) $decoded;
        } catch (\Exception $e) {
            throw new \Exception('Invalid token: ' . $e->getMessage());
        }
    }

    public function getTokenFromRequest() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (!preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
            throw new \Exception('No token provided');
        }

        return $matches[1];
    }

    public function getCurrentUser($token) {
        $decoded = $this->validateToken($token);
        return $this->db->fetch('SELECT * FROM users WHERE id = ?', [$decoded['user_id']]);
    }
}
