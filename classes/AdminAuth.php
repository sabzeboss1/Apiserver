<?php
/**
 * Système d'authentification pour l'interface d'administration
 * 
 * @package Boss_SEO_API
 * @version 1.0.0
 */

class AdminAuth {
    
    private $config;
    private $session_timeout = 3600; // 1 heure
    
    public function __construct($config) {
        $this->config = $config;
        $this->startSession();
    }
    
    /**
     * Démarrer la session sécurisée
     */
    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            // Configuration sécurisée de session
            ini_set('session.cookie_httponly', 1);
            ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
            ini_set('session.use_strict_mode', 1);
            ini_set('session.cookie_samesite', 'Strict');
            
            session_start();
        }
    }
    
    /**
     * Authentifier un utilisateur admin
     */
    public function authenticate($username, $password) {
        $admin_config = $this->config['admin'] ?? [];
        
        // Vérifier les identifiants
        if (empty($admin_config['username']) || empty($admin_config['password_hash'])) {
            return false;
        }
        
        if ($username !== $admin_config['username']) {
            $this->logSecurityEvent('AUTH_FAILED', 'Username incorrect: ' . $username);
            return false;
        }
        
        if (!password_verify($password, $admin_config['password_hash'])) {
            $this->logSecurityEvent('AUTH_FAILED', 'Password incorrect for: ' . $username);
            return false;
        }
        
        // Authentification réussie
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_login_time'] = time();
        $_SESSION['admin_ip'] = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        
        $this->logSecurityEvent('AUTH_SUCCESS', 'Admin login successful: ' . $username);
        
        return true;
    }
    
    /**
     * Vérifier si l'utilisateur est authentifié
     */
    public function isAuthenticated() {
        if (!isset($_SESSION['admin_authenticated']) || !$_SESSION['admin_authenticated']) {
            return false;
        }
        
        // Vérifier le timeout de session
        if (isset($_SESSION['admin_login_time'])) {
            if (time() - $_SESSION['admin_login_time'] > $this->session_timeout) {
                $this->logout();
                return false;
            }
        }
        
        // Vérifier l'IP (protection contre le vol de session)
        if (isset($_SESSION['admin_ip'])) {
            $current_ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if ($_SESSION['admin_ip'] !== $current_ip) {
                $this->logSecurityEvent('SESSION_HIJACK', 'IP mismatch: ' . $current_ip . ' vs ' . $_SESSION['admin_ip']);
                $this->logout();
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Déconnecter l'utilisateur
     */
    public function logout() {
        if (isset($_SESSION['admin_username'])) {
            $this->logSecurityEvent('LOGOUT', 'Admin logout: ' . $_SESSION['admin_username']);
        }
        
        // Détruire toutes les données de session
        $_SESSION = array();
        
        // Détruire le cookie de session
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
    }
    
    /**
     * Générer un token CSRF
     */
    public function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Vérifier le token CSRF
     */
    public function verifyCSRFToken($token) {
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
    
    /**
     * Créer un hash de mot de passe
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * Logger les événements de sécurité
     */
    private function logSecurityEvent($event, $details) {
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'details' => $details,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        $log_file = __DIR__ . '/../logs/admin-security.log';
        $log_dir = dirname($log_file);
        
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        file_put_contents($log_file, json_encode($log_entry) . "\n", FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Middleware d'authentification
     */
    public function requireAuth() {
        if (!$this->isAuthenticated()) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Authentification requise'
            ]);
            exit;
        }
    }
    
    /**
     * Middleware CSRF
     */
    public function requireCSRF() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!$this->verifyCSRFToken($token)) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Token CSRF invalide'
                ]);
                exit;
            }
        }
    }
}