<?php
/**
 * Interface d'administration pour l'API Boss SEO
 * 
 * @package Boss_SEO_API
 * @version 1.0.0
 */

// Sécurité
define('BOSS_API_ACCESS', true);

// Inclure les classes nécessaires
require_once '../classes/AdminAuth.php';
require_once '../classes/AdminConfigManager.php';

// Initialiser le gestionnaire de configuration
$config_manager = new AdminConfigManager('../config.php');

// Initialiser l'authentification avec la configuration admin
$admin_config = $config_manager->getSection('admin');
$auth = new AdminAuth($admin_config);

// Traitement des actions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Vérifier le token CSRF
        if (!$auth->verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            throw new Exception('Token CSRF invalide');
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'login':
                $username = $_POST['username'] ?? '';
                $password = $_POST['password'] ?? '';
                
                if ($auth->authenticate($username, $password)) {
                    header('Location: index.php');
                    exit;
                } else {
                    $message = 'Identifiants incorrects';
                    $message_type = 'error';
                }
                break;
                
            case 'logout':
                $auth->logout();
                header('Location: index.php');
                exit;
                break;
                
            case 'update_config':
                if (!$auth->isAuthenticated()) {
                    throw new Exception('Non authentifié');
                }
                
                $section = $_POST['section'] ?? '';
                $config_data = $_POST['config'] ?? [];
                
                $config_manager->updateSection($section, $config_data);
                $message = 'Configuration mise à jour avec succès';
                $message_type = 'success';
                break;
                
            case 'test_connection':
                if (!$auth->isAuthenticated()) {
                    throw new Exception('Non authentifié');
                }
                
                $section = $_POST['section'] ?? '';
                $result = $config_manager->testConnection($section);
                
                $message = $result['message'];
                $message_type = $result['success'] ? 'success' : 'error';
                break;
        }
    } catch (Exception $e) {
        $message = $e->getMessage();
        $message_type = 'error';
    }
}

// Vérifier l'authentification
$is_authenticated = $auth->isAuthenticated();
$csrf_token = $auth->generateCsrfToken();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration API Boss SEO</title>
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
        }
        
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            width: 100%;
            max-width: 1200px;
            margin: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 600;
        }
        
        .logout-btn {
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .login-form {
            padding: 60px;
            text-align: center;
            max-width: 400px;
            margin: 0 auto;
        }
        
        .login-form h2 {
            margin-bottom: 30px;
            color: #2c3e50;
            font-size: 28px;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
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
            width: 100%;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .dashboard {
            padding: 30px;
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid #e1e8ed;
            margin-bottom: 30px;
        }
        
        .tab {
            padding: 12px 24px;
            cursor: pointer;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .tab.active {
            border-bottom-color: #667eea;
            color: #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .config-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .config-section h3 {
            margin-bottom: 15px;
            color: #2c3e50;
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
        
        .message {
            padding: 12px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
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
        
        .btn-secondary {
            background: #6c757d;
            margin-left: 10px;
        }
        
        .btn-test {
            background: #28a745;
            padding: 8px 16px;
            font-size: 14px;
            margin-left: 10px;
        }
        
        textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e1e8ed;
            border-radius: 8px;
            font-size: 14px;
            resize: vertical;
            min-height: 100px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!$is_authenticated): ?>
            <!-- Formulaire de connexion -->
            <div class="login-form">
                <h2>🔐 Connexion Admin</h2>
                
                <?php if ($message): ?>
                    <div class="message <?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <button type="submit" class="btn">Se connecter</button>
                </form>
            </div>
        <?php else: ?>
            <!-- Interface d'administration -->
            <div class="header">
                <h1>🚀 Administration API Boss SEO</h1>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="logout">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <button type="submit" class="logout-btn">Déconnexion</button>
                </form>
            </div>
            
            <div class="dashboard">
                <?php if ($message): ?>
                    <div class="message <?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="tabs">
                    <div class="tab active" onclick="showTab('license-manager')">License Manager</div>
                    <div class="tab" onclick="showTab('matomo')">Matomo Analytics</div>
                    <div class="tab" onclick="showTab('oauth')">OAuth Proxy</div>
                    <div class="tab" onclick="showTab('security')">Sécurité</div>
                    <div class="tab" onclick="showTab('admin')">Administration</div>
                </div>
                
                <?php
                $config = $config_manager->getConfig();
                ?>
                
                <!-- Onglet License Manager -->
                <div id="license-manager" class="tab-content active">
                    <div class="config-section">
                        <h3>🔑 Configuration License Manager</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_config">
                            <input type="hidden" name="section" value="license_manager">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="lm_api_url">URL de l'API</label>
                                    <input type="url" id="lm_api_url" name="config[api_url]" 
                                           value="<?php echo htmlspecialchars($config['license_manager']['api_url'] ?? ''); ?>"
                                           placeholder="https://votre-site.com/wp-json/lmfwc/v2">
                                </div>
                                <div class="form-group">
                                    <label for="lm_timeout">Timeout (secondes)</label>
                                    <input type="number" id="lm_timeout" name="config[timeout]" 
                                           value="<?php echo $config['license_manager']['timeout'] ?? 30; ?>"
                                           min="5" max="120">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="lm_consumer_key">Consumer Key</label>
                                    <input type="text" id="lm_consumer_key" name="config[consumer_key]" 
                                           value="<?php echo htmlspecialchars($config['license_manager']['consumer_key'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="lm_consumer_secret">Consumer Secret</label>
                                    <input type="password" id="lm_consumer_secret" name="config[consumer_secret]" 
                                           value="<?php echo htmlspecialchars($config['license_manager']['consumer_secret'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn">Sauvegarder</button>
                            <button type="button" class="btn btn-test" onclick="testConnection('license_manager')">Tester la connexion</button>
                        </form>
                    </div>
                </div>
                
                <!-- Onglet Matomo -->
                <div id="matomo" class="tab-content">
                    <div class="config-section">
                        <h3>📊 Configuration Matomo Analytics</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_config">
                            <input type="hidden" name="section" value="matomo">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="matomo_url">URL Analytics</label>
                                    <input type="url" id="matomo_url" name="config[analytics_url]" 
                                           value="<?php echo htmlspecialchars($config['matomo']['analytics_url'] ?? ''); ?>"
                                           placeholder="https://analytics.votre-site.com">
                                </div>
                                <div class="form-group">
                                    <label for="matomo_shared_secret">Shared Secret</label>
                                    <input type="password" id="matomo_shared_secret" name="config[shared_secret]" 
                                           value="<?php echo htmlspecialchars($config['matomo']['shared_secret'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row full">
                                <div class="form-group">
                                    <label for="matomo_master_token">Master Token</label>
                                    <input type="password" id="matomo_master_token" name="config[master_token]" 
                                           value="<?php echo htmlspecialchars($config['matomo']['master_token'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn">Sauvegarder</button>
                            <button type="button" class="btn btn-test" onclick="testConnection('matomo')">Tester la connexion</button>
                        </form>
                    </div>
                </div>
                
                <!-- Onglet OAuth -->
                <div id="oauth" class="tab-content">
                    <div class="config-section">
                        <h3>🔐 Configuration OAuth Proxy</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_config">
                            <input type="hidden" name="section" value="oauth">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="oauth_proxy_url">URL Proxy</label>
                                    <input type="url" id="oauth_proxy_url" name="config[proxy_url]" 
                                           value="<?php echo htmlspecialchars($config['oauth']['proxy_url'] ?? ''); ?>"
                                           placeholder="https://oauth-proxy.votre-site.com">
                                </div>
                                <div class="form-group">
                                    <label for="oauth_client_id">Client ID</label>
                                    <input type="text" id="oauth_client_id" name="config[client_id]" 
                                           value="<?php echo htmlspecialchars($config['oauth']['client_id'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row full">
                                <div class="form-group">
                                    <label for="oauth_client_secret">Client Secret</label>
                                    <input type="password" id="oauth_client_secret" name="config[client_secret]" 
                                           value="<?php echo htmlspecialchars($config['oauth']['client_secret'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn">Sauvegarder</button>
                            <button type="button" class="btn btn-test" onclick="testConnection('oauth')">Tester la connexion</button>
                        </form>
                    </div>
                </div>
                
                <!-- Onglet Sécurité -->
                <div id="security" class="tab-content">
                    <div class="config-section">
                        <h3>🛡️ Configuration Sécurité</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_config">
                            <input type="hidden" name="section" value="security">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="plugin_api_key">Clé API Plugin</label>
                                    <input type="text" id="plugin_api_key" name="config[plugin_api_key]" 
                                           value="<?php echo htmlspecialchars($config['security']['plugin_api_key'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <div class="checkbox-group">
                                        <input type="checkbox" id="require_https" name="config[require_https]" 
                                               <?php echo ($config['security']['require_https'] ?? true) ? 'checked' : ''; ?>>
                                        <label for="require_https">Exiger HTTPS</label>
                                    </div>
                                    <div class="checkbox-group">
                                        <input type="checkbox" id="log_requests" name="config[log_requests]" 
                                               <?php echo ($config['security']['log_requests'] ?? true) ? 'checked' : ''; ?>>
                                        <label for="log_requests">Logger les requêtes</label>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="requests_per_hour">Requêtes par heure</label>
                                    <input type="number" id="requests_per_hour" name="config[rate_limit][requests_per_hour]" 
                                           value="<?php echo $config['security']['rate_limit']['requests_per_hour'] ?? 100; ?>"
                                           min="1">
                                </div>
                                <div class="form-group">
                                    <label for="requests_per_minute">Requêtes par minute</label>
                                    <input type="number" id="requests_per_minute" name="config[rate_limit][requests_per_minute]" 
                                           value="<?php echo $config['security']['rate_limit']['requests_per_minute'] ?? 10; ?>"
                                           min="1">
                                </div>
                            </div>
                            
                            <div class="form-row full">
                                <div class="form-group">
                                    <label for="allowed_domains">Domaines autorisés (un par ligne)</label>
                                    <textarea id="allowed_domains" name="config[allowed_domains]" 
                                              placeholder="exemple.com&#10;*.exemple.com&#10;sous-domaine.exemple.com"><?php 
                                        echo htmlspecialchars(implode("\n", $config['security']['allowed_domains'] ?? [])); 
                                    ?></textarea>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn">Sauvegarder</button>
                        </form>
                    </div>
                </div>
                
                <!-- Onglet Administration -->
                <div id="admin" class="tab-content">
                    <div class="config-section">
                        <h3>👤 Configuration Administration</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="update_config">
                            <input type="hidden" name="section" value="admin">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="admin_username">Nom d'utilisateur</label>
                                    <input type="text" id="admin_username" name="config[username]" 
                                           value="<?php echo htmlspecialchars($config['admin']['username'] ?? 'admin'); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="session_timeout">Timeout session (secondes)</label>
                                    <input type="number" id="session_timeout" name="config[session_timeout]" 
                                           value="<?php echo $config['admin']['session_timeout'] ?? 3600; ?>"
                                           min="300" max="86400">
                                </div>
                            </div>
                            
                            <div class="form-row full">
                                <div class="form-group">
                                    <label for="admin_password">Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                                    <input type="password" id="admin_password" name="config[password]" 
                                           placeholder="Minimum 8 caractères">
                                </div>
                            </div>
                            
                            <button type="submit" class="btn">Sauvegarder</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function showTab(tabName) {
            // Masquer tous les contenus d'onglets
            const contents = document.querySelectorAll('.tab-content');
            contents.forEach(content => content.classList.remove('active'));
            
            // Désactiver tous les onglets
            const tabs = document.querySelectorAll('.tab');
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Activer l'onglet et le contenu sélectionnés
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
        
        function testConnection(section) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'test_connection';
            
            const sectionInput = document.createElement('input');
            sectionInput.type = 'hidden';
            sectionInput.name = 'section';
            sectionInput.value = section;
            
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = '<?php echo $csrf_token; ?>';
            
            form.appendChild(actionInput);
            form.appendChild(sectionInput);
            form.appendChild(csrfInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</body>
</html>