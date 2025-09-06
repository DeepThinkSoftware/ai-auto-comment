<?php
/**
 * includes/class-iac-comments.php - Version 2.0
 * Gestion des commentaires avec affichage d'erreurs
 */

/**
 * Classe pour afficher les erreurs à l'écran
 */
class AAC_Error_Display {
    private static $errors = array();
    
    public static function add_error($message, $context = '') {
        self::$errors[] = array(
            'message' => $message,
            'context' => $context, 
            'time' => current_time('H:i:s')
        );
    }
    
    public static function get_errors() {
        return self::$errors;
    }
    
    public static function clear_errors() {
        self::$errors = array();
    }
}

/**
 * Gestion des commentaires
 */
class AAC_Comments {

    /**
     * Vérifier les limites de la version gratuite
     */
    public static function check_free_limits($post_ids, $comments_count) {
        $options = get_option(AAC_OPTIONS);
        $is_premium = !empty($options['is_premium']);
        
        if ($is_premium) {
            return true;
        }
        
        if (count($post_ids) > AAC_FREE_ARTICLE_LIMIT) {
            return new WP_Error('free_limit', sprintf(
                __('Free version limited to %d article at a time. Please upgrade to Premium.', AAC_PLUGIN_ID),
                AAC_FREE_ARTICLE_LIMIT
            ));
        }
        
        if ($comments_count > AAC_FREE_COMMENT_LIMIT) {
            return new WP_Error('free_limit', sprintf(
                __('Free version limited to %d comments. Please upgrade to Premium.', AAC_PLUGIN_ID),
                AAC_FREE_COMMENT_LIMIT
            ));
        }
        
        return true;
    }
    
    /**
     * Formater un commentaire pour l'aperçu
     */
    public static function format_preview($comment, $level = 0) {
        $indent = str_repeat('    ', $level);
        $output = '<div class="iac-comment-preview" style="margin-left: ' . ($level * 20) . 'px;">';
        
        $output .= '<div class="iac-comment-header">';
        $output .= '<strong>' . esc_html($comment['author']) . '</strong>';
        
        if (isset($comment['date'])) {
            $output .= ' <span class="iac-comment-date">' . esc_html($comment['date']) . '</span>';
        }
        
        $output .= '</div>';
        
        $output .= '<div class="iac-comment-content">';
        $output .= wpautop(esc_html($comment['content']));
        $output .= '</div>';
        
        if (!empty($comment['replies'])) {
            $output .= '<div class="iac-comment-replies">';
            
            foreach ($comment['replies'] as $reply) {
                $output .= self::format_preview($reply, $level + 1);
            }
            
            $output .= '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Générer une adresse IP aléatoire
     */
    private static function generate_random_ip() {
        return mt_rand(1, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(0, 255) . '.' . mt_rand(0, 255);
    }
    
    /**
     * Obtenir un domaine email aléatoire
     */
    private static function get_random_email_domain() {
        $domains = array(
            'gmail.com',
            'yahoo.com',
            'outlook.com',
            'free.fr',
            'protonmail.com',
            'gmx.com',
            'mail.fr'
        );
        
        $random_index = array_rand($domains);
        return $domains[$random_index];
    }
    
    /**
     * Générer des commentaires pour un article
     */
    public static function generate_for_post($post_id, $comments_count, $nested_depth, $date_range_start, $date_range_end, $custom_prompt = '', $comment_status = 1) {
        AAC_Error_Display::clear_errors();
        
        $post = get_post($post_id);
        
        if (!$post) {
            AAC_Error_Display::add_error("Article non trouvé (ID: $post_id)", 'error');
            return new WP_Error('invalid_post', __('Invalid post ID.', AAC_PLUGIN_ID));
        }
        
        AAC_Error_Display::add_error("Article trouvé: {$post->post_title}", 'info');
        
        $options = get_option(AAC_OPTIONS);
        
        if (!$options || !is_array($options)) {
            AAC_Error_Display::add_error("Configuration du plugin manquante", 'error');
            return new WP_Error('missing_options', __('Plugin options not found.', AAC_PLUGIN_ID));
        }
        
        $api_provider = $options['api_provider'];
        AAC_Error_Display::add_error("Fournisseur API: $api_provider", 'info');
        
        $api_key = '';
        
        if (!empty($options[$api_provider . '_api_key'])) {
            $encrypted_key = $options[$api_provider . '_api_key'];
            $api_key = AAC_Encryption::decrypt($encrypted_key);
        }
        
        if (empty($api_key)) {
            AAC_Error_Display::add_error("Clé API manquante pour $api_provider", 'error');
            return new WP_Error('missing_api_key', __('API key is required.', AAC_PLUGIN_ID));
        }
        
        AAC_Error_Display::add_error("Clé API récupérée", 'info');
        
        $prompt = !empty($custom_prompt) ? $custom_prompt : $options['default_prompt'];
        
        $clean_content = wp_strip_all_tags($post->post_content);
        $clean_content = preg_replace('/\s+/', ' ', $clean_content);
        $clean_content = trim($clean_content);
        
        if (strlen($clean_content) > 2000) {
            $clean_content = substr($clean_content, 0, 2000) . '...';
            AAC_Error_Display::add_error("Contenu tronqué à 2000 caractères", 'warning');
        }
        
        $author_name = get_the_author_meta('display_name', $post->post_author);
        if (empty($author_name)) {
            $author_name = 'Unknown Author';
        }
        
        $post_url = get_permalink($post_id);
        if (!$post_url) {
            $post_url = home_url();
        }
        
        $prompt = str_replace(
            array('{count}', '{title}', '{content}', '{url}', '{author}'),
            array(
                $comments_count,
                $post->post_title,
                $clean_content,
                $post_url,
                $author_name,
            ),
            $prompt
        );
        
        AAC_Error_Display::add_error("Prompt préparé (" . strlen($prompt) . " caractères)", 'info');
        
        AAC_Error_Display::add_error("Appel de l'API...", 'info');
        
        $comments = AAC_API::call_ai($api_provider, $api_key, $prompt);
        
        if (is_wp_error($comments)) {
            AAC_Error_Display::add_error("Erreur API: " . $comments->get_error_message(), 'error');
            return $comments;
        }
        
        if (!is_array($comments)) {
            AAC_Error_Display::add_error("Réponse API invalide: " . gettype($comments), 'error');
            return new WP_Error('invalid_api_response', __('API returned invalid data format.', AAC_PLUGIN_ID));
        }
        
        AAC_Error_Display::add_error("API: " . count($comments) . " commentaires reçus", 'success');
        
        $valid_comments = array();
        foreach ($comments as $index => $comment) {
            if (!is_array($comment)) {
                continue;
            }
            
            if (empty($comment['author']) || empty($comment['content'])) {
                continue;
            }
            
            $valid_comments[] = $comment;
        }
        
        if (empty($valid_comments)) {
            AAC_Error_Display::add_error("Aucun commentaire valide généré", 'error');
            return new WP_Error('no_valid_comments', __('No valid comments generated by AI.', AAC_PLUGIN_ID));
        }
        
        $published_comments = self::publish_comments($post_id, $valid_comments, $date_range_start, $date_range_end, $comment_status);
        
        if (is_wp_error($published_comments)) {
            AAC_Error_Display::add_error("Erreur publication: " . $published_comments->get_error_message(), 'error');
            return $published_comments;
        }
        
        AAC_Error_Display::add_error("Publication: " . count($published_comments) . " commentaires publiés", 'success');
        
        return $published_comments;
    }
    
    /**
     * Publier les commentaires générés
     */
    public static function publish_comments($post_id, $comments, $date_range_start = null, $date_range_end = null, $comment_status = 1) {
        $published_comments = array();
        $post = get_post($post_id);
        $post_date = strtotime($post->post_date);

        foreach ($comments as $comment_index => $comment_data) {
            $comment_date = current_time('mysql');

            if ($date_range_start && $date_range_end) {
                $start_timestamp = strtotime($date_range_start);
                $end_timestamp = strtotime($date_range_end);

                if ($start_timestamp && $end_timestamp) {
                    if ($start_timestamp > $end_timestamp) {
                        $temp = $start_timestamp;
                        $start_timestamp = $end_timestamp;
                        $end_timestamp = $temp;
                    }

                    if ($start_timestamp < $post_date) {
                        $start_timestamp = $post_date;
                    }

                    if ($end_timestamp < $post_date) {
                        $random_timestamp = $post_date;
                    } else {
                        $random_timestamp = mt_rand($start_timestamp, $end_timestamp);
                    }

                    $comment_date = date('Y-m-d H:i:s', $random_timestamp);
                }
            }

            $author = isset($comment_data['author']) ? sanitize_text_field($comment_data['author']) : __('Anonymous', AAC_PLUGIN_ID);
            $author = ucfirst(strtolower($author));
            $content = isset($comment_data['content']) ? wp_kses_post($comment_data['content']) : '';

            if (empty(trim($content))) {
                AAC_Error_Display::add_error("Commentaire " . ($comment_index + 1) . " ignoré (contenu vide)", 'warning');
                continue;
            }

            $domain = self::get_random_email_domain();
            $username = strtolower(str_replace(' ', '.', $author)) . mt_rand(10, 999);
            $email = $username . '@' . $domain;
            $ip_address = self::generate_random_ip();

            $comment_id = wp_insert_comment(array(
                'comment_post_ID' => $post_id,
                'comment_author' => $author,
                'comment_author_email' => $email,
                'comment_author_IP' => $ip_address,
                'comment_content' => $content,
                'comment_date' => $comment_date,
                'comment_date_gmt' => get_gmt_from_date($comment_date),
                'comment_approved' => $comment_status,
            ));

            if ($comment_id) {
                $comment_data['id'] = $comment_id;
                $comment_data['date'] = $comment_date;

                AAC_Error_Display::add_error("Commentaire $author publié (ID: $comment_id)", 'success');

                if (!empty($comment_data['replies'])) {
                    $replies = array();

                    foreach ($comment_data['replies'] as $reply_data) {
                        $reply_date = $comment_date;

                        if ($date_range_start && $date_range_end) {
                            $parent_timestamp = strtotime($comment_date);
                            $end_timestamp = strtotime($date_range_end);

                            if ($parent_timestamp < $end_timestamp) {
                                $random_timestamp = mt_rand($parent_timestamp + 60, $end_timestamp);
                                $reply_date = date('Y-m-d H:i:s', $random_timestamp);
                            }
                        }

                        $reply_author = isset($reply_data['author']) ? $reply_data['author'] : __('Anonymous', AAC_PLUGIN_ID);
                        $reply_author = ucfirst(strtolower($reply_author));
                        $reply_content = isset($reply_data['content']) ? $reply_data['content'] : '';

                        $reply_domain = self::get_random_email_domain();
                        $reply_username = strtolower(str_replace(' ', '.', $reply_author)) . mt_rand(10, 999);
                        $reply_email = $reply_username . '@' . $reply_domain;
                        $reply_ip = self::generate_random_ip();

                        $reply_id = wp_insert_comment(array(
                            'comment_post_ID' => $post_id,
                            'comment_author' => $reply_author,
                            'comment_author_email' => $reply_email,
                            'comment_author_IP' => $reply_ip,
                            'comment_content' => $reply_content,
                            'comment_parent' => $comment_id,
                            'comment_date' => $reply_date,
                            'comment_date_gmt' => get_gmt_from_date($reply_date),
                            'comment_approved' => $comment_status,
                        ));

                        if ($reply_id) {
                            $reply_data['id'] = $reply_id;
                            $reply_data['date'] = $reply_date;

                            if (!empty($reply_data['replies'])) {
                                $nested_replies = self::process_nested_replies(
                                    $reply_data['replies'],
                                    $post_id,
                                    $reply_id,
                                    $reply_date,
                                    $date_range_end,
                                    $comment_status
                                );

                                if (!empty($nested_replies)) {
                                    $reply_data['replies'] = $nested_replies;
                                }
                            }

                            $replies[] = $reply_data;
                        }
                    }

                    if (!empty($replies)) {
                        $comment_data['replies'] = $replies;
                    }
                }

                $published_comments[] = $comment_data;
            } else {
                AAC_Error_Display::add_error("Échec insertion commentaire pour $author", 'error');
            }
        }
        
        return $published_comments;
    }
    
    /**
     * Traiter les réponses imbriquées (récursif)
     */
    private static function process_nested_replies($replies, $post_id, $parent_id, $parent_date, $date_range_end, $comment_status = 1) {
        $processed_replies = array();
        
        foreach ($replies as $reply_data) {
            $reply_date = $parent_date;
            
            if ($date_range_end) {
                $parent_timestamp = strtotime($parent_date);
                $end_timestamp = strtotime($date_range_end);
                
                if ($parent_timestamp < $end_timestamp) {
                    $random_timestamp = mt_rand($parent_timestamp + 60, $end_timestamp);
                    $reply_date = date('Y-m-d H:i:s', $random_timestamp);
                }
            }
            
            $reply_author = isset($reply_data['author']) ? $reply_data['author'] : __('Anonymous', AAC_PLUGIN_ID);
            $reply_author = ucfirst(strtolower($reply_author));
            $reply_content = isset($reply_data['content']) ? $reply_data['content'] : '';
            
            $reply_domain = self::get_random_email_domain();
            $reply_username = strtolower(str_replace(' ', '.', $reply_author)) . mt_rand(10, 999);
            $reply_email = $reply_username . '@' . $reply_domain;
            $reply_ip = self::generate_random_ip();
            
            $reply_id = wp_insert_comment(array(
                'comment_post_ID' => $post_id,
                'comment_author' => $reply_author,
                'comment_author_email' => $reply_email,
                'comment_author_IP' => $reply_ip,
                'comment_content' => $reply_content,
                'comment_parent' => $parent_id,
                'comment_date' => $reply_date,
                'comment_date_gmt' => get_gmt_from_date($reply_date),
                'comment_approved' => $comment_status,
            ));
            
            if ($reply_id) {
                $reply_data['id'] = $reply_id;
                $reply_data['date'] = $reply_date;
                
                if (!empty($reply_data['replies'])) {
                    $nested_replies = self::process_nested_replies(
                        $reply_data['replies'],
                        $post_id,
                        $reply_id,
                        $reply_date,
                        $date_range_end,
                        $comment_status
                    );
                    
                    if (!empty($nested_replies)) {
                        $reply_data['replies'] = $nested_replies;
                    }
                }
                
                $processed_replies[] = $reply_data;
            }
        }
        
        return $processed_replies;
    }
}