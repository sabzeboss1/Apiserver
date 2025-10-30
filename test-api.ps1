# Script de test pour l'API sécurisée Boss SEO
# Teste tous les endpoints avec différents scénarios

$baseUrl = "http://localhost:8080"
$validApiKey = "boss_seo_api_v1_2024"
$invalidApiKey = "invalid_key"

Write-Host "=== Test de l'API Boss SEO ===" -ForegroundColor Green
Write-Host ""

# Test 1: Endpoint /test (sans API key requise)
Write-Host "1. Test de l'endpoint /test..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/test" -Method GET
    Write-Host "   ✅ Status: $($response.StatusCode)" -ForegroundColor Green
    $content = $response.Content | ConvertFrom-Json
    Write-Host "   ✅ Message: $($content.message)" -ForegroundColor Green
} catch {
    Write-Host "   ❌ Erreur: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Test 2: Configuration complète avec API key valide
Write-Host "2. Test /config/full avec API key valide..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/config/full?api_key=$validApiKey" -Method GET
    Write-Host "   ✅ Status: $($response.StatusCode)" -ForegroundColor Green
    $content = $response.Content | ConvertFrom-Json
    Write-Host "   ✅ Version: $($content.version)" -ForegroundColor Green
    Write-Host "   ✅ Matomo URL: $($content.matomo.analytics_url)" -ForegroundColor Green
    Write-Host "   ✅ OAuth Proxy: $($content.oauth.proxy_url)" -ForegroundColor Green
} catch {
    Write-Host "   ❌ Erreur: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Test 3: Configuration Matomo
Write-Host "3. Test /config/matomo avec API key valide..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/config/matomo?api_key=$validApiKey" -Method GET
    Write-Host "   ✅ Status: $($response.StatusCode)" -ForegroundColor Green
    $content = $response.Content | ConvertFrom-Json
    Write-Host "   ✅ Analytics URL: $($content.analytics_url)" -ForegroundColor Green
    Write-Host "   ✅ Master Token: $($content.master_token.Substring(0,10))..." -ForegroundColor Green
} catch {
    Write-Host "   ❌ Erreur: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Test 4: Configuration OAuth
Write-Host "4. Test /config/oauth avec API key valide..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/config/oauth?api_key=$validApiKey" -Method GET
    Write-Host "   ✅ Status: $($response.StatusCode)" -ForegroundColor Green
    $content = $response.Content | ConvertFrom-Json
    Write-Host "   ✅ Proxy URL: $($content.proxy_url)" -ForegroundColor Green
    Write-Host "   ✅ Client ID: $($content.client_id)" -ForegroundColor Green
} catch {
    Write-Host "   ❌ Erreur: $($_.Exception.Message)" -ForegroundColor Red
}
Write-Host ""

# Test 5: Sécurité - API key invalide
Write-Host "5. Test de sécurité avec API key invalide..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/config/full?api_key=$invalidApiKey" -Method GET
    Write-Host "   ❌ Erreur: La sécurité n'a pas bloqué l'accès!" -ForegroundColor Red
} catch {
    if ($_.Exception.Response.StatusCode -eq 401) {
        Write-Host "   ✅ Sécurité OK: Accès refusé (401)" -ForegroundColor Green
    } else {
        Write-Host "   ❌ Erreur inattendue: $($_.Exception.Message)" -ForegroundColor Red
    }
}
Write-Host ""

# Test 6: Sécurité - Sans API key
Write-Host "6. Test de sécurité sans API key..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/config/full" -Method GET
    Write-Host "   ❌ Erreur: La sécurité n'a pas bloqué l'accès!" -ForegroundColor Red
} catch {
    if ($_.Exception.Response.StatusCode -eq 401) {
        Write-Host "   ✅ Sécurité OK: Accès refusé (401)" -ForegroundColor Green
    } else {
        Write-Host "   ❌ Erreur inattendue: $($_.Exception.Message)" -ForegroundColor Red
    }
}
Write-Host ""

# Test 7: Endpoint inexistant
Write-Host "7. Test endpoint inexistant..." -ForegroundColor Yellow
try {
    $response = Invoke-WebRequest -Uri "$baseUrl/nonexistent?api_key=$validApiKey" -Method GET
    Write-Host "   ❌ Erreur: Endpoint inexistant a répondu!" -ForegroundColor Red
} catch {
    if ($_.Exception.Response.StatusCode -eq 404) {
        Write-Host "   ✅ 404 OK: Endpoint inexistant correctement géré" -ForegroundColor Green
    } else {
        Write-Host "   ❌ Erreur inattendue: $($_.Exception.Message)" -ForegroundColor Red
    }
}
Write-Host ""

Write-Host "=== Tests terminés ===" -ForegroundColor Green