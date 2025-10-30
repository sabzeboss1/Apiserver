<?php
/**
 * Gestionnaire de licences sécurisé
 * 
 * Gère l'activation/désactivation des licences de façon sécurisée
 * en utilisant les tokens stockés côté serveur
 * 
 * @package Boss_SEO_API
 * @version 1.0.0
 */

class SecureLicenseManager {
    
    private $config;
    private $logger;
    
    public function __construct($config) {
        $this->config = $config;
        $this->logger = new SecurityLogger();
    }
    
    /**
     * Activer une licence de façon sécurisée
     * 
     * @param string $license_key Clé de licence
     * @param string $domain Domaine du client
     * @param string $plugin_api_key Clé API du plugin pour authentification
     * @return array Résultat de l'activation
     */
    public function activateLicense($license_key, $domain, $plugin_api_key) {
        try {
            // Vérifier l'authentification du plugin
            if (!$this->authenticatePlugin($plugin_api_key)) {
                $this->logger->logSecurityEvent('license_activation_failed', [
                    'reason' => 'invalid_api_key',
                    'domain' => $domain,
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]);
                return [
                    'success' => false,
                    'message' => 'Authentification échouée'
                ];
            }
            
            // Valider les paramètres
            if (empty($license_key) || empty($domain)) {
                return [
                    'success' => false,
                    'message' => 'Paramètres manquants'
                ];
            }
            
            // Récupérer la configuration License Manager
            $license_config = $this->config['license_manager'] ?? null;
            if (!$license_config || empty($license_config['api_url']) || empty($license_config['consumer_key'])) {
                $this->logger->logSecurityEvent('license_activation_failed', [
                    'reason' => 'missing_license_config',
                    'domain' => $domain
                ]);
                return [
                    'success' => false,
                    'message' => 'Configuration License Manager manquante'
                ];
            }
            
            // Faire la requête d'activation au License Manager
            $activation_result = $this->makeActivationRequest($license_key, $domain, $license_config);
            
            // Logger le résultat
            $this->logger->logSecurityEvent('license_activation_attempt', [
                'license_key' => substr($license_key, 0, 8) . '...',
                'domain' => $domain,
                'success' => $activation_result['success'],
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            
            return $activation_result;
            
        } catch (Exception $e) {
            $this->logger->logSecurityEvent('license_activation_error', [
                'error' => $e->getMessage(),
                'domain' => $domain
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur interne du serveur'
            ];
        }
    }
    
    /**
     * Désactiver une licence de façon sécurisée
     * 
     * @param string $license_key Clé de licence
     * @param string $domain Domaine du client
     * @param string $plugin_api_key Clé API du plugin pour authentification
     * @return array Résultat de la désactivation
     */
    public function deactivateLicense($license_key, $domain, $plugin_api_key) {
        try {
            // Vérifier l'authentification du plugin
            if (!$this->authenticatePlugin($plugin_api_key)) {
                $this->logger->logSecurityEvent('license_deactivation_failed', [
                    'reason' => 'invalid_api_key',
                    'domain' => $domain,
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
                ]);
                return [
                    'success' => false,
                    'message' => 'Authentification échouée'
                ];
            }
            
            // Valider les paramètres
            if (empty($license_key) || empty($domain)) {
                return [
                    'success' => false,
                    'message' => 'Paramètres manquants'
                ];
            }
            
            // Récupérer la configuration License Manager
            $license_config = $this->config['license_manager'] ?? null;
            if (!$license_config || empty($license_config['api_url']) || empty($license_config['consumer_key'])) {
                return [
                    'success' => false,
                    'message' => 'Configuration License Manager manquante'
                ];
            }
            
            // Faire la requête de désactivation au License Manager
            $deactivation_result = $this->makeDeactivationRequest($license_key, $domain, $license_config);
            
            // Logger le résultat
            $this->logger->logSecurityEvent('license_deactivation_attempt', [
                'license_key' => substr($license_key, 0, 8) . '...',
                'domain' => $domain,
                'success' => $deactivation_result['success'],
                'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
            ]);
            
            return $deactivation_result;
            
        } catch (Exception $e) {
            $this->logger->logSecurityEvent('license_deactivation_error', [
                'error' => $e->getMessage(),
                'domain' => $domain
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur interne du serveur'
            ];
        }
    }
    
    /**
     * Vérifier le statut d'une licence
     * 
     * @param string $license_key Clé de licence
     * @param string $domain Domaine du client
     * @param string $plugin_api_key Clé API du plugin pour authentification
     * @return array Statut de la licence
     */
    public function checkLicenseStatus($license_key, $domain, $plugin_api_key) {
        try {
            // Vérifier l'authentification du plugin
            if (!$this->authenticatePlugin($plugin_api_key)) {
                return [
                    'success' => false,
                    'message' => 'Authentification échouée'
                ];
            }
            
            // Valider les paramètres
            if (empty($license_key) || empty($domain)) {
                return [
                    'success' => false,
                    'message' => 'Paramètres manquants'
                ];
            }
            
            // Récupérer la configuration License Manager
            $license_config = $this->config['license_manager'] ?? null;
            if (!$license_config || empty($license_config['api_url']) || empty($license_config['consumer_key'])) {
                return [
                    'success' => false,
                    'message' => 'Configuration License Manager manquante'
                ];
            }
            
            // Faire la requête de vérification au License Manager
            return $this->makeStatusRequest($license_key, $domain, $license_config);
            
        } catch (Exception $e) {
            $this->logger->logSecurityEvent('license_status_error', [
                'error' => $e->getMessage(),
                'domain' => $domain
            ]);
            
            return [
                'success' => false,
                'message' => 'Erreur interne du serveur'
            ];
        }
    }
    
    /**
     * Authentifier un plugin via sa clé API
     * 
     * @param string $plugin_api_key Clé API du plugin
     * @return bool True si authentifié
     */
    private function authenticatePlugin($plugin_api_key) {
        $valid_api_key = $this->config['security']['plugin_api_key'] ?? '';
        
        if (empty($valid_api_key) || empty($plugin_api_key)) {
            return false;
        }
        
        // Utiliser hash_equals pour éviter les attaques de timing
        return hash_equals($valid_api_key, $plugin_api_key);
    }
    
    /**
     * Faire une requête d'activation au License Manager
     * 
     * @param string $license_key Clé de licence
     * @param string $domain Domaine
     * @param array $license_config Configuration License Manager
     * @return array Résultat de l'activation
     */
    private function makeActivationRequest($license_key, $domain, $license_config) {
        $api_url = rtrim($license_config['api_url'], '/') . '/wp-json/lmfwc/v2/licenses/activate/' . $license_key;
        
        $args = [
            'method' => 'POST',
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode($license_config['consumer_key'] . ':' . $license_config['consumer_secret']),
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode([
                'source' => $domain
            ]),
            'timeout' => 30,
            'sslverify' => true
        ];
        
        return $this->makeHttpRequest($api_url, $args);
    }
    
    /**
     * Faire une requête de désactivation au License Manager
     * 
     * @param string $license_key Clé de licence
     * @param string $domain Domaine
     * @param array $license_config Configuration License Manager
     * @return array Résultat de la désactivation
     */
    private function makeDeactivationRequest($license_key, $domain, $license_config) {
        $api_url = rtrim($license_config['api_url'], '/') . '/wp-json/lmfwc/v2/licenses/deactivate/' . $license_key;
        
        $args = [
            'method' => 'POST',
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode($license_config['consumer_key'] . ':' . $license_config['consumer_secret']),
                'Content-Type' => 'application/json'
            ],
            'body' => json_encode([
                'source' => $domain
            ]),
            'timeout' => 30,
            'sslverify' => true
        ];
        
        return $this->makeHttpRequest($api_url, $args);
    }
    
    /**
     * Faire une requête de vérification de statut au License Manager
     * 
     * @param string $license_key Clé de licence
     * @param string $domain Domaine
     * @param array $license_config Configuration License Manager
     * @return array Statut de la licence
     */
    private function makeStatusRequest($license_key, $domain, $license_config) {
        $api_url = rtrim($license_config['api_url'], '/') . '/wp-json/lmfwc/v2/licenses/' . $license_key;
        
        $args = [
            'method' => 'GET',
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode($license_config['consumer_key'] . ':' . $license_config['consumer_secret']),
                'Content-Type' => 'application/json'
            ],
            'timeout' => 30,
            'sslverify' => true
        ];
        
        return $this->makeHttpRequest($api_url, $args);
    }
    
    /**
     * Faire une requête HTTP sécurisée
     * 
     * @param string $url URL de la requête
     * @param array $args Arguments de la requête
     * @return array Résultat de la requête
     */
    private function makeHttpRequest($url, $args) {
        // Utiliser cURL pour plus de contrôle
        $ch = curl_init();
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $args['timeout'] ?? 30,
            CURLOPT_SSL_VERIFYPEER => $args['sslverify'] ?? true,
            CURLOPT_HTTPHEADER => $this->formatHeaders($args['headers'] ?? []),
            CURLOPT_CUSTOMREQUEST => $args['method'] ?? 'GET',
            CURLOPT_POSTFIELDS => $args['body'] ?? null,
            CURLOPT_USERAGENT => 'Boss-SEO-API/1.0'
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'message' => 'Erreur de connexion: ' . $error
            ];
        }
        
        $decoded_response = json_decode($response, true);
        
        if ($http_code >= 200 && $http_code < 300) {
            return [
                'success' => true,
                'data' => $decoded_response,
                'http_code' => $http_code
            ];
        } else {
            return [
                'success' => false,
                'message' => $decoded_response['message'] ?? 'Erreur HTTP ' . $http_code,
                'http_code' => $http_code,
                'data' => $decoded_response
            ];
        }
    }
    
    /**
     * Formater les headers pour cURL
     * 
     * @param array $headers Headers associatifs
     * @return array Headers formatés pour cURL
     */
    private function formatHeaders($headers) {
        $formatted = [];
        foreach ($headers as $key => $value) {
            $formatted[] = $key . ': ' . $value;
        }
        return $formatted;
    }
}

/**
 * Logger de sécurité simple
 */
class SecurityLogger {
    
    private $log_file;
    
    public function __construct() {
        $this->log_file = dirname(__DIR__) . '/logs/security.log';
        
        // Créer le dossier logs s'il n'existe pas
        $log_dir = dirname($this->log_file);
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
    }
    
    /**
     * Logger un événement de sécurité
     * 
     * @param string $event Type d'événement
     * @param array $data Données de l'événement
     */
    public function logSecurityEvent($event, $data = []) {
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'event' => $event,
            'data' => $data,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        $log_line = json_encode($log_entry) . PHP_EOL;
        
        // Écrire dans le fichier de log de façon sécurisée
        file_put_contents($this->log_file, $log_line, FILE_APPEND | LOCK_EX);
    }
}