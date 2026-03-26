<?php
require_once __DIR__ . '/config.php';

class Auth
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function login($email, $password)
    {
        // Check users table
        $sql = "SELECT user_id, full_name, email, password, role, profile_image 
                FROM users WHERE email = $1 AND is_active = true";
        $user = fetchOne($this->conn, $sql, [$email]);

        if ($user && password_verify($password, $user['password'])) {
            error_log("Patient login success: " . $user['email']);
            $this->setUserSession($user);
            return ['success' => true, 'role' => $user['role'], 'redirect' => $this->getRedirectUrl($user['role'])];
        }

        // Check doctors table
        $sql = "SELECT doctor_id, full_name, email, password, specialization, profile_image 
                FROM doctors WHERE email = $1 AND is_available = true";
        $doctor = fetchOne($this->conn, $sql, [$email]);

        if ($doctor && password_verify($password, $doctor['password'])) {
            error_log("Doctor login success: " . $doctor['email']);
            $this->setDoctorSession($doctor);
            return ['success' => true, 'role' => 'doctor', 'redirect' => SITE_URL . '/doctor/dashboard.php'];
        }

        error_log("Login failed for email: $email");
        return ['success' => false, 'message' => 'Invalid email or password'];
    }

    public function register($data)
    {
        // Check if email exists
        $sql = "SELECT user_id FROM users WHERE email = $1";
        if (fetchOne($this->conn, $sql, [$data['email']])) {
            return ['success' => false, 'message' => 'Email already registered'];
        }

        $hashed = password_hash($data['password'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (full_name, email, password, phone, address, role) 
                VALUES ($1, $2, $3, $4, $5, 'patient') RETURNING user_id";
        $result = executeQuery($this->conn, $sql, [
            $data['full_name'],
            $data['email'],
            $hashed,
            $data['phone'] ?? null,
            $data['address'] ?? null
        ]);

        if ($result) {
            error_log("New patient registered: " . $data['email']);
            return ['success' => true, 'message' => 'Registration successful! Please login.'];
        }
        return ['success' => false, 'message' => 'Registration failed'];
    }

    private function setUserSession($user)
    {
        $_SESSION['auth_type'] = 'user';
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_image'] = $user['profile_image'] ?? 'default-avatar.png';
    }

    private function setDoctorSession($doctor)
    {
        $_SESSION['auth_type'] = 'doctor';
        $_SESSION['doctor_id'] = $doctor['doctor_id'];
        $_SESSION['doctor_name'] = $doctor['full_name'];
        $_SESSION['doctor_email'] = $doctor['email'];
        $_SESSION['doctor_specialization'] = $doctor['specialization'];
        $_SESSION['doctor_image'] = $doctor['profile_image'] ?? 'default-doctor.png';
    }

    public function getCurrentUser()
    {
        if (isset($_SESSION['user_id'])) {
            return [
                'id' => $_SESSION['user_id'],
                'name' => $_SESSION['user_name'],
                'email' => $_SESSION['user_email'],
                'role' => $_SESSION['user_role'],
                'image' => $_SESSION['user_image'],
                'type' => 'user'
            ];
        }
        elseif (isset($_SESSION['doctor_id'])) {
            return [
                'id' => $_SESSION['doctor_id'],
                'name' => $_SESSION['doctor_name'],
                'email' => $_SESSION['doctor_email'],
                'specialization' => $_SESSION['doctor_specialization'],
                'image' => $_SESSION['doctor_image'],
                'type' => 'doctor'
            ];
        }
        return null;
    }

    public function isLoggedIn()
    {
        return isset($_SESSION['user_id']) || isset($_SESSION['doctor_id']);
    }

    public function logout()
    {
        session_destroy();
    }

    private function getRedirectUrl($role)
    {
        switch ($role) {
            case 'admin':
                return SITE_URL . '/admin/dashboard.php';
            case 'patient':
                return SITE_URL . '/patient/dashboard.php';
            default:
                return SITE_URL . '/index.php';
        }
    }
}

$auth = new Auth($conn);
?>