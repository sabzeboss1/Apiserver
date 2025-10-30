<?php
/**
 * Configuration sécurisée de l'API intermédiaire Boss SEO
 * 
 * ⚠️ IMPORTANT : Ce fichier contient des clés sensibles
 * - Ne jamais commiter dans Git
 * - Permissions 600 (lecture seule propriétaire)
 * - Stockage hors document root recommandé
 */

// Sécurité : empêcher l'accès direct
if (!defined('BOSS_API_ACCESS')) {
    http_response_code(403);
    exit('Accès interdit');
}

return [
    // 🔐 Clés API sensibles (WooCommerce License Manager)
    'license_manager' => [
        'api_url' => 'https://quedulourd.com/wp-json/lmfwc/v2',
        'scodeware_api_key' => '0A9Q5OXT13in3LGjM9F3',
        'license_api_url' => 'https://quedulourd.com',
        'timeout' => 30
    ],

    // 🔐 Clés Matomo Analytics
    'matomo' => [
        'analytics_url' => 'https://analytics.bossseo.net',
        'master_token' => '3bce42f5f65574a6272899be8e6b5238',
        'shared_secret' => '2f94bed9482c3c9d3e305b5a967a35b93593a76cc80c9370528d05967ce79bc3'
    ],

    // 🔐 Configuration OAuth
    'oauth' => [
        'proxy_url' => 'https://oauth-proxy.bossseo.com',
        'client_id' => 'VOTRE_CLIENT_ID_OAUTH',
        'client_secret' => 'VOTRE_CLIENT_SECRET_OAUTH'
    ],

    // 🛡️ Sécurité de l'API
    'security' => [
        // Clé API publique du plugin (distribuée avec le plugin)
        'plugin_api_key' => 'boss_seo_api_v1_2024',
        
        // Rate limiting
        'rate_limit' => [
            'requests_per_hour' => 100,
            'requests_per_minute' => 10
        ],
        
        // Domaines autorisés (whitelist)
        'allowed_domains' => [
            '*.bossseo.net',
            'localhost',
            '127.0.0.1',
            // Ajouter vos domaines clients ici
        ],
        
        // HTTPS obligatoire en production
        'require_https' => true, // Activé pour la production
        
        // Logs de sécurité
        'enable_logging' => true,
        'log_file' => __DIR__ . '/logs/security.log'
    ],

    // 📊 Base de données pour les logs et cache
    'database' => [
        'host' => 'localhost',
        'name' => 'boss_seo_api',
        'user' => 'boss_api_user',
        'pass' => 'MOT_DE_PASSE_SECURISE',
        'charset' => 'utf8mb4'
    ],

    // ⚡ Configuration du cache
    'cache' => [
        'enabled' => true,
        'duration' => 3600, // 1 heure
        'redis_enabled' => false, // Optionnel : Redis pour de meilleures performances
        'redis_host' => '127.0.0.1',
        'redis_port' => 6379
    ],

    // 🔧 Configuration générale
    'app' => [
        'name' => 'Boss SEO API Gateway',
        'version' => '1.0.0',
        'timezone' => 'Europe/Paris',
        'debug' => false // Mettre à true uniquement en développement
    ]
];