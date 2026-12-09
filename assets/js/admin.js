jQuery(document).ready(function($) {
    // This script drives the settings/tools screens, which localize wpTtsAdmin.
    // It is also enqueued on the post editor (for the metabox), where wpTtsAdmin
    // is NOT localized — referencing it there threw a ReferenceError that aborted
    // the whole ready() callback. Bail out early when it is absent.
    if (typeof wpTtsAdmin === 'undefined') {
        return;
    }

    // Translated UI strings (AdminInterface::getAdminScriptStrings()), with
    // English fallbacks.
    const t = function(key, fallback) {
        return (wpTtsAdmin.i18n && wpTtsAdmin.i18n[key]) || fallback;
    };
    const $message = function(text, isError) {
        return $('<p>').css('color', isError ? '#d63638' : '').text(text);
    };
    const $option = function(text) {
        return $('<option value="">').text(text);
    };

    // Debug: Log that admin.js is loading

    // Test TTS Generation on Tools Page
    $('#test-tts').on('click', function() {
        const button = $(this);
        const testText = $('#test-text').val();
        const resultDiv = $('#test-result');

        if (!testText.trim()) {
            resultDiv.empty().append($message(t('enterTestText', 'Please enter some text to generate audio.'), true));
            return;
        }

        button.prop('disabled', true).text(t('generating', 'Generating…'));
        resultDiv.empty().append($message(t('processing', 'Processing…')));

        $.ajax({
            url: wpTtsAdmin.ajaxUrl, // Localized from PHP
            type: 'POST',
            data: {
                action: 'wp_tts_test_provider', // Action hook for AdminInterface::handleTestProvider
                text: testText,
                nonce: wpTtsAdmin.nonce // Localized from PHP
            },
            success: function(response) {
                if (response.success) {
                    resultDiv.empty().append(
                        $message(t('testAudioOk', 'Test audio generated successfully:')),
                        $('<audio controls>').attr('src', response.data.audio_url)
                    );
                    if (response.data.provider) {
                        resultDiv.append($('<p>').append($('<small>').text(t('providerUsed', 'Provider used:') + ' ' + response.data.provider)));
                    }
                } else {
                    resultDiv.empty().append($message(t('errorPrefix', 'Error:') + ' ' + (response.data.message || t('unknownError', 'Unexpected error.')), true));
                    if (response.data.error_details) {
                        resultDiv.append($message(t('details', 'Details:') + ' ' + response.data.error_details, true));
                    }
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                resultDiv.empty().append($message(t('connectionError', 'Connection error') + ': ' + textStatus + ' ' + errorThrown, true));
            },
            complete: function() {
                button.prop('disabled', false).text(t('generateTestAudio', 'Generate Test Audio'));
            }
        });
    });

    // TTS Provider Toggle Functionality
    $('.tts-provider-toggle').on('change', function() {
        const provider = $(this).data('provider');
        const isEnabled = $(this).is(':checked');
        const providerField = $(this).closest('.tts-provider-field');
        
        // Find all provider config sections for this provider: every one in
        // the provider card (voice/model rows live in other table rows).
        const card = $(this).closest('.tts-provider-card');
        const configSections = card.length
            ? card.find('.tts-provider-config')
            : providerField.find('.tts-provider-config')
                  .add(providerField.siblings().find('.tts-provider-config'));
        
        if (isEnabled) {
            // Enable all fields in the provider config
            configSections.css('opacity', '1');
            configSections.find('input, select, textarea').prop('disabled', false);
        } else {
            // Disable all fields in the provider config
            configSections.css('opacity', '0.5');
            configSections.find('input, select, textarea').prop('disabled', true);
        }
        
    });
    
    // Initialize the state on page load
    $('.tts-provider-toggle').trigger('change');

    // Auto-save player settings
    $('.tts-player-setting').on('change', function() {
        const $field = $(this);
        const setting = $field.data('setting');
        const value = $field.is(':checkbox') ? ($field.is(':checked') ? '1' : '0') : $field.val();
        
        // Get all current player settings
        const playerSettings = {};
        $('.tts-player-setting').each(function() {
            const settingName = $(this).data('setting');
            const settingValue = $(this).is(':checkbox') ? ($(this).is(':checked') ? '1' : '0') : $(this).val();
            playerSettings[settingName] = settingValue;
        });
        
        // Add nonce
        playerSettings.nonce = wpTtsAdmin.nonce;
        playerSettings.action = 'tts_save_player_config';
        
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: playerSettings,
            success: function(response) {
                if (response.success) {
                    // Show a brief success indicator
                    $field.css('background-color', '#d4edda').delay(1000).queue(function() {
                        $(this).css('background-color', '').dequeue();
                    });
                } else {
                    console.error('Failed to save player settings:', response.data.message);
                    alert(t('settingsSaveError', 'Error saving settings:') + ' ' + response.data.message);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('AJAX error saving player settings:', textStatus, errorThrown);
                alert(t('settingsSaveError', 'Error saving settings:') + ' ' + t('connectionError', 'Connection error'));
            }
        });
    });

    // TTS Tools Page Functionality
    // The dedicated Tools page (tools_page_wp-tts-tools) emits its own complete,
    // co-located inline handlers for these same controls (voice preview, custom
    // generator, content editor). When that inline script is present it sets
    // window.wpTtsToolsInline; bail out here to avoid binding duplicate handlers,
    // which fired every AJAX action twice (double TTS billing) and raised spurious
    // error alerts from diverging field names/nonces.
    if (window.wpTtsToolsInline) {
        return;
    }

    // Check if preview elements exist
    if ($('#preview_provider').length > 0) {
    } else {
    }
    
    // Voice Preview Tool - with robust event handling
    function loadVoicesForProvider(providerElement, voiceElement, provider) {
        
        voiceElement.prop('disabled', true).html($option(t('loadingVoices', 'Loading voices...')));
        
        if (!provider) {
            voiceElement.html($option(t('selectProviderFirst', 'Select a provider first'))).prop('disabled', true);
            return;
        }
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_get_voices',
                provider: provider,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data.voices) {
                    // Build <option> nodes via new Option(): text is set as
                    // textContent, so provider voice names can't inject HTML.
                    voiceElement.empty().append(new Option('Selecciona una voz', ''));
                    response.data.voices.forEach(function(voice) {
                        voiceElement.append(new Option(voice.name, voice.id));
                    });
                    voiceElement.prop('disabled', false);
                } else {
                    voiceElement.html($option(t('noVoices', 'No voices available'))).prop('disabled', true);
                }
            },
            error: function(xhr, status, error) {
                voiceElement.html($option(t('errorLoadingVoices', 'Error loading voices'))).prop('disabled', true);
                console.error('Error loading voices:', error);
            }
        });
    }
    
    $('#preview_provider').on('change', function() {
        const provider = $(this).val();
        const voiceSelect = $('#preview_voice');
        const generateBtn = $('#generate_preview');
        
        generateBtn.prop('disabled', true);
        loadVoicesForProvider($(this), voiceSelect, provider);
    });
    
    // Also trigger on page load if providers are already selected
    $(function() {
        // Preview provider
        const initialPreviewProvider = $('#preview_provider').val();
        if (initialPreviewProvider) {
            loadVoicesForProvider($('#preview_provider'), $('#preview_voice'), initialPreviewProvider);
        }
        
        // Custom provider
        const initialCustomProvider = $('#custom_provider').val();
        if (initialCustomProvider) {
            loadVoicesForCustomProvider($('#custom_provider'), $('#custom_voice'), initialCustomProvider);
        }
        
        // Editor provider
        const initialEditorProvider = $('#editor_provider').val();
        if (initialEditorProvider) {
            loadVoicesForEditor($('#editor_provider'), $('#editor_voice'), initialEditorProvider);
        }
    });
    
    $('#preview_voice').on('change', function() {
        const voice = $(this).val();
        const generateBtn = $('#generate_preview');
        generateBtn.prop('disabled', !voice);
    });
    
    $('#generate_preview').on('click', function() {
        const provider = $('#preview_provider').val();
        const voice = $('#preview_voice').val();
        const text = $('#preview_text').val();
        const button = $(this);
        const resultDiv = $('#preview_result');
        
        if (!provider || !voice || !text.trim()) {
            alert(t('fillAllFields', 'Please fill in all fields'));
            return;
        }
        
        button.prop('disabled', true).text(t('generating', 'Generating…'));
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_preview_voice',
                provider: provider,
                voice: voice,
                text: text,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data.audio_url) {
                    $('#preview_audio_source').attr('src', response.data.audio_url);
                    resultDiv.show();
                } else {
                    alert(t('errorPrefix', 'Error:') + ' ' + (response.data.message || t('previewFailed', 'Preview failed')));
                }
            },
            error: function() {
                alert(t('connectionError', 'Connection error'));
            },
            complete: function() {
                button.prop('disabled', false).text(t('generatePreview', 'Generate Preview'));
            }
        });
    });
    
    // Custom Text Generator
    $('#custom_provider').on('change', function() {
        const provider = $(this).val();
        const voiceSelect = $('#custom_voice');
        
        if (!provider) {
            voiceSelect.html($option(t('useDefaultVoice', 'Use default voice'))).prop('disabled', false);
            return;
        }
        
        loadVoicesForCustomProvider($(this), voiceSelect, provider);
    });
    
    // Load voices for custom generator with optional default voice option
    function loadVoicesForCustomProvider(providerElement, voiceElement, provider) {
        
        if (!provider) {
            voiceElement.html($option(t('useDefaultVoice', 'Use default voice'))).prop('disabled', false);
            return;
        }
        
        voiceElement.prop('disabled', true).html($option(t('loadingVoices', 'Loading voices...')));
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_get_voices',
                provider: provider,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data.voices) {
                    // Build <option> nodes via new Option(): text is set as
                    // textContent, so provider voice names can't inject HTML.
                    voiceElement.empty().append(new Option('Usar voz predeterminada', ''));
                    response.data.voices.forEach(function(voice) {
                        voiceElement.append(new Option(voice.name, voice.id));
                    });
                    voiceElement.prop('disabled', false);
                } else {
                    voiceElement.html($option(t('noVoices', 'No voices available'))).prop('disabled', true);
                }
            },
            error: function(xhr, status, error) {
                voiceElement.html($option(t('errorLoadingVoices', 'Error loading voices'))).prop('disabled', true);
                console.error('Error loading custom voices:', error);
            }
        });
    }
    
    // Approximate USD cost per character, per provider (mirrors each
    // provider's getCostPerCharacter() in PHP). A flat rate misled admins:
    // ElevenLabs costs ~7x what Google/Azure/Polly do.
    const ttsCostPerChar = {
        openai: 0.000015,
        elevenlabs: 0.00003,
        cartesia: 0.00004,
        google: 0.000004,
        azure_tts: 0.000004,
        amazon_polly: 0.000004
    };

    function ttsEstimateCost(charCount, provider) {
        const rate = ttsCostPerChar[provider] || 0.000015;
        return (charCount * rate).toFixed(4);
    }

    function updateCustomCost() {
        const charCount = ($('#custom_text').val() || '').length;
        $('#custom_character_count').text(charCount);
        $('#custom_estimated_cost').text('$' + ttsEstimateCost(charCount, $('#custom_provider').val()));
    }

    $('#custom_text').on('input', updateCustomCost);
    $('#custom_provider').on('change', updateCustomCost);
    
    $('#generate_custom').on('click', function() {
        const provider = $('#custom_provider').val();
        const voice = $('#custom_voice').val();
        const text = $('#custom_text').val();
        const button = $(this);
        
        if (!text.trim()) {
            alert(t('enterTextToGenerate', 'Please enter some text to generate'));
            return;
        }
        
        button.prop('disabled', true).text(t('generating', 'Generating…'));
        $('#custom_generation_progress').show();
        $('#custom_progress_fill').css('width', '20%');
        $('#custom_progress_text').text(t('sendingRequest', 'Sending request…'));
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_generate_custom',
                provider: provider,
                voice: voice,
                text: text,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                $('#custom_progress_fill').css('width', '100%');
                $('#custom_progress_text').text(t('completed', 'Completed'));
                
                if (response.success && response.data.audio_url) {
                    $('#custom_audio_source').attr('src', response.data.audio_url);
                    $('#custom_download_link').attr('href', response.data.audio_url);
                    $('#custom_result').show();
                } else {
                    alert(t('errorPrefix', 'Error:') + ' ' + (response.data.message || t('errorGeneratingAudio', 'Error generating audio')));
                }
            },
            error: function() {
                alert(t('connectionErrorGenerating', 'Connection error while generating audio'));
            },
            complete: function() {
                button.prop('disabled', false).text(t('generateAudio', 'Generate Audio'));
                setTimeout(function() {
                    $('#custom_generation_progress').hide();
                    $('#custom_progress_fill').css('width', '0%');
                }, 2000);
            }
        });
    });
    
    // Text Editor for TTS
    $('#extract_content').on('click', function() {
        const postId = $('#editor_post_id').val();
        const button = $(this);
        
        if (!postId) {
            alert(t('enterValidPostId', 'Please enter a valid post ID'));
            return;
        }
        
        button.prop('disabled', true).text(t('extracting', 'Extracting…'));
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_extract_post_content',
                post_id: postId,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data.content) {
                    $('#editor_text').val(response.data.content);
                    $('#editor_text_row, #editor_controls_row').show();
                    $('#editor_post_title').text(response.data.title || ('#' + postId));
                } else {
                    alert(t('errorPrefix', 'Error:') + ' ' + (response.data.message || t('errorExtracting', 'Error extracting content')));
                }
            },
            error: function() {
                alert(t('connectionErrorExtracting', 'Connection error while extracting content'));
            },
            complete: function() {
                button.prop('disabled', false).text(t('extractContent', 'Extract Content'));
            }
        });
    });
    
    $('#save_edited_text').on('click', function() {
        const postId = $('#editor_post_id').val();
        const content = $('#editor_text').val();
        const button = $(this);
        
        if (!postId || !content.trim()) {
            alert(t('postIdAndTextRequired', 'Post ID and text are required'));
            return;
        }
        
        button.prop('disabled', true).text(t('saving', 'Saving…'));
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_save_edited_text',
                post_id: postId,
                content: content,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert(t('textSaved', 'Text saved successfully'));
                } else {
                    alert(t('errorPrefix', 'Error:') + ' ' + (response.data.message || t('errorSavingText', 'Error saving text')));
                }
            },
            error: function() {
                alert(t('connectionErrorSaving', 'Connection error while saving text'));
            },
            complete: function() {
                button.prop('disabled', false).text(t('saveEditedText', 'Save Edited Text'));
            }
        });
    });
    
    $('#generate_from_edited').on('click', function() {
        const postId = $('#editor_post_id').val();
        const content = $('#editor_text').val();
        const button = $(this);
        
        if (!postId || !content.trim()) {
            alert(t('postIdAndTextRequired', 'Post ID and text are required'));
            return;
        }
        
        button.prop('disabled', true).text(t('generating', 'Generating…'));
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_generate_from_edited',
                post_id: postId,
                content: content,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    alert(t('audioGeneratedForPost', 'TTS audio generated for post #%d').replace('%d', postId));
                } else {
                    alert(t('errorPrefix', 'Error:') + ' ' + (response.data.message || t('errorGeneratingAudio', 'Error generating audio')));
                }
            },
            error: function() {
                alert(t('connectionErrorGenerating', 'Connection error while generating audio'));
            },
            complete: function() {
                button.prop('disabled', false).text(t('generateFromEdited', 'Generate Audio from Edited Text'));
            }
        });
    });
    
    // Editor provider change handler
    $('#editor_provider').on('change', function() {
        const provider = $(this).val();
        const voiceSelect = $('#editor_voice');
        
        if (!provider) {
            voiceSelect.html($option(t('selectVoice', 'Select Voice'))).prop('disabled', false);
            return;
        }
        
        loadVoicesForEditor($(this), voiceSelect, provider);
    });
    
    // Load voices for editor
    function loadVoicesForEditor(providerElement, voiceElement, provider) {
        
        if (!provider) {
            voiceElement.html($option(t('selectVoice', 'Select Voice'))).prop('disabled', false);
            return;
        }
        
        voiceElement.prop('disabled', true).html($option(t('loadingVoices', 'Loading voices...')));
        
        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_get_voices',
                provider: provider,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success && response.data.voices) {
                    // Build <option> nodes via new Option(): text is set as
                    // textContent, so provider voice names can't inject HTML.
                    voiceElement.empty().append(new Option('Seleccionar Voz', ''));
                    response.data.voices.forEach(function(voice) {
                        voiceElement.append(new Option(voice.name, voice.id));
                    });
                    voiceElement.prop('disabled', false);
                } else {
                    voiceElement.html($option(t('noVoices', 'No voices available'))).prop('disabled', true);
                }
            },
            error: function(xhr, status, error) {
                voiceElement.html($option(t('errorLoadingVoices', 'Error loading voices'))).prop('disabled', true);
                console.error('Error loading editor voices:', error);
            }
        });
    }
    
    // Editor text change handler for stats
    function updateEditorStats() {
        const text = $('#editor_text').val() || '';
        const charCount = text.length;
        const wordCount = text.trim().split(/\s+/).filter(word => word.length > 0).length;

        $('#editor_character_count').text(charCount);
        $('#editor_word_count').text(wordCount);
        $('#editor_estimated_cost').text('$' + ttsEstimateCost(charCount, $('#editor_provider').val()));
    }

    $('#editor_text').on('input', updateEditorStats);
    $('#editor_provider').on('change', updateEditorStats);

    // Provider "Probar conexión" buttons: real authenticated request with the
    // saved credentials (TTSService::testProvider). Messages are inserted as
    // text because they may contain API error strings.
    $('.test-provider-connection').on('click', function() {
        const button = $(this);
        const provider = button.data('provider');
        const resultSpan = $('#test-result-' + provider);
        const originalLabel = button.text();

        button.prop('disabled', true).text(t('testing', 'Testing…'));
        resultSpan.removeClass('success error').text(t('connectingProvider', 'Connecting to the provider…'));

        $.ajax({
            url: wpTtsAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'tts_validate_provider',
                provider: provider,
                nonce: wpTtsAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    const ok = !!response.data.valid;
                    let message = (ok ? '✓ ' : '✗ ') + response.data.message;
                    if (ok && response.data.latency_ms) {
                        message += ' (' + response.data.latency_ms + ' ms)';
                    }
                    resultSpan.addClass(ok ? 'success' : 'error').text(message);
                } else {
                    resultSpan.addClass('error').text('✗ ' + ((response.data && response.data.message) || t('testFailed', 'Could not test the connection.')));
                }
            },
            error: function(jqXHR) {
                resultSpan.addClass('error').text('✗ ' + t('wpCommError', 'Could not reach WordPress') + ' (HTTP ' + jqXHR.status + ').');
            },
            complete: function() {
                button.prop('disabled', false).text(originalLabel);
            }
        });
    });
});