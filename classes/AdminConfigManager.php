<?php
/**
 * Gestionnaire de configuration pour l'interface d'administration
 * 
 * @package Boss_SEO_API
 * @version 1.0.0
 */

class AdminConfigManager {
    
    private $config_file;
    private $config_data;
    private $backup_dir;
    
    public function __construct($config_file) {
        $this->config_file = $config_file;
        $this->backup_dir = dirname($config_file) . '/backups';
        $this->loadConfig();
        $this->ensureBackupDir();
    }
    
    /**
     * Charger la configuration
     */
    private function loadConfig() {
        if (file_exists($this->config_file)) {
            if (!defined('BOSS_API_ACCESS')) {
                define('BOSS_API_ACCESS', true);
            }
            $this->config_data = include $this->config_file;
        } else {
            $this->config_data = $this->getDefaultConfig();
        }
    }
    
    /**
     * Obtenir la configuration par défaut
     */
    private function getDefaultConfig() {
        return [
            'license_manager' => [
                'api_url' => '',
                'consumer_key' => '',
                'consumer_secret' => '',
                'timeout' => 30
            ],
            'matomo' => [
                'analytics_url' => '',
                'master_token' => '',
                'shared_secret' => ''
            ],
            'oauth' => [
                'proxy_url' => '',
                'client_id' => '',
                'client_secret' => ''
            ],
            'security' => [
                'plugin_api_key' => 'boss_seo_api_v1_2024',
                'rate_limit' => [
                    'requests_per_hour' => 100,
                    'requests_per_minute' => 10
                ],
                'allowed_domains' => [],
                'require_https' => true,
                'log_requests' => true
            ],
            'admin' => [
                'username' => 'admin',
                'password_hash' => '', // À définir lors de la première configuration
                'session_timeout' => 3600
            ]
        ];
    }
    
    /**
     * Obtenir toute la configuration
     */
    public function getConfig() {
        return $this->config_data;
    }
    
    /**
     * Obtenir une section de configuration
     */
    public function getSection($section) {
        return $this->config_data[$section] ?? [];
    }
    
    /**
     * Mettre à jour une section de configuration
     */
    public function updateSection($section, $data) {
        // Créer une sauvegarde avant modification
        $this->createBackup();
        
        // Valider les données selon la section
        $validated_data = $this->validateSectionData($section, $data);
        
        if ($validated_data === false) {
            throw new Exception("Données invalides pour la section: $section");
        }
        
        // Mettre à jour la configuration
        $this->config_data[$section] = array_merge(
            $this->config_data[$section] ?? [],
            $validated_data
        );
        
        // Sauvegarder
        return $this->saveConfig();
    }
    
    /**
     * Valider les données d'une section
     */
    private function validateSectionData($section, $data) {
        switch ($section) {
            case 'license_manager':
                return $this->validateLicenseManagerData($data);
            
            case 'matomo':
                return $this->validateMatomoData($data);
            
            case 'oauth':
                return $this->validateOAuthData($data);
            
            case 'security':
                return $this->validateSecurityData($data);
            
            case 'admin':
                return $this->validateAdminData($data);
            
            default:
                return false;
        }
    }
    
    /**
     * Valider les données License Manager
     */
    private function validateLicenseManagerData($data) {
        $validated = [];
        
        if (isset($data['api_url'])) {
            $url = filter_var($data['api_url'], FILTER_VALIDATE_URL);
            if ($url === false && !empty($data['api_url'])) {
                throw new Exception("URL API License Manager invalide");
            }
            $validated['api_url'] = $data['api_url'];
        }
        
        if (isset($data['consumer_key'])) {
            $validated['consumer_key'] = sanitize_text_field($data['consumer_key']);
        }
        
        if (isset($data['consumer_secret'])) {
            $validated['consumer_secret'] = sanitize_text_field($data['consumer_secret']);
        }
        
        if (isset($data['timeout'])) {
            $timeout = intval($data['timeout']);
            if ($timeout < 5 || $timeout > 120) {
                throw new Exception("Timeout doit être entre 5 et 120 secondes");
            }
            $validated['timeout'] = $timeout;
        }
        
        return $validated;
    }
    
    /**
     * Valider les données Matomo
     */
    private function validateMatomoData($data) {
        $validated = [];
        
        if (isset($data['analytics_url'])) {
            $url = filter_var($data['analytics_url'], FILTER_VALIDATE_URL);
            if ($url === false && !empty($data['analytics_url'])) {
                throw new Exception("URL Matomo invalide");
            }
            $validated['analytics_url'] = $data['analytics_url'];
        }
        
        if (isset($data['master_token'])) {
            $validated['master_token'] = sanitize_text_field($data['master_token']);
        }
        
        if (isset($data['shared_secret'])) {
            $validated['shared_secret'] = sanitize_text_field($data['shared_secret']);
        }
        
        return $validated;
    }
    
    /**
     * Valider les données OAuth
     */
    private function validateOAuthData($data) {
        $validated = [];
        
        if (isset($data['proxy_url'])) {
            $url = filter_var($data['proxy_url'], FILTER_VALIDATE_URL);
            if ($url === false && !empty($data['proxy_url'])) {
                throw new Exception("URL OAuth Proxy invalide");
            }
            $validated['proxy_url'] = $data['proxy_url'];
        }
        
        if (isset($data['client_id'])) {
            $validated['client_id'] = sanitize_text_field($data['client_id']);
        }
        
        if (isset($data['client_secret'])) {
            $validated['client_secret'] = sanitize_text_field($data['client_secret']);
        }
        
        return $validated;
    }
    
    /**
     * Valider les données de sécurité
     */
    private function validateSecurityData($data) {
        $validated = [];
        
        if (isset($data['plugin_api_key'])) {
            $validated['plugin_api_key'] = sanitize_text_field($data['plugin_api_key']);
        }
        
        if (isset($data['rate_limit'])) {
            if (isset($data['rate_limit']['requests_per_hour'])) {
                $validated['rate_limit']['requests_per_hour'] = max(1, intval($data['rate_limit']['requests_per_hour']));
            }
            if (isset($data['rate_limit']['requests_per_minute'])) {
                $validated['rate_limit']['requests_per_minute'] = max(1, intval($data['rate_limit']['requests_per_minute']));
            }
        }
        
        if (isset($data['allowed_domains'])) {
            if (is_array($data['allowed_domains'])) {
                $validated['allowed_domains'] = array_map('sanitize_text_field', $data['allowed_domains']);
            } else {
                $validated['allowed_domains'] = array_map('trim', explode("\n", $data['allowed_domains']));
                $validated['allowed_domains'] = array_filter($validated['allowed_domains']);
            }
        }
        
        if (isset($data['require_https'])) {
            $validated['require_https'] = (bool) $data['require_https'];
        }
        
        if (isset($data['log_requests'])) {
            $validated['log_requests'] = (bool) $data['log_requests'];
        }
        
        return $validated;
    }
    
    /**
     * Valider les données admin
     */
    private function validateAdminData($data) {
        $validated = [];
        
        if (isset($data['username'])) {
            $username = sanitize_text_field($data['username']);
            if (strlen($username) < 3) {
                throw new Exception("Le nom d'utilisateur doit contenir au moins 3 caractères");
            }
            $validated['username'] = $username;
        }
        
        if (isset($data['password']) && !empty($data['password'])) {
            if (strlen($data['password']) < 8) {
                throw new Exception("Le mot de passe doit contenir au moins 8 caractères");
            }
            $validated['password_hash'] = AdminAuth::hashPassword($data['password']);
        }
        
        if (isset($data['session_timeout'])) {
            $timeout = intval($data['session_timeout']);
            if ($timeout < 300 || $timeout > 86400) {
                throw new Exception("Timeout de session doit être entre 5 minutes et 24 heures");
            }
            $validated['session_timeout'] = $timeout;
        }
        
        return $validated;
    }
    
    /**
     * Sauvegarder la configuration
     */
    private function saveConfig() {
        $config_content = "<?php\n";
        $config_content .= "/**\n";
        $config_content .= " * Configuration sécurisée de l'API intermédiaire Boss SEO\n";
        $config_content .= " * \n";
        $config_content .= " * ⚠️ IMPORTANT : Ce fichier contient des clés sensibles\n";
        $config_content .= " * - Ne jamais commiter dans Git\n";
        $config_content .= " * - Permissions 600 (lecture seule propriétaire)\n";
        $config_content .= " * - Stockage hors document root recommandé\n";
        $config_content .= " * \n";
        $config_content .= " * Dernière modification: " . date('Y-m-d H:i:s') . "\n";
        $config_content .= " */\n\n";
        $config_content .= "// Sécurité : empêcher l'accès direct\n";
        $config_content .= "if (!defined('BOSS_API_ACCESS')) {\n";
        $config_content .= "    http_response_code(403);\n";
        $config_content .= "    exit('Accès interdit');\n";
        $config_content .= "}\n\n";
        $config_content .= "return " . var_export($this->config_data, true) . ";\n";
        
        $result = file_put_contents($this->config_file, $config_content, LOCK_EX);
        
        if ($result === false) {
            throw new Exception("Impossible de sauvegarder la configuration");
        }
        
        // Définir les permissions sécurisées
        chmod($this->config_file, 0600);
        
        return true;
    }
    
    /**
     * Créer une sauvegarde de la configuration
     */
    private function createBackup() {
        if (!file_exists($this->config_file)) {
            return;
        }
        
        $backup_file = $this->backup_dir . '/config_' . date('Y-m-d_H-i-s') . '.php';
        
        if (!copy($this->config_file, $backup_file)) {
            throw new Exception("Impossible de créer une sauvegarde");
        }
        
        // Nettoyer les anciennes sauvegardes (garder les 10 dernières)
        $this->cleanOldBackups();
    }
    
    /**
     * Nettoyer les anciennes sauvegardes
     */
    private function cleanOldBackups() {
        $backups = glob($this->backup_dir . '/config_*.php');
        if (count($backups) > 10) {
            // Trier par date de modification
            usort($backups, function($a, $b) {
                return filemtime($b) - filemtime($a);
            });
            
            // Supprimer les plus anciennes
            $to_delete = array_slice($backups, 10);
            foreach ($to_delete as $file) {
                unlink($file);
            }
        }
    }
    
    /**
     * S'assurer que le répertoire de sauvegarde existe
     */
    private function ensureBackupDir() {
        if (!is_dir($this->backup_dir)) {
            mkdir($this->backup_dir, 0755, true);
        }
    }
    
    /**
     * Tester la connexion à une API
     */
    public function testConnection($section) {
        $config = $this->getSection($section);
        
        switch ($section) {
            case 'license_manager':
                return $this->testLicenseManagerConnection($config);
            
            case 'matomo':
                return $this->testMatomoConnection($config);
            
            case 'oauth':
                return $this->testOAuthConnection($config);
            
            default:
                return ['success' => false, 'message' => 'Section inconnue'];
        }
    }
    
    /**
     * Tester la connexion License Manager
     */
    private function testLicenseManagerConnection($config) {
        if (empty($config['api_url']) || empty($config['consumer_key'])) {
            return ['success' => false, 'message' => 'Configuration incomplète'];
        }
        
        $url = rtrim($config['api_url'], '/') . '/licenses';
        $auth = base64_encode($config['consumer_key'] . ':' . ($config['consumer_secret'] ?? ''));
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    'Authorization: Basic ' . $auth,
                    'Content-Type: application/json'
                ],
                'timeout' => $config['timeout'] ?? 30
            ]
        ]);
        
        $result = @file_get_contents($url, false, $context);
        
        if ($result === false) {
            return ['success' => false, 'message' => 'Connexion échouée'];
        }
        
        return ['success' => true, 'message' => 'Connexion réussie'];
    }
    
    /**
     * Tester la connexion Matomo
     */
    private function testMatomoConnection($config) {
        if (empty($config['analytics_url']) || empty($config['master_token'])) {
            return ['success' => false, 'message' => 'Configuration incomplète'];
        }
        
        $url = rtrim($config['analytics_url'], '/') . '/index.php?module=API&method=API.getMatomoVersion&format=json&token_auth=' . $config['master_token'];
        
        $result = @file_get_contents($url);
        
        if ($result === false) {
            return ['success' => false, 'message' => 'Connexion échouée'];
        }
        
        $data = json_decode($result, true);
        if (isset($data['value'])) {
            return ['success' => true, 'message' => 'Connexion réussie (Matomo ' . $data['value'] . ')'];
        }
        
        return ['success' => false, 'message' => 'Réponse invalide'];
    }
    
    /**
     * Tester la connexion OAuth
     */
    private function testOAuthConnection($config) {
        if (empty($config['proxy_url'])) {
            return ['success' => false, 'message' => 'URL proxy manquante'];
        }
        
        $url = rtrim($config['proxy_url'], '/') . '/health';
        
        $result = @file_get_contents($url);
        
        if ($result === false) {
            return ['success' => false, 'message' => 'Connexion échouée'];
        }
        
        return ['success' => true, 'message' => 'Connexion réussie'];
    }
    
    /**
     * Fonction utilitaire pour sanitize_text_field si elle n'existe pas
     */
    private function sanitize_text_field($str) {
        if (function_exists('sanitize_text_field')) {
            return sanitize_text_field($str);
        }
        
        return trim(strip_tags($str));
    }
}