<?php
/**
 * Script de diagnostic de connectivité pour le plugin IA Auto Comment - Version complète
 * 
 * Ce script teste la connectivité vers deepthinksoftware.eu en utilisant 
 * différentes méthodes et permet de générer un rapport complet.
 */

// Prévention basique des timeouts du script
set_time_limit(120); // 2 minutes maximum
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Traitement du téléchargement de fichier
$upload_message = '';
if (isset($_FILES['bypass_key']) && $_FILES['bypass_key']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = __DIR__; // Répertoire du script actuel
    $upload_file = $upload_dir . '/licence_bypass_key.php';
    
    // Vérifier si le fichier est bien un fichier PHP
    $file_type = mime_content_type($_FILES['bypass_key']['tmp_name']);
    if ($file_type === 'text/x-php' || $file_type === 'text/plain') {
        if (move_uploaded_file($_FILES['bypass_key']['tmp_name'], $upload_file)) {
            $upload_message = '<div class="success">Le fichier de clé de contournement a été téléchargé avec succès.</div>';
        } else {
            $upload_message = '<div class="error">Erreur lors du téléchargement du fichier.</div>';
        }
    } else {
        $upload_message = '<div class="error">Type de fichier non autorisé. Seuls les fichiers PHP sont acceptés.</div>';
    }
}

// Fonction pour afficher un message et forcer l'envoi au navigateur
function echo_flush($message) {
    echo $message;
    echo str_pad('', 4096) . "\n";
    ob_flush();
    flush();
}

function getIp() {
    $ip = file_get_contents('https://api.ipify.org');
    return $ip;
}

// Capture du contenu pour l'email et le presse-papier
ob_start();

// En-tête HTML
echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnostic de Connectivité IA Auto Comment</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 20px; }
        h1, h2, h3 { color: #2c3e50; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; overflow-x: auto; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .warning { color: orange; font-weight: bold; }
        .test-section { margin-bottom: 30px; border: 1px solid #ddd; padding: 15px; border-radius: 5px; }
        table { border-collapse: collapse; width: 100%; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .results-container { max-height: 300px; overflow-y: auto; }
        .action-buttons {
            position: fixed;
            top: 10px;
            right: 10px;
            background: #fff;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        .copy-btn, .email-btn, .upload-btn { 
            background: #4CAF50; 
            color: white; 
            border: none; 
            padding: 10px 15px; 
            border-radius: 4px; 
            cursor: pointer; 
            margin: 5px; 
            display: block;
            width: 200px;
            text-align: center;
        }
        .email-btn {
            background: #2196F3;
        }
        .upload-btn {
            background: #FF9800;
        }
        .copy-btn:hover { background: #45a049; }
        .email-btn:hover { background: #0b7dda; }
        .upload-btn:hover { background: #e68a00; }
        .upload-form {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #fff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.3);
            z-index: 1001;
        }
        .recommendations { background: #e7f3fe; padding: 15px; border-left: 5px solid #2196F3; }
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }
        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            cursor: pointer;
            font-size: 20px;
        }
    </style>
</head>
<body>
    <div class="action-buttons">
        <button id="copy-btn" class="copy-btn">Copier le rapport</button>
        <button id="email-btn" class="email-btn">Envoyer par email</button>
        <button id="upload-btn" class="upload-btn">Déposer une clé de contournement</button>
    </div>
    
    <div class="overlay" id="overlay"></div>
    
    <div class="upload-form" id="upload-form">
        <span class="close-btn" id="close-upload">&times;</span>
        <h3>Déposer une clé de contournement</h3>
        <p>Ce fichier permettra de contourner la vérification cURL pour les utilisateurs rencontrant des problèmes de connectivité.</p>
        <form method="post" enctype="multipart/form-data">
            <input type="file" name="bypass_key" required>
            <button type="submit" class="upload-btn" style="width: auto; margin-top: 10px;">Télécharger</button>
        </form>
    </div>
    
    <h1>Diagnostic de Connectivité IA Auto Comment</h1>';

// Afficher le message de téléchargement s'il y en a un
if (!empty($upload_message)) {
    echo $upload_message;
}

echo_flush('<div id="results">');

// Configuration des tests
$target_domain = 'deepthinksoftware.eu';
$target_url = 'https://deepthinksoftware.eu/wp-json/dts-licence/v1/verify';
$curl_timeouts = [5, 10, 20]; // Tester différentes valeurs de timeout (réduites)

// Services de référence pour comparaison
$reference_services = [
    'Google' => 'https://www.google.com',
    'WordPress.org' => 'https://api.wordpress.org/stats/wordpress/1.0/',
    'Cloudflare' => 'https://www.cloudflare.com',
    'HTTPBin' => 'https://httpbin.org/get'
];

// Informations sur l'environnement
echo_flush('<div class="test-section">
<h2>Informations Serveur</h2>
<p>Collecte d\'informations sur le serveur...</p>');

$server_info = [
    'date' => date('Y-m-d H:i:s'),
    'php_version' => phpversion(),
    'os' => php_uname(),
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Non disponible',
    'server_name' => $_SERVER['SERVER_NAME'] ?? gethostname(),
    'server_ip' => $_SERVER['SERVER_ADDR'] ?? getHostByName(getHostName()),
    'curl_version' => function_exists('curl_version') ? curl_version() : 'Non disponible',
    'hosting_provider' => 'OVH (présumé)',
];

$server_info_html = "<table>";
foreach ($server_info as $key => $value) {
    if ($key === 'curl_version' && is_array($value)) {
        $curl_info = "Version: {$value['version']}, SSL Version: {$value['ssl_version']}";
        $server_info_html .= "<tr><td><strong>$key</strong></td><td>$curl_info</td></tr>";
    } else {
        $server_info_html .= "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
    }
}
$server_info_html .= "</table>";
echo_flush($server_info_html);
echo_flush('</div>');

// Informations de Configuration PHP
echo_flush('<div class="test-section">
<h2>Configuration PHP</h2>
<p>Vérification des paramètres PHP...</p>');

$php_config = [
    'allow_url_fopen' => ini_get('allow_url_fopen') ? 'Activé' : 'Désactivé',
    'curl.cainfo' => ini_get('curl.cainfo') ?: 'Non défini',
    'openssl.cafile' => ini_get('openssl.cafile') ?: 'Non défini',
    'openssl.capath' => ini_get('openssl.capath') ?: 'Non défini',
    'default_socket_timeout' => ini_get('default_socket_timeout') ?: 'Non défini',
    'max_execution_time' => ini_get('max_execution_time') ?: 'Non défini',
    'open_basedir' => ini_get('open_basedir') ?: 'Non défini',
    'disable_functions' => ini_get('disable_functions') ?: 'Aucune fonction désactivée',
];

$php_config_html = "<table>";
foreach ($php_config as $key => $value) {
    $php_config_html .= "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
}
$php_config_html .= "</table>";
echo_flush($php_config_html);
echo_flush('</div>');

// Vérifier les détails d'une potentielle restriction par IP
echo_flush('<div class="test-section">
<h2>Vérification IP</h2>
<p>Adresse IP publique : ' . getIp().'</p>
<p>Vérification de l\'adresse IP sortante...</p>');

// Test avec ipinfo.io pour identifier l'IP sortante
$ip_check_url = 'https://ipinfo.io/json';
$ip_test = test_curl_connection($ip_check_url, 10);

if ($ip_test['success']) {
    $ip_data = json_decode($ip_test['response'], true);
    
    echo_flush("<p class='success'>✅ Vérification de l'IP réussie</p>");
    echo_flush("<table>");
    
    if (is_array($ip_data)) {
        foreach ($ip_data as $key => $value) {
            if (is_string($value)) {  // Exclure les valeurs complexes
                echo_flush("<tr><td><strong>$key</strong></td><td>$value</td></tr>");
            }
        }
    }
    
    echo_flush("</table>");
    
    // Si nous avons l'IP, la montrer spécifiquement
    if (isset($ip_data['ip'])) {
        echo_flush("<p><strong>Adresse IP sortante</strong>: {$ip_data['ip']}</p>");
        echo_flush("<p>Cette adresse IP pourrait être bloquée par le serveur deepthinksoftware.eu.</p>");
    }
} else {
    echo_flush("<p class='error'>❌ Impossible de vérifier l'IP sortante: {$ip_test['error']}</p>");
}

echo_flush('</div>');

// Tests cURL vers services de référence
echo_flush('<div class="test-section">
<h2>Tests de Comparaison</h2>
<p>Test de connectivité vers différents services de référence pour comparaison...</p>');

$reference_results = "<table>
<tr>
    <th>Service</th>
    <th>URL</th>
    <th>Résultat</th>
    <th>Temps (s)</th>
    <th>Détails</th>
</tr>";

foreach ($reference_services as $service_name => $service_url) {
    echo_flush("<p>Test de connexion vers $service_name...</p>");
    
    $ref_test = test_curl_connection($service_url, 10);
    
    $status_class = $ref_test['success'] ? 'success' : 'error';
    $status_icon = $ref_test['success'] ? '✅' : '❌';
    $status_text = $ref_test['success'] ? 'Réussi' : 'Échoué';
    $time = $ref_test['success'] ? $ref_test['stats']['total_time'] : 'N/A';
    $details = $ref_test['success'] ? "Code HTTP: " . $ref_test['status_code'] : $ref_test['error'];
    
    $reference_results .= "<tr>
        <td>$service_name</td>
        <td>$service_url</td>
        <td class='$status_class'>$status_icon $status_text</td>
        <td>$time</td>
        <td>$details</td>
    </tr>";
}

$reference_results .= "</table>";

// Afficher un message global basé sur les résultats
$all_reference_success = true;
foreach ($reference_services as $service_name => $service_url) {
    $ref_test = test_curl_connection($service_url, 10);
    if (!$ref_test['success']) {
        $all_reference_success = false;
        break;
    }
}

if ($all_reference_success) {
    $reference_results .= "<p class='success'><strong>Conclusion</strong>: Tous les services de référence sont accessibles. Le problème semble être spécifique à deepthinksoftware.eu.</p>";
} else {
    $reference_results .= "<p class='error'><strong>Conclusion</strong>: Certains services de référence ne sont pas accessibles. Il semble y avoir un problème général de connectivité sortante.</p>";
}

echo_flush($reference_results);
echo_flush('</div>');

// Test DNS
echo_flush('<div class="test-section">
<h2>Tests DNS</h2>
<p>Exécution des tests DNS...</p>');

$dns_results = "";
$dns_status = "success";

// Méthode 1: gethostbyname
$ip_address = gethostbyname($target_domain);
if ($ip_address === $target_domain) {
    $dns_results .= "<p class='error'>❌ Échec de la résolution DNS via gethostbyname(). Impossible de résoudre $target_domain</p>";
    $dns_status = "error";
} else {
    $dns_results .= "<p class='success'>✅ Résolution DNS via gethostbyname() réussie: $target_domain -> $ip_address</p>";
}

// Méthode 2: checkdnsrr
if (function_exists('checkdnsrr')) {
    $dns_check = checkdnsrr($target_domain, 'A');
    if ($dns_check) {
        $dns_results .= "<p class='success'>✅ Le domaine $target_domain possède des enregistrements DNS valides.</p>";
    } else {
        $dns_results .= "<p class='error'>❌ Le domaine $target_domain ne possède pas d'enregistrements DNS valides.</p>";
        $dns_status = "error";
    }
} else {
    $dns_results .= "<p class='warning'>⚠️ La fonction checkdnsrr() n'est pas disponible sur ce serveur.</p>";
}

// Méthode 3: dns_get_record (si disponible)
if (function_exists('dns_get_record')) {
    $dns_records = @dns_get_record($target_domain, DNS_A);
    if ($dns_records && count($dns_records) > 0) {
        $dns_results .= "<p class='success'>✅ Enregistrements DNS trouvés:</p><pre>";
        foreach ($dns_records as $record) {
            $dns_results .= "{$record['host']} -> {$record['ip']}\n";
        }
        $dns_results .= "</pre>";
    } else {
        $dns_results .= "<p class='error'>❌ Aucun enregistrement DNS A trouvé pour $target_domain.</p>";
        $dns_status = "error";
    }
} else {
    $dns_results .= "<p class='warning'>⚠️ La fonction dns_get_record() n'est pas disponible sur ce serveur.</p>";
}

echo_flush($dns_results);
echo_flush('</div>');

// Tests cURL
echo_flush('<div class="test-section">
<h2>Tests cURL</h2>
<p>Exécution des tests de connectivité cURL...</p>');

$curl_results = "";
$curl_status = "success";
$curl_details = [];

// Tester différentes valeurs de timeout
foreach ($curl_timeouts as $timeout) {
    echo_flush("<p>Test avec timeout=$timeout secondes...</p>");
    
    $curl_test = test_curl_connection($target_url, $timeout);
    $curl_details[$timeout] = $curl_test;
    
    if ($curl_test['success']) {
        $curl_results .= "<p class='success'>✅ Test cURL avec timeout={$timeout}s réussi en {$curl_test['stats']['total_time']}s</p>";
    } else {
        $curl_results .= "<p class='error'>❌ Test cURL avec timeout={$timeout}s échoué: {$curl_test['error']}</p>";
        $curl_status = "error";
    }
}

// Afficher les détails du dernier test cURL (avec le timeout le plus élevé)
$last_curl_test = end($curl_details);
$curl_results .= "<h3>Détails du dernier test cURL (timeout={$curl_timeouts[count($curl_timeouts)-1]}s)</h3>";

if ($last_curl_test['success']) {
    $curl_results .= "<p>Statistiques de la connexion:</p>";
    $curl_results .= "<table>";
    foreach ($last_curl_test['stats'] as $key => $value) {
        $curl_results .= "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
    }
    $curl_results .= "</table>";
    
    if (!empty($last_curl_test['response'])) {
        $curl_results .= "<p>Début de la réponse: (tronquée si longue)</p>";
        $curl_results .= "<pre>" . (strlen($last_curl_test['response']) > 300 ? substr($last_curl_test['response'], 0, 300) . "..." : $last_curl_test['response']) . "</pre>";
    }
    
    if (!empty($last_curl_test['headers'])) {
        $curl_results .= "<p>En-têtes de la réponse:</p>";
        $curl_results .= "<pre>" . $last_curl_test['headers'] . "</pre>";
    }
} else {
    $curl_results .= "<p>Détails de l'erreur:</p>";
    $curl_results .= "<pre>{$last_curl_test['error']}</pre>";
    
    if (!empty($last_curl_test['stats'])) {
        $curl_results .= "<p>Statistiques disponibles:</p>";
        $curl_results .= "<table>";
        foreach ($last_curl_test['stats'] as $key => $value) {
            $curl_results .= "<tr><td><strong>$key</strong></td><td>$value</td></tr>";
        }
        $curl_results .= "</table>";
    }
}

echo_flush($curl_results);
echo_flush('</div>');

// Tests socket
echo_flush('<div class="test-section">
<h2>Tests Socket</h2>
<p>Exécution des tests de connexion socket...</p>');

// Test socket direct
$socket_test = test_socket_connection($target_domain, 443, 10);
if ($socket_test['success']) {
    echo_flush("<p class='success'>✅ Connexion socket réussie en {$socket_test['time']}s</p>");
} else {
    echo_flush("<p class='error'>❌ Échec de la connexion socket: {$socket_test['error']}</p>");
}

echo_flush('</div>');

// Tests cURL Avancés
echo_flush('<div class="test-section">
<h2>Tests cURL Avancés</h2>
<p>Test de connexion avec différentes configurations cURL...</p>');

// Test 1: cURL avec User-Agent de navigateur
echo_flush("<h3>Test #1: cURL avec User-Agent de navigateur</h3>");
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $target_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 20,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0.4472.124 Safari/537.36',
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$errno = curl_errno($ch);
$status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$total_time = round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 3);
curl_close($ch);

if ($errno === 0) {
    echo_flush("<p class='success'>✅ Test réussi en {$total_time}s</p>");
    echo_flush("<p>Code de statut: $status_code</p>");
    echo_flush("<p>Réponse: " . (strlen($response) > 300 ? substr($response, 0, 300) . "..." : $response) . "</p>");
} else {
    echo_flush("<p class='error'>❌ Test échoué: $error</p>");
}

// Test 2: cURL avec SSL vérifié désactivé
echo_flush("<h3>Test #2: cURL avec SSL vérifié désactivé</h3>");
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $target_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 20,
    CURLOPT_USERAGENT => 'IA-Auto-Comment-Diagnostic/1.0',
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$errno = curl_errno($ch);
$status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$total_time = round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 3);
curl_close($ch);

if ($errno === 0) {
    echo_flush("<p class='success'>✅ Test réussi en {$total_time}s</p>");
    echo_flush("<p>Code de statut: $status_code</p>");
    echo_flush("<p>Réponse: " . (strlen($response) > 300 ? substr($response, 0, 300) . "..." : $response) . "</p>");
} else {
    echo_flush("<p class='error'>❌ Test échoué: $error</p>");
}

// Test 3: cURL avec User-Agent de navigateur ET SSL vérifié désactivé
echo_flush("<h3>Test #3: cURL avec User-Agent de navigateur ET SSL vérifié désactivé</h3>");
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $target_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_CONNECTTIMEOUT => 20,
    CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0.4472.124 Safari/537.36',
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS => 5,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => 0,
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$errno = curl_errno($ch);
$status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$total_time = round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 3);
curl_close($ch);

if ($errno === 0) {
    echo_flush("<p class='success'>✅ Test réussi en {$total_time}s</p>");
    echo_flush("<p>Code de statut: $status_code</p>");
    echo_flush("<p>Réponse: " . (strlen($response) > 300 ? substr($response, 0, 300) . "..." : $response) . "</p>");
} else {
    echo_flush("<p class='error'>❌ Test échoué: $error</p>");
}

// Test 4: Méthode alternative avec file_get_contents
echo_flush("<h3>Test #4: Alternative avec file_get_contents</h3>");
$context = stream_context_create([
    'http' => [
        'timeout' => 20,
        'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/91.0.4472.124 Safari/537.36\r\n"
    ],
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false
    ]
]);

$start_time = microtime(true);
$response = @file_get_contents($target_url, false, $context);
$total_time = round(microtime(true) - $start_time, 3);

if ($response !== false) {
    echo_flush("<p class='success'>✅ Test réussi en {$total_time}s</p>");
    echo_flush("<p>Réponse: " . (strlen($response) > 300 ? substr($response, 0, 300) . "..." : $response) . "</p>");
} else {
    echo_flush("<p class='error'>❌ Test échoué: Erreur avec file_get_contents</p>");
}

echo_flush('</div>');

// Simulation de vérification de licence
echo_flush('<div class="test-section">
<h2>Simulation de Vérification de Licence</h2>
<p>Simulation exacte de la requête de vérification utilisée par le plugin...</p>');

$licence_check_test = simulate_licence_check($target_domain);

if ($licence_check_test['success']) {
    echo_flush("<p class='success'>✅ Vérification de licence simulée réussie en {$licence_check_test['stats']['total_time']}s</p>");
    echo_flush("<pre>" . (strlen($licence_check_test['response']) > 300 ? substr($licence_check_test['response'], 0, 300) . "..." : $licence_check_test['response']) . "</pre>");
} else {
    echo_flush("<p class='error'>❌ Vérification de licence simulée échouée: {$licence_check_test['error']}</p>");
}

echo_flush('</div>');

// Vérifier si une clé de contournement existe déjà
$bypass_key_exists = file_exists(__DIR__ . '/licence_bypass_key.php');
if ($bypass_key_exists) {
    echo_flush('<div class="test-section">
    <h2>Clé de contournement</h2>
    <p class="success">✅ Une clé de contournement est installée et disponible pour le plugin.</p>
    </div>');
}

// Recommandations
echo_flush('<div class="test-section">
<h2>Recommandations</h2>');

echo_flush('<div class="recommendations">');
echo_flush('<h3>Recommandations basées sur les tests</h3>');

$recommendations = "<ul>";
// Déterminer les recommandations en fonction des résultats des tests
if ($dns_status === "error") {
    $recommendations .= "<li><strong>Problème DNS détecté</strong>: Vérifiez la configuration DNS de votre serveur. Vous pourriez avoir besoin de configurer des serveurs DNS alternatifs.</li>";
}

// Si cURL a échoué mais DNS réussi, probablement un problème de pare-feu ou proxy
if ($curl_status === "error" && $dns_status === "success") {
    $recommendations .= "<li><strong>Problème de connexion cURL</strong>: ";
    
    // Vérifier le type d'erreur cURL
    $last_test = end($curl_details);
    if (strpos($last_test['error'], 'timed out') !== false) {
        $recommendations .= "Les connexions expirent. Cela peut être dû à:";
        $recommendations .= "<ul>";
        $recommendations .= "<li>Un pare-feu OVH qui bloque les connexions sortantes</li>";
        $recommendations .= "<li>Un proxy ou une passerelle qui filtre le trafic</li>";
        $recommendations .= "<li>Des problèmes de routage réseau entre votre serveur et notre serveur de licences</li>";
        $recommendations .= "</ul>";
        $recommendations .= "Solutions:";
        $recommendations .= "<ul>";
        $recommendations .= "<li>Contactez le support OVH pour vérifier si des restrictions réseau sont appliquées</li>";
        $recommendations .= "<li>Demandez à OVH de mettre en liste blanche le domaine deepthinksoftware.eu</li>";
        $recommendations .= "<li>Augmentez le timeout dans le code du plugin (dans le fichier ai-auto-comment.php, modifiez 'api_timeout' => 30 à 'api_timeout' => 120)</li>";
        $recommendations .= "</ul>";
    } elseif (strpos($last_test['error'], 'SSL') !== false) {
        $recommendations .= "Problème de vérification SSL. Solutions:";
        $recommendations .= "<ul>";
        $recommendations .= "<li>Mettez à jour le bundle de certificats CA sur votre serveur</li>";
        $recommendations .= "<li>Définissez un chemin valide pour curl.cainfo dans php.ini</li>";
        $recommendations .= "</ul>";
    } else {
        $recommendations .= "Problème de connexion général. Contactez le support OVH avec les résultats de ce test.";
    }
    
    $recommendations .= "</li>";
}

// Socket direct échoue aussi, plus probable un problème de pare-feu
if (!$socket_test['success']) {
    $recommendations .= "<li><strong>Échec des connexions socket</strong>: Cela indique un problème de connectivité de bas niveau, probablement lié à un pare-feu ou une restriction réseau.</li>";
}

if ($bypass_key_exists) {
    $recommendations .= "<li><strong>Solution de contournement active</strong>: Une clé de contournement a été installée. Le plugin devrait maintenant fonctionner en utilisant cette clé au lieu de la vérification en ligne.</li>";
} else {
    $recommendations .= "<li><strong>Solution de contournement temporaire</strong>: La licence est en période de grâce pendant 3 jours. Pour prolonger cette période:";
    $recommendations .= "<ul>";
    $recommendations .= "<li>Modifiez le fichier ai-auto-comment.php</li>";
    $recommendations .= "<li>Cherchez la ligne: <code>define('DEFAULT_GRACE_PERIOD', 3);</code> ou <code>'grace_period' => 3,</code></li>";
    $recommendations .= "<li>Changez la valeur à 30 ou plus pour une période de grâce plus longue en jours</li>";
    $recommendations .= "</ul></li>";
    $recommendations .= "<li><strong>Clé de contournement</strong>: Si disponible, utilisez le bouton 'Déposer une clé de contournement' pour installer une clé qui permettra au plugin de fonctionner sans vérification en ligne.</li>";
}

$recommendations .= "</ul>";
echo_flush($recommendations);
echo_flush('</div>'); // Fin recommendations
echo_flush('</div>'); // Fin test-section

// Test supplémentaire
echo_flush('<div class="test-section">
<h2>Test supplémentaire</h2>
<form method="post" action="">
<p>Testez une URL spécifique avec cURL:</p>
<input type="text" name="custom_url" value="https://api.ipify.org" style="width: 80%;">
<input type="number" name="custom_timeout" value="30" min="1" max="120" placeholder="Timeout (secondes)" style="width: 10%; margin-left: 10px;">
<input type="submit" value="Tester" class="copy-btn" style="margin-top: 10px; width: auto;">
</form>');

// Exécuter le test personnalisé si demandé
if (isset($_POST['custom_url']) && !empty($_POST['custom_url'])) {
    $custom_url = $_POST['custom_url'];
    $custom_timeout = isset($_POST['custom_timeout']) ? intval($_POST['custom_timeout']) : 30;
    
    echo_flush("<h3>Résultat du test personnalisé</h3>");
    echo_flush("<p>URL: $custom_url (Timeout: {$custom_timeout}s)</p>");
    
    $custom_test = test_curl_connection($custom_url, $custom_timeout);
    if ($custom_test['success']) {
        echo_flush("<div class='success'>");
        echo_flush("<p>✅ Test réussi en {$custom_test['stats']['total_time']}s</p>");
        echo_flush("<p>Code de statut: {$custom_test['status_code']}</p>");
        echo_flush("<p>En-têtes de la réponse:</p>");
        echo_flush("<pre>{$custom_test['headers']}</pre>");
        echo_flush("<p>Début de la réponse:</p>");
        echo_flush("<pre>" . (strlen($custom_test['response']) > 500 ? substr($custom_test['response'], 0, 500) . "..." : $custom_test['response']) . "</pre>");
        echo_flush("</div>");
    } else {
        echo_flush("<div class='error'>");
        echo_flush("<p>❌ Test échoué: {$custom_test['error']}</p>");
        if (!empty($custom_test['stats'])) {
            echo_flush("<p>Statistiques disponibles:</p>");
            echo_flush("<table>");
            foreach ($custom_test['stats'] as $key => $value) {
                echo_flush("<tr><td><strong>$key</strong></td><td>$value</td></tr>");
            }
            echo_flush("</table>");
        }
        echo_flush("</div>");
    }
}
echo_flush('</div>');

echo_flush('</div><!-- fin des résultats -->');

// Obtenir tout le contenu pour le copiage
$report_content = ob_get_contents();

// Pied de page avec scripts
echo '
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Bouton de copie
    document.getElementById("copy-btn").addEventListener("click", function() {
        var allContent = document.getElementById("results").innerText;
        
        // Version formatée pour email/presse-papier
        var plainReport = "DIAGNOSTIC DE CONNECTIVITÉ IA AUTO COMMENT\\n";
        plainReport += "=======================================\\n\\n";
        plainReport += "Date du test: ' . date('Y-m-d H:i:s') . '\\n";
        plainReport += "Serveur: ' . $_SERVER['SERVER_NAME'] . '\\n";
        plainReport += "IP: ' . getIp() . '\\n\\n";
        
        plainReport += allContent.replace(/✅/g, "[OK]").replace(/❌/g, "[ERREUR]").replace(/⚠️/g, "[AVERTISSEMENT]");
        
        // Copier dans le presse-papier
        navigator.clipboard.writeText(plainReport).then(function() {
            alert("Le rapport a été copié dans le presse-papier!");
        }, function() {
            alert("Impossible de copier le rapport. Votre navigateur ne prend peut-être pas en charge cette fonctionnalité.");
        });
    });
    
    // Bouton d\'email
    document.getElementById("email-btn").addEventListener("click", function() {
        var allContent = document.getElementById("results").innerText;
        
        // Version formatée pour email
        var plainReport = "DIAGNOSTIC DE CONNECTIVITÉ IA AUTO COMMENT\\n";
        plainReport += "=======================================\\n\\n";
        plainReport += "Date du test: ' . date('Y-m-d H:i:s') . '\\n";
        plainReport += "Serveur: ' . $_SERVER['SERVER_NAME'] . '\\n";
        plainReport += "IP: ' . getIp() . '\\n\\n";
        
        plainReport += allContent.replace(/✅/g, "[OK]").replace(/❌/g, "[ERREUR]").replace(/⚠️/g, "[AVERTISSEMENT]");
        
        // Encoder le contenu pour l\'URL
        var encodedReport = encodeURIComponent(plainReport);
        
        // Ouvrir le client de messagerie
        window.location.href = "mailto:support@deepthinksoftware.eu?subject=Diagnostic de connectivité pour " + 
                               encodeURIComponent(window.location.hostname) + 
                               "&body=" + encodedReport;
    });
    
    // Bouton d\'upload
    document.getElementById("upload-btn").addEventListener("click", function() {
        document.getElementById("overlay").style.display = "block";
        document.getElementById("upload-form").style.display = "block";
    });
    
    // Fermer la popup d\'upload
    document.getElementById("close-upload").addEventListener("click", function() {
        document.getElementById("overlay").style.display = "none";
        document.getElementById("upload-form").style.display = "none";
    });
    
    // Fermer la popup si on clique sur l\'overlay
    document.getElementById("overlay").addEventListener("click", function() {
        document.getElementById("overlay").style.display = "none";
        document.getElementById("upload-form").style.display = "none";
    });
});
</script>
</body>
</html>';

// Fonctions auxiliaires pour les tests

/**
 * Teste une connexion cURL vers une URL
 * 
 * @param string $url L'URL à tester
 * @param int $timeout Timeout en secondes
 * @return array Résultats du test
 */
function test_curl_connection($url, $timeout = 30) {
    if (!function_exists('curl_init')) {
        return [
            'success' => false,
            'error' => 'cURL n\'est pas disponible sur ce serveur',
            'stats' => []
        ];
    }
    
    $ch = curl_init();
    
    // Capturer les en-têtes et le corps de la réponse
    $headers = [];
    $header_callback = function($ch, $header) use (&$headers) {
        $headers[] = trim($header);
        return strlen($header);
    };
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => false,
        CURLOPT_HEADERFUNCTION => $header_callback,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_USERAGENT => 'IA-Auto-Comment-Diagnostic/1.0',
    ]);
    
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $errno = curl_errno($ch);
    $status_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $stats = [
        'total_time' => round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 3),
        'connect_time' => round(curl_getinfo($ch, CURLINFO_CONNECT_TIME), 3),
        'namelookup_time' => round(curl_getinfo($ch, CURLINFO_NAMELOOKUP_TIME), 3),
        'pretransfer_time' => round(curl_getinfo($ch, CURLINFO_PRETRANSFER_TIME), 3),
        'redirect_time' => round(curl_getinfo($ch, CURLINFO_REDIRECT_TIME), 3),
        'primary_ip' => curl_getinfo($ch, CURLINFO_PRIMARY_IP),
        'primary_port' => curl_getinfo($ch, CURLINFO_PRIMARY_PORT),
        'size_download' => curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD),
        'speed_download' => curl_getinfo($ch, CURLINFO_SPEED_DOWNLOAD),
        'ssl_verify_result' => curl_getinfo($ch, CURLINFO_SSL_VERIFYRESULT),
    ];
    
    curl_close($ch);
    
    return [
        'success' => ($errno === 0),
        'error' => $error,
        'errno' => $errno,
        'status_code' => $status_code,
        'response' => $response,
        'headers' => implode("\n", $headers),
        'stats' => $stats
    ];
}

/**
 * Teste une connexion socket vers un domaine et un port
 * 
 * @param string $domain Le domaine à tester
 * @param int $port Le port à utiliser
 * @param int $timeout Timeout en secondes
 * @return array Résultats du test
 */
function test_socket_connection($domain, $port, $timeout = 10) {
    $start_time = microtime(true);
    $errno = 0;
    $errstr = '';
    
    $socket = @fsockopen($domain, $port, $errno, $errstr, $timeout);
    $end_time = microtime(true);
    $time_taken = round($end_time - $start_time, 3);
    
    if ($socket) {
        fclose($socket);
        return [
            'success' => true,
            'time' => $time_taken,
            'error' => null
        ];
    } else {
        return [
            'success' => false,
            'time' => $time_taken,
            'error' => "Erreur $errno: $errstr",
            'errno' => $errno,
            'errstr' => $errstr
        ];
    }
}

/**
 * Simule une vérification de licence comme le fait le plugin
 * 
 * @param string $domain Le domaine du serveur de licences
 * @return array Résultats du test
 */
function simulate_licence_check($domain) {
    $api_url = "https://$domain/wp-json/dts-licence/v1/verify";
    
    // Paramètres fictifs pour le test
    $query_args = [
        'licence_key' => 'TEST-XXXX-XXXX-XXXX',
        'plugin_name' => 'ai-auto-comment',
        'site_url' => $_SERVER['SERVER_NAME'] ?? gethostname()
    ];
    
    $url = add_query_arg($query_args, $api_url);
    
    return test_curl_connection($url, 30);
}

/**
 * Ajoute des paramètres de requête à une URL
 * 
 * @param array $args Paramètres à ajouter
 * @param string $url URL de base
 * @return string URL complète
 */
function add_query_arg($args, $url) {
    $url_parts = parse_url($url);
    
    if (!isset($url_parts['query'])) {
        $url_parts['query'] = '';
    }
    
    parse_str($url_parts['query'], $query_params);
    
    $query_params = array_merge($query_params, $args);
    $url_parts['query'] = http_build_query($query_params);
    
    $scheme = isset($url_parts['scheme']) ? $url_parts['scheme'] . '://' : '';
    $host = isset($url_parts['host']) ? $url_parts['host'] : '';
    $port = isset($url_parts['port']) ? ':' . $url_parts['port'] : '';
    $path = isset($url_parts['path']) ? $url_parts['path'] : '';
    $query = isset($url_parts['query']) && !empty($url_parts['query']) ? '?' . $url_parts['query'] : '';
    $fragment = isset($url_parts['fragment']) ? '#' . $url_parts['fragment'] : '';
    
    return $scheme . $host . $port . $path . $query . $fragment;
}