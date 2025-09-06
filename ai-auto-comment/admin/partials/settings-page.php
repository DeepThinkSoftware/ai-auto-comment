<div class="wrap">

    <h1><?php echo esc_html__('IA Auto Comment Settings', AAC_PLUGIN_ID); ?></h1>

    

    <form method="post" action="">

        <?php wp_nonce_field('AAC_settings_nonce'); ?>

        

        <div class="iac-settings-section">

            <h2><?php _e('API Settings', AAC_PLUGIN_ID); ?></h2>

            

            <table class="form-table">

                <tr>

                    <th scope="row"><?php _e('API Provider', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <select name="api_provider" id="api_provider">

                            <option value="anthropic" <?php selected($options['api_provider'], 'anthropic'); ?>><?php _e('Anthropic (Claude)', AAC_PLUGIN_ID); ?></option>

                            <option value="openai" <?php selected($options['api_provider'], 'openai'); ?>><?php _e('OpenAI (GPT)', AAC_PLUGIN_ID); ?></option>

                            <option value="mistral" <?php selected($options['api_provider'], 'mistral'); ?>><?php _e('Mistral AI', AAC_PLUGIN_ID); ?></option>

                        </select>

                    </td>

                </tr>

                

                <tr class="api-key-row anthropic-row" <?php echo $options['api_provider'] != 'anthropic' ? 'style="display:none;"' : ''; ?>>

                    <th scope="row"><?php _e('Anthropic API Key', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <input type="password" name="anthropic_api_key" id="anthropic_api_key" class="regular-text" placeholder="<?php echo !empty($options['anthropic_api_key']) ? '••••••••••••••••' : ''; ?>" />

                        <button type="button" class="button test-api-btn" data-provider="anthropic"><?php _e('Test Connection', AAC_PLUGIN_ID); ?></button>

                        <span class="api-test-result"></span>

                        <p class="description"><?php _e('Enter your Anthropic API key. Leave blank to keep using the saved key.', AAC_PLUGIN_ID); ?></p>

                    </td>

                </tr>

                

                <tr class="api-model-row anthropic-row" <?php echo $options['api_provider'] != 'anthropic' ? 'style="display:none;"' : ''; ?>>

                    <th scope="row"><?php _e('Anthropic Model', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <select name="anthropic_model" id="anthropic_model">

						<option value="claude-opus-4-20250514" <?php selected(isset($options['anthropic_model']) ? $options['anthropic_model'] : 'claude-3-opus-20240229', 'claude-opus-4-20250514'); ?>><?php _e('Claude 4 Opus', AAC_PLUGIN_ID); ?></option>

						<option value="claude-sonnet-4-20250514" <?php selected(isset($options['anthropic_model']) ? $options['anthropic_model'] : 'claude-3-opus-20240229', 'claude-sonnet-4-20250514'); ?>><?php _e('Claude 4 Sonnet', AAC_PLUGIN_ID); ?></option>

						<option value="claude-3-opus-20240229" <?php selected(isset($options['anthropic_model']) ? $options['anthropic_model'] : 'claude-3-opus-20240229', 'claude-3-opus-20240229'); ?>><?php _e('Claude 3 Opus', AAC_PLUGIN_ID); ?></option>

						<option value="claude-3-sonnet-20240229" <?php selected(isset($options['anthropic_model']) ? $options['anthropic_model'] : 'claude-3-opus-20240229', 'claude-3-sonnet-20240229'); ?>><?php _e('Claude 3 Sonnet', AAC_PLUGIN_ID); ?></option>

						<option value="claude-3-haiku-20240307" <?php selected(isset($options['anthropic_model']) ? $options['anthropic_model'] : 'claude-3-opus-20240229', 'claude-3-haiku-20240307'); ?>><?php _e('Claude 3 Haiku', AAC_PLUGIN_ID); ?></option>

					</select>
                    </td>
                </tr>

                <tr class="api-key-row openai-row" <?php echo $options['api_provider'] != 'openai' ? 'style="display:none;"' : ''; ?>>

                    <th scope="row"><?php _e('OpenAI API Key', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <input type="password" name="openai_api_key" id="openai_api_key" class="regular-text" placeholder="<?php echo !empty($options['openai_api_key']) ? '••••••••••••••••' : ''; ?>" />

                        <button type="button" class="button test-api-btn" data-provider="openai"><?php _e('Test Connection', AAC_PLUGIN_ID); ?></button>

                        <span class="api-test-result"></span>

                        <p class="description"><?php _e('Enter your OpenAI API key. Leave blank to keep using the saved key.', AAC_PLUGIN_ID); ?></p>

                    </td>

                </tr>

                

                <tr class="api-model-row openai-row" <?php echo $options['api_provider'] != 'openai' ? 'style="display:none;"' : ''; ?>>

                    <th scope="row"><?php _e('OpenAI Model', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <select name="openai_model" id="openai_model">

                            <option value="gpt-4-turbo" <?php selected(!empty($options['openai_model']) ? $options['openai_model'] : 'gpt-4-turbo', 'gpt-4-turbo'); ?>><?php _e('GPT-4 Turbo', AAC_PLUGIN_ID); ?></option>

                            <option value="gpt-4" <?php selected(!empty($options['openai_model']) ? $options['openai_model'] : '', 'gpt-4'); ?>><?php _e('GPT-4', AAC_PLUGIN_ID); ?></option>

                            <option value="gpt-3.5-turbo" <?php selected(!empty($options['openai_model']) ? $options['openai_model'] : '', 'gpt-3.5-turbo'); ?>><?php _e('GPT-3.5 Turbo', AAC_PLUGIN_ID); ?></option>

                        </select>

                    </td>

                </tr>

                

                <tr class="api-key-row mistral-row" <?php echo $options['api_provider'] != 'mistral' ? 'style="display:none;"' : ''; ?>>

                    <th scope="row"><?php _e('Mistral API Key', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <input type="password" name="mistral_api_key" id="mistral_api_key" class="regular-text" placeholder="<?php echo !empty($options['mistral_api_key']) ? '••••••••••••••••' : ''; ?>" />

                        <button type="button" class="button test-api-btn" data-provider="mistral"><?php _e('Test Connection', AAC_PLUGIN_ID); ?></button>

                        <span class="api-test-result"></span>

                        <p class="description"><?php _e('Enter your Mistral API key. Leave blank to keep using the saved key.', AAC_PLUGIN_ID); ?></p>

                    </td>

                </tr>

                

                <tr class="api-model-row mistral-row" <?php echo $options['api_provider'] != 'mistral' ? 'style="display:none;"' : ''; ?>>

                    <th scope="row"><?php _e('Mistral Model', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <select name="mistral_model" id="mistral_model">

                            <option value="mistral-large-latest" <?php selected(!empty($options['mistral_model']) ? $options['mistral_model'] : 'mistral-large-latest', 'mistral-large-latest'); ?>><?php _e('Mistral Large', AAC_PLUGIN_ID); ?></option>

                            <option value="mistral-medium-latest" <?php selected(!empty($options['mistral_model']) ? $options['mistral_model'] : '', 'mistral-medium-latest'); ?>><?php _e('Mistral Medium', AAC_PLUGIN_ID); ?></option>

                            <option value="mistral-small-latest" <?php selected(!empty($options['mistral_model']) ? $options['mistral_model'] : '', 'mistral-small-latest'); ?>><?php _e('Mistral Small', AAC_PLUGIN_ID); ?></option>

                            <option value="mistral-tiny" <?php selected(!empty($options['mistral_model']) ? $options['mistral_model'] : '', 'mistral-tiny'); ?>><?php _e('Mistral Tiny', AAC_PLUGIN_ID); ?></option>

                        </select>

                    </td>

                </tr>

            </table>

        </div>

        

        <div class="iac-settings-section">

            <h2><?php _e('Default Prompt', AAC_PLUGIN_ID); ?></h2>

            

            <table class="form-table">

                <tr>

                    <th scope="row"><?php _e('Prompt Template', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <textarea name="default_prompt" id="default_prompt" rows="6" class="large-text"><?php echo esc_textarea($options['default_prompt']); ?></textarea>

                        <p class="description">

                            <?php _e('Available variables: {count}, {title}, {content}, {url}, {author} they are automatically updated during processing', AAC_PLUGIN_ID); ?>

                        </p>

                    </td>

                </tr>

            </table>

        </div>

        

        <div class="iac-settings-section">

            <h2><?php _e('Plugin Status', AAC_PLUGIN_ID); ?></h2>

            

            <table class="form-table">

                <tr>

                    <th scope="row"><?php _e('Licence Status', AAC_PLUGIN_ID); ?></th>

                    <td>

                        <?php if (!empty($options['is_premium'])): ?>

                            <span class="iac-premium-badge"><?php _e('Premium', AAC_PLUGIN_ID); ?></span>

                        <?php else: ?>

                            <span class="iac-free-badge"><?php _e('Free', AAC_PLUGIN_ID); ?></span>

                            <p class="description">

                                <?php printf(

                                    __('Free version limits: %1$d article at a time, %2$d comments maximum.', AAC_PLUGIN_ID),

                                    AAC_FREE_ARTICLE_LIMIT,

                                    AAC_FREE_COMMENT_LIMIT

                                ); ?>

                                <a href="<?php echo admin_url('admin.php?page=-licence'); ?>"><?php _e('Upgrade to Premium', AAC_PLUGIN_ID); ?></a>

                            </p>

                        <?php endif; ?>

                    </td>

                </tr>

            </table>

        </div>

        

        <p class="submit">

            <input type="submit" name="AAC_save_settings" class="button-primary" value="<?php _e('Save Settings', AAC_PLUGIN_ID); ?>" />

        </p>

    </form>

</div>