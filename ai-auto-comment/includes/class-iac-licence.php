<?php
/**
 * Gestion de la licence pour IA Auto Comment
 * Version hybride utilisant le gestionnaire DTS_Hybrid_Licence_Manager
 */
class AAC_Licence {
    /**
     * Instance du gestionnaire hybride
     * @var DTS_Hybrid_Licence_Manager
     */
    private static $hybrid_manager = null;
    
    /**
     * Initialiser le gestionnaire hybride
     * 
     * @return DTS_Hybrid_Licence_Manager
     */
    private static function get_hybrid_manager() {
        if (self::$hybrid_manager === null) {
            // Inclure le gestionnaire hybride s'il n'est pas déjà chargé
            if (!class_exists('DTS_Hybrid_Licence_Manager')) {
                require_once AAC_PLUGIN_DIR . 'includes/class-dts-hybrid-licence-manager.php';
            }
            
            self::$hybrid_manager = DTS_Hybrid_Licence_Manager::instance(AAC_PLUGIN_ID);
            
            // Configuration du gestionnaire avec la clé publique centralisée
            self::$hybrid_manager->setup(__('IA Auto Comment', AAC_PLUGIN_ID), array(
                'public_key' => AAC_PUBLIC_KEY,
                'licence_server' => 'https://deepthinksoftware.eu',
                'options' => array(
                    'cache_duration' => 86400, // 24 heures
                    'grace_period' => 3,        // 3 jours
                    'retry_delay' => 3600,      // 1 heure
                    'api_timeout' => 15,        // 15 secondes
                    'debug_mode' => defined('WP_DEBUG') && WP_DEBUG
                )
            ));
        }
        
        return self::$hybrid_manager;
    }

    /**
     * Vérifier une clé de licence (méthode hybride)
     * Priorité absolue au fichier local pour éviter les appels réseau
     *
     * @param string $licence_key Clé de licence
     * @param bool $force Forcer la vérification même si un cache existe
     * @return array Résultat de la vérification
     */
    public static function verify_licence($licence_key, $force = false) {
        if (empty($licence_key)) {
            return array(
                'valid' => false,
                'success' => false,
                'message' => __('Licence key cannot be empty.', AAC_PLUGIN_ID),
            );
        }

        $hybrid_manager = self::get_hybrid_manager();
        
        // Toujours vérifier le fichier local en premier
        if ($hybrid_manager->has_licence_file()) {
            $file_result = $hybrid_manager->verify_licence_file($licence_key);
            if ($file_result['valid']) {
                // Mettre à jour les options du plugin avec le résultat du fichier
                self::update_plugin_options($licence_key, $file_result);
                return $file_result;
            }
        }
        
        // Seulement si pas de fichier local valide, essayer en ligne
        $result = $hybrid_manager->verify_licence_online($licence_key, $force);
        
        // Normaliser le résultat pour maintenir la compatibilité
        if (isset($result['valid']) && $result['valid']) {
            $result['success'] = true;
        }
        
        // Mettre à jour les options du plugin
        self::update_plugin_options($licence_key, $result);
        
        return $result;
    }

    /**
     * Vérifier si l'utilisateur a accès aux fonctionnalités premium
     *
     * @return boolean
     */
    public static function has_premium_access() {
        $options = get_option(AAC_OPTIONS);
        
        // Si l'option premium est activée
        if (!empty($options['is_premium'])) {
            return true;
        }
        
        // Vérifier avec le gestionnaire hybride si une clé existe
        if (!empty($options['licence_key'])) {
            $hybrid_manager = self::get_hybrid_manager();
            return $hybrid_manager->is_valid($options['licence_key']);
        }
        
        return false;
    }

    /**
     * Activer la licence
     *
     * @param string $licence_key Clé de licence
     * @return array Résultat de l'activation
     */
    public static function activate_licence($licence_key) {
        return self::verify_licence($licence_key, true);
    }

    /**
     * Désactiver la licence
     *
     * @return array Résultat de la désactivation
     */
    public static function deactivate_licence() {
        // Supprimer le fichier de licence s'il existe
        $hybrid_manager = self::get_hybrid_manager();
        $hybrid_manager->remove_licence_file();
        
        // Récupérer les options
        $options = get_option(AAC_OPTIONS);
        
        // Réinitialiser les options de licence
        $options['licence_key'] = '';
        $options['is_premium'] = false;
        $options['last_licence_check'] = '';
        $options['licence_status'] = '';
        $options['licence_data'] = array();
        
        update_option(AAC_OPTIONS, $options);
        
        // Supprimer le cache
        delete_transient('dts_hybrid_licence_' . AAC_PLUGIN_ID . '_check');
        
        return array(
            'valid' => true,
            'success' => true,
            'message' => __('Licence successfully deactivated.', AAC_PLUGIN_ID)
        );
    }

    /**
     * Installer un fichier de licence uploadé avec étapes détaillées
     * 
     * @param array $file_data Données du fichier ($_FILES)
     * @return array Résultat de l'installation avec étapes
     */
    public static function install_licence_file($file_data) {
        $steps = array();
        $hybrid_manager = self::get_hybrid_manager();
        
        // Étape 1: Validation du fichier uploadé
        $steps['file_validation'] = array(
            'status' => 'processing',
            'message' => __('Validating uploaded file...', AAC_PLUGIN_ID)
        );
        
        // Vérifier que c'est un fichier valide
        if (!isset($file_data['tmp_name']) || !is_uploaded_file($file_data['tmp_name'])) {
            $steps['file_validation'] = array(
                'status' => 'error',
                'message' => __('Invalid file upload.', AAC_PLUGIN_ID)
            );
            
            return array(
                'success' => false,
                'message' => __('Invalid file upload.', AAC_PLUGIN_ID),
                'steps' => $steps
            );
        }
        
        // Vérifier l'extension
        $file_ext = strtolower(pathinfo($file_data['name'], PATHINFO_EXTENSION));
        $allowed_extensions = array('lic', 'json', 'txt');
        
        if (!in_array($file_ext, $allowed_extensions)) {
            $steps['file_validation'] = array(
                'status' => 'error',
                'message' => __('Invalid file type. Allowed: .lic, .json, .txt', AAC_PLUGIN_ID)
            );
            
            return array(
                'success' => false,
                'message' => __('Invalid file type. Allowed: .lic, .json, .txt', AAC_PLUGIN_ID),
                'steps' => $steps
            );
        }
        
        $steps['file_validation'] = array(
            'status' => 'success',
            'message' => __('File validation successful', AAC_PLUGIN_ID)
        );
        
        // Étape 2: Lecture du contenu
        $steps['file_reading'] = array(
            'status' => 'processing',
            'message' => __('Reading licence file content...', AAC_PLUGIN_ID)
        );
        
        $content = file_get_contents($file_data['tmp_name']);
        
        if (empty($content)) {
            $steps['file_reading'] = array(
                'status' => 'error',
                'message' => __('Empty licence file.', AAC_PLUGIN_ID)
            );
            
            return array(
                'success' => false,
                'message' => __('Empty licence file.', AAC_PLUGIN_ID),
                'steps' => $steps
            );
        }
        
        $steps['file_reading'] = array(
            'status' => 'success',
            'message' => __('File content read successfully', AAC_PLUGIN_ID)
        );
        
        // Étape 3: Validation du format JSON
        $steps['json_validation'] = array(
            'status' => 'processing',
            'message' => __('Validating JSON format...', AAC_PLUGIN_ID)
        );
        
        $licence_data = json_decode($content, true);
        
        if (!$licence_data) {
            $steps['json_validation'] = array(
                'status' => 'error',
                'message' => __('Invalid licence file format.', AAC_PLUGIN_ID)
            );
            
            return array(
                'success' => false,
                'message' => __('Invalid licence file format.', AAC_PLUGIN_ID),
                'steps' => $steps
            );
        }
        
        $steps['json_validation'] = array(
            'status' => 'success',
            'message' => __('JSON format validation successful', AAC_PLUGIN_ID)
        );
        
        // Étape 4: Vérification des champs requis
        $steps['fields_validation'] = array(
            'status' => 'processing',
            'message' => __('Checking required fields...', AAC_PLUGIN_ID)
        );
        
        $required_fields = ['domain', 'key', 'expires', 'signature'];
        foreach ($required_fields as $field) {
            if (!isset($licence_data[$field])) {
                $steps['fields_validation'] = array(
                    'status' => 'error',
                    'message' => sprintf(__('Missing required field: %s', AAC_PLUGIN_ID), $field)
                );
                
                return array(
                    'success' => false,
                    'message' => sprintf(__('Missing required field: %s', AAC_PLUGIN_ID), $field),
                    'steps' => $steps
                );
            }
        }
        
        $steps['fields_validation'] = array(
            'status' => 'success',
            'message' => __('All required fields present', AAC_PLUGIN_ID)
        );
        
        // Étape 5: Création du répertoire
        $steps['directory_creation'] = array(
            'status' => 'processing',
            'message' => __('Creating licence directory...', AAC_PLUGIN_ID)
        );
        
        $licence_dir = $hybrid_manager->get_licence_dir();
        if (!file_exists($licence_dir)) {
            if (!wp_mkdir_p($licence_dir)) {
                $steps['directory_creation'] = array(
                    'status' => 'error',
                    'message' => __('Failed to create licence directory.', AAC_PLUGIN_ID)
                );
                
                return array(
                    'success' => false,
                    'message' => __('Failed to create licence directory.', AAC_PLUGIN_ID),
                    'steps' => $steps
                );
            }
        }
        
        $steps['directory_creation'] = array(
            'status' => 'success',
            'message' => __('Licence directory ready', AAC_PLUGIN_ID)
        );
        
        // Étape 6: Sauvegarde du fichier
        $steps['file_saving'] = array(
            'status' => 'processing',
            'message' => __('Saving licence file...', AAC_PLUGIN_ID)
        );
        
        $licence_file_path = $hybrid_manager->get_licence_file_path();
        $result = file_put_contents($licence_file_path, $content);
        
        if ($result === false) {
            $steps['file_saving'] = array(
                'status' => 'error',
                'message' => __('Failed to save licence file.', AAC_PLUGIN_ID)
            );
            
            return array(
                'success' => false,
                'message' => __('Failed to save licence file.', AAC_PLUGIN_ID),
                'steps' => $steps
            );
        }
        
        $steps['file_saving'] = array(
            'status' => 'success',
            'message' => __('Licence file saved successfully', AAC_PLUGIN_ID)
        );
        
        // Étape 7: Validation de la licence
        $steps['licence_validation'] = array(
            'status' => 'processing',
            'message' => __('Validating licence data...', AAC_PLUGIN_ID)
        );
        
        $verification = $hybrid_manager->verify_licence_file($licence_data['key']);
        if (!$verification['valid']) {
            // Supprimer le fichier invalide
            unlink($licence_file_path);
            
            $steps['licence_validation'] = array(
                'status' => 'error',
                'message' => __('Licence validation failed: ', AAC_PLUGIN_ID) . $verification['message']
            );
            
            return array(
                'success' => false,
                'message' => __('Licence file is invalid: ', AAC_PLUGIN_ID) . $verification['message'],
                'steps' => $steps
            );
        }
        
        $steps['licence_validation'] = array(
            'status' => 'success',
            'message' => __('Licence validation successful', AAC_PLUGIN_ID)
        );
        
        // Étape 8: Mise à jour des options
        $steps['options_update'] = array(
            'status' => 'processing',
            'message' => __('Updating plugin options...', AAC_PLUGIN_ID)
        );
        
        $options = get_option(AAC_OPTIONS, array());
        $options['licence_key'] = $licence_data['key'];
        $options['is_premium'] = true;
        $options['licence_status'] = 'valid';
        $options['licence_data'] = $verification;
        $options['last_licence_check'] = current_time('mysql');
        
        if (update_option(AAC_OPTIONS, $options)) {
            $steps['options_update'] = array(
                'status' => 'success',
                'message' => __('Plugin options updated successfully', AAC_PLUGIN_ID)
            );
        } else {
            $steps['options_update'] = array(
                'status' => 'warning',
                'message' => __('Options update completed (no changes needed)', AAC_PLUGIN_ID)
            );
        }
        
        return array(
            'success' => true,
            'message' => __('Licence file installed and validated successfully.', AAC_PLUGIN_ID),
            'licence_key' => $licence_data['key'],
            'steps' => $steps
        );
    }

    /**
     * Supprimer le fichier de licence
     * 
     * @return array Résultat de la suppression
     */
    public static function remove_licence_file() {
        $hybrid_manager = self::get_hybrid_manager();
        return $hybrid_manager->remove_licence_file();
    }

    /**
     * Vérifier si un fichier de licence existe
     * 
     * @return bool
     */
    public static function has_licence_file() {
        $hybrid_manager = self::get_hybrid_manager();
        return $hybrid_manager->has_licence_file();
    }

    /**
     * Obtenir des informations sur la source de validation
     * 
     * @return array Informations sur la source
     */
    public static function get_licence_source_info() {
        $options = get_option(AAC_OPTIONS);
        $licence_key = !empty($options['licence_key']) ? $options['licence_key'] : '';
        
        if (empty($licence_key)) {
            return array(
                'source' => 'none',
                'valid' => false,
                'message' => __('No licence key configured.', AAC_PLUGIN_ID),
                'has_file' => false
            );
        }
        
        $hybrid_manager = self::get_hybrid_manager();
        return $hybrid_manager->get_licence_source_info($licence_key);
    }
    
    /**
     * Mettre à jour les options du plugin avec les résultats de vérification
     * 
     * @param string $licence_key Clé de licence
     * @param array $result Résultat de la vérification
     */
    private static function update_plugin_options($licence_key, $result) {
        $options = get_option(AAC_OPTIONS, array());
        if (!is_array($options)) {
            $options = array(
                'api_provider' => 'anthropic',
                'anthropic_api_key' => '',
                'openai_api_key' => '',
                'mistral_api_key' => '',
                'default_prompt' => DEFAULT_PROMPT,
            );
        }
        
        $options['licence_key'] = $licence_key;
        $options['is_premium'] = isset($result['valid']) ? $result['valid'] : false;
        $options['last_licence_check'] = current_time('mysql');
        $options['licence_status'] = isset($result['valid']) && $result['valid'] ? 'valid' : 'invalid';
        $options['licence_data'] = $result;
        
        update_option(AAC_OPTIONS, $options);
    }

    /**
     * Générer le formulaire de licence pour la page d'administration
     * 
     * @return string HTML du formulaire
     */
    public static function get_licence_form() {
        $options = get_option(AAC_OPTIONS);
        $licence_key = !empty($options['licence_key']) ? $options['licence_key'] : '';
        $is_premium = !empty($options['is_premium']);
        $licence_data = !empty($options['licence_data']) ? $options['licence_data'] : array();
        
        // Obtenir les informations sur la source de validation
        $source_info = self::get_licence_source_info();
        
        ob_start();
        ?>
        <div class="aac-licence-form">
            <h2><?php _e('IA Auto Comment Licence', AAC_PLUGIN_ID); ?></h2>
            
            <?php if (!empty($licence_data)) : ?>
                <div class="aac-licence-status">
                    <?php if (isset($licence_data['valid']) && $licence_data['valid']) : ?>
                        <div class="aac-licence-status-valid">
                            <p>
                                <span class="dashicons dashicons-yes"></span>
                                <?php _e('Valid licence', AAC_PLUGIN_ID); ?>
                                
                                <?php if (isset($licence_data['source'])) : ?>
                                    <span class="licence-source">
                                        <?php
                                        switch ($licence_data['source']) {
                                            case 'file':
                                                echo '<strong>(' . __('Local file', AAC_PLUGIN_ID) . ')</strong>';
                                                break;
                                            case 'online':
                                                echo '<strong>(' . __('Online verification', AAC_PLUGIN_ID) . ')</strong>';
                                                break;
                                        }
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </p>
                            
                            <?php if (isset($licence_data['expiration_date']) && !empty($licence_data['expiration_date'])) : ?>
                                <p>
                                    <strong><?php _e('Expires on:', AAC_PLUGIN_ID); ?></strong>
                                    <?php echo date_i18n(get_option('date_format'), strtotime($licence_data['expiration_date'])); ?>
                                </p>
                            <?php endif; ?>
                            
                            <?php if (isset($licence_data['active_sites']) && isset($licence_data['max_sites'])) : ?>
                                <p>
                                    <strong><?php _e('Sites:', AAC_PLUGIN_ID); ?></strong>
                                    <?php printf(
                                        __('%d of %d used', AAC_PLUGIN_ID),
                                        $licence_data['active_sites'],
                                        $licence_data['max_sites']
                                    ); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php else : ?>
                        <div class="aac-licence-status-invalid">
                            <p>
                                <span class="dashicons dashicons-no"></span>
                                <?php 
                                if (isset($licence_data['message'])) {
                                    echo esc_html($licence_data['message']);
                                } else {
                                    _e('Invalid licence', AAC_PLUGIN_ID);
                                }
                                ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Méthodes de validation -->
            <div class="aac-licence-methods">
                <h3><?php _e('Licence Validation Methods', AAC_PLUGIN_ID); ?></h3>
                
                <!-- Onglets -->
                <div class="aac-licence-tabs">
                    <button type="button" class="aac-tab-button active" data-tab="online">
                        <?php _e('Online Validation', AAC_PLUGIN_ID); ?>
                    </button>
                    <button type="button" class="aac-tab-button" data-tab="file">
                        <?php _e('Offline File', AAC_PLUGIN_ID); ?>
                    </button>
                </div>
                
                <!-- Contenu des onglets -->
                <div class="aac-tab-content">
                    <!-- Validation en ligne -->
                    <div id="tab-online" class="aac-tab-panel active">
                        <form method="post" class="aac-licence-update-form" id="aac-licence-form">
                            <?php wp_nonce_field('aac_licence_nonce', 'aac_licence_nonce'); ?>
                            
                            <div class="aac-form-group">
                                <label for="aac-licence-key">
                                    <?php _e('Licence Key', AAC_PLUGIN_ID); ?>
                                </label>
                                <input type="text" id="aac-licence-key" name="licence_key" value="<?php echo esc_attr($licence_key); ?>" class="regular-text" placeholder="<?php _e('Enter your licence key', AAC_PLUGIN_ID); ?>">
                            </div>
                            
                            <div class="aac-form-actions">
                                <?php if (empty($licence_key) || !$is_premium) : ?>
                                    <button type="submit" name="aac_licence_action" value="activate" class="button button-primary">
                                        <?php _e('Activate Licence', AAC_PLUGIN_ID); ?>
                                    </button>
                                <?php else : ?>
                                    <button type="submit" name="aac_licence_action" value="deactivate" class="button button-secondary">
                                        <?php _e('Deactivate Licence', AAC_PLUGIN_ID); ?>
                                    </button>
                                    <button type="submit" name="aac_licence_action" value="check" class="button button-primary">
                                        <?php _e('Check Licence', AAC_PLUGIN_ID); ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                        
                        <div class="aac-online-info">
                            <p>
                                <strong><?php _e('Note:', AAC_PLUGIN_ID); ?></strong>
                                <?php _e('Online validation requires an internet connection. If you need offline validation, use the "Offline File" tab below.', AAC_PLUGIN_ID); ?>
                            </p>
                        </div>
                    </div>
                    
                    <!-- Validation par fichier -->
                    <div id="tab-file" class="aac-tab-panel">
                        <div class="aac-file-info">
                            <p>
                                <?php _e('Upload a licence file to enable offline validation. This method works completely offline and does not require any internet connection to our servers.', AAC_PLUGIN_ID); ?>
                            </p>
                            
                            <?php if (self::has_licence_file()) : ?>
                                <div class="aac-file-status aac-file-installed">
                                    <span class="dashicons dashicons-yes"></span>
                                    <?php _e('Licence file installed', AAC_PLUGIN_ID); ?>
                                    <button type="button" id="remove-licence-file" class="button button-secondary">
                                        <?php _e('Remove File', AAC_PLUGIN_ID); ?>
                                    </button>
                                </div>
                            <?php else : ?>
                                <div class="aac-file-status aac-file-not-installed">
                                    <span class="dashicons dashicons-no"></span>
                                    <?php _e('No licence file installed', AAC_PLUGIN_ID); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Zone de progression pour l'installation -->
                        <div id="aac-file-progress" class="aac-file-progress" style="display: none;">
                            <h4><?php _e('Installation Progress', AAC_PLUGIN_ID); ?></h4>
                            <div class="aac-progress-steps">
                                <!-- Les étapes seront ajoutées dynamiquement par JavaScript -->
                            </div>
                        </div>
                        
                        <form method="post" enctype="multipart/form-data" id="aac-licence-file-form">
                            <?php wp_nonce_field('aac_licence_file_nonce', 'aac_licence_file_nonce'); ?>
                            
                            <div class="aac-form-group">
                                <label for="licence_file">
                                    <?php _e('Select Licence File', AAC_PLUGIN_ID); ?>
                                </label>
                                <input type="file" id="licence_file" name="licence_file" accept=".lic,.json,.txt" class="regular-text">
                                <p class="description">
                                    <?php _e('Accepted formats: .lic, .json, .txt', AAC_PLUGIN_ID); ?>
                                </p>
                            </div>
                            
                            <div class="aac-form-actions">
                                <button type="submit" name="aac_licence_file_action" value="upload" class="button button-primary">
                                    <?php _e('Install Licence File', AAC_PLUGIN_ID); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <p class="aac-licence-info">
                <?php printf(
                    __('Don\'t have a licence yet? <a href="%s" target="_blank">Purchase a licence</a>.', AAC_PLUGIN_ID),
                    'https://deepthinksoftware.eu/plugins/ai-auto-comment'
                ); ?>
            </p>
        </div>
        <?php
        return ob_get_clean();
    }
}