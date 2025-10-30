<?php
/**
 * API Intermédiaire Boss SEO - Point d'entrée principal
 * 
 * Architecture sécurisée pour la gestion des licences et configurations
 * 
 * @version 1.0.0
 * @author Boss SEO Team
 */

// Définir la constante d'accès
define('BOSS_API_ACCESS', true);

// Headers de sécurité
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// CORS sécurisé (uniquement pour les domaines autorisés)
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');

// Charger la configuration d'abord
$config = require_once __DIR__ . '/config.php';

// Forcer HTTPS en production (selon la configuration)
$requireHttps = $config['security']['require_https'] ?? true;
if ($requireHttps && !isset($_SERVER['HTTPS']) && !in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1'])) {
    http_response_code(426);
    exit(json_encode(['error' => 'HTTPS requis']));
}

// Charger les classes
require_once __DIR__ . '/classes/SecurityManager.php';
require_once __DIR__ . '/classes/LicenseManager.php';
require_once __DIR__ . '/classes/ConfigManager.php';
require_once __DIR__ . '/classes/SecureLicenseManager.php';
require_once __DIR__ . '/classes/SecureConfigManager.php';
require_once __DIR__ . '/classes/ApiRouter.php';

try {
    // Initialiser les gestionnaires
    $security = new SecurityManager($config);
    $license = new LicenseManager($config);
    $configManager = new ConfigManager($config);
    $router = new ApiRouter($config, $security, $license, $configManager);
    
    // Gérer la requête OPTIONS (CORS preflight)
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit();
    }
    
    // Endpoints publics (sans authentification requise)
    $publicEndpoints = ['/test', '/health', '/status'];
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    
    // Validation de sécurité (sauf pour les endpoints publics)
    if (!in_array($requestUri, $publicEndpoints)) {
        $security->validateRequest();
    }
    
    // Router la requête
    $router->route();
    
} catch (Exception $e) {
    // Log de l'erreur
    error_log('[Boss SEO API] Erreur: ' . $e->getMessage());
    
    // Réponse d'erreur sécurisée (pas de détails en production)
    http_response_code(500);
    
    if ($config['app']['debug']) {
        echo json_encode([
            'error' => 'Erreur interne',
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    } else {
        echo json_encode(['error' => 'Erreur interne du serveur']);
    }
}