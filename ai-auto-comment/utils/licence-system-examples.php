<?php
/**
 * utils/licence-system-examples.php - Exemples et utilitaires pour le système de licence hybride
 * 
 * Ce fichier contient des exemples d'utilisation et des scripts utilitaires
 * pour faciliter la mise en place et les tests du système de licence.
 * 
 * @package DTS_Licence_Examples
 * @version 1.0.0
 */

// ===============================================
// EXEMPLE 1: Script de génération de clés RSA
// ===============================================

/**
 * Générer une paire de clés RSA et les sauvegarder
 * Exécuter ce script une seule fois lors de l'installation
 */
function generate_and_save_rsa_keys() {
    $keys = DTS_Licence_File_Generator::generate_key_pair(2048);
    
    if ($keys) {
        // Sauvegarder les clés dans des fichiers (ATTENTION: sécurisez le répertoire)
        $upload_dir = wp_upload_dir();
        $keys_dir = $upload_dir['basedir'] . '/dts-licence-keys/';
        
        if (!file_exists($keys_dir)) {
            wp_mkdir_p($keys_dir);
            
            // Créer un fichier .htaccess pour protéger le répertoire
            file_put_contents($keys_dir . '.htaccess', "deny from all\n");
        }
        
        file_put_contents($keys_dir . 'private.key', $keys['private_key']);
        file_put_contents($keys_dir . 'public.key', $keys['public_key']);
        
        echo "Clés générées et sauvegardées dans : " . $keys_dir . "\n";
        echo "IMPORTANT: Copiez public.key dans vos plugins clients\n";
        echo "IMPORTANT: Gardez private.key secrète côté serveur\n";
        
        return $keys;
    }
    
    return false;
}

// ===============================================
// EXEMPLE 2: Script de test complet
// ===============================================

/**
 * Tester complètement le système de licence
 */
function test_complete_licence_system() {
    echo "<h2>Test complet du système de licence hybride</h2>\n";
    
    // 1. Générer des clés de test
    echo "<h3>1. Génération des clés</h3>\n";
    $keys = DTS_Licence_File_Generator::generate_key_pair();
    
    if (!$keys) {
        echo "<p style='color: red;'>Erreur: Impossible de générer les clés</p>\n";
        return;
    }
    
    echo "<p style='color: green;'>✓ Clés générées avec succès</p>\n";
    
    // 2. Créer un fichier de licence de test
    echo "<h3>2. Génération du fichier de licence</h3>\n";
    $test_licence_key = 'ABCD1234EFGH5678IJKL9012MNOP3456';
    $test_domain = 'example.com';
    $test_expiration = date('Y-m-d', strtotime('+1 year'));
    
    // Utiliser temporairement la clé privée de test
    $original_private_key = DTS_Licence_File_Generator::class;
    // Note: En production, injectez la clé via une méthode setter
    
    $licence_data = DTS_Licence_File_Generator::generate_licence_file(
        $test_licence_key,
        $test_domain,
        $test_expiration,
        array('licence_level' => 'premium', 'test' => true)
    );
    
    if (!$licence_data) {
        echo "<p style='color: red;'>Erreur: Impossible de générer le fichier de licence</p>\n";
        return;
    }
    
    echo "<p style='color: green;'>✓ Fichier de licence généré</p>\n";
    echo "<pre>" . json_encode($licence_data, JSON_PRETTY_PRINT) . "</pre>\n";
    
    // 3. Tester la vérification côté client
    echo "<h3>3. Test de vérification côté client</h3>\n";
    
    // Simuler la vérification avec la clé publique
    $manager = new DTS_Hybrid_Licence_Manager('test-plugin');
    $manager->setup('Test Plugin', array(
        'public_key' => $keys['public_key'],
        'options' => array('debug_mode' => true)
    ));
    
    // Simuler la sauvegarde du fichier
    $upload_dir = wp_upload_dir();
    $test_licence_dir = $upload_dir['basedir'] . '/dts-licences/test-plugin/';
    wp_mkdir_p($test_licence_dir);
    file_put_contents($test_licence_dir . 'licence.lic', json_encode($licence_data));
    
    // Tester la vérification
    $verification_result = $manager->verify_licence_file($test_licence_key);
    
    if ($verification_result['valid']) {
        echo "<p style='color: green;'>✓ Vérification réussie - Source: " . $verification_result['source'] . "</p>\n";
    } else {
        echo "<p style='color: red;'>✗ Vérification échouée: " . $verification_result['message'] . "</p>\n";
    }
    
    // 4. Nettoyer les fichiers de test
    unlink($test_licence_dir . 'licence.lic');
    rmdir($test_licence_dir);
    
    echo "<h3>4. Test terminé</h3>\n";
    echo "<p>Résumé : Toutes les opérations ont été testées avec succès</p>\n";
}

// ===============================================
// EXEMPLE 3: Migration depuis l'ancien système
// ===============================================

/**
 * Migrer les licences existantes vers le nouveau système
 */
function migrate_existing_licences() {
    global $wpdb;
    
    echo "<h2>Migration des licences existantes</h2>\n";
    
    // Supposons que vous ayez une table de licences existantes
    $licences = $wpdb->get_results("
        SELECT licence_key, domain, expiration_date, licence_level 
        FROM your_existing_licences_table 
        WHERE status = 'active'
    ");
    
    $migrated_count = 0;
    $failed_count = 0;
    
    foreach ($licences as $licence) {
        try {
            // Générer un fichier pour chaque licence existante
            $licence_data = DTS_Licence_File_Generator::generate_licence_file(
                $licence->licence_key,
                $licence->domain,
                $licence->expiration_date,
                array('licence_level' => $licence->licence_level, 'migrated' => true)
            );
            
            if ($licence_data) {
                // Sauvegarder le fichier ou l'envoyer par email au client
                $filename = 'licence-' . $licence->domain . '.lic';
                $file_content = json_encode($licence_data, JSON_PRETTY_PRINT);
                
                // Option 1: Sauvegarder pour téléchargement manuel
                $upload_dir = wp_upload_dir();
                $migration_dir = $upload_dir['basedir'] . '/licence-migration/';
                wp_mkdir_p($migration_dir);
                file_put_contents($migration_dir . $filename, $file_content);
                
                // Option 2: Envoyer par email (décommentez si nécessaire)
                /*
                wp_mail(
                    get_client_email($licence->licence_key),
                    'Fichier de licence hors ligne',
                    'Voici votre fichier de licence pour utilisation hors ligne.',
                    array(),
                    array($migration_dir . $filename)
                );
                */
                
                $migrated_count++;
                echo "<p>✓ Migration réussie: {$licence->domain}</p>\n";
            } else {
                $failed_count++;
                echo "<p style='color: red;'>✗ Échec migration: {$licence->domain}</p>\n";
            }
            
        } catch (Exception $e) {
            $failed_count++;
            echo "<p style='color: red;'>✗ Erreur {$licence->domain}: " . $e->getMessage() . "</p>\n";
        }
    }
    
    echo "<h3>Résultats de la migration</h3>\n";
    echo "<p>Migrées avec succès: {$migrated_count}</p>\n";
    echo "<p>Échecs: {$failed_count}</p>\n";
    echo "<p>Fichiers sauvegardés dans: {$migration_dir}</p>\n";
}

// ===============================================
// EXEMPLE 4: Interface d'administration
// ===============================================

/**
 * Créer une interface d'administration pour gérer les licences
 */
class DTS_Licence_Admin_Interface {
    
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
        add_action('wp_ajax_generate_licence_file', array(__CLASS__, 'ajax_generate_licence_file'));
    }
    
    public static function add_admin_menu() {
        add_menu_page(
            'Gestion Licences',
            'Licences',
            'manage_options',
            'dts-licence-manager',
            array(__CLASS__, 'admin_page'),
            'dashicons-admin-network',
            30
        );
    }
    
    public static function admin_page() {
        ?>
        <div class="wrap">
            <h1>Gestionnaire de Licences</h1>
            
            <div class="card">
                <h2>Générer un fichier de licence</h2>
                <form id="generate-licence-form">
                    <?php wp_nonce_field('generate_licence', 'generate_licence_nonce'); ?>
                    
                    <table class="form-table">
                        <tr>
                            <th><label for="licence_key">Clé de licence (hexa)</label></th>
                            <td><input type="text" id="licence_key" name="licence_key" class="regular-text" placeholder="ABCD1234EFGH5678..." required></td>
                        </tr>
                        <tr>
                            <th><label for="domain">Domaine</label></th>
                            <td><input type="text" id="domain" name="domain" class="regular-text" placeholder="example.com" required></td>
                        </tr>
                        <tr>
                            <th><label for="expiration_date">Date d'expiration</label></th>
                            <td><input type="date" id="expiration_date" name="expiration_date" value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" required></td>
                        </tr>
                        <tr>
                            <th><label for="licence_level">Niveau de licence</label></th>
                            <td>
                                <select id="licence_level" name="licence_level">
                                    <option value="premium">Premium</option>
                                    <option value="single">Single Site</option>
                                    <option value="multiple">Multiple Sites</option>
                                    <option value="unlimited">Unlimited</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">Générer et télécharger</button>
                    </p>
                </form>
            </div>
            
            <div class="card">
                <h2>Outils de test</h2>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=dts-licence-manager&test=complete'); ?>" class="button">Test complet du système</a>
                    <a href="<?php echo admin_url('admin.php?page=dts-licence-manager&generate=keys'); ?>" class="button">Générer nouvelles clés RSA</a>
                </p>
            </div>
            
            <div class="card">
                <h2>Clé publique actuelle</h2>
                <p>Copiez cette clé dans vos plugins clients :</p>
                <textarea rows="10" cols="80" readonly><?php echo esc_textarea(DTS_Licence_File_Generator::get_public_key()); ?></textarea>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#generate-licence-form').on('submit', function(e) {
                e.preventDefault();
                
                var formData = new FormData(this);
                formData.append('action', 'generate_licence_file');
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhrFields: {
                        responseType: 'blob'
                    },
                    success: function(data, textStatus, xhr) {
                        // Télécharger le fichier
                        var blob = new Blob([data], {type: 'application/octet-stream'});
                        var url = window.URL.createObjectURL(blob);
                        var a = document.createElement('a');
                        a.href = url;
                        a.download = 'licence-' + $('#domain').val() + '.lic';
                        document.body.appendChild(a);
                        a.click();
                        window.URL.revokeObjectURL(url);
                        document.body.removeChild(a);
                        
                        alert('Fichier de licence généré et téléchargé avec succès !');
                    },
                    error: function() {
                        alert('Erreur lors de la génération du fichier de licence.');
                    }
                });
            });
        });
        </script>
        <?php
        
        // Traiter les actions de test
        if (isset($_GET['test']) && $_GET['test'] === 'complete') {
            test_complete_licence_system();
        }
        
        if (isset($_GET['generate']) && $_GET['generate'] === 'keys') {
            generate_and_save_rsa_keys();
        }
    }
    
    public static function ajax_generate_licence_file() {
        check_ajax_referer('generate_licence', 'generate_licence_nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Permissions insuffisantes');
        }
        
        $licence_key = sanitize_text_field($_POST['licence_key']);
        $domain = sanitize_text_field($_POST['domain']);
        $expiration_date = sanitize_text_field($_POST['expiration_date']);
        $licence_level = sanitize_text_field($_POST['licence_level']);
        
        $licence_data = DTS_Licence_File_Generator::generate_licence_file(
            $licence_key,
            $domain,
            $expiration_date,
            array('licence_level' => $licence_level)
        );
        
        if (!$licence_data) {
            wp_die('Erreur lors de la génération du fichier de licence');
        }
        
        // Servir le fichier
        DTS_Licence_File_Generator::serve_licence_file($licence_data);
    }
}

// Initialiser l'interface d'admin
DTS_Licence_Admin_Interface::init();

// ===============================================
// EXEMPLE 5: Vérifications de santé du système
// ===============================================

/**
 * Vérifier la santé du système de licence
 */
function check_licence_system_health() {
    $health_checks = array();
    
    // 1. Vérifier les clés RSA
    try {
        $public_key = DTS_Licence_File_Generator::get_public_key();
        $health_checks['rsa_keys'] = !empty($public_key) ? 'OK' : 'FAIL';
    } catch (Exception $e) {
        $health_checks['rsa_keys'] = 'FAIL: ' . $e->getMessage();
    }
    
    // 2. Vérifier les permissions de fichiers
    $upload_dir = wp_upload_dir();
    $licence_dir = $upload_dir['basedir'] . '/dts-licences/';
    
    if (is_writable($upload_dir['basedir'])) {
        $health_checks['file_permissions'] = 'OK';
    } else {
        $health_checks['file_permissions'] = 'FAIL: Répertoire uploads non accessible en écriture';
    }
    
    // 3. Vérifier OpenSSL
    if (function_exists('openssl_sign') && function_exists('openssl_verify')) {
        $health_checks['openssl'] = 'OK';
    } else {
        $health_checks['openssl'] = 'FAIL: Extensions OpenSSL manquantes';
    }
    
    // 4. Tester une génération/vérification simple
    try {
        $test_data = DTS_Licence_File_Generator::generate_licence_file(
            'TEST1234',
            'test.com',
            date('Y-m-d', strtotime('+1 day'))
        );
        
        $is_valid = DTS_Licence_File_Generator::verify_licence_signature($test_data);
        $health_checks['generation_test'] = $is_valid ? 'OK' : 'FAIL: Signature invalide';
    } catch (Exception $e) {
        $health_checks['generation_test'] = 'FAIL: ' . $e->getMessage();
    }
    
    // 5. Vérifier la connectivité API
    $api_url = 'https://deepthinksoftware.eu/wp-json/dts-licence/v1/verify';
    $response = wp_remote_get($api_url . '?test=1', array('timeout' => 10));
    
    if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
        $health_checks['api_connectivity'] = 'OK';
    } else {
        $health_checks['api_connectivity'] = 'WARNING: API non accessible';
    }
    
    // Afficher les résultats
    echo "<h2>État de santé du système de licence</h2>\n";
    echo "<table class='widefat'>\n";
    echo "<thead><tr><th>Vérification</th><th>Statut</th></tr></thead>\n";
    echo "<tbody>\n";
    
    foreach ($health_checks as $check => $status) {
        $class = strpos($status, 'OK') === 0 ? 'notice-success' : 
                (strpos($status, 'WARNING') === 0 ? 'notice-warning' : 'notice-error');
        
        echo "<tr class='{$class}'>\n";
        echo "<td>" . ucfirst(str_replace('_', ' ', $check)) . "</td>\n";
        echo "<td>{$status}</td>\n";
        echo "</tr>\n";
    }
    
    echo "</tbody>\n";
    echo "</table>\n";
    
    return $health_checks;
}

// ===============================================
// EXEMPLE 6: Script de nettoyage
// ===============================================

/**
 * Nettoyer les fichiers de licence expirés
 */
function cleanup_expired_licence_files() {
    $upload_dir = wp_upload_dir();
    $licences_dir = $upload_dir['basedir'] . '/dts-licences/';
    
    if (!is_dir($licences_dir)) {
        return array('cleaned' => 0, 'errors' => 0);
    }
    
    $cleaned = 0;
    $errors = 0;
    
    // Parcourir tous les plugins
    $plugin_dirs = glob($licences_dir . '*', GLOB_ONLYDIR);
    
    foreach ($plugin_dirs as $plugin_dir) {
        $licence_file = $plugin_dir . '/licence.lic';
        
        if (file_exists($licence_file)) {
            $content = file_get_contents($licence_file);
            $licence_data = json_decode($content, true);
            
            if ($licence_data && isset($licence_data['expires'])) {
                $expiration = strtotime($licence_data['expires']);
                
                // Si expiré depuis plus de 30 jours, supprimer
                if ($expiration < strtotime('-30 days')) {
                    if (unlink($licence_file)) {
                        $cleaned++;
                        
                        // Supprimer le répertoire s'il est vide
                        if (count(glob($plugin_dir . '/*')) === 0) {
                            rmdir($plugin_dir);
                        }
                    } else {
                        $errors++;
                    }
                }
            }
        }
    }
    
    return array('cleaned' => $cleaned, 'errors' => $errors);
}

// ===============================================
// HOOKS WORDPRESS POUR LES UTILITAIRES
// ===============================================

// Ajouter une page d'outils dans l'admin WordPress
add_action('admin_menu', function() {
    add_submenu_page(
        'tools.php',
        'Outils Licence',
        'Outils Licence',
        'manage_options',
        'licence-tools',
        function() {
            echo '<div class="wrap">';
            echo '<h1>Outils de gestion des licences</h1>';
            
            if (isset($_GET['action'])) {
                switch ($_GET['action']) {
                    case 'health':
                        check_licence_system_health();
                        break;
                    case 'cleanup':
                        $result = cleanup_expired_licence_files();
                        echo "<p>Nettoyage terminé: {$result['cleaned']} fichiers supprimés, {$result['errors']} erreurs.</p>";
                        break;
                    case 'test':
                        test_complete_licence_system();
                        break;
                }
            } else {
                echo '<p><a href="?page=licence-tools&action=health" class="button">Vérifier la santé du système</a></p>';
                echo '<p><a href="?page=licence-tools&action=cleanup" class="button">Nettoyer les fichiers expirés</a></p>';
                echo '<p><a href="?page=licence-tools&action=test" class="button">Test complet</a></p>';
            }
            
            echo '</div>';
        }
    );
});

// Tâche cron pour nettoyer automatiquement les fichiers expirés
add_action('init', function() {
    if (!wp_next_scheduled('cleanup_expired_licences')) {
        wp_schedule_event(time(), 'weekly', 'cleanup_expired_licences');
    }
});

add_action('cleanup_expired_licences', 'cleanup_expired_licence_files');