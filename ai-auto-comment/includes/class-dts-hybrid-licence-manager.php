<?php
/**
 * includes/class-dts-hybrid-licence-manager.php - Gestionnaire de licence hybride réutilisable
 * Système de validation via service web ET fichier local signé
 * 
 * @package DTS_Hybrid_Licence_Manager
 * @version 1.0.0
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('DTS_Hybrid_Licence_Manager')) {
    
    class DTS_Hybrid_Licence_Manager {
        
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
         * Clé publique pour vérification des fichiers signés
         * @var string
         */
        private $public_key;
        
        /**
         * Options de configuration
         * @var array
         */
        private $options;
        
        /**
         * Instances des gestionnaires par plugin
         * @var array
         */
        private static $instances = array();
        
        /**
         * Récupérer l'instance pour un plugin donné
         * 
         * @param string $plugin_id Identifiant du plugin
         * @return DTS_Hybrid_Licence_Manager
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
            $this->licence_server = 'https://deepthinksoftware.eu';
            
            // La clé publique sera définie via setup() - utilisation de la constante centralisée
            $this->public_key = defined('AAC_PUBLIC_KEY') ? AAC_PUBLIC_KEY : '';
            
            // Options par défaut
            $this->options = array(
                'cache_duration' => 86400, // 24 heures
                'grace_period' => 3, // 3 jours
                'retry_delay' => 3600, // 1 heure
                'api_timeout' => 15, // 15 secondes
                'debug_mode' => false,
                'licence_dir' => 'licence', // Répertoire des fichiers de licence
                'file_extension' => '.lic' // Extension des fichiers de licence
            );
        }
        
        /**
         * Configuration du gestionnaire
         * 
         * @param string $plugin_name Nom du plugin
         * @param array $config Configuration
         * @return self
         */
        public function setup($plugin_name, $config = array()) {
            $this->plugin_name = $plugin_name;
            
            // Fusionner les options
            if (isset($config['options'])) {
                $this->options = wp_parse_args($config['options'], $this->options);
            }
            
            // Définir la clé publique si fournie (sinon utiliser la constante centralisée)
            if (isset($config['public_key']) && !empty($config['public_key'])) {
                $this->public_key = $config['public_key'];
            } elseif (defined('AAC_PUBLIC_KEY')) {
                $this->public_key = AAC_PUBLIC_KEY;
            }
            
            // Définir le serveur de licence si fourni
            if (isset($config['licence_server']) && !empty($config['licence_server'])) {
                $this->licence_server = $config['licence_server'];
            }
            
            return $this;
        }
        
        /**
         * Vérifier une licence (méthode hybride)
         * Priorité : 1) Fichier local, 2) Service web
         * 
         * @param string $licence_key Clé de licence
         * @param bool $force Forcer la vérification même si en cache
         * @return array Résultat de la vérification
         */
        public function verify_licence($licence_key, $force = false) {
            if (empty($licence_key)) {
                return array(
                    'valid' => false,
                    'source' => 'error',
                    'message' => __('Licence key cannot be empty.', 'dts-hybrid-licence'),
                );
            }
            
            // 1. Vérifier d'abord s'il existe un fichier de licence local
            $file_result = $this->verify_licence_file($licence_key);
            
            if ($file_result['valid']) {
                $this->log_debug('Licence validée via fichier local');
                return $file_result;
            }
            
            $this->log_debug('Pas de fichier de licence valide, vérification via service web');
            
            // 2. Si pas de fichier valide, vérifier via service web
            return $this->verify_licence_online($licence_key, $force);
        }
        
        /**
         * Vérifier la licence via fichier local
         * 
         * @param string $licence_key Clé de licence
         * @return array Résultat de la vérification
         */
        public function verify_licence_file($licence_key) {
            $licence_file_path = $this->get_licence_file_path();
            
            $this->log_debug('Vérification fichier licence: ' . $licence_file_path);
            
            // Vérifier si le fichier existe
            if (!file_exists($licence_file_path)) {
                $this->log_debug('Fichier de licence non trouvé');
                return array(
                    'valid' => false,
                    'source' => 'file',
                    'message' => __('No licence file found.', 'dts-hybrid-licence'),
                );
            }
            
            try {
                // Lire le fichier de licence
                $licence_content = file_get_contents($licence_file_path);
                if ($licence_content === false) {
                    $this->log_debug('Impossible de lire le fichier de licence');
                    return array(
                        'valid' => false,
                        'source' => 'file',
                        'message' => __('Unable to read licence file.', 'dts-hybrid-licence'),
                    );
                }
                
                $licence_data = json_decode($licence_content, true);
                
                if (!$licence_data) {
                    $this->log_debug('Fichier de licence JSON invalide');
                    return array(
                        'valid' => false,
                        'source' => 'file',
                        'message' => __('Corrupted licence file.', 'dts-hybrid-licence'),
                    );
                }
                
                // Vérifier les champs obligatoires
                $required_fields = ['domain', 'key', 'expires', 'signature'];
                foreach ($required_fields as $field) {
                    if (!isset($licence_data[$field])) {
                        $this->log_debug('Champ manquant dans le fichier de licence: ' . $field);
                        return array(
                            'valid' => false,
                            'source' => 'file',
                            'message' => sprintf(__('Missing field in licence file: %s', 'dts-hybrid-licence'), $field),
                        );
                    }
                }
                
                // Vérifier le domaine
                $current_domain = $this->get_site_domain();
                if ($licence_data['domain'] !== $current_domain) {
                    $this->log_debug('Domaine non autorisé. Attendu: ' . $current_domain . ', trouvé: ' . $licence_data['domain']);
                    return array(
                        'valid' => false,
                        'source' => 'file',
                        'message' => __('Licence not authorized for this domain.', 'dts-hybrid-licence'),
                    );
                }
                
                // Vérifier la clé (nettoyer les deux pour la comparaison)
                $clean_file_key = strtoupper(str_replace(array('-', ' '), '', $licence_data['key']));
                $clean_input_key = strtoupper(str_replace(array('-', ' '), '', $licence_key));
                
                if ($clean_file_key !== $clean_input_key) {
                    $this->log_debug('Clé de licence ne correspond pas. Fichier: ' . $clean_file_key . ', Fournie: ' . $clean_input_key);
                    return array(
                        'valid' => false,
                        'source' => 'file',
                        'message' => __('Licence key mismatch.', 'dts-hybrid-licence'),
                    );
                }
                
                // Vérifier l'expiration
                if (strtotime($licence_data['expires']) < time()) {
                    $this->log_debug('Licence expirée');
                    return array(
                        'valid' => false,
                        'source' => 'file',
                        'message' => __('Licence has expired.', 'dts-hybrid-licence'),
                    );
                }
                
                // Vérifier la signature si la clé publique est disponible
                if (!empty($this->public_key)) {
                    // Nettoyer la clé pour la vérification (supprimer les tirets)
                    $clean_key = strtoupper(str_replace(array('-', ' '), '', $licence_data['key']));
                    
                    $data_to_verify = $clean_key . ':' . $licence_data['domain'] . ':' . $licence_data['expires'];
                    $signature = base64_decode($licence_data['signature']);
                    
                    $this->log_debug('Vérification signature - Données: ' . $data_to_verify);
                    
                    $verify_result = openssl_verify($data_to_verify, $signature, $this->public_key, OPENSSL_ALGO_SHA256);
                    
                    if ($verify_result !== 1) {
                        $this->log_debug('Signature de licence invalide. Code retour OpenSSL: ' . $verify_result);
                        return array(
                            'valid' => false,
                            'source' => 'file',
                            'message' => __('Invalid licence signature.', 'dts-hybrid-licence'),
                        );
                    }
                    
                    $this->log_debug('Signature de licence valide');
                } else {
                    $this->log_debug('Clé publique non disponible - signature non vérifiée');
                }
                
                $this->log_debug('Licence valide via fichier local');
                
                // Licence valide
                return array(
                    'valid' => true,
                    'success' => true,
                    'source' => 'file',
                    'message' => __('Valid licence (local file).', 'dts-hybrid-licence'),
                    'expiration_date' => $licence_data['expires'],
                    'generated' => isset($licence_data['generated']) ? $licence_data['generated'] : null,
                    'max_sites' => isset($licence_data['max_sites']) ? $licence_data['max_sites'] : 1,
                );
                
            } catch (Exception $e) {
                $this->log_debug('Erreur lors de la lecture du fichier de licence: ' . $e->getMessage());
                return array(
                    'valid' => false,
                    'source' => 'file',
                    'message' => sprintf(__('Error reading licence file: %s', 'dts-hybrid-licence'), $e->getMessage()),
                );
            }
        }
        
        /**
         * Vérifier la licence via service web
         * 
         * @param string $licence_key Clé de licence
         * @param bool $force Forcer la vérification
         * @return array Résultat de la vérification
         */
        public function verify_licence_online($licence_key, $force = false) {
            // Vérifier le cache si on ne force pas
            if (!$force) {
                $cached = get_transient('dts_hybrid_licence_' . $this->plugin_id . '_check');
                if ($cached !== false) {
                    return $cached;
                }
            }
            
            // Préparer la requête
            $api_url = trailingslashit($this->licence_server) . 'wp-json/dts-licence/v1/verify';
            $site_domain = $this->get_site_domain();
            
            $query_args = array(
                'licence_key' => $licence_key,
                'plugin_name' => $this->plugin_id,
                'site_url' => $site_domain,
                'version' => '1.0.0'
            );
            
            $url = add_query_arg($query_args, $api_url);
            
            $this->log_debug('Vérification de licence en ligne - URL: ' . $url);
            
            // Effectuer la requête
            $response = wp_remote_get($url, array(
                'timeout' => $this->options['api_timeout'],
                'sslverify' => true
            ));
            
            // Traiter les erreurs de connexion
            if (is_wp_error($response)) {
                $this->log_debug('Erreur de connexion: ' . $response->get_error_message());
                
                return array(
                    'valid' => false,
                    'source' => 'online',
                    'message' => $response->get_error_message()
                );
            }
            
            $response_code = wp_remote_retrieve_response_code($response);
            
            if ($response_code !== 200) {
                $this->log_debug('Erreur HTTP: ' . $response_code);
                
                return array(
                    'valid' => false,
                    'source' => 'online',
                    'message' => sprintf(__('HTTP Error: %s', 'dts-hybrid-licence'), $response_code)
                );
            }
            
            // Décoder la réponse JSON
            $licence_data = json_decode(wp_remote_retrieve_body($response), true);
            
            if (empty($licence_data) || !is_array($licence_data)) {
                $this->log_debug('Réponse invalide du serveur de licences');
                
                return array(
                    'valid' => false,
                    'source' => 'online',
                    'message' => __('Invalid response from licence server.', 'dts-hybrid-licence')
                );
            }
            
            // Ajouter la source à la réponse
            $licence_data['source'] = 'online';
            
            // Mettre en cache le résultat
            set_transient('dts_hybrid_licence_' . $this->plugin_id . '_check', $licence_data, $this->options['cache_duration']);
            
            return $licence_data;
        }
        
        /**
         * Générer l'URL de téléchargement du fichier de licence
         * 
         * @param string $licence_key Clé de licence
         * @return string URL de téléchargement
         */
        public function get_licence_download_url($licence_key) {
            $api_url = trailingslashit($this->licence_server) . 'wp-json/dts-licence/v1/download';
            $site_domain = $this->get_site_domain();
            
            $query_args = array(
                'licence_key' => $licence_key,
                'plugin_name' => $this->plugin_id,
                'site_url' => $site_domain,
                'format' => 'json'
            );
            
            return add_query_arg($query_args, $api_url);
        }
        
        /**
         * Installer un fichier de licence téléchargé
         * 
         * @param array $file_data Données du fichier uploadé ($_FILES)
         * @return array Résultat de l'installation
         */
        public function install_licence_file($file_data) {
            // Vérifier que c'est un fichier valide
            if (!isset($file_data['tmp_name']) || !is_uploaded_file($file_data['tmp_name'])) {
                $this->log_debug('Fichier upload invalide');
                return array(
                    'success' => false,
                    'message' => __('Invalid file upload.', 'dts-hybrid-licence')
                );
            }
            
            // Vérifier l'extension
            $file_ext = strtolower(pathinfo($file_data['name'], PATHINFO_EXTENSION));
            $allowed_extensions = array('lic', 'json', 'txt');
            
            if (!in_array($file_ext, $allowed_extensions)) {
                $this->log_debug('Extension de fichier non autorisée: ' . $file_ext);
                return array(
                    'success' => false,
                    'message' => __('Invalid file type. Allowed: .lic, .json, .txt', 'dts-hybrid-licence')
                );
            }
            
            // Lire le contenu du fichier
            $content = file_get_contents($file_data['tmp_name']);
            
            if (empty($content)) {
                $this->log_debug('Fichier de licence vide');
                return array(
                    'success' => false,
                    'message' => __('Empty licence file.', 'dts-hybrid-licence')
                );
            }
            
            // Vérifier que c'est un JSON valide
            $licence_data = json_decode($content, true);
            
            if (!$licence_data) {
                $this->log_debug('Format JSON invalide dans le fichier de licence');
                return array(
                    'success' => false,
                    'message' => __('Invalid licence file format.', 'dts-hybrid-licence')
                );
            }
            
            // Vérifier les champs requis
            $required_fields = ['domain', 'key', 'expires', 'signature'];
            foreach ($required_fields as $field) {
                if (!isset($licence_data[$field])) {
                    $this->log_debug('Champ requis manquant: ' . $field);
                    return array(
                        'success' => false,
                        'message' => sprintf(__('Missing required field: %s', 'dts-hybrid-licence'), $field)
                    );
                }
            }
            
            // Créer le répertoire de licence si nécessaire
            $licence_dir = $this->get_licence_dir();
            if (!file_exists($licence_dir)) {
                if (!wp_mkdir_p($licence_dir)) {
                    $this->log_debug('Impossible de créer le répertoire de licence: ' . $licence_dir);
                    return array(
                        'success' => false,
                        'message' => __('Failed to create licence directory.', 'dts-hybrid-licence')
                    );
                }
            }
            
            // Sauvegarder le fichier
            $licence_file_path = $this->get_licence_file_path();
            $result = file_put_contents($licence_file_path, $content);
            
            if ($result === false) {
                $this->log_debug('Impossible de sauvegarder le fichier de licence: ' . $licence_file_path);
                return array(
                    'success' => false,
                    'message' => __('Failed to save licence file.', 'dts-hybrid-licence')
                );
            }
            
            $this->log_debug('Fichier de licence installé avec succès: ' . $licence_file_path);
            
            // Vérifier le fichier installé pour s'assurer qu'il est valide
            $verification = $this->verify_licence_file($licence_data['key']);
            if (!$verification['valid']) {
                // Supprimer le fichier invalide
                unlink($licence_file_path);
                $this->log_debug('Fichier de licence installé mais invalide, supprimé');
                return array(
                    'success' => false,
                    'message' => __('Licence file is invalid: ', 'dts-hybrid-licence') . $verification['message']
                );
            }
            
            return array(
                'success' => true,
                'message' => __('Licence file installed successfully.', 'dts-hybrid-licence'),
                'licence_key' => $licence_data['key']
            );
        }
        
        /**
         * Supprimer le fichier de licence local
         * 
         * @return array Résultat de la suppression
         */
        public function remove_licence_file() {
            $licence_file_path = $this->get_licence_file_path();
            
            if (!file_exists($licence_file_path)) {
                return array(
                    'success' => true,
                    'message' => __('No licence file to remove.', 'dts-hybrid-licence')
                );
            }
            
            if (unlink($licence_file_path)) {
                $this->log_debug('Fichier de licence supprimé: ' . $licence_file_path);
                return array(
                    'success' => true,
                    'message' => __('Licence file removed successfully.', 'dts-hybrid-licence')
                );
            } else {
                $this->log_debug('Impossible de supprimer le fichier de licence: ' . $licence_file_path);
                return array(
                    'success' => false,
                    'message' => __('Failed to remove licence file.', 'dts-hybrid-licence')
                );
            }
        }
        
        /**
         * Vérifier si un fichier de licence existe
         * 
         * @return bool
         */
        public function has_licence_file() {
            $licence_file_path = $this->get_licence_file_path();
            $exists = file_exists($licence_file_path);
            $this->log_debug('Vérification existence fichier licence: ' . $licence_file_path . ' = ' . ($exists ? 'oui' : 'non'));
            return $exists;
        }
        
        /**
         * Obtenir le chemin du répertoire de licence
         * 
         * @return string
         */
        public function get_licence_dir() {
            $upload_dir = wp_upload_dir();
            return trailingslashit($upload_dir['basedir']) . 'dts-licences/' . $this->plugin_id;
        }
        
        /**
         * Obtenir le chemin du fichier de licence
         * 
         * @return string
         */
        public function get_licence_file_path() {
            return $this->get_licence_dir() . '/licence' . $this->options['file_extension'];
        }
        
        /**
         * Obtenir le domaine du site
         * 
         * @return string
         */
        private function get_site_domain() {
            $site_url = get_site_url();
            $parsed_url = parse_url($site_url);
            
            $domain = isset($parsed_url['host']) ? $parsed_url['host'] : '';
            $domain = preg_replace('/^www\./', '', $domain);
            
            return $domain;
        }
        
        /**
         * Log de débogage
         * 
         * @param string $message Message à logger
         */
        private function log_debug($message) {
            if ($this->options['debug_mode']) {
                error_log('[DTS_Hybrid_Licence_Manager] ' . $this->plugin_id . ': ' . $message);
            }
        }
        
        /**
         * Vérifier si la licence est valide (méthode simple)
         * 
         * @param string $licence_key Clé de licence
         * @return bool
         */
        public function is_valid($licence_key) {
            if (empty($licence_key)) {
                return false;
            }
            
            $result = $this->verify_licence($licence_key);
            
            return isset($result['valid']) && $result['valid'] === true;
        }
        
        /**
         * Obtenir des informations sur la source de validation de la licence
         * 
         * @param string $licence_key Clé de licence
         * @return array Informations sur la source
         */
        public function get_licence_source_info($licence_key) {
            if (empty($licence_key)) {
                return array('source' => 'none', 'message' => 'No licence key');
            }
            
            $result = $this->verify_licence($licence_key);
            
            return array(
                'source' => isset($result['source']) ? $result['source'] : 'unknown',
                'valid' => isset($result['valid']) ? $result['valid'] : false,
                'message' => isset($result['message']) ? $result['message'] : '',
                'has_file' => $this->has_licence_file()
            );
        }
    }
}

/**
 * Fonction helper pour créer une instance
 * 
 * @param string $plugin_id Identifiant du plugin
 * @return DTS_Hybrid_Licence_Manager
 */
function DTS_Hybrid_Licence_Manager($plugin_id) {
    return DTS_Hybrid_Licence_Manager::instance($plugin_id);
}