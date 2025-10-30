# API Sécurisée Boss SEO

Cette API fournit un accès sécurisé aux configurations sensibles du plugin Boss SEO, remplaçant l'utilisation de Firebase et GitHub Gist.

## 🚀 Démarrage Rapide

### Démarrer le serveur
```bash
cd api-server
php -S localhost:8080
```

### Tester l'API
```bash
# Exécuter tous les tests
.\test-api.ps1

# Test manuel
curl "http://localhost:8080/config/full?api_key=boss_seo_api_v1_2024"
```

## 🔐 Authentification

L'API utilise une clé API pour l'authentification :
- **Clé API** : `boss_seo_api_v1_2024`
- **Paramètre** : `api_key` (query parameter)
- **Exemple** : `?api_key=boss_seo_api_v1_2024`

## 📋 Endpoints Disponibles

### Endpoints Publics (sans authentification)
- `GET /test` - Test de connectivité
- `GET /health` - Statut de santé de l'API
- `GET /status` - Statut détaillé du système

### Endpoints Sécurisés (authentification requise)

#### Configuration Complète
```
GET /config/full?api_key=boss_seo_api_v1_2024
```
Retourne toutes les configurations (Matomo, OAuth, License).

**Réponse :**
```json
{
  "version": "1.0",
  "updated": "2025-10-30T23:36:44+00:00",
  "matomo": {
    "analytics_url": "https://analytics.bossseo.net",
    "master_token": "3bce42f5f65574a6272899be8e6b5238",
    "shared_secret": "2f94bed9482c3c9d3e305b5a967a35b93593a76cc80c9370528d05967ce79bc3"
  },
  "oauth": {
    "proxy_url": "https://oauth-proxy.bossseo.com",
    "client_id": "VOTRE_CLIENT_ID_OAUTH",
    "client_secret": "VOTRE_CLIENT_SECRET_OAUTH"
  },
  "license": {
    "key": "VOTRE_CLE_DE_LICENCE",
    "status": "active",
    "expires": "2025-12-31"
  },
  "_meta": {
    "timestamp": "2025-10-30T23:36:44+00:00",
    "version": "1.0.0",
    "request_id": "req_67234abc123def"
  }
}
```

#### Configuration Matomo
```
GET /config/matomo?api_key=boss_seo_api_v1_2024
```
Retourne uniquement la configuration Matomo Analytics.

#### Configuration OAuth
```
GET /config/oauth?api_key=boss_seo_api_v1_2024
```
Retourne uniquement la configuration OAuth Proxy.

## 🛡️ Sécurité

### Fonctionnalités de Sécurité
- ✅ **Authentification par API Key**
- ✅ **Validation de domaine**
- ✅ **Rate limiting**
- ✅ **Logging des requêtes**
- ✅ **Headers de sécurité HTTP**
- ✅ **Validation des entrées**

### Headers de Sécurité
```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
```

### Codes de Réponse
- `200` - Succès
- `401` - API Key manquante ou invalide
- `404` - Endpoint non trouvé
- `405` - Méthode HTTP non autorisée
- `429` - Rate limit dépassé
- `500` - Erreur interne du serveur

## 📁 Structure du Projet

```
api-server/
├── index.php              # Point d'entrée principal
├── config/
│   └── config.php         # Configuration sécurisée
├── classes/
│   ├── ApiRouter.php      # Routeur principal
│   ├── SecurityManager.php # Gestion de la sécurité
│   └── SecureConfigManager.php # Gestionnaire de configuration
├── logs/
│   ├── security.log       # Logs de sécurité
│   └── requests.log       # Logs des requêtes
├── test-api.ps1          # Script de test complet
└── README.md             # Cette documentation
```

## 🔧 Configuration

### Fichier de Configuration
Le fichier `config/config.php` contient :
- Paramètres de l'application
- Configuration de sécurité
- Configurations Matomo, OAuth et License
- Paramètres de logging

### Variables d'Environnement
- `DEBUG` - Mode debug (true/false)
- `LOG_LEVEL` - Niveau de logging (debug, info, warning, error)

## 🧪 Tests

### Script de Test Automatisé
```bash
.\test-api.ps1
```

Le script teste :
1. ✅ Endpoint public `/test`
2. ✅ Configuration complète avec API key valide
3. ✅ Configuration Matomo
4. ✅ Configuration OAuth
5. ✅ Sécurité avec API key invalide
6. ✅ Sécurité sans API key
7. ✅ Gestion des endpoints inexistants

### Tests Manuels
```bash
# Test de connectivité
curl "http://localhost:8080/test"

# Test avec API key valide
curl "http://localhost:8080/config/full?api_key=boss_seo_api_v1_2024"

# Test de sécurité (doit retourner 401)
curl "http://localhost:8080/config/full?api_key=invalid"
```

## 📊 Monitoring et Logs

### Logs de Sécurité
```bash
tail -f logs/security.log
```

### Logs des Requêtes
```bash
tail -f logs/requests.log
```

### Logs du Serveur PHP
Les logs du serveur de développement PHP affichent :
- Requêtes reçues
- Codes de réponse
- Erreurs PHP

## 🔄 Migration depuis Firebase/Gist

Cette API remplace complètement :
- ❌ Firebase Realtime Database
- ❌ GitHub Gist
- ❌ Stockage externe non sécurisé

Avantages :
- ✅ **Sécurité renforcée** - Authentification et validation
- ✅ **Performance** - Accès local, pas de latence réseau
- ✅ **Fiabilité** - Pas de dépendance externe
- ✅ **Contrôle total** - Configuration et monitoring complets
- ✅ **Conformité** - Respect des standards de sécurité

## 🚀 Déploiement en Production

### Prérequis
- PHP 7.4+
- Serveur web (Apache/Nginx)
- HTTPS obligatoire
- Certificat SSL valide

### Configuration Production
1. Désactiver le mode debug
2. Configurer les logs rotatifs
3. Mettre en place le monitoring
4. Configurer les sauvegardes
5. Tester la haute disponibilité

### Sécurité Production
- Changer l'API key par défaut
- Configurer le rate limiting strict
- Activer tous les logs de sécurité
- Mettre en place l'alerting
- Audit de sécurité régulier

---

**Version :** 1.0.0  
**Dernière mise à jour :** 30 octobre 2025  
**Auteur :** Boss SEO Team