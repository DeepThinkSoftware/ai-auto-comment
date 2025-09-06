<div class="wrap">
    <h1><?php echo esc_html__('IA Auto Comment Licence', AAC_PLUGIN_ID); ?></h1>
    
    <div class="iac-settings-section">
        <h2><?php _e('Licence Status', AAC_PLUGIN_ID); ?></h2>
        
        <div class="iac-licence-status">
            <?php if ($is_premium): ?>
                <div class="iac-premium-status">
                    <span class="dashicons dashicons-yes-alt"></span>
                    <h3><?php _e('Premium Version Active', AAC_PLUGIN_ID); ?></h3>
                    <p><?php _e('Thank you for your purchase! You have access to all premium features.', AAC_PLUGIN_ID); ?></p>
                </div>
            <?php else: ?>
                <div class="iac-free-status">
                    <span class="dashicons dashicons-lock"></span>
                    <h3><?php _e('Free Version', AAC_PLUGIN_ID); ?></h3>
                    <p><?php printf(
                        __('Free version limits: %1$d article at a time, %2$d comments maximum.', AAC_PLUGIN_ID),
                        AAC_FREE_ARTICLE_LIMIT,
                        AAC_FREE_COMMENT_LIMIT
                    ); ?></p>
                </div>
                
                <div class="iac-premium-features">
                    <h3><?php _e('Premium Features', AAC_PLUGIN_ID); ?></h3>
                    <ul>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Unlimited articles processing', AAC_PLUGIN_ID); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Unlimited comments generation', AAC_PLUGIN_ID); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Deeper comment nesting (up to 5 levels)', AAC_PLUGIN_ID); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Batch processing of multiple articles', AAC_PLUGIN_ID); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Advanced scheduling options', AAC_PLUGIN_ID); ?></li>
                        <li><span class="dashicons dashicons-yes"></span> <?php _e('Priority support', AAC_PLUGIN_ID); ?></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="iac-settings-section">
        <h2><?php _e('Enter Licence Key', AAC_PLUGIN_ID); ?></h2>
        
        <form method="post" action="">
            <?php wp_nonce_field('AAC_licence_nonce'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('Licence Key', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <input type="text" name="licence_key" id="licence_key" class="regular-text" value="<?php echo esc_attr($licence_key); ?>" placeholder="XXXX-XXXX-XXXX-XXXX" />
                        <?php if ($licence_status === 'valid'): ?>
                            <span class="iac-valid-key"><?php _e('Valid', AAC_PLUGIN_ID); ?></span>
                        <?php elseif ($licence_status === 'invalid'): ?>
                            <span class="iac-invalid-key"><?php _e('Invalid', AAC_PLUGIN_ID); ?></span>
                        <?php endif; ?>
                        <p class="description"><?php _e('Enter your licence key to activate premium features.', AAC_PLUGIN_ID); ?></p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="AAC_verify_licence" class="button-primary" value="<?php _e('Verify Licence', AAC_PLUGIN_ID); ?>" />
            </p>
        </form>
    </div>
    
    <?php if (!$is_premium): ?>
        <div class="iac-settings-section">
            <h2><?php _e('Purchase a Licence', AAC_PLUGIN_ID); ?></h2>
            
            <p><?php _e('Upgrade to the premium version to unlock all features!', AAC_PLUGIN_ID); ?></p>
            
            <a href="https://en.deepthinksoftware.eu/ai-auto-comment-supercharge-your-wordpress-engagement-with-ai-generated-comments/" target="_blank" class="button button-primary"><?php _e('Purchase Premium Licence', AAC_PLUGIN_ID); ?></a>
        </div>
    <?php endif; ?>
</div>