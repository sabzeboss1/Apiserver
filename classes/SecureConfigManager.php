<?php
/**
 * Gestionnaire de configuration sécurisé Boss SEO
 * Remplace Firebase/Gist pour la configuration sensible
 */

// Sécurité : empêcher l'accès direct
if (!defined('BOSS_API_ACCESS')) {
    http_response_code(403);
    exit('Accès interdit');
}

class SecureConfigManager {
    private $config;
    private $logger;
    
    public function __construct() {
        $this->loadConfig();
        $this->logger = new ConfigSecurityLogger();
    }
    
    /**
     * Charge la configuration sécurisée
     */
    private function loadConfig() {
        $configFile = __DIR__ . '/../config.php';
        
        if (!file_exists($configFile)) {
            throw new Exception('Fichier de configuration manquant');
        }
        
        // Définir la constante pour permettre l'accès au config
        if (!defined('BOSS_API_ACCESS')) {
            define('BOSS_API_ACCESS', true);
        }
        
        $this->config = require $configFile;
        
        if (!is_array($this->config)) {
            throw new Exception('Configuration invalide');
        }
    }
    
    /**
     * Authentifie un plugin client
     */
    public function authenticatePlugin($apiKey) {
        $validKey = $this->config['security']['plugin_api_key'] ?? '';
        
        if (empty($validKey) || $apiKey !== $validKey) {
            $this->logger->logSecurityEvent('auth_failed', [
                'provided_key' => substr($apiKey, 0, 8) . '...',
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            return false;
        }
        
        $this->logger->logSecurityEvent('auth_success', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        return true;
    }
    
    /**
     * Récupère la configuration Matomo
     */
    public function getMatomoConfig($apiKey) {
        if (!$this->authenticatePlugin($apiKey)) {
            throw new Exception('Authentification échouée');
        }
        
        $matomo = $this->config['matomo'] ?? [];
        
        if (empty($matomo['master_token']) || empty($matomo['shared_secret'])) {
            throw new Exception('Configuration Matomo incomplète');
        }
        
        $this->logger->logSecurityEvent('config_accessed', [
            'service' => 'matomo',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        return [
            'analytics_url' => $matomo['analytics_url'],
            'master_token' => $matomo['master_token'],
            'shared_secret' => $matomo['shared_secret']
        ];
    }
    
    /**
     * Récupère la configuration License Manager
     */
    public function getLicenseConfig($apiKey) {
        if (!$this->authenticatePlugin($apiKey)) {
            throw new Exception('Authentification échouée');
        }
        
        $license = $this->config['license_manager'] ?? [];
        
        if (empty($license['scodeware_api_key'])) {
            throw new Exception('Configuration License Manager incomplète');
        }
        
        $this->logger->logSecurityEvent('config_accessed', [
            'service' => 'license_manager',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        return [
            'api_url' => $license['api_url'],
            'scodeware_api_key' => $license['scodeware_api_key'],
            'license_api_url' => $license['license_api_url'],
            'timeout' => $license['timeout']
        ];
    }
    
    /**
     * Récupère la configuration OAuth
     */
    public function getOAuthConfig($apiKey) {
        if (!$this->authenticatePlugin($apiKey)) {
            throw new Exception('Authentification échouée');
        }
        
        $oauth = $this->config['oauth'] ?? [];
        
        if (empty($oauth['proxy_url'])) {
            throw new Exception('Configuration OAuth incomplète');
        }
        
        $this->logger->logSecurityEvent('config_accessed', [
            'service' => 'oauth',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        return [
            'proxy_url' => $oauth['proxy_url'],
            'client_id' => $oauth['client_id'] ?? '',
            'client_secret' => $oauth['client_secret'] ?? ''
        ];
    }
    
    /**
     * Récupère toute la configuration (pour les plugins authentifiés)
     */
    public function getFullConfig($apiKey) {
        if (!$this->authenticatePlugin($apiKey)) {
            throw new Exception('Authentification échouée');
        }
        
        error_log("DEBUG: getFullConfig called with API key: $apiKey");
        
        $this->logger->logSecurityEvent('full_config_accessed', [
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ]);
        
        try {
            $matomoConfig = $this->getMatomoConfig($apiKey);
            error_log("DEBUG: Matomo config retrieved");
        } catch (Exception $e) {
            error_log("DEBUG: Matomo config failed: " . $e->getMessage());
            $matomoConfig = [];
        }
        
        try {
            $licenseConfig = $this->getLicenseConfig($apiKey);
            error_log("DEBUG: License config retrieved");
        } catch (Exception $e) {
            error_log("DEBUG: License config failed: " . $e->getMessage());
            $licenseConfig = [];
        }
        
        try {
            $oauthConfig = $this->getOAuthConfig($apiKey);
            error_log("DEBUG: OAuth config retrieved");
        } catch (Exception $e) {
            error_log("DEBUG: OAuth config failed: " . $e->getMessage());
            $oauthConfig = [];
        }
        
        $result = [
            'version' => '1.0',
            'updated' => date('c'),
            'matomo' => $matomoConfig,
            'license' => $licenseConfig,
            'oauth' => $oauthConfig
        ];
        
        error_log("DEBUG: Full config result: " . json_encode($result));
        
        return $result;
    }
    
    /**
     * Vérifie la santé de la configuration
     */
    public function healthCheck() {
        $issues = [];
        
        // Vérifier Matomo
        $matomo = $this->config['matomo'] ?? [];
        if (empty($matomo['master_token'])) {
            $issues[] = 'Matomo master_token manquant';
        }
        if (empty($matomo['shared_secret'])) {
            $issues[] = 'Matomo shared_secret manquant';
        }
        
        // Vérifier License Manager
        $license = $this->config['license_manager'] ?? [];
        if (empty($license['scodeware_api_key'])) {
            $issues[] = 'License Manager API key manquante';
        }
        
        // Vérifier OAuth
        $oauth = $this->config['oauth'] ?? [];
        if (empty($oauth['proxy_url'])) {
            $issues[] = 'OAuth proxy_url manquante';
        }
        
        return [
            'status' => empty($issues) ? 'healthy' : 'issues',
            'issues' => $issues,
            'timestamp' => date('c')
        ];
    }
}

/**
 * Logger de sécurité pour les accès à la configuration
 */
class ConfigSecurityLogger {
    private $logFile;
    
    public function __construct() {
        $this->logFile = __DIR__ . '/../logs/security.log';
        
        // Créer le répertoire de logs s'il n'existe pas
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    public function logSecurityEvent($event, $data = []) {
        $logEntry = [
            'timestamp' => date('c'),
            'event' => $event,
            'data' => $data,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown'
        ];
        
        $logLine = json_encode($logEntry) . "\n";
        file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
}