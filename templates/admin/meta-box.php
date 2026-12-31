<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template included from a class method; variables are local to that method.
/**
 * TTS Meta Box Template
 * 
 * Template for the TTS settings meta box in the post editor
 * 
 * @var WP_Post $post Current post object
 * @var bool $enabled Whether TTS is enabled
 * @var string $provider Selected TTS provider
 * @var string $voice_id Selected voice ID
 * @var string $custom_text Custom text for TTS
 * @var string $audio_url Generated audio URL
 * @var string $status Generation status
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get configuration manager
$config = new \WP_TTS\Core\ConfigurationManager();
$enabled_providers = $config->getEnabledProviders();
$defaults = $config->getDefaults();

// Debug: Check if providers are correctly loaded
$all_providers = $config->get('providers', []);
$debug_enabled = [];
foreach ($all_providers as $name => $provider_config) {
    if (!empty($provider_config['enabled'])) {
        $debug_enabled[] = $name;
    }
}

// If we have enabled providers but getEnabledProviders is empty, force refresh
if (empty($enabled_providers) && !empty($debug_enabled)) {
    $enabled_providers = $debug_enabled;
}

// Only show enabled providers - if none are enabled, show empty dropdown to encourage configuration
?>

<div class="wp-tts-meta-box">
    <!-- Enable/Disable TTS -->
    <div class="wp-tts-field">
        <div class="wp-tts-field-header">
            <label for="tts_enabled" class="wp-tts-field-label"><?php esc_html_e('Enable TTS', 'tts-sesolibre'); ?></label>
            <label class="wp-tts-toggle">
                <input type="checkbox" 
                       id="tts_enabled" 
                       name="tts_enabled" 
                       value="1" 
                       <?php checked($enabled, true); ?> />
                <span class="wp-tts-toggle-slider"></span>
            </label>
        </div>
        <p class="wp-tts-field-description">
            <?php esc_html_e('Enable text-to-speech conversion for this post', 'tts-sesolibre'); ?>
        </p>
    </div>

    <!-- TTS Provider Selection -->
    <div class="wp-tts-field wp-tts-conditional" data-depends="tts_enabled">
        <div class="wp-tts-field-header">
            <label for="tts_voice_provider" class="wp-tts-field-label"><?php esc_html_e('TTS Provider', 'tts-sesolibre'); ?></label>
        </div>
        <div class="wp-tts-field-content">
            <?php if (empty($enabled_providers)): ?>
                <div class="notice notice-warning inline" style="margin: 0; padding: 8px 12px;">
                    <p style="margin: 0;">
                        <?php esc_html_e('No TTS providers are currently enabled. Please go to', 'tts-sesolibre'); ?>
                        <a href="<?php echo esc_url(admin_url('options-general.php?page=wp-tts-settings')); ?>" target="_blank">
                            <?php esc_html_e('TTS Settings', 'tts-sesolibre'); ?>
                        </a>
                        <?php esc_html_e('to enable at least one provider.', 'tts-sesolibre'); ?>
                    </p>
                </div>
                <select id="tts_voice_provider" name="tts_voice_provider" class="wp-tts-select" disabled>
                    <option value=""><?php esc_html_e('No providers enabled', 'tts-sesolibre'); ?></option>
                </select>
            <?php else: ?>
                <select id="tts_voice_provider" name="tts_voice_provider" class="wp-tts-select">
                    <option value=""><?php esc_html_e('Use default provider', 'tts-sesolibre'); ?></option>
                    <?php foreach ($enabled_providers as $provider_name): ?>
                        <?php
                        // After its shutdown, OpenAI is listed only where it is already selected.
                        if ('openai' === $provider_name && 'openai' !== $provider && \WP_TTS\Providers\OpenAITTSProvider::isRetired()) {
                            continue;
                        }
                        ?>
                        <?php $provider_config = $config->getProviderConfig($provider_name); ?>
                        <option value="<?php echo esc_attr($provider_name); ?>" 
                                <?php selected($provider, $provider_name); ?>>
                            <?php echo esc_html('openai' === $provider_name ? \WP_TTS\Providers\OpenAITTSProvider::getRetirementLabel() : \WP_TTS\Core\ConfigurationManager::getProviderLabel($provider_name)); ?>
                            <?php if ($provider_name === $defaults['default_provider']): ?>
                                (<?php esc_html_e('Default', 'tts-sesolibre'); ?>)
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <p class="wp-tts-field-description">
                <?php esc_html_e('Select the TTS provider for this post', 'tts-sesolibre'); ?>
            </p>
        </div>
    </div>

    <!-- Voice Selection -->
    <div class="wp-tts-field wp-tts-conditional" data-depends="tts_enabled">
        <div class="wp-tts-field-header">
            <label for="tts_voice_id" class="wp-tts-field-label"><?php esc_html_e('Voice', 'tts-sesolibre'); ?></label>
        </div>
        <div class="wp-tts-field-content">
            <select id="tts_voice_id" name="tts_voice_id" class="wp-tts-select">
                <option value=""><?php esc_html_e('Use default voice', 'tts-sesolibre'); ?></option>
                <!-- Voices will be loaded via AJAX based on provider selection -->
            </select>
            <p class="wp-tts-field-description">
                <?php esc_html_e('Select the voice for text-to-speech conversion', 'tts-sesolibre'); ?>
            </p>
        </div>
    </div>

    <!-- Audio Assets Section -->
    <div class="wp-tts-field wp-tts-conditional" data-depends="tts_enabled">
        <div class="wp-tts-field-header">
            <button type="button" id="audio-assets-header" aria-expanded="false" aria-controls="audio-assets-content"
                    onclick="toggleAudioAssets()"
                    style="background:none;border:none;padding:0;cursor:pointer;font:inherit;display:flex;align-items:center;width:100%;text-align:left;">
                <span id="audio-assets-toggle" aria-hidden="true" style="margin-right: 8px;">▶</span>
                <span class="wp-tts-field-label" style="font-weight:600;">
                    <?php esc_html_e('Audio Assets', 'tts-sesolibre'); ?>
                    <small style="color: #666; font-weight: normal;"><?php esc_html_e('(click to expand)', 'tts-sesolibre'); ?></small>
                </span>
            </button>
        </div>
        <div class="wp-tts-field-content" id="audio-assets-content" style="display: none;">
            <?php
            // Get audio assets configuration
            $audio_assets = [];
            if (class_exists('\\WP_TTS\\Utils\\TTSMetaManager')) {
                $tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData($post->ID);
                $audio_assets = $tts_data['audio_assets'] ?? [];
            }
            
            // If no post-specific audio assets, check for defaults
            $config = get_option('wp_tts_config', []);
            $default_intro = $config['audio_assets']['default_intro'] ?? '';
            $default_outro = $config['audio_assets']['default_outro'] ?? '';
            $default_background = $config['audio_assets']['default_background'] ?? '';
            
            // Merge defaults with post-specific values (post-specific takes precedence)
            $audio_assets = array_merge([
                'intro_audio' => $default_intro,
                'outro_audio' => $default_outro,
                'background_audio' => $default_background,
                'background_volume' => 0.3
            ], $audio_assets);
            
            $asset_types = [
                'intro_audio' => __('Intro Audio', 'tts-sesolibre'),
                'background_audio' => __('Background Music', 'tts-sesolibre'),
                'outro_audio' => __('Outro Audio', 'tts-sesolibre'),
                'custom_audio' => __('Custom Audio (replaces TTS)', 'tts-sesolibre')
            ];
            
            foreach ($asset_types as $asset_key => $asset_label): 
                $asset_id = $audio_assets[$asset_key] ?? '';
                $asset_url = $asset_id ? wp_get_attachment_url($asset_id) : '';
                $asset_title = $asset_id ? get_the_title($asset_id) : '';
                
                // Check if this is a default value
                $is_default = false;
                $default_id = '';
                if ($asset_key === 'intro_audio' && $default_intro) {
                    $is_default = ($asset_id === $default_intro);
                    $default_id = $default_intro;
                } elseif ($asset_key === 'outro_audio' && $default_outro) {
                    $is_default = ($asset_id === $default_outro);
                    $default_id = $default_outro;
                } elseif ($asset_key === 'background_audio' && $default_background) {
                    $is_default = ($asset_id === $default_background);
                    $default_id = $default_background;
                }
            ?>
            
            <div class="tts-audio-asset" style="margin-bottom: 20px; padding: 15px; border: 1px solid #e2e4e7; border-radius: 4px;">
                <h4 style="margin: 0 0 10px 0;">
                    <?php echo esc_html($asset_label); ?>
                    <?php if ($is_default): ?>
                        <span style="background: #0073aa; color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px; font-weight: 500; margin-left: 6px;">
                            <?php esc_html_e('DEFAULT', 'tts-sesolibre'); ?>
                        </span>
                    <?php endif; ?>
                </h4>
                
                <div class="tts-media-selector" data-type="<?php echo esc_attr($asset_key); ?>">
                    <input type="hidden" name="tts_<?php echo esc_attr($asset_key); ?>" value="<?php echo esc_attr($asset_id); ?>" class="tts-media-id" />
                    
                    <div class="tts-media-preview" style="<?php echo $asset_id ? '' : 'display: none;'; ?>">
                        <?php if ($asset_url): ?>
                            <audio controls style="width: 100%; margin-bottom: 10px;">
                                <source src="<?php echo esc_url($asset_url); ?>" type="audio/mpeg">
                                <?php esc_html_e('Your browser does not support the audio element.', 'tts-sesolibre'); ?>
                            </audio>
                        <?php endif; ?>
                        <p class="tts-media-title"><?php echo esc_html($asset_title); ?></p>
                    </div>
                    
                    <div class="tts-media-buttons">
                        <button type="button" class="button tts-select-media"><?php esc_html_e('Select Audio', 'tts-sesolibre'); ?></button>
                        <button type="button" class="button tts-remove-media" style="<?php echo $asset_id ? '' : 'display: none;'; ?>"><?php esc_html_e('Remove', 'tts-sesolibre'); ?></button>
                        <?php if ($default_id && !$is_default): ?>
                            <button type="button" class="button tts-use-default" data-default-id="<?php echo esc_attr($default_id); ?>"><?php esc_html_e('Use Default', 'tts-sesolibre'); ?></button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if ($asset_key === 'background_audio'): ?>
                <div style="margin-top: 10px;">
                    <label><?php esc_html_e('Default Volume:', 'tts-sesolibre'); ?></label>
                    <input type="range" name="tts_background_volume" 
                           value="<?php echo esc_attr($audio_assets['background_volume'] ?? 0.3); ?>" 
                           min="0" max="1" step="0.1" style="width: 150px; margin-left: 10px;">
                    <span class="volume-display"><?php echo esc_html($audio_assets['background_volume'] ?? 0.3); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <?php endforeach; ?>
            
            <p class="wp-tts-field-description">
                <?php esc_html_e('Configure audio assets for enhanced playback experience:', 'tts-sesolibre'); ?>
                <br>• <strong><?php esc_html_e('Intro Audio:', 'tts-sesolibre'); ?></strong> <?php esc_html_e('Plays before the main TTS audio', 'tts-sesolibre'); ?>
                <br>• <strong><?php esc_html_e('Background Music:', 'tts-sesolibre'); ?></strong> <?php esc_html_e('Loops during main TTS audio playback', 'tts-sesolibre'); ?>
                <br>• <strong><?php esc_html_e('Outro Audio:', 'tts-sesolibre'); ?></strong> <?php esc_html_e('Plays after the main TTS audio', 'tts-sesolibre'); ?>
                <br>• <strong><?php esc_html_e('Custom Audio:', 'tts-sesolibre'); ?></strong> <?php esc_html_e('Replaces auto-generated TTS entirely', 'tts-sesolibre'); ?>
                <br><em><?php esc_html_e('Supported formats: MP3, WAV, OGG', 'tts-sesolibre'); ?></em>
            </p>
        </div>
    </div>

    <!-- Generation Status and Controls -->
    <div class="wp-tts-field wp-tts-conditional" data-depends="tts_enabled">
        <div class="wp-tts-field-header">
            <label class="wp-tts-field-label"><?php esc_html_e('Audio Status', 'tts-sesolibre'); ?></label>
        </div>
        <div class="wp-tts-field-content">
                    <div class="wp-tts-status-container">
                        <?php if ($audio_url): ?>
                            <div class="wp-tts-status wp-tts-status-success">
                                <span class="dashicons dashicons-yes-alt"></span>
                                <?php esc_html_e('Audio generated successfully', 'tts-sesolibre'); ?>
                                <a href="<?php echo esc_url($audio_url); ?>" target="_blank" class="button button-small">
                                    <?php esc_html_e('Listen', 'tts-sesolibre'); ?>
                                </a>
                            </div>
                            
                            <!-- Audio Information -->
                            <div class="wp-tts-audio-info" style="background: #f8f9fa; border: 1px solid #e2e4e7; border-radius: 4px; padding: 12px; margin-top: 10px; font-size: 13px;">
                                <h4 style="margin: 0 0 8px 0; font-size: 13px; color: #1d2327;"><?php esc_html_e('Audio Details', 'tts-sesolibre'); ?></h4>
                                <div style="display: grid; grid-template-columns: auto 1fr; gap: 8px; align-items: center;">
                                    <?php if ($provider): ?>
                                    <strong style="color: #646970;"><?php esc_html_e('Provider:', 'tts-sesolibre'); ?></strong>
                                    <span style="color: #1d2327;">
                                        <?php echo esc_html(\WP_TTS\Core\ConfigurationManager::getProviderLabel($provider)); ?>
                                        <span style="background: #007cba; color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px; font-weight: 500; margin-left: 6px;">
                                            <?php echo esc_html(strtoupper($provider)); ?>
                                        </span>
                                    </span>
                                    <?php endif; ?>
                                    
                                    <?php if ($voice_id): ?>
                                    <strong style="color: #646970;"><?php esc_html_e('Voice:', 'tts-sesolibre'); ?></strong>
                                    <span style="color: #1d2327;"><?php echo esc_html($voice_id); ?></span>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $generated_at = '';
                                    if ( class_exists( '\\WP_TTS\\Utils\\TTSMetaManager' ) ) {
                                        $tts_data = \WP_TTS\Utils\TTSMetaManager::getTTSData($post->ID);
                                        $generated_at = $tts_data['audio']['generated_at'];
                                    } else {
                                        // Fallback to old system
                                        $generated_at = get_post_meta($post->ID, '_tts_generated_at', true);
                                        if ($generated_at && is_numeric($generated_at)) {
                                            $generated_at = gmdate('Y-m-d H:i:s', $generated_at);
                                        }
                                    }
                                    if ($generated_at): 
                                    ?>
                                    <strong style="color: #646970;"><?php esc_html_e('Generated:', 'tts-sesolibre'); ?></strong>
                                    <span style="color: #1d2327;">
                                        <?php 
                                        $timestamp = strtotime($generated_at);
                                        echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $timestamp)); 
                                        ?>
                                        <span style="color: #646970; font-size: 11px;">
                                            (<?php echo esc_html(human_time_diff($timestamp, current_time('timestamp'))); ?> <?php esc_html_e('ago', 'tts-sesolibre'); ?>)
                                        </span>
                                    </span>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $file_size = '';
                                    if ($audio_url) {
                                        $upload_dir = wp_upload_dir();
                                        $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $audio_url);
                                        if (file_exists($file_path)) {
                                            $file_size = size_format(filesize($file_path));
                                        }
                                    }
                                    if ($file_size): 
                                    ?>
                                    <strong style="color: #646970;"><?php esc_html_e('File Size:', 'tts-sesolibre'); ?></strong>
                                    <span style="color: #1d2327;"><?php echo esc_html($file_size); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <audio controls style="width: 100%; margin-top: 10px;">
                                <source src="<?php echo esc_url($audio_url); ?>" type="audio/mpeg">
                                <?php esc_html_e('Your browser does not support the audio element.', 'tts-sesolibre'); ?>
                            </audio>
                        <?php elseif ($status === 'processing'): ?>
                            <div class="wp-tts-status wp-tts-status-processing">
                                <span class="dashicons dashicons-update wp-tts-spin"></span>
                                <?php esc_html_e('Generating audio...', 'tts-sesolibre'); ?>
                            </div>
                        <?php elseif ($status === 'failed'): ?>
                            <div class="wp-tts-status wp-tts-status-error">
                                <span class="dashicons dashicons-warning"></span>
                                <?php esc_html_e('Audio generation failed', 'tts-sesolibre'); ?>
                            </div>
                        <?php else: ?>
                            <div class="wp-tts-status wp-tts-status-pending">
                                <span class="dashicons dashicons-clock"></span>
                                <?php esc_html_e('Audio not generated yet', 'tts-sesolibre'); ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="wp-tts-actions" style="margin-top: 15px;">
                        <?php $tts_has_edited_text = get_post_meta($post->ID, '_tts_use_edited_text', true) && '' !== (string) get_post_meta($post->ID, '_tts_edited_text', true); ?>
                        <button type="button" id="tts_edit_text" class="button button-secondary" style="margin-bottom: 10px;" aria-haspopup="dialog">
                            <span class="dashicons dashicons-edit" aria-hidden="true"></span>
                            <?php esc_html_e('Edit Text Before Generate', 'tts-sesolibre'); ?>
                        </button>
                        <span id="tts-edited-text-indicator" class="tts-edited-text-indicator"<?php echo $tts_has_edited_text ? '' : ' style="display:none"'; ?>>
                            <?php esc_html_e('Using edited text instead of the post content.', 'tts-sesolibre'); ?>
                        </span>
                        <br>
                        <button type="button" id="tts_generate_now" class="button button-primary" 
                                <?php echo $status === 'processing' ? 'disabled' : ''; ?>>
                            <span class="dashicons dashicons-controls-play"></span>
                            <?php esc_html_e('Generate Audio Now', 'tts-sesolibre'); ?>
                        </button>
                        
                        <?php if ($audio_url): ?>
                            <button type="button" id="tts_regenerate" class="button button-secondary">
                                <span class="dashicons dashicons-update"></span>
                                <?php esc_html_e('Regenerate', 'tts-sesolibre'); ?>
                            </button>
                            <button type="button" id="tts_delete_audio" class="button button-secondary" style="color: #d63638;">
                                <span class="dashicons dashicons-trash"></span>
                                <?php esc_html_e('Delete Audio', 'tts-sesolibre'); ?>
                            </button>
                        <?php endif; ?>
                    </div>

                    <div id="tts_generation_progress" style="display: none; margin-top: 15px;">
                        <div class="wp-tts-progress-bar">
                            <div class="wp-tts-progress-fill wp-tts-progress-indeterminate"></div>
                        </div>
                        <p class="wp-tts-progress-text"><?php esc_html_e('Generating audio… this can take up to a minute depending on the length of the post.', 'tts-sesolibre'); ?></p>
                    </div>
                    <div id="tts_metabox_notices" aria-live="polite"></div>
        </div>
    </div>
</div>

<style>
/* Responsive Meta Box Design */
.wp-tts-meta-box {
    max-width: 100%;
}

.wp-tts-field {
    margin-bottom: 20px;
    border-bottom: 1px solid #e5e5e5;
    padding-bottom: 15px;
}

.wp-tts-field:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.wp-tts-field-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    flex-wrap: wrap;
    gap: 10px;
}

.wp-tts-field-label {
    font-weight: 600;
    color: #1d2327;
    margin: 0;
    flex: 1;
    min-width: 120px;
}

.wp-tts-field-content {
    width: 100%;
}

.wp-tts-select {
    width: 100%;
    max-width: 100%;
    padding: 8px 12px;
    border: 1px solid #8c8f94;
    border-radius: 4px;
    background-color: #fff;
    font-size: 14px;
}

.wp-tts-field-description {
    margin: 8px 0 0 0;
    font-size: 13px;
    color: #646970;
    font-style: italic;
}

/* Toggle Switch */
.wp-tts-toggle {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
    flex-shrink: 0;
}

.wp-tts-toggle input {
    opacity: 0;
    width: 0;
    height: 0;
}

.wp-tts-toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}

.wp-tts-toggle-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

.wp-tts-toggle input:checked + .wp-tts-toggle-slider {
    background-color: #007cba;
}

.wp-tts-toggle input:checked + .wp-tts-toggle-slider:before {
    transform: translateX(26px);
}

/* Conditional visibility */
.wp-tts-conditional {
    display: none;
}

.wp-tts-conditional.active {
    display: block;
}

/* Responsive breakpoints */
@media (max-width: 600px) {
    .wp-tts-field-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .wp-tts-field-label {
        margin-bottom: 5px;
    }
    
    .wp-tts-toggle {
        align-self: flex-end;
    }
}

.wp-tts-status {
    padding: 8px 12px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.wp-tts-status-success {
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.wp-tts-status-processing {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.wp-tts-status-error {
    background-color: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.wp-tts-status-pending {
    background-color: #e2e3e5;
    color: #383d41;
    border: 1px solid #d6d8db;
}

.wp-tts-spin {
    animation: wp-tts-spin 1s linear infinite;
}

@keyframes wp-tts-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.wp-tts-progress-bar {
    width: 100%;
    height: 20px;
    background-color: #f0f0f0;
    border-radius: 10px;
    overflow: hidden;
}

.wp-tts-progress-fill {
    height: 100%;
    background-color: #0073aa;
    transition: width 0.3s ease;
}

/* Honest indeterminate progress: generation has no measurable percentage,
   so show a sweeping bar instead of a fake random one. */
.wp-tts-progress-indeterminate {
    width: 40% !important;
    animation: wp-tts-indeterminate 1.4s ease-in-out infinite;
}

@keyframes wp-tts-indeterminate {
    0% { margin-left: -40%; }
    100% { margin-left: 100%; }
}

.wp-tts-progress-text {
    margin: 5px 0 0 0;
    font-size: 12px;
    color: #666;
}

.wp-tts-actions .button {
    margin-right: 10px;
}

.wp-tts-actions .button .dashicons {
    margin-top: 3px;
}

/* Media Selector Styles */
.tts-media-selector {
    border: 1px solid #c3c4c7;
    border-radius: 4px;
    padding: 15px;
    background: #f9f9f9;
    margin-top: 8px;
}

.tts-media-preview {
    margin-bottom: 15px;
}

.tts-media-preview audio {
    width: 100%;
    margin-bottom: 10px;
}

.tts-media-title {
    font-weight: 500;
    margin: 0;
    color: #555;
    font-size: 13px;
}

.tts-media-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.tts-media-buttons .button {
    margin: 0;
    font-size: 12px;
    padding: 4px 8px;
    height: auto;
    line-height: 1.4;
}

@media (max-width: 480px) {
    .tts-media-buttons {
        flex-direction: column;
    }
    
    .tts-media-buttons .button {
        width: 100%;
        text-align: center;
    }
}

</style>

<script>
var ajaxurl = '<?php echo esc_js(admin_url('admin-ajax.php')); ?>';
jQuery(document).ready(function($) {
    // Toggle conditional fields
    function toggleConditionalFields() {
        const isEnabled = $('#tts_enabled').is(':checked');
        $('.wp-tts-conditional').toggleClass('active', isEnabled);
    }
    
    $('#tts_enabled').on('change', function() {
        toggleConditionalFields();
        
        // Auto-save TTS enabled state
        const postId = $('#post_ID').val();
        const isEnabled = $(this).is(':checked');
        
        if (postId) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'tts_auto_save_enabled',
                    post_id: postId,
                    enabled: isEnabled ? '1' : '0',
                    nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                },
                success: function(response) {
                    
                    // If enabling TTS for the first time, load default assets
                    if (isEnabled && response.success && response.data && response.data.load_defaults) {
                        loadDefaultAudioAssets();
                    }
                },
                error: function() {
                }
            });
        }
    });
    toggleConditionalFields(); // Initial state
    
    // Function to load default audio assets
    function loadDefaultAudioAssets() {
        const postId = $('#post_ID').val();
        
        if (postId) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'tts_load_default_assets',
                    post_id: postId,
                    nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        // No silent page reload: it would discard unsaved
                        // editor content. Tell the user what happened instead.
                        ttsMetaboxNotice('<?php echo esc_js(__("The default audio clips (intro/outro/background) were applied. Reload the page to see them in this panel.", "tts-sesolibre")); ?>', 'warning');
                    }
                },
                error: function() {
                }
            });
        }
    }
    
    // Initialize voices for preselected provider
    function initializeVoices() {
        const provider = $('#tts_voice_provider').val();
        const currentVoiceId = '<?php echo esc_js($voice_id); ?>';
        
        if (provider) {
            const $voiceSelect = $('#tts_voice_id');
            $voiceSelect.html('<option value=""><?php echo esc_js(__("Loading voices...", "tts-sesolibre")); ?></option>');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'tts_get_voices_metabox',
                    provider: provider,
                    nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_admin")); ?>'
                },
                success: function(response) {
                    if (response.success) {
                        // new Option() sets the label as textContent, so
                        // provider voice names can't inject HTML.
                        $voiceSelect.empty().append(new Option('<?php echo esc_js(__("Use default voice", "tts-sesolibre")); ?>', ''));
                        response.data.voices.forEach(function(voice) {
                            const opt = new Option(voice.name + ' (' + voice.language + ')', voice.id);
                            opt.selected = voice.id === currentVoiceId;
                            $voiceSelect.append(opt);
                        });
                    } else {
                        $voiceSelect.html('<option value=""><?php echo esc_js(__("Error loading voices", "tts-sesolibre")); ?></option>');
                    }
                },
                error: function() {
                    $voiceSelect.html('<option value=""><?php echo esc_js(__("Error loading voices", "tts-sesolibre")); ?></option>');
                }
            });
        }
    }
    
    // Initialize voices on page load
    initializeVoices();
    
    // Load voices when provider changes
    $('#tts_voice_provider').on('change', function() {
        const provider = $(this).val();
        const $voiceSelect = $('#tts_voice_id');
        
        // Auto-save provider selection
        const postId = $('#post_ID').val();
        if (postId) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'tts_auto_save_provider',
                    post_id: postId,
                    provider: provider,
                    nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                },
                success: function(response) {
                },
                error: function() {
                }
            });
        }
        
        if (!provider) {
            $voiceSelect.html('<option value=""><?php echo esc_js(__("Use default voice", "tts-sesolibre")); ?></option>');
            return;
        }
        
        $voiceSelect.html('<option value=""><?php echo esc_js(__("Loading voices...", "tts-sesolibre")); ?></option>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'tts_get_voices_metabox',
                provider: provider,
                nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_admin")); ?>'
            },
            success: function(response) {
                if (response.success) {
                    $voiceSelect.empty().append(new Option('<?php echo esc_js(__("Use default voice", "tts-sesolibre")); ?>', ''));
                    response.data.voices.forEach(function(voice) {
                        $voiceSelect.append(new Option(voice.name + ' (' + voice.language + ')', voice.id));
                    });
                } else {
                    $voiceSelect.html('<option value=""><?php echo esc_js(__("Error loading voices", "tts-sesolibre")); ?></option>');
                }
            },
            error: function() {
                $voiceSelect.html('<option value=""><?php echo esc_js(__("Error loading voices", "tts-sesolibre")); ?></option>');
            }
        });
    });
    
    // Auto-save voice selection
    $(document).on('change', '#tts_voice_id', function() {
        const postId = $('#post_ID').val();
        const voiceId = $(this).val();
        const provider = $('#tts_voice_provider').val();
        
        if (postId) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'tts_auto_save_voice',
                    post_id: postId,
                    provider: provider,
                    voice_id: voiceId,
                    nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                },
                success: function(response) {
                },
                error: function() {
                }
            });
        }
    });
    
    // Generate audio
    $('#tts_generate_now, #tts_regenerate').on('click', function() {
        const postId = $('#post_ID').val();
        
        
        if (!postId) {
            alert('<?php echo esc_js(__("Please save the post first", "tts-sesolibre")); ?>');
            return;
        }
        
        const $button = $(this);
        const originalText = $button.text();

        $button.prop('disabled', true);
        ttsMetaboxNotice(''); // clear previous notices
        $('#tts_generation_progress').show();

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'tts_generate_audio',
                post_id: postId,
                nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_generate_audio")); ?>'
            },
            success: function(response) {
                if (response.success) {
                    ttsMetaboxNotice('<?php echo esc_js(__("Audio generated. Reloading…", "tts-sesolibre")); ?>', 'success');
                    setTimeout(function() {
                        location.reload(); // Reload to show updated status
                    }, 1000);
                } else {
                    ttsMetaboxNotice((response.data && response.data.message) || '<?php echo esc_js(__("Audio generation failed", "tts-sesolibre")); ?>', 'error');
                    $('#tts_generation_progress').hide();
                }
            },
            error: function(xhr, status, error) {
                let msg = '<?php echo esc_js(__("Audio generation failed", "tts-sesolibre")); ?>';
                if (status === 'timeout') {
                    msg = '<?php echo esc_js(__("Generation is taking too long. It may still be running on the server: reload the page in a few minutes.", "tts-sesolibre")); ?>';
                }
                ttsMetaboxNotice(msg, 'error');
                $('#tts_generation_progress').hide();
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    });

    // Inline notice helper: replaces blocking alert() dialogs inside the meta box.
    window.ttsMetaboxNotice = function(message, type) {
        const $box = $('#tts_metabox_notices');
        if (!message) { $box.empty(); return; }
        const cls = type === 'success' ? 'notice-success' : (type === 'warning' ? 'notice-warning' : 'notice-error');
        $box.html('<div class="notice ' + cls + '" style="margin:10px 0;padding:8px 12px;"><p style="margin:0;"></p></div>');
        $box.find('p').text(message);
    };
    
    // Delete audio
    $('#tts_delete_audio').on('click', function() {
        if (!confirm('<?php echo esc_js(__("Are you sure you want to delete the generated audio? This action cannot be undone.", "tts-sesolibre")); ?>')) {
            return;
        }
        
        const postId = $('#post_ID').val();
        const $button = $(this);
        const originalText = $button.text();
        
        $button.prop('disabled', true).html('<span class="dashicons dashicons-update wp-tts-spin"></span> <?php echo esc_js(__("Deleting...", "tts-sesolibre")); ?>');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'tts_delete_audio',
                post_id: postId,
                nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_delete_audio")); ?>'
            },
            success: function(response) {
                if (response.success) {
                    location.reload(); // Reload to show updated status
                } else {
                    ttsMetaboxNotice((response.data && response.data.message) || '<?php echo esc_js(__("Could not delete the audio", "tts-sesolibre")); ?>', 'error');
                }
            },
            error: function() {
                ttsMetaboxNotice('<?php echo esc_js(__("Could not delete the audio", "tts-sesolibre")); ?>', 'error');
            },
            complete: function() {
                $button.prop('disabled', false).text(originalText);
            }
        });
    });
    
    // Media Library Integration for Intro/Outro in metabox
    var mediaFrame;
    
    // Select media button click
    $(document).on('click', '.wp-tts-field .tts-select-media', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var $container = $button.closest('.tts-media-selector');
        var type = $container.data('type');
        
        // Create media frame
        mediaFrame = wp.media({
            title: '<?php echo esc_js(__("Select Audio File", "tts-sesolibre")); ?>',
            button: {
                text: '<?php echo esc_js(__("Use this audio", "tts-sesolibre")); ?>'
            },
            library: {
                type: 'audio'
            },
            multiple: false
        });
        
        // Handle media selection
        mediaFrame.on('select', function() {
            var attachment = mediaFrame.state().get('selection').first().toJSON();
            
            // Update hidden input
            $container.find('.tts-media-id').val(attachment.id);
            
            // Update preview
            var $preview = $container.find('.tts-media-preview');
            var audioHtml = '<audio controls style="width: 100%; margin-bottom: 10px;">' +
                '<source src="' + attachment.url + '" type="' + attachment.mime + '">' +
                '<?php echo esc_js(__("Your browser does not support the audio element.", "tts-sesolibre")); ?>' +
                '</audio>';
            
            $preview.find('audio').remove();
            $preview.prepend(audioHtml);
            $preview.find('.tts-media-title').text(attachment.title);
            $preview.show();
            
            // Show remove button
            $container.find('.tts-remove-media').show();
            
            // Auto-save the selection
            var postId = $('#post_ID').val();
            
            if (postId) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tts_auto_save_audio_asset',
                        post_id: postId,
                        asset_type: type,
                        attachment_id: attachment.id,
                        nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                    }
                });
            }
        });
        
        // Open media frame
        mediaFrame.open();
    });
    
    // Remove media button click
    $(document).on('click', '.wp-tts-field .tts-remove-media', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var $container = $button.closest('.tts-media-selector');
        var type = $container.data('type');
        
        // Clear hidden input
        $container.find('.tts-media-id').val('');
        
        // Hide preview
        $container.find('.tts-media-preview').hide();
        
        // Hide remove button
        $button.hide();
        
        // Auto-save the removal
        var postId = $('#post_ID').val();
        
        if (postId) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'tts_auto_save_audio_asset',
                    post_id: postId,
                    asset_type: type,
                    attachment_id: '',
                    nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                }
            });
        }
    });
    
    // Use default button click
    $(document).on('click', '.wp-tts-field .tts-use-default', function(e) {
        e.preventDefault();
        
        var $button = $(this);
        var $container = $button.closest('.tts-media-selector');
        var defaultId = $button.data('default-id');
        var type = $container.data('type');
        
        if (defaultId) {
            // Set the default ID as the selected value
            $container.find('.tts-media-id').val(defaultId);
            
            // Auto-save the change
            var postId = $('#post_ID').val();
            
            if (postId) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'tts_auto_save_audio_asset',
                        post_id: postId,
                        asset_type: type,
                        attachment_id: defaultId,
                        nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                    },
                    success: function() {
                        // Reload to show default
                        location.reload();
                    }
                });
            }
        }
    });
    
    // Background volume slider update
    $('input[name="tts_background_volume"]').on('input', function() {
        const value = $(this).val();
        $(this).siblings('.volume-display').text(value);
        
        // Auto-save volume setting
        const postId = $('#post_ID').val();
        if (postId) {
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'tts_auto_save_background_volume',
                    post_id: postId,
                    volume: value,
                    nonce: '<?php echo esc_js(wp_create_nonce("wp_tts_auto_save")); ?>'
                }
            });
        }
    });
    
    // Toggle Audio Assets Section (outside jQuery)
    window.toggleAudioAssets = function() {
        const content = document.getElementById('audio-assets-content');
        const toggle = document.getElementById('audio-assets-toggle');
        const header = document.getElementById('audio-assets-header');

        const isClosed = content.style.display === 'none' || content.style.display === '';
        content.style.display = isClosed ? 'block' : 'none';
        toggle.innerHTML = isClosed ? '▼' : '▶';
        if (header) {
            header.setAttribute('aria-expanded', isClosed ? 'true' : 'false');
        }
    };
    
});
</script>