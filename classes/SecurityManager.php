<?php
/**
 * Gestionnaire de sécurité pour l'API Boss SEO
 * 
 * Gère l'authentification, le rate limiting, et la validation des domaines
 */

class SecurityManager {
    private $config;
    private $logFile;
    
    public function __construct($config) {
        $this->config = $config;
        $this->logFile = $config['security']['log_file'];
        
        // Créer le dossier de logs si nécessaire
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Valide la requête entrante
     */
    public function validateRequest() {
        // 1. Vérifier l'API Key
        $this->validateApiKey();
        
        // 2. Vérifier le domaine
        $this->validateDomain();
        
        // 3. Vérifier le rate limiting
        $this->checkRateLimit();
        
        // 4. Logger la requête
        $this->logRequest();
    }
    
    /**
     * Valide l'API Key du plugin
     */
    private function validateApiKey() {
        $apiKey = $this->getApiKeyFromRequest();
        
        if (empty($apiKey)) {
            $this->logSecurity('API Key manquante', 'warning');
            $this->sendError(401, 'API Key requise');
        }
        
        if ($apiKey !== $this->config['security']['plugin_api_key']) {
            $this->logSecurity('API Key invalide: ' . $apiKey, 'error');
            $this->sendError(401, 'API Key invalide');
        }
    }
    
    /**
     * Récupère l'API Key depuis la requête
     */
    private function getApiKeyFromRequest() {
        // Header Authorization
        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            if (preg_match('/Bearer\s+(.*)$/i', $_SERVER['HTTP_AUTHORIZATION'], $matches)) {
                return $matches[1];
            }
        }
        
        // Header X-API-Key
        if (isset($_SERVER['HTTP_X_API_KEY'])) {
            return $_SERVER['HTTP_X_API_KEY'];
        }
        
        // Paramètre GET/POST
        return $_REQUEST['api_key'] ?? '';
    }
    
    /**
     * Valide le domaine de la requête
     */
    private function validateDomain() {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        
        // Extraire le domaine
        $domain = $this->extractDomain($origin ?: $host);
        
        if (!$this->isDomainAllowed($domain)) {
            $this->logSecurity('Domaine non autorisé: ' . $domain, 'error');
            $this->sendError(403, 'Domaine non autorisé');
        }
        
        // Définir le CORS pour ce domaine
        if ($origin) {
            header('Access-Control-Allow-Origin: ' . $origin);
        }
    }
    
    /**
     * Extrait le domaine d'une URL
     */
    private function extractDomain($url) {
        if (empty($url)) {
            return '';
        }
        
        // Ajouter le protocole si manquant
        if (!preg_match('/^https?:\/\//', $url)) {
            $url = 'http://' . $url;
        }
        
        $parsed = parse_url($url);
        return $parsed['host'] ?? '';
    }
    
    /**
     * Vérifie si un domaine est autorisé
     */
    private function isDomainAllowed($domain) {
        if (empty($domain)) {
            return false;
        }
        
        $allowedDomains = $this->config['security']['allowed_domains'];
        
        foreach ($allowedDomains as $allowed) {
            // Domaine exact
            if ($domain === $allowed) {
                return true;
            }
            
            // Wildcard (*.example.com)
            if (strpos($allowed, '*') !== false) {
                $pattern = str_replace('*', '.*', $allowed);
                if (preg_match('/^' . $pattern . '$/', $domain)) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Vérifie le rate limiting
     */
    private function checkRateLimit() {
        $clientIp = $this->getClientIp();
        $currentTime = time();
        
        // Clés de cache pour le rate limiting
        $hourKey = "rate_limit_hour_{$clientIp}_" . floor($currentTime / 3600);
        $minuteKey = "rate_limit_minute_{$clientIp}_" . floor($currentTime / 60);
        
        // Vérifier les limites
        $hourlyRequests = $this->getCacheValue($hourKey, 0);
        $minuteRequests = $this->getCacheValue($minuteKey, 0);
        
        $hourlyLimit = $this->config['security']['rate_limit']['requests_per_hour'];
        $minuteLimit = $this->config['security']['rate_limit']['requests_per_minute'];
        
        if ($hourlyRequests >= $hourlyLimit) {
            $this->logSecurity("Rate limit dépassé (heure): {$clientIp}", 'warning');
            $this->sendError(429, 'Trop de requêtes (limite horaire)');
        }
        
        if ($minuteRequests >= $minuteLimit) {
            $this->logSecurity("Rate limit dépassé (minute): {$clientIp}", 'warning');
            $this->sendError(429, 'Trop de requêtes (limite par minute)');
        }
        
        // Incrémenter les compteurs
        $this->setCacheValue($hourKey, $hourlyRequests + 1, 3600);
        $this->setCacheValue($minuteKey, $minuteRequests + 1, 60);
    }
    
    /**
     * Récupère l'IP du client
     */
    private function getClientIp() {
        $headers = [
            'HTTP_CF_CONNECTING_IP',     // Cloudflare
            'HTTP_X_FORWARDED_FOR',      // Proxy
            'HTTP_X_REAL_IP',            // Nginx
            'REMOTE_ADDR'                // Standard
        ];
        
        foreach ($headers as $header) {
            if (!empty($_SERVER[$header])) {
                $ip = $_SERVER[$header];
                // Prendre la première IP si plusieurs
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        
        return '0.0.0.0';
    }
    
    /**
     * Gestion simple du cache (fichiers)
     */
    private function getCacheValue($key, $default = null) {
        $cacheFile = sys_get_temp_dir() . '/boss_api_cache_' . md5($key);
        
        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true);
            if ($data && $data['expires'] > time()) {
                return $data['value'];
            }
        }
        
        return $default;
    }
    
    /**
     * Définit une valeur en cache
     */
    private function setCacheValue($key, $value, $ttl) {
        $cacheFile = sys_get_temp_dir() . '/boss_api_cache_' . md5($key);
        $data = [
            'value' => $value,
            'expires' => time() + $ttl
        ];
        file_put_contents($cacheFile, json_encode($data));
    }
    
    /**
     * Log une requête
     */
    private function logRequest() {
        if (!$this->config['security']['enable_logging']) {
            return;
        }
        
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $this->getClientIp(),
            'method' => $_SERVER['REQUEST_METHOD'],
            'uri' => $_SERVER['REQUEST_URI'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'referer' => $_SERVER['HTTP_REFERER'] ?? ''
        ];
        
        $this->writeLog('REQUEST', json_encode($logData));
    }
    
    /**
     * Log un événement de sécurité
     */
    private function logSecurity($message, $level = 'info') {
        if (!$this->config['security']['enable_logging']) {
            return;
        }
        
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => strtoupper($level),
            'ip' => $this->getClientIp(),
            'message' => $message,
            'uri' => $_SERVER['REQUEST_URI'] ?? ''
        ];
        
        $this->writeLog('SECURITY', json_encode($logData));
    }
    
    /**
     * Écrit dans le fichier de log
     */
    private function writeLog($type, $message) {
        $logLine = "[{$type}] {$message}\n";
        file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Envoie une erreur et termine le script
     */
    private function sendError($code, $message) {
        http_response_code($code);
        echo json_encode([
            'error' => $message,
            'code' => $code,
            'timestamp' => date('c')
        ]);
        exit;
    }
}