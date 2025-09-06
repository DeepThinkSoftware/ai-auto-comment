<?php
/**
 * Bibliothèque cliente pour la gestion des licences DTS
 * 
 * Cette bibliothèque permet aux plugins de gérer les licences
 * avec le serveur DeepThink Software.
 * 
 * @package DTS_Licence_Client_comment
 * @version 1.0.0
 */

// Empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('DTS_Licence_Client_comment')) {
    /**
     * Classe de gestion des licences pour les plugins clients
     */
    class DTS_Licence_Client_comment {
        /**
         * Identifiant du plugin
         * @var string
         */
        private $plugin_id;
        
        /**
         * Nom du plugin
         * @var string
         */
        private $plugin_name;
        
        /**
         * URL du serveur de licences
         * @var string
         */
        private $licence_server;
        
        /**
         * Clé de la licence
         * @var string
         */
        private $licence_key;
        
        /**
         * URL du site client
         * @var string
         */
        private $site_url;
        
        /**
         * Statut de la licence
         * @var array
         */
        private $licence_status;
        
        /**
         * Options de la bibliothèque
         * @var array
         */
        private $options;
        
        /**
         * Instance unique (pattern singleton)
         * @var DTS_Licence_Client_comment
         */
        private static $instances = array();
        
        /**
         * Récupère l'instance unique de la classe pour un plugin donné
         * 
         * @param string $plugin_id Identifiant du plugin
         * @return DTS_Licence_Client_comment
         */
        public static function instance($plugin_id) {
            if (!isset(self::$instances[$plugin_id])) {
                self::$instances[$plugin_id] = new self($plugin_id);
            }
            
            return self::$instances[$plugin_id];
        }
        
        /**
         * Constructeur
         * 
         * @param string $plugin_id Identifiant du plugin
         */
        public function __construct($plugin_id) {
            $this->plugin_id = $plugin_id;
            
            // Configuration par défaut
            $this->options = array(
                'cache_duration' => 86400, // 24 heures
                'grace_period' => 3, // 3 jours
                'retry_delay' => 3600, // 1 heure
                'api_timeout' => 15, // 15 secondes
                'show_admin_notices' => true,
                'debug_mode' => false
            );
            
            // URL du serveur de licences
            $this->licence_server = 'https://deepthinksoftware.eu';
            
            // URL du site client
            $this->site_url = $this->get_site_url();
            
            // Initialisation
            add_action('admin_init', array($this, 'init'));
            
            // Affichage des notifications
            if ($this->options['show_admin_notices']) {
                add_action('admin_notices', array($this, 'admin_notices'));
            }
            
            // Ajout des hooks de mise à jour de la licence
            add_action('wp_ajax_dts_licence_update_' . $this->plugin_id, array($this, 'ajax_update_licence'));
        }
        
        /**
         * Initialisation
         */
        public function init() {
            // Récupération des options sauvegardées
            $saved_options = get_option('dts_licence_' . $this->plugin_id . '_options', array());
            $this->options = wp_parse_args($saved_options, $this->options);
            
            // Récupération de la clé de licence
            $this->licence_key = get_option('dts_licence_' . $this->plugin_id . '_key', '');
            
            // Récupération du statut de la licence
            $this->licence_status = get_option('dts_licence_' . $this->plugin_id . '_status', array());
            
            // Vérification de la licence si nécessaire
            $this->maybe_check_licence();
        }
        
        /**
         * Configuration de la bibliothèque
         * 
         * @param string $plugin_name Nom du plugin
         * @param array $options Options de configuration
         */
        public function setup($plugin_name, $options = array()) {
            $this->plugin_name = $plugin_name;
            
            // Fusion des options
            $this->options = wp_parse_args($options, $this->options);
            
            // Sauvegarde des options
            update_option('dts_licence_' . $this->plugin_id . '_options', $this->options);
            
            return $this;
        }
        
        /**
         * Définir la clé de licence
         * 
         * @param string $licence_key Clé de licence
         */
        public function set_licence_key($licence_key) {
            $this->licence_key = $licence_key;
            update_option('dts_licence_' . $this->plugin_id . '_key', $licence_key);
            
            // Réinitialiser le statut pour forcer une vérification
            $this->reset_licence_status();
            
            return $this;
        }
        
        /**
         * Réinitialiser le statut de la licence
         */
        public function reset_licence_status() {
            $this->licence_status = array();
            update_option('dts_licence_' . $this->plugin_id . '_status', $this->licence_status);
            delete_transient('dts_licence_' . $this->plugin_id . '_check');
            
            return $this;
        }
        
        /**
         * Vérifier si la licence est valide
         * 
         * @return boolean
         */
        public function is_valid() {
            // Si le statut n'est pas défini, vérifier la licence
            if (empty($this->licence_status)) {
                $this->check_licence();
            }
            
            // Vérifier si la licence est valide
            if (isset($this->licence_status['success']) && $this->licence_status['success']) {
                return true;
            }
            
            // Vérifier si on est en mode grâce
            if ($this->is_in_grace_period()) {
                return true;
            }
            
            return false;
        }
        
        /**
         * Vérifier si la licence a un niveau spécifique
         * 
         * @param string $level Niveau de licence à vérifier
         * @return boolean
         */
        public function has_licence_level($level) {
            // Si la licence n'est pas valide, retourner false
            if (!$this->is_valid()) {
                return false;
            }
            
            // Vérifier le niveau de licence
            if (isset($this->licence_status['licence_level'])) {
                // Pour les licences illimitées, tout est autorisé
                if ($this->licence_status['licence_level'] === 'unlimited') {
                    return true;
                }
                
                // Vérification spécifique selon les niveaux
                switch ($level) {
                    case 'free':
                        // Toutes les licences ont au moins le niveau gratuit
                        return true;
                    
                    case 'single':
                        // Les licences single, multiple et unlimited ont le niveau single
                        return in_array($this->licence_status['licence_level'], array('single', 'multiple', 'unlimited'));
                    
                    case 'multiple':
                        // Les licences multiple et unlimited ont le niveau multiple
                        return in_array($this->licence_status['licence_level'], array('multiple', 'unlimited'));
                    
                    default:
                        // Comparaison directe pour les autres niveaux
                        return $this->licence_status['licence_level'] === $level;
                }

            }
            
            return false;
        }
        
        /**
         * Vérifier si on est en période de grâce
         * 
         * @return boolean
         */
        private function is_in_grace_period() {
            // Vérifier si la période de grâce est activée
            if ($this->options['grace_period'] <= 0) {
                return false;
            }
            
            // Vérifier si un échec de vérification a été enregistré
            $last_check_fail = get_option('dts_licence_' . $this->plugin_id . '_last_check_fail', 0);
            
            if ($last_check_fail > 0) {
                // Calculer la fin de la période de grâce
                $grace_end = $last_check_fail + ($this->options['grace_period'] * DAY_IN_SECONDS);
                
                // Vérifier si on est toujours dans la période de grâce
                if (time() < $grace_end) {
                    return true;
                }
            }
            
            return false;
        }
        
        /**
         * Vérifier la licence si nécessaire
         */
        private function maybe_check_licence() {
            // Si aucune clé de licence n'est définie, ne rien faire
            if (empty($this->licence_key)) {
                return;
            }
            
            // Vérifier si une vérification récente existe en cache
            $cached = get_transient('dts_licence_' . $this->plugin_id . '_check');
            
            if ($cached !== false) {
                return;
            }
            
            // Vérifier la licence
            $this->check_licence();
        }
        
		/**
		 * Vérifier la licence auprès du serveur
		 * 
		 * @param boolean $force Forcer la vérification même si un cache existe
		 * @return array Résultat de la vérification
		 */
		public function check_licence($force = false) {
			// Si aucune clé de licence n'est définie, retourner une erreur
			if (empty($this->licence_key)) {
				$this->licence_status = array(
					'success' => false,
					'message' => __('Aucune clé de licence définie (check_licence).', 'dts-licence-client'),
					'error_code' => 'no_licence_key'
				);

				update_option('dts_licence_' . $this->plugin_id . '_status', $this->licence_status);
				return $this->licence_status;
			}

			// Vérifier si une vérification récente existe en cache et qu'on ne force pas
			if (!$force) {
				$cached = get_transient('dts_licence_' . $this->plugin_id . '_check');

				if ($cached !== false) {
					$this->licence_status = $cached;
					return $this->licence_status;
				}
			}

			// Préparer la requête
			$api_url = trailingslashit($this->licence_server) . 'wp-json/dts-licence/v1/verify';
			// Normaliser l'URL du site avant l'envoi
			$site_url = $this->site_url;
			if (strpos($site_url, 'http://') === 0 || strpos($site_url, 'https://') === 0) {
				$site_url = preg_replace('~^https?://~i', '', $site_url);
				$site_url = preg_replace('~^www\.~i', '', $site_url);
				$site_url = rtrim($site_url, '/');
			}
			$query_args = array(
				'licence_key' => $this->licence_key,
				'plugin_name' => AAC_PLUGIN_ID,
				'site_url' => $site_url
			);

			$url = add_query_arg($query_args, $api_url);

			// AJOUT: Tracer l'URL et les paramètres avec la licence complète
			if ($this->options['debug_mode']) {
				error_log('[DTS_Licence_Client_comment] Vérification de licence - URL: ' . $url);
				error_log('[DTS_Licence_Client_comment] Vérification de licence - Données: ' . json_encode($query_args));
			}

			// Effectuer la requête
			$response = wp_remote_get($url, array(
				'timeout' => $this->options['api_timeout'],
				'sslverify' => true
			));

			// AJOUT: Tracer la réponse
			if ($this->options['debug_mode'] && !is_wp_error($response)) {
				$response_code = wp_remote_retrieve_response_code($response);
				$response_body = wp_remote_retrieve_body($response);
				error_log('[DTS_Licence_Client_comment] Réponse du serveur - Code: ' . $response_code);
				error_log('[DTS_Licence_Client_comment] Réponse du serveur - Corps: ' . $response_body);
			}

			// Traiter la réponse
			if (is_wp_error($response)) {
				// Erreur de connexion
				$this->log_debug('Erreur de connexion: ' . $response->get_error_message());

				// Enregistrer l'échec pour la période de grâce
				update_option('dts_licence_' . $this->plugin_id . '_last_check_fail', time());

				// Programmer une nouvelle tentative
				set_transient('dts_licence_' . $this->plugin_id . '_check', $this->licence_status, $this->options['retry_delay']);

				return $this->licence_status;
			}

			$response_code = wp_remote_retrieve_response_code($response);

			if ($response_code !== 200) {
				// Erreur HTTP
				$this->log_debug('Erreur HTTP: ' . $response_code);

				// Enregistrer l'échec pour la période de grâce
				update_option('dts_licence_' . $this->plugin_id . '_last_check_fail', time());

				// Programmer une nouvelle tentative
				set_transient('dts_licence_' . $this->plugin_id . '_check', $this->licence_status, $this->options['retry_delay']);

				return $this->licence_status;
			}

			// Décoder la réponse JSON
			$licence_data = json_decode(wp_remote_retrieve_body($response), true);

			if (empty($licence_data) || !is_array($licence_data)) {
				// Réponse invalide
				$this->log_debug('Réponse invalide du serveur de licences');

				// Enregistrer l'échec pour la période de grâce
				update_option('dts_licence_' . $this->plugin_id . '_last_check_fail', time());

				// Programmer une nouvelle tentative
				set_transient('dts_licence_' . $this->plugin_id . '_check', $this->licence_status, $this->options['retry_delay']);

				return $this->licence_status;
			}

			// AJOUT: Tracer le résultat du traitement
			if ($this->options['debug_mode']) {
				error_log('[DTS_Licence_Client_comment] Traitement terminé - Succès: ' . ($licence_data['success'] ? 'Oui' : 'Non'));
				if (isset($licence_data['message'])) {
					error_log('[DTS_Licence_Client_comment] Message: ' . $licence_data['message']);
				}
			}

			// Mettre à jour le statut de la licence
			$this->licence_status = $licence_data;
			update_option('dts_licence_' . $this->plugin_id . '_status', $this->licence_status);

			// Si la vérification est un succès, réinitialiser le compteur d'échecs
			if (isset($licence_data['success']) && $licence_data['success']) {
				delete_option('dts_licence_' . $this->plugin_id . '_last_check_fail');
			} else {
				// Sinon, enregistrer l'échec pour la période de grâce
				update_option('dts_licence_' . $this->plugin_id . '_last_check_fail', time());
			}

			// Mettre en cache le résultat
			set_transient('dts_licence_' . $this->plugin_id . '_check', $this->licence_status, $this->options['cache_duration']);

			return $this->licence_status;
		}        
        /**
         * Activer la licence en utilisant le même mécanisme que la fonction "Test Licence"
         * 
         * @return array Résultat de l'activation
         */
        public function activate_licence() {
            // Si aucune clé de licence n'est définie, retourner une erreur
            if (empty($this->licence_key)) {
                return array(
                    'success' => false,
                    'message' => __('Aucune clé de licence définie (activate_licence).', 'dts-licence-client'),
                    'error_code' => 'no_licence_key'
                );
            }
            
            // Vérifier la licence directement (comme dans Test Licence) au lieu d'utiliser l'API d'activation
            $result = $this->check_licence(true);
            
            // Si la vérification est un succès, on considère que l'activation est réussie
            if (isset($result['success']) && $result['success']) {
                return array(
                    'success' => true,
                    'message' => __('Licence activée avec succès.', 'dts-licence-client'),
                    'licence_level' => isset($result['licence_level']) ? $result['licence_level'] : '',
                    'expiration_date' => isset($result['expiration_date']) ? $result['expiration_date'] : '',
                    'active_sites' => isset($result['active_sites']) ? $result['active_sites'] : 0,
                    'max_sites' => isset($result['max_sites']) ? $result['max_sites'] : 0
                );
            }
            
            // Sinon, retourner l'erreur
            return $result;
        }
        /**
         * Désactivation complète qui gère aussi l'option spécifique au plugin
         */
        public function deactivate_licence() {
            // Vider la clé de licence
            $this->licence_key = '';
            update_option('dts_licence_' . $this->plugin_id . '_key', '');
            
            // Réinitialiser le statut
            $this->licence_status = array(
                'success' => false,
                'message' => __('Aucune licence active.', 'dts-licence-client')
            );
            update_option('dts_licence_' . $this->plugin_id . '_status', $this->licence_status);
            
            // Supprimer le cache et les données associées
            delete_transient('dts_licence_' . $this->plugin_id . '_check');
            delete_option('dts_licence_' . $this->plugin_id . '_last_check_fail');
            
            return array(
                'success' => true,
                'message' => __('Licence désactivée avec succès.', 'dts-licence-client'),
                'refresh' => true
            );
        }        
        /**
         * Afficher les notifications d'administration
         */
        public function admin_notices() {
            // Ne pas afficher de notifications si on n'est pas sur une page d'administration
            if (!is_admin()) {
                return;
            }
            
            // Si aucune clé de licence n'est définie, afficher un avertissement
            if (empty($this->licence_key)) {
                echo '<div class="notice notice-warning is-dismissible">';
                echo '<p>' . sprintf(
                    __('Veuillez activer votre licence pour %s. <a href="%s">Activer maintenant</a>.', 'dts-licence-client'),
                    '<strong>' . esc_html($this->plugin_name) . '</strong>',
                    admin_url('admin.php?page=' . $this->plugin_id . '-licence')
                ) . '</p>';
                echo '</div>';
                return;
            }
            
            // Si la licence n'est pas valide, afficher un avertissement
            if (!$this->is_valid()) {
                // Vérifier si on est en période de grâce
                if ($this->is_in_grace_period()) {
                    // Calculer les jours restants
                    $last_check_fail = get_option('dts_licence_' . $this->plugin_id . '_last_check_fail', 0);
                    $grace_end = $last_check_fail + ($this->options['grace_period'] * DAY_IN_SECONDS);
                    $days_left = ceil(($grace_end - time()) / DAY_IN_SECONDS);
                    
                    echo '<div class="notice notice-warning is-dismissible">';
                    echo '<p>' . sprintf(
                        __('Impossible de vérifier la licence de %1$s. Le plugin fonctionnera normalement pendant %2$d jour(s) supplémentaire(s). <a href="%3$s">Vérifier maintenant</a>.', 'dts-licence-client'),
                        '<strong>' . esc_html($this->plugin_name) . '</strong>',
                        $days_left,
                        admin_url('admin.php?page=' . $this->plugin_id . '-licence')
                    ) . '</p>';
                    echo '</div>';
                } else {
                    // Afficher un message d'erreur spécifique
                    $message = isset($this->licence_status['message']) ? $this->licence_status['message'] : __('Licence invalide.', 'dts-licence-client');
                    
                    echo '<div class="notice notice-error is-dismissible">';
                    echo '<p>' . sprintf(
                        __('Problème de licence pour %1$s : %2$s <a href="%3$s">Gérer la licence</a>.', 'dts-licence-client'),
                        '<strong>' . esc_html($this->plugin_name) . '</strong>',
                        esc_html($message),
                        admin_url('admin.php?page=' . $this->plugin_id . '-licence')
                    ) . '</p>';
                    echo '</div>';
                }
                return;
            }
            
            // Vérifier si la licence va expirer bientôt
            if (isset($this->licence_status['expiration_date']) && !empty($this->licence_status['expiration_date'])) {
                $expiration = strtotime($this->licence_status['expiration_date']);
                $now = time();
                
                // Si la licence expire dans moins de 30 jours
                if ($expiration > $now && ($expiration - $now) < 30 * DAY_IN_SECONDS) {
                    $days_left = ceil(($expiration - $now) / DAY_IN_SECONDS);
                    
                    echo '<div class="notice notice-warning is-dismissible">';
                    echo '<p>' . sprintf(
                        __('Votre licence pour %1$s expire dans %2$d jour(s). <a href="%3$s">Renouveler maintenant</a>.', 'dts-licence-client'),
                        '<strong>' . esc_html($this->plugin_name) . '</strong>',
                        $days_left,
                        'https://deepthinksoftware.eu/mon-compte/'
                    ) . '</p>';
                    echo '</div>';
                }
            }
        }
        
        /**
         * Générer le formulaire de licence
         */
        public function get_licence_form() {
            ob_start();
            ?>
            <div class="dts-licence-form">
                <h2><?php echo sprintf(__('Licence %s', 'dts-licence-client'), esc_html($this->plugin_name)); ?></h2>
                
                <?php if (!empty($this->licence_status)) : ?>
                    <div class="dts-licence-status">
                        <?php if (isset($this->licence_status['success']) && $this->licence_status['success']) : ?>
                            <div class="dts-licence-status-valid">
                                <p>
                                    <span class="dashicons dashicons-yes"></span>
                                    <?php _e('Licence valide', 'dts-licence-client'); ?>
                                </p>
                                
                                <?php if (isset($this->licence_status['licence_level'])) : ?>
                                    <p>
                                        <strong><?php _e('Type :', 'dts-licence-client'); ?></strong>
                                        <?php echo esc_html($this->get_licence_level_name($this->licence_status['licence_level'])); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (isset($this->licence_status['expiration_date']) && !empty($this->licence_status['expiration_date'])) : ?>
                                    <p>
                                        <strong><?php _e('Expire le :', 'dts-licence-client'); ?></strong>
                                        <?php echo date_i18n(get_option('date_format'), strtotime($this->licence_status['expiration_date'])); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php if (isset($this->licence_status['active_sites']) && isset($this->licence_status['max_sites'])) : ?>
                                    <p>
                                        <strong><?php _e('Sites :', 'dts-licence-client'); ?></strong>
                                        <?php printf(
                                            __('%d sur %d utilisés', 'dts-licence-client'),
                                            $this->licence_status['active_sites'],
                                            $this->licence_status['max_sites']
                                        ); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php else : ?>
                            <div class="dts-licence-status-invalid">
                                <p>
                                    <span class="dashicons dashicons-no"></span>
                                    <?php 
                                    if (isset($this->licence_status['message'])) {
                                        echo esc_html($this->licence_status['message']);
                                    } else {
                                        _e('Licence invalide', 'dts-licence-client');
                                    }
                                    ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" class="dts-licence-update-form" id="dts-licence-form-<?php echo esc_attr($this->plugin_id); ?>">
                    <?php wp_nonce_field('dts_licence_update_' . $this->plugin_id, 'dts_licence_nonce'); ?>
                    
                    <div class="dts-form-group">
                        <label for="dts-licence-key-<?php echo esc_attr($this->plugin_id); ?>">
                            <?php _e('Clé de licence', 'dts-licence-client'); ?>
                        </label>
                        <input type="text" id="dts-licence-key-<?php echo esc_attr($this->plugin_id); ?>" name="licence_key" value="<?php echo esc_attr($this->licence_key); ?>" class="regular-text" placeholder="<?php _e('Entrez votre clé de licence', 'dts-licence-client'); ?>">
                    </div>
                    
                    <div class="dts-form-actions">
                        <?php if (empty($this->licence_key) || empty($this->licence_status) || !isset($this->licence_status['success']) || !$this->licence_status['success']) : ?>
                            <button type="submit" name="dts_licence_action" value="activate" class="button button-primary">
                                <?php _e('Activer la licence', 'dts-licence-client'); ?>
                            </button>
                        <?php else : ?>
                            <button type="submit" name="dts_licence_action" value="deactivate" class="button button-secondary">
                                <?php _e('Désactiver la licence', 'dts-licence-client'); ?>
                            </button>
                            <button type="submit" name="dts_licence_action" value="check" class="button button-primary">
                                <?php _e('Vérifier la licence', 'dts-licence-client'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
                
                <p class="dts-licence-info">
                    <?php printf(
                        __('Vous n\'avez pas de licence ? <a href="%s" target="_blank">Acheter une licence</a>.', 'dts-licence-client'),
                        'https://deepthinksoftware.eu/produit/' . $this->plugin_id
                    ); ?>
                </p>
            </div>
            
            <script>
            jQuery(document).ready(function($) {
                // Variable pour stocker le bouton cliqué
                var clickedButton = null;
                
                // Capturer le clic sur les boutons
                $('#dts-licence-form-<?php echo esc_attr($this->plugin_id); ?> button[type="submit"]').on('click', function() {
                    clickedButton = $(this);
                });
                
                // Gestion de la soumission du formulaire
                $('#dts-licence-form-<?php echo esc_attr($this->plugin_id); ?>').on('submit', function(e) {
                    e.preventDefault();
                    
                    var form = $(this);
                    // Utiliser le bouton qui a été cliqué, ou le premier s'il n'y en a pas
                    var submitButton = clickedButton || form.find('button[type="submit"]:first');
                    var originalText = submitButton.text();
                    
                    // Récupérer la valeur d'action du bouton
                    var actionValue = submitButton.val();
                    
                    // Désactiver le bouton et afficher un indicateur de chargement
                    submitButton.prop('disabled', true).text('<?php echo esc_js(__('Traitement en cours...', 'dts-licence-client')); ?>');
                    
                    // Récupérer les données du formulaire
                    var formData = new FormData(form[0]);
                    
                    // S'assurer que l'action du bouton est incluse
                    formData.set('dts_licence_action', actionValue);
                    formData.append('action', 'dts_licence_update_<?php echo esc_attr($this->plugin_id); ?>');
                    
                    // Envoyer la requête AJAX
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if (response.success) {
                                // Afficher un message de succès
                                alert(response.data.message);
                                
                                // Recharger la page
                                location.reload();
                            } else {
                                // Afficher un message d'erreur
                                alert(response.data.message);
                                
                                // Réactiver le bouton
                                submitButton.prop('disabled', false).text(originalText);
                            }
                        },
                        error: function() {
                            // Afficher un message d'erreur
                            alert('<?php _e('Erreur de communication avec le serveur.', 'dts-licence-client'); ?>');
                            
                            // Réactiver le bouton
                            submitButton.prop('disabled', false).text(originalText);
                        }
                    });
                });
            });
            </script>
            
            <style>
                .dts-licence-form {
                    max-width: 600px;
                    margin: 20px 0;
                    padding: 20px;
                    background: #fff;
                    border: 1px solid #ccd0d4;
                    box-shadow: 0 1px 1px rgba(0,0,0,.04);
                }
                
                .dts-licence-status {
                    margin-bottom: 20px;
                    padding: 15px;
                    border-radius: 3px;
                }
                
                .dts-licence-status-valid {
                    background-color: #f0f8f0;
                    border-left: 4px solid #46b450;
                }
                
                .dts-licence-status-invalid {
                    background-color: #fef7f1;
                    border-left: 4px solid #ffb900;
                }
                
                .dts-licence-status p {
                    margin: 0.5em 0;
                }
                
                .dts-licence-status .dashicons {
                    margin-right: 5px;
                }
                
                .dts-licence-status .dashicons-yes {
                    color: #46b450;
                }
                
                .dts-licence-status .dashicons-no {
                    color: #dc3232;
                }
                
                .dts-form-group {
                    margin-bottom: 15px;
                }
                
                .dts-form-group label {
                    display: block;
                    margin-bottom: 5px;
                    font-weight: 500;
                }
                
                .dts-form-actions {
                    margin-top: 20px;
                }
                
                .dts-form-actions .button {
                    margin-right: 10px;
                }
                
                .dts-licence-info {
                    margin-top: 15px;
                    font-style: italic;
                }
            </style>
            <?php
            return ob_get_clean();
        }
        
		 /**
		 * Traitement AJAX de mise à jour de la licence
		 */
		public function ajax_update_licence() {
			// Vérification du nonce
			if (!isset($_POST['dts_licence_nonce']) || !wp_verify_nonce($_POST['dts_licence_nonce'], 'dts_licence_update_' . $this->plugin_id)) {
				wp_send_json_error(array('message' => __('Security check failed.', 'dts-licence-client')));
			}

			// Vérification des droits
			if (!current_user_can('manage_options')) {
				wp_send_json_error(array('message' => __('Insufficient privileges.', 'dts-licence-client')));
			}

			// Récupération des données
			$action = isset($_POST['dts_licence_action']) ? sanitize_text_field($_POST['dts_licence_action']) : '';

			// Exécution de l'action
			if ($action === 'deactivate') {
				// Pour la désactivation, pas besoin de récupérer la clé de licence
				$result = $this->deactivate_licence();

				// Mettre à jour les options spécifiques du plugin
				$options = get_option(AAC_OPTIONS, array());
				if (is_array($options)) {
					$options['licence_key'] = '';
					$options['is_premium'] = false;
					$options['licence_status'] = 'invalid';
					update_option(AAC_OPTIONS, $options);
				}

				// Générer le HTML pour la mise à jour dynamique
				ob_start();
				?>
				<div class="dts-licence-status-invalid">
					<p>
						<span class="dashicons dashicons-no"></span>
						<?php _e('Aucune licence active.', 'dts-licence-client'); ?>
					</p>
				</div>
				<?php
				$licence_status_html = ob_get_clean();

			} else {
				// Pour les autres actions, récupérer la clé de licence
				$licence_key = isset($_POST['licence_key']) ? sanitize_text_field($_POST['licence_key']) : '';
				$this->set_licence_key($licence_key);

				if ($action === 'activate') {
					$result = $this->activate_licence();

					// Mettre à jour les options spécifiques du plugin
					$options = get_option(AAC_OPTIONS, array());
					if (is_array($options)) {
						$options['licence_key'] = $licence_key;
						$options['is_premium'] = isset($result['success']) ? $result['success'] : false;
						$options['licence_status'] = isset($result['success']) && $result['success'] ? 'valid' : 'invalid';
						update_option(AAC_OPTIONS, $options);
					}
				} else {
					$result = $this->check_licence(true);

					// Mettre à jour les options spécifiques du plugin
					$options = get_option(AAC_OPTIONS, array());
					if (is_array($options)) {
						$options['licence_key'] = $licence_key;
						$options['is_premium'] = isset($result['success']) ? $result['success'] : false;
						$options['licence_status'] = isset($result['success']) && $result['success'] ? 'valid' : 'invalid';
						update_option(AAC_OPTIONS, $options);
					}
				}

				// Générer le HTML pour la mise à jour dynamique
				ob_start();

				if (isset($result['success']) && $result['success']) {
					?>
					<div class="dts-licence-status-valid">
						<p>
							<span class="dashicons dashicons-yes"></span>
							<?php _e('Licence valide', 'dts-licence-client'); ?>
						</p>
						<?php if (isset($result['licence_level'])) : ?>
							<p>
								<strong><?php _e('Type :', 'dts-licence-client'); ?></strong>
								<?php echo esc_html($this->get_licence_level_name($result['licence_level'])); ?>
							</p>
						<?php endif; ?>

						<?php if (isset($result['expiration_date']) && !empty($result['expiration_date'])) : ?>
							<p>
								<strong><?php _e('Expire le :', 'dts-licence-client'); ?></strong>
								<?php echo date_i18n(get_option('date_format'), strtotime($result['expiration_date'])); ?>
							</p>
						<?php endif; ?>

						<?php if (isset($result['active_sites']) && isset($result['max_sites'])) : ?>
							<p>
								<strong><?php _e('Sites :', 'dts-licence-client'); ?></strong>
								<?php printf(
									__('%d sur %d utilisés', 'dts-licence-client'),
									$result['active_sites'],
									$result['max_sites']
								); ?>
							</p>
						<?php endif; ?>
					</div>
					<?php
				} else {
					?>
					<div class="dts-licence-status-invalid">
						<p>
							<span class="dashicons dashicons-no"></span>
							<?php 
							if (isset($result['message'])) {
								echo esc_html($result['message']);
							} else {
								_e('Licence invalide', 'dts-licence-client');
							}
							?>
						</p>
					</div>
					<?php
				}

				$licence_status_html = ob_get_clean();
			}

			// Envoi de la réponse
			if ((isset($result['success']) && $result['success']) || 
				(isset($result['valid']) && $result['valid'])) {
				wp_send_json_success(array(
					'message' => isset($result['message']) ? $result['message'] : __('Licence mise à jour avec succès.', 'dts-licence-client'),
					'is_premium' => isset($result['success']) ? $result['success'] : (isset($result['valid']) ? $result['valid'] : false),
					'licence_status_html' => $licence_status_html
				));
			} else {
				wp_send_json_error(array(
					'message' => isset($result['message']) ? $result['message'] : __('Erreur inconnue.', 'dts-licence-client')
				));
			}
		}
        
        /**
         * Récupérer l'URL du site
         * 
         * @return string
         */
        private function get_site_url() {
            $site_url = get_site_url();
            $parsed_url = parse_url($site_url);
            
            $domain = isset($parsed_url['host']) ? $parsed_url['host'] : '';
            $domain = preg_replace('/^www\./', '', $domain);
            
            return $domain;
        }
        
        /**
         * Récupérer le nom formaté d'un niveau de licence
         * 
         * @param string $level Niveau de licence
         * @return string
         */
        private function get_licence_level_name($level) {
            $levels = array(
                'free' => __('Gratuit', 'dts-licence-client'),
                'single' => __('1 site', 'dts-licence-client'),
                'multiple' => __('Multiple sites', 'dts-licence-client'),
                'unlimited' => __('Illimité', 'dts-licence-client')
            );
            
            return isset($levels[$level]) ? $levels[$level] : $level;
        }
        
        /**
         * Journal de débogage
         * 
         * @param string $message Message à journaliser
         */
        private function log_debug($message) {
            if ($this->options['debug_mode']) {
                error_log('[DTS_Licence_Client_comment] ' . $this->plugin_id . ': ' . $message);
            }
        }
    }
}

/**
 * Fonction d'aide pour créer une instance de la classe DTS_Licence_Client_comment
 * 
 * @param string $plugin_id Identifiant du plugin
 * @return DTS_Licence_Client_comment
 */
function DTS_Licence_Client_comment($plugin_id) {
    return DTS_Licence_Client_comment::instance($plugin_id);
}