<?php
/**
 * Gestionnaire de configuration pour l'API Boss SEO
 * 
 * Fournit les configurations Matomo, OAuth et autres services
 */

class ConfigManager {
    private $config;
    private $cache = [];
    
    public function __construct($config) {
        $this->config = $config;
    }
    
    /**
     * Récupère la configuration Matomo
     */
    public function getMatomoConfig($licenseKey = null) {
        // Vérifier que la licence est valide (optionnel)
        if ($licenseKey && !$this->isValidLicense($licenseKey)) {
            throw new Exception('Licence invalide pour accéder à la configuration Matomo');
        }
        
        return [
            'success' => true,
            'config' => [
                'analytics_url' => $this->config['matomo']['analytics_url'],
                'master_token' => $this->config['matomo']['master_token'],
                'shared_secret' => $this->config['matomo']['shared_secret'],
                'tracking_enabled' => true,
                'privacy_compliant' => true
            ],
            'cache_duration' => 3600, // 1 heure
            'last_updated' => date('c')
        ];
    }
    
    /**
     * Récupère la configuration OAuth
     */
    public function getOAuthConfig($licenseKey = null) {
        // Vérifier que la licence est valide (optionnel)
        if ($licenseKey && !$this->isValidLicense($licenseKey)) {
            throw new Exception('Licence invalide pour accéder à la configuration OAuth');
        }
        
        return [
            'success' => true,
            'config' => [
                'proxy_url' => $this->config['oauth']['proxy_url'],
                'client_id' => $this->config['oauth']['client_id'],
                // Note: client_secret n'est jamais exposé côté client
                'scopes' => ['read', 'write'],
                'redirect_uri' => 'urn:ietf:wg:oauth:2.0:oob'
            ],
            'cache_duration' => 3600,
            'last_updated' => date('c')
        ];
    }
    
    /**
     * Récupère la configuration complète (pour les licences premium)
     */
    public function getFullConfig($licenseKey) {
        if (!$this->isValidLicense($licenseKey)) {
            throw new Exception('Licence invalide');
        }
        
        // Vérifier le niveau de licence
        $licenseLevel = $this->getLicenseLevel($licenseKey);
        
        $config = [
            'success' => true,
            'license_level' => $licenseLevel,
            'matomo' => $this->getMatomoConfig($licenseKey)['config'],
            'cache_duration' => 3600,
            'last_updated' => date('c')
        ];
        
        // Ajouter OAuth pour les licences premium
        if (in_array($licenseLevel, ['premium', 'enterprise'])) {
            $config['oauth'] = $this->getOAuthConfig($licenseKey)['config'];
        }
        
        // Ajouter des fonctionnalités avancées pour enterprise
        if ($licenseLevel === 'enterprise') {
            $config['advanced_features'] = [
                'white_label' => true,
                'custom_analytics' => true,
                'priority_support' => true,
                'api_access' => true
            ];
        }
        
        return $config;
    }
    
    /**
     * Récupère les informations de statut du service
     */
    public function getServiceStatus() {
        return [
            'success' => true,
            'status' => 'operational',
            'services' => [
                'license_manager' => $this->checkLicenseManagerStatus(),
                'matomo' => $this->checkMatomoStatus(),
                'oauth_proxy' => $this->checkOAuthProxyStatus()
            ],
            'version' => $this->config['app']['version'],
            'last_check' => date('c')
        ];
    }
    
    /**
     * Vérifie si une licence est valide (cache local)
     */
    private function isValidLicense($licenseKey) {
        // Cache simple pour éviter trop d'appels API
        $cacheKey = 'license_valid_' . md5($licenseKey);
        
        if (isset($this->cache[$cacheKey])) {
            $cached = $this->cache[$cacheKey];
            if ($cached['expires'] > time()) {
                return $cached['valid'];
            }
        }
        
        // Vérifier via l'API License Manager (version simplifiée)
        try {
            $licenseManager = new LicenseManager($this->config);
            $result = $licenseManager->checkLicense($licenseKey);
            
            $isValid = $result['success'] && 
                      isset($result['license_data']['status']) && 
                      $result['license_data']['status'] === 'active';
            
            // Mettre en cache pour 5 minutes
            $this->cache[$cacheKey] = [
                'valid' => $isValid,
                'expires' => time() + 300
            ];
            
            return $isValid;
            
        } catch (Exception $e) {
            // En cas d'erreur, on refuse l'accès
            error_log('Erreur vérification licence: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Détermine le niveau de licence
     */
    private function getLicenseLevel($licenseKey) {
        // Logique simplifiée - à adapter selon votre système
        // Vous pourriez stocker le niveau dans License Manager
        
        if (strpos($licenseKey, 'ENT-') === 0) {
            return 'enterprise';
        } elseif (strpos($licenseKey, 'PRO-') === 0) {
            return 'premium';
        } else {
            return 'basic';
        }
    }
    
    /**
     * Vérifie le statut du License Manager
     */
    private function checkLicenseManagerStatus() {
        try {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $this->config['license_manager']['api_url'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_NOBODY => true, // HEAD request
                CURLOPT_SSL_VERIFYPEER => true
            ]);
            
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return [
                'status' => $httpCode === 200 ? 'operational' : 'degraded',
                'response_time' => curl_getinfo($ch, CURLINFO_TOTAL_TIME),
                'last_check' => date('c')
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'down',
                'error' => $e->getMessage(),
                'last_check' => date('c')
            ];
        }
    }
    
    /**
     * Vérifie le statut de Matomo
     */
    private function checkMatomoStatus() {
        try {
            $url = $this->config['matomo']['analytics_url'] . '/index.php';
            
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_NOBODY => true,
                CURLOPT_SSL_VERIFYPEER => true
            ]);
            
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return [
                'status' => $httpCode === 200 ? 'operational' : 'degraded',
                'last_check' => date('c')
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'down',
                'error' => $e->getMessage(),
                'last_check' => date('c')
            ];
        }
    }
    
    /**
     * Vérifie le statut du proxy OAuth
     */
    private function checkOAuthProxyStatus() {
        try {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $this->config['oauth']['proxy_url'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 5,
                CURLOPT_NOBODY => true,
                CURLOPT_SSL_VERIFYPEER => true
            ]);
            
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            return [
                'status' => $httpCode === 200 ? 'operational' : 'degraded',
                'last_check' => date('c')
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'down',
                'error' => $e->getMessage(),
                'last_check' => date('c')
            ];
        }
    }
    
    /**
     * Nettoie le cache
     */
    public function clearCache() {
        $this->cache = [];
        return ['success' => true, 'message' => 'Cache nettoyé'];
    }
}