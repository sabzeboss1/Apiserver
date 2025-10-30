<?php
/**
 * Script de configuration initiale pour l'interface d'administration
 * 
 * @package Boss_SEO_API
 * @version 1.0.0
 */

// Sécurité
define('BOSS_API_ACCESS', true);

// Inclure les classes nécessaires
require_once '../classes/AdminAuth.php';
require_once '../classes/AdminConfigManager.php';

$message = '';
$message_type = '';
$setup_complete = false;

// Vérifier si la configuration existe déjà
$config_file = '../config.php';
$config_exists = file_exists($config_file);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'setup') {
            // Récupérer les données du formulaire
            $admin_username = trim($_POST['admin_username'] ?? 'admin');
            $admin_password = $_POST['admin_password'] ?? '';
            $plugin_api_key = trim($_POST['plugin_api_key'] ?? '');
            
            // Validation
            if (strlen($admin_username) < 3) {
                throw new Exception('Le nom d\'utilisateur doit contenir au moins 3 caractères');
            }
            
            if (strlen($admin_password) < 8) {
                throw new Exception('Le mot de passe doit contenir au moins 8 caractères');
            }
            
            if (empty($plugin_api_key)) {
                throw new Exception('La clé API du plugin est requise');
            }
            
            // Créer le gestionnaire de configuration
            $config_manager = new AdminConfigManager($config_file);
            
            // Configuration par défaut avec les données du formulaire
            $default_config = [
                'license_manager' => [
                    'api_url' => trim($_POST['lm_api_url'] ?? ''),
                    'consumer_key' => trim($_POST['lm_consumer_key'] ?? ''),
                    'consumer_secret' => trim($_POST['lm_consumer_secret'] ?? ''),
                    'timeout' => 30
                ],
                'matomo' => [
                    'analytics_url' => trim($_POST['matomo_url'] ?? ''),
                    'master_token' => trim($_POST['matomo_token'] ?? ''),
                    'shared_secret' => trim($_POST['matomo_secret'] ?? '')
                ],
                'oauth' => [
                    'proxy_url' => trim($_POST['oauth_url'] ?? ''),
                    'client_id' => trim($_POST['oauth_client_id'] ?? ''),
                    'client_secret' => trim($_POST['oauth_client_secret'] ?? '')
                ],
                'security' => [
                    'plugin_api_key' => $plugin_api_key,
                    'rate_limit' => [
                        'requests_per_hour' => 100,
                        'requests_per_minute' => 10
                    ],
                    'allowed_domains' => [],
                    'require_https' => true,
                    'log_requests' => true
                ],
                'admin' => [
                    'username' => $admin_username,
                    'password_hash' => AdminAuth::hashPassword($admin_password),
                    'session_timeout' => 3600
                ]
            ];
            
            // Sauvegarder chaque section
            foreach ($default_config as $section => $data) {
                $config_manager->updateSection($section, $data);
            }
            
            $message = 'Configuration initiale créée avec succès ! Vous pouvez maintenant vous connecter.';
            $message_type = 'success';
            $setup_complete = true;
            
        } elseif ($action === 'reset') {
            // Réinitialiser la configuration
            if (file_exists($config_file)) {
                $backup_file = dirname($config_file) . '/backups/config_reset_' . date('Y-m-d_H-i-s') . '.php';
                
                // Créer le répertoire de sauvegarde si nécessaire
                $backup_dir = dirname($backup_file);
                if (!is_dir($backup_dir)) {
                    mkdir($backup_dir, 0755, true);
                }
                
                // Sauvegarder l'ancienne configuration
                copy($config_file, $backup_file);
                
                // Supprimer la configuration actuelle
                unlink($config_file);
                
                $message = 'Configuration réinitialisée. Une sauvegarde a été créée.';
                $message_type = 'success';
            }
        }
        
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = 'error';
    }
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration - API Boss SEO</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 800px;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 16px;
        }
        
        .content {
            padding: 40px;
        }
        
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .form-section h3 {
            margin-bottom: 15px;
            color: #2c3e50;
            font-size: 18px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .form-row.full {
            grid-template-columns: 1fr;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group small {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
            display: block;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            transition: transform 0.2s;
            margin-right: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status-card {
            background: #e8f5e8;
            border: 1px solid #c3e6cb;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .status-card.warning {
            background: #fff3cd;
            border-color: #ffeaa7;
        }
        
        .status-card h3 {
            color: #155724;
            margin-bottom: 10px;
        }
        
        .status-card.warning h3 {
            color: #856404;
        }
        
        .actions {
            text-align: center;
            margin-top: 30px;
        }
        
        .required {
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Configuration API Boss SEO</h1>
            <p>Configuration initiale de l'interface d'administration sécurisée</p>
        </div>
        
        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($setup_complete): ?>
                <div class="status-card">
                    <h3>✅ Configuration terminée !</h3>
                    <p>L'interface d'administration est maintenant prête à être utilisée.</p>
                </div>
                
                <div class="actions">
                    <a href="index.php" class="btn">Accéder à l'administration</a>
                </div>
                
            <?php elseif ($config_exists): ?>
                <div class="status-card warning">
                    <h3>⚠️ Configuration existante détectée</h3>
                    <p>Une configuration existe déjà. Vous pouvez l'utiliser ou la réinitialiser.</p>
                </div>
                
                <div class="actions">
                    <a href="index.php" class="btn">Accéder à l'administration</a>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="reset">
                        <button type="submit" class="btn btn-danger" 
                                onclick="return confirm('Êtes-vous sûr de vouloir réinitialiser la configuration ?')">
                            Réinitialiser
                        </button>
                    </form>
                </div>
                
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="setup">
                    
                    <!-- Configuration Admin -->
                    <div class="form-section">
                        <h3>👤 Administration</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="admin_username">Nom d'utilisateur <span class="required">*</span></label>
                                <input type="text" id="admin_username" name="admin_username" 
                                       value="admin" required>
                                <small>Minimum 3 caractères</small>
                            </div>
                            <div class="form-group">
                                <label for="admin_password">Mot de passe <span class="required">*</span></label>
                                <input type="password" id="admin_password" name="admin_password" required>
                                <small>Minimum 8 caractères</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Configuration Sécurité -->
                    <div class="form-section">
                        <h3>🛡️ Sécurité</h3>
                        <div class="form-row full">
                            <div class="form-group">
                                <label for="plugin_api_key">Clé API Plugin <span class="required">*</span></label>
                                <input type="text" id="plugin_api_key" name="plugin_api_key" 
                                       value="boss_seo_api_v1_2024" required>
                                <small>Clé utilisée par le plugin pour s'authentifier</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Configuration License Manager -->
                    <div class="form-section">
                        <h3>🔑 License Manager (Optionnel)</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="lm_api_url">URL de l'API</label>
                                <input type="url" id="lm_api_url" name="lm_api_url" 
                                       placeholder="https://votre-site.com/wp-json/lmfwc/v2">
                            </div>
                            <div class="form-group">
                                <label for="lm_consumer_key">Consumer Key</label>
                                <input type="text" id="lm_consumer_key" name="lm_consumer_key">
                            </div>
                        </div>
                        <div class="form-row full">
                            <div class="form-group">
                                <label for="lm_consumer_secret">Consumer Secret</label>
                                <input type="password" id="lm_consumer_secret" name="lm_consumer_secret">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Configuration Matomo -->
                    <div class="form-section">
                        <h3>📊 Matomo Analytics (Optionnel)</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="matomo_url">URL Analytics</label>
                                <input type="url" id="matomo_url" name="matomo_url" 
                                       placeholder="https://analytics.votre-site.com">
                            </div>
                            <div class="form-group">
                                <label for="matomo_secret">Shared Secret</label>
                                <input type="password" id="matomo_secret" name="matomo_secret">
                            </div>
                        </div>
                        <div class="form-row full">
                            <div class="form-group">
                                <label for="matomo_token">Master Token</label>
                                <input type="password" id="matomo_token" name="matomo_token">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Configuration OAuth -->
                    <div class="form-section">
                        <h3>🔐 OAuth Proxy (Optionnel)</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="oauth_url">URL Proxy</label>
                                <input type="url" id="oauth_url" name="oauth_url" 
                                       placeholder="https://oauth-proxy.votre-site.com">
                            </div>
                            <div class="form-group">
                                <label for="oauth_client_id">Client ID</label>
                                <input type="text" id="oauth_client_id" name="oauth_client_id">
                            </div>
                        </div>
                        <div class="form-row full">
                            <div class="form-group">
                                <label for="oauth_client_secret">Client Secret</label>
                                <input type="password" id="oauth_client_secret" name="oauth_client_secret">
                            </div>
                        </div>
                    </div>
                    
                    <div class="actions">
                        <button type="submit" class="btn">Créer la configuration</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>