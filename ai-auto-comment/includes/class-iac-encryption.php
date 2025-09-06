<?php
/**
 * Classe pour l'encryption des clés API
 */
class AAC_Encryption {
    /**
     * Clé d'encryption
     */
    private static function get_encryption_key() {
        if (defined('SECURE_AUTH_KEY') && SECURE_AUTH_KEY) {
            return SECURE_AUTH_KEY;
        }
        
        return 'ai-auto-comment-secure-key';
    }
    
    /**
     * Encrypter une chaîne
     */
    public static function encrypt($text) {
        if (empty($text)) {
            return '';
        }
        
        $key = self::get_encryption_key();
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt($text, 'aes-256-cbc', $key, 0, $iv);
        
        if ($encrypted === false) {
            return '';
        }
        
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Décrypter une chaîne
     */
    public static function decrypt($encrypted_text) {
        if (empty($encrypted_text)) {
            return '';
        }
        
        $key = self::get_encryption_key();
        $mix = base64_decode($encrypted_text);
        
        if ($mix === false) {
            return '';
        }
        
        $iv_length = openssl_cipher_iv_length('aes-256-cbc');
        
        if (strlen($mix) <= $iv_length) {
            return '';
        }
        
        $iv = substr($mix, 0, $iv_length);
        $encrypted = substr($mix, $iv_length);
        
        $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
        
        if ($decrypted === false) {
            return '';
        }
        
        return $decrypted;
    }
}