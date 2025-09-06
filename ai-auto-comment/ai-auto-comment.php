<?php

/**
 * Plugin Name: AI Auto Comment
 * Plugin URI: https://deepthinksoftware.eu/plugins/ai-auto-comment
 * Description: Génère automatiquement des commentaires à l'aide de l'IA (Anthropic, OpenAI, Mistral) sur vos articles WordPress.
 * Version: 1.4.1
 * Author: DeepThink Software
 * Author URI: https://deepthinksoftware.eu
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: ai-auto-comment
 * Domain Path: /languages
 */

// Si ce fichier est appelé directement, abandonnez.
if (!defined('WPINC')) {
    die;
}

define('DEFAULT_SLEEP_BETWEEN_POST', 3);
define('DEFAULT_PROMPT', 'Generate {count} french realistic, human-like comments and responses for the following WordPress article. The comments should include questions, remarks, and additional information related to the article content. Some comments should be replies to other comments. Make the interaction feel natural and varied, as if from different people with different perspectives. Format the output as a JSON array where each comment MUST have the following fields in English: "author" for the commenter\'s name (the names should be significantly different from each other and sound like forum nicknames), "content" for the comment text in French, and optional "replies" array containing nested comments with the same structure. Article title: {title}. Article content: {content}');
define('AAC_VERSION', '1.0.0');
define('AAC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AAC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AAC_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('AAC_API_TIMEOUT', 60); // Timeout en secondes
define('AAC_FREE_COMMENT_LIMIT', 5); // Limite de commentaires version gratuite
define('AAC_FREE_ARTICLE_LIMIT', 1); // Limite d'articles version gratuite
define('AAC_PLUGIN_ID', 'ai-auto-comment');
define('AAC_OPTIONS', AAC_PLUGIN_ID.'_options');

// Clé publique centralisée pour éviter les redondances
define('AAC_PUBLIC_KEY', "-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAn/esJ8FnswaKfmEx5Bf+
Ei+cytzrg1doiaHW7n6lX9jGatrAH/xy6P9PhFh1iAg1GDziQIWGSVb36RYDwfPh
UOKZfQTQH01UEibuJw0Mmz02F6iog0cOT6iNTwG4Sjzw0u3pBPvtKkpauij1J6EH
nJLWRiuclBb2bTvCcSssU/RBhpHcMcvbOI3jK0Nlwl5anI+t1zzgx1X/vcygnCRT
tK6WIaNWFtS98nfzbb9+qo6YAHcQ/YkJAOhPukNsBMAq74OqKADqK/H9IRZMK9Oo
HyutwDHlQLdHcEEuJaPVyfLluO6079e0XmP6/ZRhEr0S3/ydzWqwWX6bEyU8QduE
CwIDAQAB
-----END PUBLIC KEY-----");

// Activation, désactivation et désinstallation
register_activation_hook(__FILE__, 'AAC_activate');
register_deactivation_hook(__FILE__, 'AAC_deactivate');
register_uninstall_hook(__FILE__, 'AAC_uninstall');

// Chargement des dépendances
require_once AAC_PLUGIN_DIR . 'includes/class-iac-encryption.php';
require_once AAC_PLUGIN_DIR . 'includes/class-iac-api.php';
require_once AAC_PLUGIN_DIR . 'includes/class-iac-comments.php';
require_once AAC_PLUGIN_DIR . 'includes/class-dts-hybrid-licence-manager.php';
require_once AAC_PLUGIN_DIR . 'includes/class-iac-licence.php';
require_once AAC_PLUGIN_DIR . 'admin/class-iac-admin.php';
require_once AAC_PLUGIN_DIR . 'libs/class-dts-licence-client-lib-comment.php';

// Initialiser le client de licence hybride
function AAC_init_hybrid_licence_client() {
    error_log('AAC_LICENCE_DEBUG: Initializing hybrid licence client');
    
    // Vérifier que la classe hybride est disponible
    if (!class_exists('DTS_Hybrid_Licence_Manager')) {
        error_log('AAC_LICENCE_DEBUG: DTS_Hybrid_Licence_Manager class not found');
        return;
    }
    
    // Obtenir l'instance du gestionnaire hybride
    $hybrid_manager = DTS_Hybrid_Licence_Manager::instance(AAC_PLUGIN_ID);
    
    // Configurer le gestionnaire avec votre clé publique
    $hybrid_manager->setup(
        __('IA Auto Comment', AAC_PLUGIN_ID),
        array(
            'public_key' => AAC_PUBLIC_KEY,
            'licence_server' => 'https://deepthinksoftware.eu',
            'options' => array(
                'cache_duration' => 86400, // 24 heures
                'grace_period'   => 3,      // 3 jours
                'retry_delay'    => 3600,   // 1 heure
                'api_timeout'    => 15,     // 15 secondes
                'debug_mode'     => defined('WP_DEBUG') && WP_DEBUG
            )
        )
    );
    
    // Rendre l'instance disponible globalement
    $GLOBALS['aac_hybrid_licence'] = $hybrid_manager;
    
    // Migrer les données existantes si nécessaire
    $options = get_option(AAC_OPTIONS, array());
    error_log('AAC_LICENCE_DEBUG: Current plugin options: ' . print_r($options, true));
    
    if (!empty($options['licence_key'])) {
        error_log('AAC_LICENCE_DEBUG: Found existing licence key: ' . $options['licence_key']);
        
        // Vérifier la licence avec le nouveau système
        $licence_result = $hybrid_manager->verify_licence($options['licence_key'], true);
        
        error_log('AAC_LICENCE_DEBUG: Hybrid licence verification result: ' . print_r($licence_result, true));
        
        // Mettre à jour les options avec le résultat
        $is_valid = isset($licence_result['valid']) && $licence_result['valid'];
        
        if (!isset($options['is_premium']) || $options['is_premium'] !== $is_valid) {
            $options['is_premium'] = $is_valid;
            $options['licence_status'] = $is_valid ? 'valid' : 'invalid';
            $options['last_licence_check'] = current_time('mysql');
            $options['licence_data'] = $licence_result;
            
            $update_result = update_option(AAC_OPTIONS, $options);
            error_log('AAC_LICENCE_DEBUG: Updated options with hybrid licence status: ' . ($update_result ? 'Success' : 'Failed'));
            error_log('AAC_LICENCE_DEBUG: New options: ' . print_r(get_option(AAC_OPTIONS), true));
        }
    } else {
        error_log('AAC_LICENCE_DEBUG: No licence key found in options');
    }
    
    return $hybrid_manager;
}

// Initialiser le client de licence seulement en admin
function AAC_maybe_init_hybrid_licence_client() {
    if (is_admin()) {
        AAC_init_hybrid_licence_client();
    }
}
add_action('init', 'AAC_maybe_init_hybrid_licence_client');

/**
 * Vérifier si l'utilisateur a une licence valide (méthode hybride)
 */
function AAC_has_valid_licence() {
    // Vérifier avec le gestionnaire hybride s'il est disponible
    if (isset($GLOBALS['aac_hybrid_licence'])) {
        $options = get_option(AAC_OPTIONS, array());
        $licence_key = !empty($options['licence_key']) ? $options['licence_key'] : '';
        
        if (!empty($licence_key)) {
            return $GLOBALS['aac_hybrid_licence']->is_valid($licence_key);
        }
    }
    
    // Vérification de secours basée sur les options
    $options = get_option(AAC_OPTIONS, array());
    return !empty($options['is_premium']);
}

/**
 * Activation du plugin
 */
function AAC_activate() {
    global $wpdb;

    // Créer la table de suivi des tâches
    $table_name = $wpdb->prefix . 'AAC_tasks';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        post_id bigint(20) NOT NULL,
        status varchar(50) NOT NULL DEFAULT 'pending',
        comments_count int(11) NOT NULL DEFAULT 0,
        nested_depth int(11) NOT NULL DEFAULT 0,
        date_range_start datetime DEFAULT NULL,
        date_range_end datetime DEFAULT NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        prompt longtext DEFAULT NULL,
        result longtext DEFAULT NULL,
        error_message text DEFAULT NULL,
		comment_status tinyint(1) NOT NULL DEFAULT 1,
        PRIMARY KEY  (id),
        KEY post_id (post_id),
        KEY status (status)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);

    // Options par défaut
    $default_options = array(
        'api_provider' => 'anthropic',
        'anthropic_api_key' => '',
        'openai_api_key' => '',
        'mistral_api_key' => '',
        'default_prompt' => DEFAULT_PROMPT,
        'licence_key' => '',
        'is_premium' => false,
        'last_licence_check' => '',
        'licence_status' => '',
    );

    add_option(AAC_OPTIONS, $default_options);
    
    // Ajouter un rôle utilisateur pour la version premium
    add_role('AAC_premium_user', __('IA Auto Comment Premium User', AAC_PLUGIN_ID), array(
        'read' => true,
        'AAC_use_premium' => true,
    ));
    
    // Ajouter la capacité aux administrateurs
    $admin_role = get_role('administrator');
    if ($admin_role) {
        $admin_role->add_cap('AAC_use_premium');
    }
    
    // Créer le répertoire libs s'il n'existe pas
    $libs_dir = AAC_PLUGIN_DIR . 'libs';
    if (!file_exists($libs_dir)) {
        wp_mkdir_p($libs_dir);
    }
    
    // Créer le répertoire de licences dans uploads
    $upload_dir = wp_upload_dir();
    $licence_dir = trailingslashit($upload_dir['basedir']) . 'dts-licences/' . AAC_PLUGIN_ID;
    if (!file_exists($licence_dir)) {
        wp_mkdir_p($licence_dir);
    }
}

/**
 * Désactivation du plugin
 */
function AAC_deactivate() {
    // Nettoyer les tâches cron
    wp_clear_scheduled_hook('AAC_process_scheduled_comments');
}

/**
 * Désinstallation du plugin
 */
function AAC_uninstall() {
    global $wpdb;
    
    // Supprimer les tables
    $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}AAC_tasks");
    
    // Supprimer les options
    delete_option(AAC_OPTIONS);
    delete_option('AAC_db_version');
    
    // Supprimer les fichiers de licence
    $upload_dir = wp_upload_dir();
    $licence_dir = trailingslashit($upload_dir['basedir']) . 'dts-licences/' . AAC_PLUGIN_ID;
    if (file_exists($licence_dir)) {
        // Supprimer récursivement le répertoire de licences
        function aac_remove_directory($dir) {
            if (is_dir($dir)) {
                $objects = scandir($dir);
                foreach ($objects as $object) {
                    if ($object != "." && $object != "..") {
                        if (is_dir($dir . "/" . $object) && !is_link($dir . "/" . $object)) {
                            aac_remove_directory($dir . "/" . $object);
                        } else {
                            unlink($dir . "/" . $object);
                        }
                    }
                }
                rmdir($dir);
            }
        }
        aac_remove_directory($licence_dir);
    }
    
    // Supprimer les capacités
    remove_role('AAC_premium_user');
    
    $admin_role = get_role('administrator');
    if ($admin_role) {
        $admin_role->remove_cap('AAC_use_premium');
    }
    
    // Supprimer les transients du cache de licence
    delete_transient('dts_hybrid_licence_' . AAC_PLUGIN_ID . '_check');
}

/**
 * Initialiser le plugin
 */
function AAC_init() {
    // Charger les traductions
    load_plugin_textdomain(AAC_PLUGIN_ID, false, dirname(plugin_basename(__FILE__)) . '/languages');
    
    // Planifier les tâches
    if (!wp_next_scheduled('AAC_process_scheduled_comments')) {
        wp_schedule_event(time(), 'hourly', 'AAC_process_scheduled_comments');
    }
}
add_action('init', 'AAC_init');

/**
 * Traitement des commentaires programmés
 */
function AAC_process_scheduled_comments() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'AAC_tasks';
    $current_time = current_time('mysql');
    
    // Récupérer les tâches en attente
    $tasks = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table_name 
            WHERE status = %s 
            AND created_at <= %s 
            ORDER BY created_at ASC 
            LIMIT 5",
            'pending', 
            $current_time
        )
    );
    
    foreach ($tasks as $task) {
        // Mettre à jour le statut en "traitement"
        $wpdb->update(
            $table_name,
            array('status' => 'processing', 'updated_at' => $current_time),
            array('id' => $task->id),
            array('%s', '%s'),
            array('%d')
        );
        
        // Traiter la tâche avec le bon statut de commentaire
        $comment_status = isset($task->comment_status) ? $task->comment_status : 1;
        $result = AAC_Comments::generate_for_post(
            $task->post_id, 
            $task->comments_count, 
            $task->nested_depth, 
            $task->date_range_start, 
            $task->date_range_end, 
            $task->prompt,
            $comment_status
        );
        
        if (is_wp_error($result)) {
            // Erreur
            $wpdb->update(
                $table_name,
                array(
                    'status' => 'failed', 
                    'updated_at' => $current_time, 
                    'error_message' => $result->get_error_message()
                ),
                array('id' => $task->id),
                array('%s', '%s', '%s'),
                array('%d')
            );
        } else {
            // Succès
            $wpdb->update(
                $table_name,
                array(
                    'status' => 'completed', 
                    'updated_at' => $current_time, 
                    'result' => json_encode($result)
                ),
                array('id' => $task->id),
                array('%s', '%s', '%s'),
                array('%d')
            );
        }
		sleep(DEFAULT_SLEEP_BETWEEN_POST);
    }
}
add_action('AAC_process_scheduled_comments', 'AAC_process_scheduled_comments');

/**
 * Traitement d'une tâche spécifique
 */
function AAC_process_task($task_id) {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'AAC_tasks';
    $task = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $task_id));
    
    if (!$task) {
        return;
    }
    
    // Mettre à jour le statut
    $wpdb->update(
        $table_name,
        array('status' => 'processing', 'updated_at' => current_time('mysql')),
        array('id' => $task_id),
        array('%s', '%s'),
        array('%d')
    );
    
    // Générer les commentaires avec le bon statut
    $comment_status = isset($task->comment_status) ? $task->comment_status : 1;
    $result = AAC_Comments::generate_for_post(
        $task->post_id,
        $task->comments_count,
        $task->nested_depth,
        $task->date_range_start,
        $task->date_range_end,
        $task->prompt,
        $comment_status
    );
    
    // Mettre à jour la tâche
    if (is_wp_error($result)) {
        $wpdb->update(
            $table_name,
            array(
                'status' => 'failed',
                'updated_at' => current_time('mysql'),
                'error_message' => $result->get_error_message(),
            ),
            array('id' => $task_id),
            array('%s', '%s', '%s'),
            array('%d')
        );
    } else {
        $wpdb->update(
            $table_name,
            array(
                'status' => 'completed',
                'updated_at' => current_time('mysql'),
                'result' => json_encode($result),
            ),
            array('id' => $task_id),
            array('%s', '%s', '%s'),
            array('%d')
        );
    }
}
add_action('AAC_process_task', 'AAC_process_task');

// Initialiser l'admin
$AAC_admin = new AAC_Admin();
$AAC_admin->init();