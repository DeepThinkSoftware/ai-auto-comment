<?php
/**
 * Administration du plugin
 */
class AAC_Admin {
    /**
     * Initialiser l'admin
     */
    public function init() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_AAC_test_api', array($this, 'ajax_test_api'));
        add_action('wp_ajax_AAC_generate_comments', array($this, 'ajax_generate_comments'));
        add_action('wp_ajax_AAC_check_task_status', array($this, 'ajax_check_task_status'));
        add_action('wp_ajax_AAC_licence_action', array($this, 'ajax_licence_action'));
        add_action('wp_ajax_AAC_licence_file_action', array($this, 'ajax_licence_file_action'));
    }

    /**
     * Ajouter les pages d'administration
     */
	public function add_admin_menu() {
		// Menu principal reste inchangé
		add_menu_page(
			__('IA Auto Comment', AAC_PLUGIN_ID),
			__('IA Auto Comment', AAC_PLUGIN_ID),
			'manage_options',
			AAC_PLUGIN_ID, // 'ai-auto-comment'
			array($this, 'settings_page'),
			'dashicons-format-chat',
			70
		);

		// Sous-menus cohérents
		add_submenu_page(
			AAC_PLUGIN_ID,
			__('Settings', AAC_PLUGIN_ID),
			__('Settings', AAC_PLUGIN_ID),
			'manage_options',
			AAC_PLUGIN_ID, // Même slug que le menu principal
			array($this, 'settings_page')
		);

		add_submenu_page(
			AAC_PLUGIN_ID,
			__('Generate Comments', AAC_PLUGIN_ID),
			__('Generate Comments', AAC_PLUGIN_ID),
			'manage_options',
			AAC_PLUGIN_ID . '-generate', // 'ai-auto-comment-generate'
			array($this, 'generate_page')
		);

		add_submenu_page(
			AAC_PLUGIN_ID,
			__('Licence', AAC_PLUGIN_ID),
			__('Licence', AAC_PLUGIN_ID),
			'manage_options',
			AAC_PLUGIN_ID . '-licence', // 'ai-auto-comment-licence'
			array($this, 'licence_page')
		);
	}

    /**
     * Enregistrer les scripts et styles admin
     */
    public function enqueue_scripts($hook) {
        if (strpos($hook, AAC_PLUGIN_ID) === false) {
            return;
        }
        
        // Enqueue Select2 pour les pages de génération
        if (strpos($hook, 'generate') !== false) {
            // Enqueue Select2 depuis WordPress core si disponible, sinon depuis CDN
            if (wp_script_is('select2', 'registered')) {
                wp_enqueue_script('select2');
                wp_enqueue_style('select2');
            } else {
                // Fallback vers CDN
                wp_enqueue_script(
                    'select2',
                    'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js',
                    array('jquery'),
                    '4.0.13',
                    true
                );
                wp_enqueue_style(
                    'select2',
                    'https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css',
                    array(),
                    '4.0.13'
                );
            }
        }
        
        wp_enqueue_style('iac-admin-css', AAC_PLUGIN_URL . 'admin/css/admin.css', array(), AAC_VERSION);
        wp_enqueue_script('iac-admin-js', AAC_PLUGIN_URL . 'admin/js/admin.js', array('jquery'), time(), true);
        
        // Récupérer les options pour passer le statut premium
        $options = get_option(AAC_OPTIONS);
        $is_premium = !empty($options['is_premium']);
        
        wp_localize_script('iac-admin-js', 'AAC_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('iac-ajax-nonce'),
            'timeout_error' => __('Request timed out. Please try again.', AAC_PLUGIN_ID),
            'api_error' => __('Error connecting to API: ', AAC_PLUGIN_ID),
            'api_success' => __('API connection successful!', AAC_PLUGIN_ID),
            'saving' => __('Saving...', AAC_PLUGIN_ID),
            'saved' => __('Settings saved!', AAC_PLUGIN_ID),
            'is_premium' => $is_premium,
            'free_limit_article' => AAC_FREE_ARTICLE_LIMIT,
            'free_limit_comment' => AAC_FREE_COMMENT_LIMIT,
            'search_placeholder' => __('Type to search articles...', AAC_PLUGIN_ID),
            'no_results' => __('No articles found', AAC_PLUGIN_ID),
            'loading' => __('Loading...', AAC_PLUGIN_ID),
            'select_articles' => __('Select articles', AAC_PLUGIN_ID),
            'select_categories' => __('Select categories', AAC_PLUGIN_ID)
        ));
        
        // Ajouter une variable globale pour le statut premium
        wp_add_inline_script('iac-admin-js', 'window.AAC_is_premium = ' . ($is_premium ? 'true' : 'false') . ';', 'before');
    }

    /**
     * Page des paramètres
     */
    public function settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $options = get_option(AAC_OPTIONS);
        
        // Gérer la soumission du formulaire
        if (isset($_POST['AAC_save_settings']) && check_admin_referer('AAC_settings_nonce')) {
            $options['api_provider'] = sanitize_text_field($_POST['api_provider']);
            // Sauvegarder les modèles sélectionnés
			$options['anthropic_model'] = sanitize_text_field($_POST['anthropic_model']);
			$options['openai_model'] = sanitize_text_field($_POST['openai_model']);
			$options['mistral_model'] = sanitize_text_field($_POST['mistral_model']);
            // Enregistrer les clés API seulement si elles ont été modifiées
            if (!empty($_POST['anthropic_api_key'])) {
                $options['anthropic_api_key'] = AAC_Encryption::encrypt(sanitize_text_field($_POST['anthropic_api_key']));
            }
            
            if (!empty($_POST['openai_api_key'])) {
                $options['openai_api_key'] = AAC_Encryption::encrypt(sanitize_text_field($_POST['openai_api_key']));
            }
            
            if (!empty($_POST['mistral_api_key'])) {
                $options['mistral_api_key'] = AAC_Encryption::encrypt(sanitize_text_field($_POST['mistral_api_key']));
            }
            
            $options['default_prompt'] = stripslashes_deep(wp_kses_post($_POST['default_prompt']));
            
            update_option(AAC_OPTIONS, $options);
            
            echo '<div class="notice notice-success is-dismissible"><p>' . __('Settings saved!', AAC_PLUGIN_ID) . '</p></div>';
        }
        
        // Afficher la page
        include(AAC_PLUGIN_DIR . 'admin/partials/settings-page.php');
    }

    /**
     * Page de génération des commentaires
     */
    public function generate_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        include(AAC_PLUGIN_DIR . 'admin/partials/generate-page.php');
    }
	/**
	 * Page de gestion de la licence
	 */
	public function licence_page() {
		if (!current_user_can('manage_options')) {
			return;
		}

		// Afficher la page avec le formulaire de licence hybride
		echo '<div class="wrap">';
		echo '<h1>' . esc_html__('IA Auto Comment Licence', AAC_PLUGIN_ID) . '</h1>';

		// Utiliser le nouveau formulaire hybride
		echo AAC_Licence::get_licence_form();

		// Section des fonctionnalités premium
		echo '<div class="aac-licence-info" style="margin-top: 30px; padding: 20px; background: #fff; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">';
		echo '<h2>' . __('Fonctionnalités Premium', AAC_PLUGIN_ID) . '</h2>';
		echo '<ul class="aac-features-list" style="margin: 20px 0;">';
		echo '<li><span class="dashicons dashicons-yes" style="color: #46b450;"></span> ' . __('Traitement illimité d\'articles', AAC_PLUGIN_ID) . '</li>';
		echo '<li><span class="dashicons dashicons-yes" style="color: #46b450;"></span> ' . __('Génération illimitée de commentaires', AAC_PLUGIN_ID) . '</li>';
		echo '<li><span class="dashicons dashicons-yes" style="color: #46b450;"></span> ' . __('Support prioritaire', AAC_PLUGIN_ID) . '</li>';
		echo '<li><span class="dashicons dashicons-yes" style="color: #46b450;"></span> ' . __('Mises à jour gratuites pendant un an', AAC_PLUGIN_ID) . '</li>';
		echo '<li><span class="dashicons dashicons-yes" style="color: #46b450;"></span> ' . __('Validation de licence hors ligne', AAC_PLUGIN_ID) . '</li>';
		echo '</ul>';
		echo '<p>';
		echo __('Vous n\'avez pas de licence ?', AAC_PLUGIN_ID) . ' ';
		echo '<a href="https://deepthinksoftware.eu/plugins/ai-auto-comment" target="_blank" class="button button-primary">' . __('Obtenir une clé de licence', AAC_PLUGIN_ID) . '</a>';
		echo '</p>';
		echo '</div>';

		echo '</div>';
	}

    /**
     * AJAX - Tester la connexion à l'API
     */
    public function ajax_test_api() {
        check_ajax_referer('iac-ajax-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', AAC_PLUGIN_ID)));
        }
        
        $provider = sanitize_text_field($_POST['provider']);
        $api_key = sanitize_text_field($_POST['api_key']);
        
        $options = get_option(AAC_OPTIONS);
        
        // Si pas de clé fournie, utiliser celle sauvegardée
        if (empty($api_key) && !empty($options[$provider . '_api_key'])) {
            $api_key = AAC_Encryption::decrypt($options[$provider . '_api_key']);
        }
        
        if (empty($api_key)) {
            wp_send_json_error(array('message' => __('API key is required.', AAC_PLUGIN_ID)));
        }
        
        $result = AAC_API::test_connection($provider, $api_key);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('API connection successful!', AAC_PLUGIN_ID)));
    }

    /**
     * AJAX - Générer des commentaires
     */
public function ajax_generate_comments() {
        check_ajax_referer('iac-ajax-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', AAC_PLUGIN_ID)));
        }
        
        // Récupérer les paramètres
        $selection_method = sanitize_text_field($_POST['selection_method']);
        $post_ids = array();
        
        switch ($selection_method) {
            case 'individual':
                $post_ids = array_map('intval', (array)$_POST['post_ids']);
                break;
                
            case 'category':
                $category_ids = array_map('intval', (array)$_POST['category_ids']);
                
                $args = array(
                    'post_type' => 'post',
                    'posts_per_page' => -1,
                    'tax_query' => array(
                        array(
                            'taxonomy' => 'category',
                            'field' => 'term_id',
                            'terms' => $category_ids,
                        ),
                    ),
                );
                
                $query = new WP_Query($args);
                
                if ($query->have_posts()) {
                    while ($query->have_posts()) {
                        $query->the_post();
                        $post_ids[] = get_the_ID();
                    }
                }
                
                wp_reset_postdata();
                break;
                
            case 'date_range':
                $date_from = sanitize_text_field($_POST['date_from']);
                $date_to = sanitize_text_field($_POST['date_to']);
                
                $args = array(
                    'post_type' => 'post',
                    'posts_per_page' => -1,
                    'date_query' => array(
                        array(
                            'after' => $date_from,
                            'before' => $date_to,
                            'inclusive' => true,
                        ),
                    ),
                );
                
                $query = new WP_Query($args);
                
                if ($query->have_posts()) {
                    while ($query->have_posts()) {
                        $query->the_post();
                        $post_ids[] = get_the_ID();
                    }
                }
                
                wp_reset_postdata();
                break;
        }
        
        if (empty($post_ids)) {
            wp_send_json_error(array('message' => __('No posts found matching the criteria.', AAC_PLUGIN_ID)));
        }
        
        // Paramètres des commentaires
        $comments_count_method = sanitize_text_field($_POST['comments_count_method']);
        $comments_count = 0;
        
        if ($comments_count_method === 'fixed') {
            $comments_count = intval($_POST['comments_count']);
        } else {
            $min = intval($_POST['comments_count_min']);
            $max = intval($_POST['comments_count_max']);
            $comments_count = rand($min, $max);
        }
        
        // Vérifier les limites de la version gratuite
        $check_limits = AAC_Comments::check_free_limits($post_ids, $comments_count);
        
        if (is_wp_error($check_limits)) {
            wp_send_json_error(array('message' => $check_limits->get_error_message()));
        }
        
        // Limites gratuites
        $options = get_option(AAC_OPTIONS);
        $is_premium = !empty($options['is_premium']);
        
        if (!$is_premium) {
            $post_ids = array_slice($post_ids, 0, AAC_FREE_ARTICLE_LIMIT);
            $comments_count = min($comments_count, AAC_FREE_COMMENT_LIMIT);
        }
        
        // Paramètres supplémentaires
        $enable_nested = isset($_POST['enable_nested']) && $_POST['enable_nested'] == '1';
        $nested_depth = $enable_nested ? intval($_POST['nested_depth']) : 0;
        
        // Dates des commentaires
        $comment_date_method = sanitize_text_field($_POST['comment_date_method']);
        $date_range_start = null;
        $date_range_end = null;
        
        switch ($comment_date_method) {
            case 'random_past':
                $days_back = intval($_POST['days_back']);
                $date_range_end = current_time('mysql');
                $date_range_start = date('Y-m-d H:i:s', strtotime("-$days_back days"));
                break;
                
            case 'custom_range':
                $date_range_start = sanitize_text_field($_POST['comment_date_from']) . ' 00:00:00';
                $date_range_end = sanitize_text_field($_POST['comment_date_to']) . ' 23:59:59';
                break;
        }
        
        $custom_prompt = wp_kses_post($_POST['custom_prompt']);
        $comment_status = isset($_POST['comment_status']) ? intval($_POST['comment_status']) : 1;
        
        // Traitement direct avec debug détaillé
        $tasks = array();
        
        foreach ($post_ids as $post_id) {
            $post = get_post($post_id);
            if (!$post) continue;
            
            // Debug : Information de départ
            $debug_info = array();
            $debug_info[] = "=== DEBUG GÉNÉRATION ===";
            $debug_info[] = "Post ID: $post_id";
            $debug_info[] = "Titre: " . $post->post_title;
            $debug_info[] = "Commentaires demandés: $comments_count";
            
            // Traitement immédiat
            $result = AAC_Comments::generate_for_post(
                $post_id, 
                $comments_count, 
                $nested_depth, 
                $date_range_start, 
                $date_range_end, 
                $custom_prompt,
                $comment_status
            );
            
            // Debug : Analyser le résultat
            if (is_wp_error($result)) {
                $debug_info[] = "ERREUR: " . $result->get_error_message();
                $status = 'failed';
                $error_message = $result->get_error_message();
                $formatted_result = '';
            } else {
                $debug_info[] = "Type résultat: " . gettype($result);
                
                if (is_array($result)) {
                    $debug_info[] = "Nombre d'éléments: " . count($result);
                    
                    // Vérifier le contenu
                    foreach ($result as $i => $comment) {
                        if (isset($comment['id'])) {
                            $debug_info[] = "Commentaire $i: ID=" . $comment['id'] . ", Auteur=" . $comment['author'];
                        } else {
                            $debug_info[] = "Commentaire $i: Pas d'ID - " . print_r($comment, true);
                        }
                    }
                    
                    $status = 'completed';
                    $error_message = '';
                    
                    // Formater le résultat pour l'affichage
                    $formatted_result = '<div class="iac-comments-preview">';
                    foreach ($result as $comment) {
                        $formatted_result .= AAC_Comments::format_preview($comment);
                    }
                    $formatted_result .= '</div>';
                    
                } else {
                    $debug_info[] = "PROBLÈME: Résultat pas un tableau";
                    $status = 'failed';
                    $error_message = 'Résultat invalide: ' . gettype($result);
                    $formatted_result = '';
                }
            }
            
            // Récupérer les erreurs d'affichage
            $errors_display = '';
            if (class_exists('AAC_Error_Display')) {
                $errors = AAC_Error_Display::get_errors();
                if (!empty($errors)) {
                    $errors_display = $this->format_errors_display($errors);
                } else {
                    $debug_info[] = "Aucune erreur dans AAC_Error_Display";
                }
            } else {
                $debug_info[] = "PROBLÈME: Classe AAC_Error_Display introuvable";
            }
            
            // Ajouter les infos de debug à l'affichage des erreurs
            $debug_display = '<div class="aac-errors-display">';
            $debug_display .= '<h4>Informations de debug :</h4>';
            foreach ($debug_info as $info) {
                $debug_display .= '<div class="aac-error-item aac-info">';
                $debug_display .= '<span class="message">' . esc_html($info) . '</span>';
                $debug_display .= '</div>';
            }
            $debug_display .= '</div>';
            
            $tasks[] = array(
                'task_id' => 'direct_' . $post_id,
                'post_id' => $post_id,
                'post_title' => $post->post_title,
                'comments_count' => $comments_count,
                'nested_depth' => $nested_depth,
                'status' => $status,
                'result' => $formatted_result,
                'error' => $error_message,
                'errors_display' => $debug_display . $errors_display
            );
            
            // Nettoyer les erreurs pour le prochain article
            if (class_exists('AAC_Error_Display')) {
                AAC_Error_Display::clear_errors();
            }
        }
        
        wp_send_json_success(array(
            'message' => sprintf(
                _n(
                    'Processing 1 article to generate comments.',
                    'Processing %d articles to generate comments.',
                    count($tasks),
                    AAC_PLUGIN_ID
                ),
                count($tasks)
            ),
            'tasks' => $tasks,
        ));
    }
    /**
     * AJAX - Vérifier le statut d'une tâche
     */
	public function ajax_check_task_status() {
        check_ajax_referer('iac-ajax-nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Insufficient permissions.', AAC_PLUGIN_ID)));
        }
        
        $task_id = sanitize_text_field($_POST['task_id']);
        
        // Si c'est une tâche directe (nouveau système)
        if (strpos($task_id, 'direct_') === 0) {
            wp_send_json_success(array(
                'status' => 'completed',
                'result' => '<p>Traitement terminé - voir les résultats ci-dessus</p>',
                'error' => null,
                'errors_display' => ''
            ));
            return;
        }
        
        // Pour les anciennes tâches en base de données
        global $wpdb;
        $table_name = $wpdb->prefix . 'AAC_tasks';
        
        $task = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", intval($task_id)), ARRAY_A);
        
        if (!$task) {
            wp_send_json_error(array('message' => __('Task not found.', AAC_PLUGIN_ID)));
        }
        
        $result = null;
        $errors_display = '';
        
        if (class_exists('AAC_Error_Display')) {
            $errors = AAC_Error_Display::get_errors();
            if (!empty($errors)) {
                $errors_display = $this->format_errors_display($errors);
            }
        }
        
        if ($task['status'] === 'completed' && !empty($task['result'])) {
            $result_data = json_decode($task['result'], true);
            
            $formatted_result = '<div class="iac-comments-preview">';
            
            if (is_array($result_data)) {
                foreach ($result_data as $comment) {
                    $formatted_result .= AAC_Comments::format_preview($comment);
                }
            }
            
            $formatted_result .= '</div>';
            $result = $formatted_result;
        }
        
        $error = null;
        
        if ($task['status'] === 'failed' && !empty($task['error_message'])) {
            $error = $task['error_message'];
        }
        
        wp_send_json_success(array(
            'status' => $task['status'],
            'result' => $result,
            'error' => $error,
            'errors_display' => $errors_display,
        ));
    }
	/**
	 * AJAX - Traitement des actions de licence
	 */
	public function ajax_licence_action() {
		check_ajax_referer('aac_licence_nonce', 'aac_licence_nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permissions insuffisantes.', AAC_PLUGIN_ID)));
		}

		$licence_action = isset($_POST['licence_action']) ? sanitize_text_field($_POST['licence_action']) : '';
		$licence_key = isset($_POST['licence_key']) ? sanitize_text_field($_POST['licence_key']) : '';

		switch ($licence_action) {
			case 'activate':
				$result = AAC_Licence::activate_licence($licence_key);
				break;

			case 'deactivate':
				$result = AAC_Licence::deactivate_licence();
				break;

			case 'check':
				$result = AAC_Licence::verify_licence($licence_key, true);
				break;

			default:
				wp_send_json_error(array('message' => __('Action invalide.', AAC_PLUGIN_ID)));
				return;
		}

		// Normaliser la réponse
		$is_valid = (isset($result['valid']) && $result['valid'] === true) || 
					(isset($result['success']) && $result['success'] === true);

		// Générer le HTML pour la mise à jour dynamique
		ob_start();

		if ($is_valid) {
			?>
			<div class="aac-licence-status-valid">
				<p>
					<span class="dashicons dashicons-yes"></span>
					<?php _e('Licence valide', AAC_PLUGIN_ID); ?>
					
					<?php if (isset($result['source'])) : ?>
						<span class="licence-source">
							<?php
							switch ($result['source']) {
								case 'file':
									echo '<strong>(' . __('Fichier local', AAC_PLUGIN_ID) . ')</strong>';
									break;
								case 'online':
									echo '<strong>(' . __('Vérification en ligne', AAC_PLUGIN_ID) . ')</strong>';
									break;
							}
							?>
						</span>
					<?php endif; ?>
				</p>
				<?php if (isset($result['expiration_date']) && !empty($result['expiration_date'])) : ?>
					<p>
						<strong><?php _e('Expire le :', AAC_PLUGIN_ID); ?></strong>
						<?php echo date_i18n(get_option('date_format'), strtotime($result['expiration_date'])); ?>
					</p>
				<?php endif; ?>
				<?php if (isset($result['active_sites']) && isset($result['max_sites'])) : ?>
					<p>
						<strong><?php _e('Sites :', AAC_PLUGIN_ID); ?></strong>
						<?php printf(
							__('%d sur %d utilisés', AAC_PLUGIN_ID),
							$result['active_sites'],
							$result['max_sites']
						); ?>
					</p>
				<?php endif; ?>
			</div>
			<?php
		} else {
			?>
			<div class="aac-licence-status-invalid">
				<p>
					<span class="dashicons dashicons-no"></span>
					<?php echo isset($result['message']) ? esc_html($result['message']) : __('Licence invalide', AAC_PLUGIN_ID); ?>
				</p>
			</div>
			<?php
		}

		$licence_status_html = ob_get_clean();

		wp_send_json_success(array(
			'message' => isset($result['message']) ? $result['message'] : ($is_valid ? __('Licence activée avec succès.', AAC_PLUGIN_ID) : __('Licence invalide.', AAC_PLUGIN_ID)),
			'is_premium' => $is_valid,
			'licence_status_html' => $licence_status_html
		));
	}
	/**
	 * Formater l'affichage des erreurs
	 */
 	private function format_errors_display($errors) {
        if (empty($errors)) return '';
        
        $output = '<div class="aac-errors-display">';
        $output .= '<h4>Journal du traitement :</h4>';
        foreach ($errors as $error) {
            $class = 'error';
            switch ($error['context']) {
                case 'info': $class = 'info'; break;
                case 'success': $class = 'success'; break;
                case 'warning': $class = 'warning'; break;
            }
            $output .= '<div class="aac-error-item aac-' . $class . '">';
            $output .= '<span class="time">[' . $error['time'] . ']</span> ';
            $output .= '<span class="message">' . esc_html($error['message']) . '</span>';
            $output .= '</div>';
        }
        $output .= '</div>';
        return $output;
    }
	/**
	 * AJAX - Traitement des actions de fichier de licence avec étapes détaillées
	 */
	public function ajax_licence_file_action() {
		check_ajax_referer('aac_licence_file_nonce', 'aac_licence_file_nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => __('Permissions insuffisantes.', AAC_PLUGIN_ID)));
		}

		$file_action = isset($_POST['aac_licence_file_action']) ? sanitize_text_field($_POST['aac_licence_file_action']) : '';

		switch ($file_action) {
			case 'upload':
				// Vérifier qu'un fichier a été uploadé
				if (!isset($_FILES['licence_file']) || $_FILES['licence_file']['error'] !== UPLOAD_ERR_OK) {
					wp_send_json_error(array('message' => __('Aucun fichier reçu ou erreur d\'upload.', AAC_PLUGIN_ID)));
					return;
				}

				// Utiliser la nouvelle méthode avec étapes détaillées
				$result = AAC_Licence::install_licence_file($_FILES['licence_file']);
				
				// Si l'installation est réussie, mettre à jour le statut de la licence dans les options
				if ($result['success']) {
					// Les options ont déjà été mises à jour dans install_licence_file
					// Ajouter les informations de statut à la réponse
					$options = get_option(AAC_OPTIONS, array());
					$result['is_premium'] = !empty($options['is_premium']);
					$result['licence_data'] = !empty($options['licence_data']) ? $options['licence_data'] : array();
					
					wp_send_json_success($result);
				} else {
					wp_send_json_error($result);
				}
				break;

			case 'remove':
				$result = AAC_Licence::remove_licence_file();
				
				// Si la suppression est réussie, mettre à jour les options
				if ($result['success']) {
					$options = get_option(AAC_OPTIONS, array());
					// Ne pas supprimer la clé de licence, juste indiquer qu'il n'y a plus de fichier
					// La validation se fera maintenant en ligne
					if (!empty($options['licence_key'])) {
						// Re-vérifier la licence en ligne
						$verify_result = AAC_Licence::verify_licence($options['licence_key'], true);
						$options['is_premium'] = isset($verify_result['valid']) ? $verify_result['valid'] : false;
						$options['licence_status'] = isset($verify_result['valid']) && $verify_result['valid'] ? 'valid' : 'invalid';
						$options['licence_data'] = $verify_result;
					} else {
						$options['is_premium'] = false;
						$options['licence_status'] = 'invalid';
						$options['licence_data'] = array();
					}
					
					update_option(AAC_OPTIONS, $options);
					
					// Ajouter les informations de statut à la réponse
					$result['is_premium'] = $options['is_premium'];
				}
				
				if ($result['success']) {
					wp_send_json_success($result);
				} else {
					wp_send_json_error($result);
				}
				break;

			default:
				wp_send_json_error(array('message' => __('Action invalide.', AAC_PLUGIN_ID)));
				return;
		}
	}
}