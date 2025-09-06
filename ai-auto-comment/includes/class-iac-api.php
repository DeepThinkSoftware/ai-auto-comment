<?php
/**
 * includes/class-iac-api.php - Version 4.0
 * Correction des modèles Anthropic obsolètes
 */
class AAC_API {
    /**
     * Tester la connexion à l'API
     */
    public static function test_connection($provider, $api_key) {
        switch ($provider) {
            case 'anthropic':
                return self::test_anthropic_api($api_key);
            case 'openai':
                return self::test_openai_api($api_key);
            case 'mistral':
                return self::test_mistral_api($api_key);
            default:
                return new WP_Error('invalid_provider', __('Invalid API provider.', AAC_PLUGIN_ID));
        }
    }

    private static function test_anthropic_api($api_key) {
        $url = 'https://api.anthropic.com/v1/messages';
        
        $headers = array(
            'x-api-key' => $api_key,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        );
        
        $body = array(
            'model' => 'claude-3-5-haiku-20241022',
            'max_tokens' => 10,
            'messages' => array(
                array('role' => 'user', 'content' => 'Say hello')
            )
        );
        
        $response = wp_remote_post($url, array(
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => AAC_API_TIMEOUT,
            'data_format' => 'body',
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status = wp_remote_retrieve_response_code($response);
        
        if ($status !== 200) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : "HTTP Error: $status";
            return new WP_Error('api_error', $error_msg);
        }
        
        return true;
    }

    private static function test_openai_api($api_key) {
        $url = 'https://api.openai.com/v1/chat/completions';
        
        $headers = array(
            'Authorization' => 'Bearer ' . $api_key,
            'content-type' => 'application/json',
        );
        
        $body = array(
            'model' => 'gpt-3.5-turbo',
            'max_tokens' => 10,
            'messages' => array(
                array('role' => 'user', 'content' => 'Say hello')
            )
        );
        
        $response = wp_remote_post($url, array(
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => AAC_API_TIMEOUT,
            'data_format' => 'body',
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status = wp_remote_retrieve_response_code($response);
        
        if ($status !== 200) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : "HTTP Error: $status";
            return new WP_Error('api_error', $error_msg);
        }
        
        return true;
    }

    private static function test_mistral_api($api_key) {
        $url = 'https://api.mistral.ai/v1/chat/completions';
        
        $headers = array(
            'Authorization' => 'Bearer ' . $api_key,
            'content-type' => 'application/json',
        );
        
        $body = array(
            'model' => 'mistral-tiny',
            'max_tokens' => 10,
            'messages' => array(
                array('role' => 'user', 'content' => 'Say hello')
            )
        );
        
        $response = wp_remote_post($url, array(
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => AAC_API_TIMEOUT,
            'data_format' => 'body',
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status = wp_remote_retrieve_response_code($response);
        
        if ($status !== 200) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : "HTTP Error: $status";
            return new WP_Error('api_error', $error_msg);
        }
        
        return true;
    }

    /**
     * Appel aux APIs d'IA
     */
    public static function call_ai($provider, $api_key, $prompt) {
        switch ($provider) {
            case 'anthropic':
                return self::call_anthropic_api($api_key, $prompt);
            case 'openai':
                return self::call_openai_api($api_key, $prompt);
            case 'mistral':
                return self::call_mistral_api($api_key, $prompt);
            default:
                return new WP_Error('invalid_provider', __('Invalid API provider.', AAC_PLUGIN_ID));
        }
    }

    /**
     * Mapping des anciens modèles vers les nouveaux
     */
    private static function map_anthropic_model($old_model) {
        $model_mapping = array(
            'claude-3-sonnet-20240229' => 'claude-3-5-sonnet-20241022',
            'claude-3-haiku-20240307' => 'claude-3-5-haiku-20241022',
            'claude-3-opus-20240229' => 'claude-3-opus-20240229', // Celui-ci existe encore
            'claude-3-7-sonnet-20250219' => 'claude-3-7-sonnet-20250219', // Celui-ci existe encore
            'claude-sonnet-4-20250514' => 'claude-sonnet-4-20250514', // Celui-ci existe encore
            'claude-opus-4-20250514' => 'claude-opus-4-20250514', // Celui-ci existe encore
        );
        
        return isset($model_mapping[$old_model]) ? $model_mapping[$old_model] : 'claude-3-5-sonnet-20241022';
    }

    /**
     * Appel à l'API Anthropic avec correction des modèles
     */
    private static function call_anthropic_api($api_key, $prompt) {
        $url = 'https://api.anthropic.com/v1/messages';
        
        $options = get_option(AAC_OPTIONS);
        $configured_model = !empty($options['anthropic_model']) ? $options['anthropic_model'] : 'claude-3-opus-20240229';
        
        // Mapper l'ancien modèle vers le nouveau
        $model = self::map_anthropic_model($configured_model);
        
        if ($configured_model !== $model) {
            AAC_Error_Display::add_error("Modèle mis à jour: $configured_model → $model", 'warning');
        }
        
        AAC_Error_Display::add_error("Anthropic: Modèle $model", 'info');
        
        $headers = array(
            'x-api-key' => $api_key,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        );
        
        $body = array(
            'model' => $model,
            'max_tokens' => 4000,
            'messages' => array(
                array('role' => 'user', 'content' => $prompt)
            )
        );
        
        $response = wp_remote_post($url, array(
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => AAC_API_TIMEOUT,
            'data_format' => 'body',
        ));
        
        if (is_wp_error($response)) {
            $error_msg = $response->get_error_message();
            AAC_Error_Display::add_error("Erreur réseau Anthropic: $error_msg", 'error');
            return $response;
        }
        
        $status = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($status !== 200) {
            $data = json_decode($response_body, true);
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : "HTTP Error: $status";
            AAC_Error_Display::add_error("Erreur Anthropic HTTP $status: $error_msg", 'error');
            return new WP_Error('api_error', $error_msg, array('status' => $status, 'body' => $response_body));
        }
        
        $data = json_decode($response_body, true);
        
        if (!$data || !isset($data['content']) || empty($data['content'][0]['text'])) {
            AAC_Error_Display::add_error("Réponse Anthropic invalide", 'error');
            return new WP_Error('invalid_response', __('Invalid response from API.', AAC_PLUGIN_ID));
        }
        
        $content = $data['content'][0]['text'];
        AAC_Error_Display::add_error("Anthropic: Réponse reçue (" . strlen($content) . " chars)", 'success');
        
        return self::parse_ai_response($content);
    }

    /**
     * Appel à l'API OpenAI
     */
    private static function call_openai_api($api_key, $prompt) {
        $url = 'https://api.openai.com/v1/chat/completions';
        
        $options = get_option(AAC_OPTIONS);
        $model = !empty($options['openai_model']) ? $options['openai_model'] : 'gpt-4-turbo';
        
        $headers = array(
            'Authorization' => 'Bearer ' . $api_key,
            'content-type' => 'application/json',
        );
        
        $body = array(
            'model' => $model,
            'max_tokens' => 4000,
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'You are an assistant that generates realistic comments for blog posts. Format your output as a JSON array of comment objects. Each comment object should include author, content, and optionally replies (an array of comment objects).'
                ),
                array('role' => 'user', 'content' => $prompt)
            )
        );
        
        $response = wp_remote_post($url, array(
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => AAC_API_TIMEOUT,
            'data_format' => 'body',
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status = wp_remote_retrieve_response_code($response);
        
        if ($status !== 200) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : "HTTP Error: $status";
            return new WP_Error('api_error', $error_msg);
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_response', __('Invalid response from API.', AAC_PLUGIN_ID));
        }
        
        $content = $data['choices'][0]['message']['content'];
        
        return self::parse_ai_response($content);
    }

    /**
     * Appel à l'API Mistral
     */
    private static function call_mistral_api($api_key, $prompt) {
        $url = 'https://api.mistral.ai/v1/chat/completions';
        
        $options = get_option(AAC_OPTIONS);
        $model = !empty($options['mistral_model']) ? $options['mistral_model'] : 'mistral-large-latest';
        
        $headers = array(
            'Authorization' => 'Bearer ' . $api_key,
            'content-type' => 'application/json',
        );
        
        $body = array(
            'model' => $model,
            'max_tokens' => 4000,
            'messages' => array(
                array(
                    'role' => 'system',
                    'content' => 'You are an assistant that generates realistic comments for blog posts. Format your output as a JSON array of comment objects. Each comment object should include author, content, and optionally replies (an array of comment objects).'
                ),
                array('role' => 'user', 'content' => $prompt)
            )
        );
        
        $response = wp_remote_post($url, array(
            'headers' => $headers,
            'body' => json_encode($body),
            'timeout' => AAC_API_TIMEOUT,
            'data_format' => 'body',
        ));
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $status = wp_remote_retrieve_response_code($response);
        
        if ($status !== 200) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            $error_msg = isset($data['error']['message']) ? $data['error']['message'] : "HTTP Error: $status";
            return new WP_Error('api_error', $error_msg);
        }
        
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);
        
        if (!$data || !isset($data['choices'][0]['message']['content'])) {
            return new WP_Error('invalid_response', __('Invalid response from API.', AAC_PLUGIN_ID));
        }
        
        $content = $data['choices'][0]['message']['content'];
        
        return self::parse_ai_response($content);
    }

    /**
     * Analyser la réponse de l'IA
     */
    private static function parse_ai_response($content) {
        try {
            // Recherche JSON simple
            if (preg_match('/\[[\s\S]*\]/', $content, $matches)) {
                $json_string = $matches[0];
                $comments = json_decode($json_string, true);
                
                if (json_last_error() === JSON_ERROR_NONE && is_array($comments)) {
                    $valid_comments = array();
                    foreach ($comments as $comment) {
                        if (is_array($comment) && isset($comment['author']) && isset($comment['content'])) {
                            $valid_comments[] = $comment;
                        }
                    }
                    
                    if (!empty($valid_comments)) {
                        AAC_Error_Display::add_error("JSON parsé: " . count($valid_comments) . " commentaires valides", 'success');
                        return $valid_comments;
                    }
                }
            }
            
            // Fallback: créer un commentaire simple
            AAC_Error_Display::add_error("Pas de JSON valide, création commentaire par défaut", 'warning');
            return array(
                array(
                    'author' => 'Lecteur',
                    'content' => strip_tags($content)
                )
            );
            
        } catch (Exception $e) {
            AAC_Error_Display::add_error("Erreur parsing: " . $e->getMessage(), 'error');
            return new WP_Error('parsing_error', $e->getMessage());
        }
    }
}