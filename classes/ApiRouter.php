<?php
/**
 * Routeur API pour l'API Boss SEO
 * 
 * Gère le routage des requêtes vers les bons contrôleurs
 */

class ApiRouter {
    private $config;
    private $securityManager;
    private $licenseManager;
    private $secureLicenseManager;
    private $configManager;
    private $secureConfigManager;
    
    public function __construct($config) {
        $this->config = $config;
        $this->securityManager = new SecurityManager($config);
        $this->licenseManager = new LicenseManager($config);
        $this->secureLicenseManager = new SecureLicenseManager($config);
        $this->configManager = new ConfigManager($config);
        $this->secureConfigManager = new SecureConfigManager();
    }
    
    /**
     * Endpoint de test simple
     */
    private function handleTest() {
        error_log("DEBUG: handleTest called");
        $this->sendResponse(['message' => 'Test endpoint works', 'timestamp' => date('c')]);
    }
    
    /**
     * Route la requête vers le bon endpoint
     */
    public function route() {
        try {
            // Récupérer la méthode et le chemin
            $method = $_SERVER['REQUEST_METHOD'];
            $path = $this->getPath();
            
            // Debug temporaire
            error_log("DEBUG: Method = $method, Path = $path, REQUEST_URI = " . $_SERVER['REQUEST_URI']);
            
            // Router selon le chemin
            switch ($path) {
                case '/license/activate':
                    if ($method === 'POST') {
                        $this->handleLicenseActivate();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/license/check':
                    if ($method === 'POST') {
                        $this->handleLicenseCheck();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/license/deactivate':
                    if ($method === 'POST') {
                        $this->handleLicenseDeactivate();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/config/matomo':
                    if ($method === 'GET') {
                        $this->handleMatomoConfig();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/config/oauth':
                    if ($method === 'GET') {
                        $this->handleOAuthConfig();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/test':
                    if ($method === 'GET') {
                        $this->handleTest();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/config/full':
                    if ($method === 'GET') {
                        $this->handleFullConfig();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/status':
                    if ($method === 'GET') {
                        $this->handleStatus();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                case '/health':
                    if ($method === 'GET') {
                        $this->handleHealth();
                    } else {
                        $this->sendError(405, 'Méthode non autorisée');
                    }
                    break;
                    
                default:
                    $this->sendError(404, 'Endpoint non trouvé');
                    break;
            }
            
        } catch (Exception $e) {
            error_log('Erreur API Router: ' . $e->getMessage());
            $this->sendError(500, 'Erreur interne du serveur');
        }
    }
    
    /**
     * Gère l'activation de licence sécurisée
     */
    private function handleLicenseActivate() {
        $data = $this->getJsonInput();
        
        if (!isset($data['license_key']) || !isset($data['site_url']) || !isset($data['api_key'])) {
            $this->sendError(400, 'license_key, site_url et api_key requis');
            return;
        }
        
        try {
            $result = $this->secureLicenseManager->activateLicense(
                $data['license_key'],
                $data['site_url'],
                $data['api_key']
            );
            
            $this->sendResponse($result);
            
        } catch (Exception $e) {
            $this->sendError(500, 'Erreur interne du serveur');
        }
    }
    
    /**
     * Gère la vérification de licence sécurisée
     */
    private function handleLicenseCheck() {
        $data = $this->getJsonInput();
        
        if (!isset($data['license_key']) || !isset($data['site_url']) || !isset($data['api_key'])) {
            $this->sendError(400, 'license_key, site_url et api_key requis');
            return;
        }
        
        try {
            $result = $this->secureLicenseManager->checkLicenseStatus(
                $data['license_key'],
                $data['site_url'],
                $data['api_key']
            );
            
            $this->sendResponse($result);
            
        } catch (Exception $e) {
            $this->sendError(500, 'Erreur interne du serveur');
        }
    }
    
    /**
     * Gère la désactivation de licence sécurisée
     */
    private function handleLicenseDeactivate() {
        $data = $this->getJsonInput();
        
        if (!isset($data['license_key']) || !isset($data['site_url']) || !isset($data['api_key'])) {
            $this->sendError(400, 'license_key, site_url et api_key requis');
            return;
        }
        
        try {
            $result = $this->secureLicenseManager->deactivateLicense(
                $data['license_key'],
                $data['site_url'],
                $data['api_key']
            );
            
            $this->sendResponse($result);
            
        } catch (Exception $e) {
            $this->sendError(500, 'Erreur interne du serveur');
        }
    }
    
    /**
     * Gère la configuration Matomo
     */
    private function handleMatomoConfig() {
        $apiKey = $_GET['api_key'] ?? $_POST['api_key'] ?? null;
        
        if (!$apiKey) {
            $this->sendError(400, 'api_key requis');
            return;
        }
        
        try {
            $result = $this->secureConfigManager->getMatomoConfig($apiKey);
            $this->sendResponse($result);
            
        } catch (Exception $e) {
            $this->sendError(500, 'Erreur interne du serveur');
        }
    }
    
    /**
     * Gère la configuration OAuth
     */
    private function handleOAuthConfig() {
        $apiKey = $_GET['api_key'] ?? $_POST['api_key'] ?? null;
        
        if (!$apiKey) {
            $this->sendError(400, 'api_key requis');
            return;
        }
        
        try {
            $result = $this->secureConfigManager->getOAuthConfig($apiKey);
            $this->sendResponse($result);
            
        } catch (Exception $e) {
            $this->sendError(500, 'Erreur interne du serveur');
        }
    }
    
    /**
     * Gère la configuration complète
     */
    private function handleFullConfig() {
        $apiKey = $_GET['api_key'] ?? $_POST['api_key'] ?? null;
        
        if (!$apiKey) {
            $this->sendError(400, 'api_key requis');
            return;
        }
        
        try {
            $result = $this->secureConfigManager->getFullConfig($apiKey);
            $this->sendResponse($result);
            
        } catch (Exception $e) {
            $this->sendError(500, 'Erreur interne du serveur');
        }
    }
    
    /**
     * Gère le statut des services
     */
    private function handleStatus() {
        try {
            $result = $this->configManager->getServiceStatus();
            $this->sendResponse($result);
            
        } catch (Exception $e) {
            $this->sendError(500, 'Erreur lors de la vérification du statut');
        }
    }
    
    /**
     * Gère le health check simple
     */
    private function handleHealth() {
        $this->sendResponse([
            'success' => true,
            'status' => 'healthy',
            'timestamp' => date('c'),
            'version' => $this->config['app']['version']
        ]);
    }
    
    /**
     * Récupère le chemin de la requête
     */
    private function getPath() {
        $requestUri = $_SERVER['REQUEST_URI'];
        $scriptName = dirname($_SERVER['SCRIPT_NAME']);
        
        // Enlever le chemin du script
        if ($scriptName !== '/') {
            $requestUri = substr($requestUri, strlen($scriptName));
        }
        
        // Enlever les paramètres GET
        $path = strtok($requestUri, '?');
        
        // S'assurer que le chemin commence par /
        if (substr($path, 0, 1) !== '/') {
            $path = '/' . $path;
        }
        
        return $path;
    }
    
    /**
     * Récupère les données JSON de la requête
     */
    private function getJsonInput() {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('JSON invalide');
        }
        
        return $data ?: [];
    }
    
    /**
     * Envoie une réponse JSON
     */
    private function sendResponse($data, $statusCode = 200) {
        error_log("DEBUG: sendResponse called with status $statusCode and data: " . json_encode($data));
        
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        
        // Ajouter des métadonnées
        if (is_array($data)) {
            $data['_meta'] = [
                'timestamp' => date('c'),
                'version' => $this->config['app']['version'] ?? '1.0',
                'request_id' => uniqid('req_', true)
            ];
        }
        
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        error_log("DEBUG: JSON output: " . $json);
        
        echo $json;
        exit;
    }
    
    /**
     * Envoie une erreur JSON
     */
    private function sendError($statusCode, $message, $details = null) {
        $error = [
            'success' => false,
            'error' => [
                'code' => $statusCode,
                'message' => $message
            ],
            '_meta' => [
                'timestamp' => date('c'),
                'version' => $this->config['app']['version'],
                'request_id' => uniqid('err_', true)
            ]
        ];
        
        if ($details) {
            $error['error']['details'] = $details;
        }
        
        // Log des erreurs importantes
        if ($statusCode >= 500) {
            error_log("API Error {$statusCode}: {$message}");
        }
        
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($error, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}