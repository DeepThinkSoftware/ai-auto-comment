<?php
$options = get_option(AAC_OPTIONS);
$is_premium = !empty($options['is_premium']);
?>
<div class="wrap">
    <h1><?php echo esc_html__('Generate AI Comments', AAC_PLUGIN_ID); ?></h1>
    
    <?php if (!$is_premium): ?>
        <div class="notice notice-warning">
            <p>
                <?php printf(
                    __('You are using the free version. Limits: %1$d article at a time, %2$d comments maximum.', AAC_PLUGIN_ID),
                    AAC_FREE_ARTICLE_LIMIT,
                    AAC_FREE_COMMENT_LIMIT
                ); ?>
                <a href="<?php echo admin_url('admin.php?page=ai-auto-comment-licence'); ?>"><?php _e('Upgrade to Premium', AAC_PLUGIN_ID); ?></a>
            </p>
        </div>
    <?php endif; ?>
    
    <form id="iac-generate-form" method="post" action="">
        <?php wp_nonce_field('AAC_generate_nonce'); ?>
        
        <div class="iac-settings-section">
            <h2><?php _e('Select Articles', AAC_PLUGIN_ID); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('Selection Method', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <select name="selection_method" id="selection_method">
                            <option value="individual"><?php _e('Individual Articles', AAC_PLUGIN_ID); ?></option>
                            <option value="category"><?php _e('By Category', AAC_PLUGIN_ID); ?></option>
                            <option value="date_range"><?php _e('By Date Range', AAC_PLUGIN_ID); ?></option>
                        </select>
                    </td>
                </tr>
                
                <tr class="selection-row individual-row">
                    <th scope="row"><?php _e('Select Articles', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <div class="iac-post-select-container">
                            <select name="post_ids[]" id="post_ids" class="iac-post-select" multiple="multiple" data-placeholder="<?php _e('Search and select articles...', AAC_PLUGIN_ID); ?>">
                                <?php
                                // Récupérer plus d'articles pour une meilleure recherche
                                $recent_posts = get_posts(array(
                                    'post_type' => 'post',
                                    'posts_per_page' => 500, // Augmenté pour plus d'options
                                    'orderby' => 'date',
                                    'order' => 'DESC',
                                    'post_status' => array('publish', 'draft', 'private')
                                ));
                                
                                foreach ($recent_posts as $post) {
                                    $post_date = get_the_date('Y-m-d', $post->ID);
                                    $post_status = get_post_status($post->ID);
                                    $comments_count = get_comments_number($post->ID);
                                    
                                    // Créer un label détaillé
                                    $label = sprintf(
                                        '%s (%s - %d comments) [%s]',
                                        $post->post_title,
                                        $post_date,
                                        $comments_count,
                                        $post_status
                                    );
                                    
                                    echo '<option value="' . esc_attr($post->ID) . '" data-date="' . esc_attr($post_date) . '" data-status="' . esc_attr($post_status) . '" data-comments="' . esc_attr($comments_count) . '">' . esc_html($label) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <div class="iac-selection-info">
                            <p class="description">
                                <?php _e('Start typing to search articles by title, date, or status. Articles are shown with publication date and current comment count.', AAC_PLUGIN_ID); ?>
                                <?php if (!$is_premium): ?>
                                    <br><strong><?php _e('Free version: Only 1 article can be selected at a time.', AAC_PLUGIN_ID); ?></strong>
                                <?php endif; ?>
                            </p>
                            <div class="iac-selection-stats" style="display:none;">
                                <span class="selected-count">0</span> <?php _e('article(s) selected', AAC_PLUGIN_ID); ?>
                                <?php if (!$is_premium): ?>
                                    <span class="free-limit-warning" style="color: #d63638; font-weight: bold; display:none;">
                                        <?php _e('Free version limited to 1 article', AAC_PLUGIN_ID); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                </tr>
                
                <tr class="selection-row category-row" style="display:none;">
                    <th scope="row"><?php _e('Select Categories', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <select name="category_ids[]" id="category_ids" class="iac-category-select" multiple="multiple" data-placeholder="<?php _e('Search and select categories...', AAC_PLUGIN_ID); ?>">
                            <?php
                            $categories = get_categories(array(
                                'hide_empty' => false,
                                'orderby' => 'name',
                                'order' => 'ASC'
                            ));
                            
                            foreach ($categories as $category) {
                                $posts_count = $category->count;
                                $label = sprintf('%s (%d posts)', $category->name, $posts_count);
                                echo '<option value="' . esc_attr($category->term_id) . '" data-count="' . esc_attr($posts_count) . '">' . esc_html($label) . '</option>';
                            }
                            ?>
                        </select>
                        <?php if (!$is_premium): ?>
                            <p class="description"><?php _e('Free version: Only articles from the most recent category will be processed, up to 1 article.', AAC_PLUGIN_ID); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                
                <tr class="selection-row date-range-row" style="display:none;">
                    <th scope="row"><?php _e('Date Range', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <label>
                            <?php _e('From:', AAC_PLUGIN_ID); ?>
                            <input type="date" name="date_from" id="date_from" />
                        </label>
                        <label>
                            <?php _e('To:', AAC_PLUGIN_ID); ?>
                            <input type="date" name="date_to" id="date_to" />
                        </label>
                        <?php if (!$is_premium): ?>
                            <p class="description"><?php _e('Free version: Only the most recent article within the date range will be processed.', AAC_PLUGIN_ID); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="iac-settings-section">
            <h2><?php _e('Comments Configuration', AAC_PLUGIN_ID); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('Number of Comments', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <select name="comments_count_method" id="comments_count_method">
                            <option value="fixed"><?php _e('Fixed Number', AAC_PLUGIN_ID); ?></option>
                            <option value="random"><?php _e('Random Range', AAC_PLUGIN_ID); ?></option>
                        </select>
                        
                        <div class="comments-count-row fixed-row">
                            <input type="number" name="comments_count" id="comments_count" min="1" max="<?php echo $is_premium ? '100' : AAC_FREE_COMMENT_LIMIT; ?>" value="3" />
                            <?php if (!$is_premium): ?>
                                <p class="description"><?php printf(__('Free version: Maximum %d comments.', AAC_PLUGIN_ID), AAC_FREE_COMMENT_LIMIT); ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="comments-count-row random-row" style="display:none;">
                            <label>
                                <?php _e('Min:', AAC_PLUGIN_ID); ?>
                                <input type="number" name="comments_count_min" id="comments_count_min" min="1" max="<?php echo $is_premium ? '100' : AAC_FREE_COMMENT_LIMIT; ?>" value="2" />
                            </label>
                            <label>
                                <?php _e('Max:', AAC_PLUGIN_ID); ?>
                                <input type="number" name="comments_count_max" id="comments_count_max" min="1" max="<?php echo $is_premium ? '100' : AAC_FREE_COMMENT_LIMIT; ?>" value="5" />
                            </label>
                            <?php if (!$is_premium): ?>
                                <p class="description"><?php printf(__('Free version: Maximum %d comments.', AAC_PLUGIN_ID), AAC_FREE_COMMENT_LIMIT); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row"><?php _e('Nested Comments', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="enable_nested" id="enable_nested" value="1" checked />
                            <?php _e('Enable nested replies to comments', AAC_PLUGIN_ID); ?>
                        </label>
                        
                        <div class="nested-settings" style="margin-top: 10px;">
                            <label>
                                <?php _e('Maximum nesting depth:', AAC_PLUGIN_ID); ?>
                                <input type="number" name="nested_depth" id="nested_depth" min="1" max="<?php echo $is_premium ? '5' : '2'; ?>" value="2" />
                            </label>
                            <p class="description"><?php _e('How many levels of replies to generate (e.g., 2 = replies to replies).', AAC_PLUGIN_ID); ?></p>
                        </div>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row"><?php _e('Comment Dates', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <select name="comment_date_method" id="comment_date_method">
                            <option value="current"><?php _e('Current Date/Time', AAC_PLUGIN_ID); ?></option>
                            <option value="random_past"><?php _e('Random Past Dates', AAC_PLUGIN_ID); ?></option>
                            <option value="custom_range"><?php _e('Custom Date Range (Past & Future)', AAC_PLUGIN_ID); ?></option>
                        </select>
                        
                        <div class="comment-date-row random-past-row" style="display:none; margin-top: 10px;">
                            <label>
                                <?php _e('Days back:', AAC_PLUGIN_ID); ?>
                                <input type="number" name="days_back" id="days_back" min="1" max="365" value="30" />
                            </label>
                            <p class="description"><?php _e('Random dates within this many days in the past.', AAC_PLUGIN_ID); ?></p>
                        </div>
                        
                        <div class="comment-date-row custom_range-row" style="display:none; margin-top: 10px;">
                            <label>
                                <?php _e('From:', AAC_PLUGIN_ID); ?>
                                <input type="date" name="comment_date_from" id="comment_date_from" />
                            </label>
                            <label>
                                <?php _e('To:', AAC_PLUGIN_ID); ?>
                                <input type="date" name="comment_date_to" id="comment_date_to" />
                            </label>
                            <p class="description"><?php _e('Comments will have random dates within this range. You can select past or future dates.', AAC_PLUGIN_ID); ?></p>
                        </div>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row"><?php _e('Comment Status', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <select name="comment_status" id="comment_status">
                            <option value="1"><?php _e('Published', AAC_PLUGIN_ID); ?></option>
                            <option value="0"><?php _e('Draft (Pending Moderation)', AAC_PLUGIN_ID); ?></option>
                        </select>
                        <p class="description"><?php _e('Choose whether comments should be published immediately or saved as drafts for moderation.', AAC_PLUGIN_ID); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="iac-settings-section">
            <h2><?php _e('AI Prompt Configuration', AAC_PLUGIN_ID); ?></h2>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('Prompt', AAC_PLUGIN_ID); ?></th>
                    <td>
                        <textarea name="custom_prompt" id="custom_prompt" rows="6" class="large-text"><?php echo esc_textarea($options['default_prompt']); ?></textarea>
                        <p class="description">
                            <?php _e('Available variables: {count}, {title}, {content}, {url}, {author} they are automatically updated during processing', AAC_PLUGIN_ID); ?>
                        </p>
                        <button type="button" id="reset-prompt" class="button"><?php _e('Reset to Default', AAC_PLUGIN_ID); ?></button>
                    </td>
                </tr>
            </table>
        </div>
        
        <p class="submit">
            <input type="submit" name="AAC_generate_comments" id="AAC_generate_comments" class="button-primary" value="<?php _e('Generate Comments', AAC_PLUGIN_ID); ?>" />
            <span class="spinner"></span>
        </p>
    </form>
    
    <div id="iac-results" style="display:none;">
        <h2><?php _e('Generation Results', AAC_PLUGIN_ID); ?></h2>
        <div id="iac-results-content"></div>
    </div>
    
    <script type="text/html" id="iac-task-template">
        <div class="iac-task" data-task-id="{{task_id}}">
            <h3>{{post_title}}</h3>
            <div class="iac-task-status">
                <span class="status {{status_class}}">{{status_text}}</span>
                <span class="spinner"></span>
            </div>
            <div class="iac-task-details">
                <p><strong><?php _e('Comments to generate:', AAC_PLUGIN_ID); ?></strong> {{comments_count}}</p>
                <p><strong><?php _e('Nesting depth:', AAC_PLUGIN_ID); ?></strong> {{nested_depth}}</p>
            </div>
            <div class="iac-task-results" style="display:none;"></div>
            <div class="iac-task-error" style="display:none;"></div>
        </div>
    </script>
</div>