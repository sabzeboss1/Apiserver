# Déploiement Apache - Boss SEO API

## 1. Prérequis VPS
```bash
# Ubuntu/Debian
sudo apt update
sudo apt install apache2 php8.1 php8.1-fpm php8.1-curl php8.1-json
sudo a2enmod rewrite ssl headers deflate expires
```

## 2. Upload des fichiers
```bash
# Créer le dossier
sudo mkdir -p /var/www/boss-seo-api

# Copier tous les fichiers du dossier api-server
scp -r api-server/* user@votre-vps:/var/www/boss-seo-api/

# Permissions
sudo chown -R www-data:www-data /var/www/boss-seo-api
sudo chmod -R 755 /var/www/boss-seo-api
sudo chmod 600 /var/www/boss-seo-api/config.php
```

## 3. Configuration Apache
```bash
# Copier la config VirtualHost
sudo cp /var/www/boss-seo-api/apache-vhost.conf /etc/apache2/sites-available/boss-seo-api.conf

# Activer le site
sudo a2ensite boss-seo-api.conf
sudo systemctl reload apache2
```

## 4. SSL (Let's Encrypt)
```bash
sudo apt install certbot python3-certbot-apache
sudo certbot --apache -d api.bossseo.net
```

## 5. Test
```bash
curl https://api.bossseo.net/test
curl "https://api.bossseo.net/config/full?api_key=boss_seo_api_v1_2024"
```

## 6. Logs
```bash
# Logs Apache
sudo tail -f /var/log/apache2/boss-seo-api_error.log

# Logs API
sudo tail -f /var/www/boss-seo-api/logs/security.log
```

## Configuration DNS
```
A    api.bossseo.net    IP_DE_VOTRE_VPS
```

C'est tout ! L'API est prête.