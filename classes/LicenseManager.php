<?php
/**
 * Gestionnaire de licences pour l'API Boss SEO
 * 
 * Interface sécurisée avec WooCommerce License Manager
 */

class LicenseManager {
    private $config;
    private $apiUrl;
    private $consumerKey;
    private $consumerSecret;
    
    public function __construct($config) {
        $this->config = $config;
        $this->apiUrl = $config['license_manager']['api_url'];
        // Support pour l'ancienne et nouvelle structure de configuration
        $this->consumerKey = $config['license_manager']['consumer_key'] ?? $config['license_manager']['scodeware_api_key'] ?? '';
        $this->consumerSecret = $config['license_manager']['consumer_secret'] ?? '';
    }
    
    /**
     * Active une licence
     */
    public function activateLicense($licenseKey, $siteUrl) {
        $this->validateInputs($licenseKey, $siteUrl);
        
        $endpoint = '/licenses/activate/' . $licenseKey;
        $data = [
            'source' => $siteUrl,
            'meta' => [
                'activated_at' => date('c'),
                'plugin_version' => '1.1.0',
                'wp_version' => $this->getWpVersionFromUserAgent()
            ]
        ];
        
        $response = $this->makeApiRequest('PUT', $endpoint, $data);
        
        if ($response['success']) {
            return [
                'success' => true,
                'message' => 'Licence activée avec succès',
                'license_data' => [
                    'license_key' => $licenseKey,
                    'status' => 'active',
                    'site_url' => $siteUrl,
                    'activated_at' => date('c'),
                    'expires_at' => $response['data']['expires_at'] ?? null
                ]
            ];
        }
        
        return [
            'success' => false,
            'message' => $response['message'] ?? 'Erreur lors de l\'activation',
            'error_code' => $response['code'] ?? 'ACTIVATION_FAILED'
        ];
    }
    
    /**
     * Vérifie le statut d'une licence
     */
    public function checkLicense($licenseKey, $siteUrl = null) {
        $this->validateLicenseKey($licenseKey);
        
        $endpoint = '/licenses/' . $licenseKey;
        $response = $this->makeApiRequest('GET', $endpoint);
        
        if (!$response['success']) {
            return [
                'success' => false,
                'message' => 'Licence introuvable',
                'status' => 'invalid'
            ];
        }
        
        $licenseData = $response['data'];
        
        // Vérifier si la licence est active pour ce site
        $isActiveForSite = false;
        if ($siteUrl && isset($licenseData['activations'])) {
            foreach ($licenseData['activations'] as $activation) {
                if ($activation['source'] === $siteUrl) {
                    $isActiveForSite = true;
                    break;
                }
            }
        }
        
        return [
            'success' => true,
            'license_data' => [
                'license_key' => $licenseKey,
                'status' => $licenseData['status'],
                'expires_at' => $licenseData['expires_at'] ?? null,
                'activations_limit' => $licenseData['activations_limit'] ?? 1,
                'activations_count' => count($licenseData['activations'] ?? []),
                'is_active_for_site' => $isActiveForSite,
                'product_name' => $licenseData['product']['name'] ?? 'Boss SEO Pro'
            ]
        ];
    }
    
    /**
     * Désactive une licence pour un site
     */
    public function deactivateLicense($licenseKey, $siteUrl) {
        $this->validateInputs($licenseKey, $siteUrl);
        
        $endpoint = '/licenses/deactivate/' . $licenseKey;
        $data = [
            'source' => $siteUrl,
            'meta' => [
                'deactivated_at' => date('c'),
                'reason' => 'user_request'
            ]
        ];
        
        $response = $this->makeApiRequest('PUT', $endpoint, $data);
        
        if ($response['success']) {
            return [
                'success' => true,
                'message' => 'Licence désactivée avec succès',
                'license_data' => [
                    'license_key' => $licenseKey,
                    'status' => 'inactive',
                    'site_url' => $siteUrl,
                    'deactivated_at' => date('c')
                ]
            ];
        }
        
        return [
            'success' => false,
            'message' => $response['message'] ?? 'Erreur lors de la désactivation',
            'error_code' => $response['code'] ?? 'DEACTIVATION_FAILED'
        ];
    }
    
    /**
     * Valide les entrées communes
     */
    private function validateInputs($licenseKey, $siteUrl) {
        $this->validateLicenseKey($licenseKey);
        $this->validateSiteUrl($siteUrl);
    }
    
    /**
     * Valide une clé de licence
     */
    private function validateLicenseKey($licenseKey) {
        if (empty($licenseKey)) {
            throw new InvalidArgumentException('Clé de licence requise');
        }
        
        if (strlen($licenseKey) < 10) {
            throw new InvalidArgumentException('Clé de licence invalide');
        }
        
        // Vérifier le format (lettres, chiffres, tirets)
        if (!preg_match('/^[a-zA-Z0-9\-]+$/', $licenseKey)) {
            throw new InvalidArgumentException('Format de clé de licence invalide');
        }
    }
    
    /**
     * Valide une URL de site
     */
    private function validateSiteUrl($siteUrl) {
        if (empty($siteUrl)) {
            throw new InvalidArgumentException('URL du site requise');
        }
        
        if (!filter_var($siteUrl, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('URL du site invalide');
        }
        
        // Vérifier que c'est HTTP ou HTTPS
        $scheme = parse_url($siteUrl, PHP_URL_SCHEME);
        if (!in_array($scheme, ['http', 'https'])) {
            throw new InvalidArgumentException('URL du site doit être HTTP ou HTTPS');
        }
    }
    
    /**
     * Effectue une requête API vers License Manager
     */
    private function makeApiRequest($method, $endpoint, $data = null) {
        $url = rtrim($this->apiUrl, '/') . $endpoint;
        
        // Préparer les headers
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: Boss-SEO-API/1.0'
        ];
        
        // Authentification OAuth 1.0
        $authHeader = $this->generateOAuthHeader($method, $url, $data);
        $headers[] = 'Authorization: ' . $authHeader;
        
        // Configuration cURL
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->config['license_manager']['timeout'],
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_MAXREDIRS => 0
        ]);
        
        // Méthode HTTP
        switch (strtoupper($method)) {
            case 'POST':
                curl_setopt($ch, CURLOPT_POST, true);
                if ($data) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
                
            case 'PUT':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                if ($data) {
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
                }
                break;
                
            case 'DELETE':
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
                break;
        }
        
        // Exécuter la requête
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        // Vérifier les erreurs cURL
        if ($error) {
            throw new Exception('Erreur cURL: ' . $error);
        }
        
        // Décoder la réponse
        $decodedResponse = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Réponse JSON invalide: ' . json_last_error_msg());
        }
        
        // Analyser le code de réponse
        $success = $httpCode >= 200 && $httpCode < 300;
        
        return [
            'success' => $success,
            'http_code' => $httpCode,
            'data' => $decodedResponse['data'] ?? $decodedResponse,
            'message' => $decodedResponse['message'] ?? null,
            'code' => $decodedResponse['code'] ?? null
        ];
    }
    
    /**
     * Génère l'en-tête d'authentification OAuth 1.0
     */
    private function generateOAuthHeader($method, $url, $data = null) {
        $timestamp = time();
        $nonce = wp_generate_password(32, false);
        
        $params = [
            'oauth_consumer_key' => $this->consumerKey,
            'oauth_nonce' => $nonce,
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_timestamp' => $timestamp,
            'oauth_version' => '1.0'
        ];
        
        // Créer la signature
        $baseString = $this->createSignatureBaseString($method, $url, $params);
        $signingKey = rawurlencode($this->consumerSecret) . '&';
        $signature = base64_encode(hash_hmac('sha1', $baseString, $signingKey, true));
        
        $params['oauth_signature'] = $signature;
        
        // Construire l'en-tête
        $headerParts = [];
        foreach ($params as $key => $value) {
            $headerParts[] = $key . '="' . rawurlencode($value) . '"';
        }
        
        return 'OAuth ' . implode(', ', $headerParts);
    }
    
    /**
     * Crée la chaîne de base pour la signature OAuth
     */
    private function createSignatureBaseString($method, $url, $params) {
        ksort($params);
        
        $paramString = '';
        foreach ($params as $key => $value) {
            if ($paramString) $paramString .= '&';
            $paramString .= rawurlencode($key) . '=' . rawurlencode($value);
        }
        
        return strtoupper($method) . '&' . rawurlencode($url) . '&' . rawurlencode($paramString);
    }
    
    /**
     * Extrait la version WordPress du User-Agent
     */
    private function getWpVersionFromUserAgent() {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        if (preg_match('/WordPress\/([0-9\.]+)/', $userAgent, $matches)) {
            return $matches[1];
        }
        
        return 'unknown';
    }
}