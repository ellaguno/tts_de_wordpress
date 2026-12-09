/**
 * TTS SesoLibre — "Edit Text for TTS Generation" modal (post editor).
 *
 * Loaded on post.php / post-new.php. Strings, nonce and per-provider rates
 * come from wp_localize_script (window.wpTtsTextEditor), so the UI follows
 * the WordPress admin language. The modal is built with DOM APIs (never by
 * interpolating post text into HTML), so any content is safe to edit.
 */
(function ($) {
    'use strict';

    const cfg = window.wpTtsTextEditor;
    if (!cfg) {
        return;
    }
    const i18n = cfg.i18n;

    // ------------------------------------------------------------------
    // Language rules for "Clean text for speech".
    //
    // titles: expanded without keeping the period (they precede a name).
    // words:  the period is kept when it also ends the sentence.
    // ------------------------------------------------------------------
    const LANGUAGE_RULES = {
        es: {
            wordsPerMinute: 150,
            titles: {
                'Sr.': 'señor', 'Sra.': 'señora', 'Srta.': 'señorita',
                'Dr.': 'doctor', 'Dra.': 'doctora',
                'Lic.': 'licenciado', 'Lcda.': 'licenciada',
                'Ing.': 'ingeniero', 'Arq.': 'arquitecto',
                'Prof.': 'profesor', 'Profa.': 'profesora',
                'Mtro.': 'maestro', 'Mtra.': 'maestra',
                'Gral.': 'general', 'Sto.': 'santo', 'Sta.': 'santa',
                'Av.': 'avenida', 'Avda.': 'avenida'
            },
            words: {
                'p. ej.': 'por ejemplo', 'EE. UU.': 'Estados Unidos', 'EE.UU.': 'Estados Unidos',
                'a. C.': 'antes de Cristo', 'd. C.': 'después de Cristo',
                'etc.': 'etcétera', 'aprox.': 'aproximadamente',
                'pág.': 'página', 'págs.': 'páginas', 'núm.': 'número',
                'tel.': 'teléfono', 'vol.': 'volumen', 'cap.': 'capítulo'
            },
            symbols: [
                [/(\d)\s?%/g, '$1 por ciento'],
                [/\s&\s/g, ' y '],
                [/(\d)\s?°\s?C\b/g, '$1 grados Celsius'],
                [/(\d)\s?°/g, '$1 grados'],
                [/(\d)\s?km\/h\b/g, '$1 kilómetros por hora']
            ]
        },
        en: {
            wordsPerMinute: 160,
            titles: {
                'Mr.': 'Mister', 'Mrs.': 'Missus', 'Dr.': 'Doctor',
                'Prof.': 'Professor', 'Jr.': 'Junior', 'Sr.': 'Senior',
                'Gen.': 'General', 'Sgt.': 'Sergeant'
            },
            words: {
                'e.g.': 'for example', 'i.e.': 'that is',
                'U.S.A.': 'United States', 'U.S.': 'United States',
                'etc.': 'et cetera', 'vs.': 'versus', 'approx.': 'approximately',
                'Fig.': 'Figure', 'Vol.': 'Volume', 'Dept.': 'Department'
            },
            symbols: [
                [/(\d)\s?%/g, '$1 percent'],
                [/\s&\s/g, ' and '],
                [/(\d)\s?°\s?C\b/g, '$1 degrees Celsius'],
                [/(\d)\s?°\s?F\b/g, '$1 degrees Fahrenheit'],
                [/(\d)\s?°/g, '$1 degrees'],
                [/(\d)\s?mph\b/g, '$1 miles per hour']
            ]
        }
    };

    function escapeRegExp(str) {
        return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&').replace(/\\\. /g, '\\.\\s?');
    }

    /**
     * Make text friendlier for speech synthesis without losing paragraphs.
     *
     * @param {string} text
     * @param {string} language 'es' | 'en'
     * @returns {{text: string, changes: number}}
     */
    function cleanForSpeech(text, language) {
        const rules = LANGUAGE_RULES[language] || LANGUAGE_RULES.es;
        let changes = 0;
        const count = (re, replacement) => {
            text = text.replace(re, function () {
                changes++;
                return typeof replacement === 'function'
                    ? replacement.apply(null, arguments)
                    : replacement.replace(/\$(\d)/g, (m, n) => arguments[n] || '');
            });
        };

        // Line endings and invisible characters.
        text = text.replace(/\r\n?/g, '\n').replace(/[​-‍﻿­]/g, '');

        // URLs and e-mail addresses are read character by character.
        count(/\bhttps?:\/\/[^\s<>()]+/gi, '');
        count(/\bwww\.[^\s<>()]+/gi, '');

        // Markdown / list leftovers at line start: headings, quotes, bullets.
        count(/^[ \t]*(?:#{1,6}|>+|[-*+•▪●◦‣]|\d+[.)])[ \t]+/gm, '');
        // Emphasis markers and table pipes.
        count(/(\*\*|__|~~|`+)/g, '');
        count(/[ \t]*\|[ \t]*/g, ' ');

        // Abbreviations (titles first: "Dr." must not keep its period).
        const notLetterBefore = '(^|[^\\p{L}\\p{N}])';
        Object.keys(rules.titles).forEach(function (abbr) {
            const re = new RegExp(notLetterBefore + escapeRegExp(abbr) + '(?=\\s)', 'gu');
            count(re, (m, before) => before + rules.titles[abbr]);
        });
        // Longest first so "págs." wins over "pág." and "U.S.A." over "U.S.".
        Object.keys(rules.words).sort((a, b) => b.length - a.length).forEach(function (abbr) {
            const re = new RegExp(notLetterBefore + escapeRegExp(abbr) + '(?=(\\s*)(.?))', 'gu');
            count(re, function (m, before, space, next) {
                // Keep the period if the abbreviation also ends the sentence.
                const endsSentence = next === '' || next === '\n' || /\p{Lu}/u.test(next);
                return before + rules.words[abbr] + (endsSentence ? '.' : '');
            });
        });

        rules.symbols.forEach(function (rule) {
            count(rule[0], rule[1]);
        });

        // Empty brackets left behind (e.g. after removing a link).
        count(/\(\s*\)|\[\s*\]|\{\s*\}/g, '');

        // Whitespace: per line, keep paragraph breaks (they become pauses).
        text = text.split('\n').map(function (line) {
            return line.replace(/[ \t ]+/g, ' ').replace(/ ([,.;:!?…)\]»”])/g, '$1').trim();
        }).join('\n');
        text = text.replace(/\n{3,}/g, '\n\n');

        // Headings / list items without final punctuation run into the next
        // sentence when read aloud: end them with a period.
        text = text.split('\n').map(function (line) {
            if (line && /[\p{L}\p{N}»”")]$/u.test(line)) {
                changes++;
                return line + '.';
            }
            return line;
        }).join('\n');

        return { text: text.trim(), changes: changes };
    }

    // ------------------------------------------------------------------
    // Stats & validation (mirror TextProcessor on the server).
    // ------------------------------------------------------------------
    function countWords(text) {
        const matches = text.match(/[\p{L}\p{N}]+(?:['’-][\p{L}\p{N}]+)*/gu);
        return matches ? matches.length : 0;
    }

    function formatDuration(seconds) {
        seconds = Math.max(1, Math.round(seconds));
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        return m + ':' + String(s).padStart(2, '0');
    }

    function validate(text) {
        const length = [...text.trim()].length;
        if (!length) {
            return { valid: false, message: i18n.textEmpty };
        }
        if (length < cfg.minLength) {
            return { valid: false, message: i18n.textTooShort };
        }
        if (length > cfg.maxLength) {
            return { valid: false, message: i18n.textTooLong };
        }
        return { valid: true, message: i18n.textReady };
    }

    function estimateCost(chars) {
        const provider = $('#tts_voice_provider').val() || cfg.defaultProvider;
        const rate = cfg.costPerChar[provider] || cfg.costPerChar.openai;
        return (chars * rate).toFixed(4);
    }

    const numberFormat = new Intl.NumberFormat(cfg.locale.replace('_', '-'));

    // ------------------------------------------------------------------
    // Modal
    // ------------------------------------------------------------------
    const state = {
        $modal: null,
        $trigger: null,
        lastSaved: '',
        original: '',
        beforeClean: null,
        busy: false
    };

    function el(tag, attrs, children) {
        const $el = $('<' + tag + '>', attrs || {});
        (children || []).forEach(function (child) {
            $el.append(typeof child === 'string' ? document.createTextNode(child) : child);
        });
        return $el;
    }

    function button(id, icon, label, classes) {
        return el('button', { type: 'button', id: id, 'class': 'button ' + (classes || '') }, [
            el('span', { 'class': 'dashicons dashicons-' + icon, 'aria-hidden': 'true' }),
            ' ' + label
        ]);
    }

    function $textarea() {
        return $('#tts-editor-textarea');
    }

    function isDirty() {
        return state.$modal && $textarea().val() !== state.lastSaved;
    }

    function notice(type, message, action) {
        const $notice = $('#tts-editor-notice');
        $notice.empty().attr('class', 'tts-editor-notice is-' + type);
        if (!message) {
            $notice.hide();
            return;
        }
        $notice.append(document.createTextNode(message));
        if (action) {
            $notice.append(' ', el('button', { type: 'button', 'class': 'button-link' }, [action.label]).on('click', action.onClick));
        }
        $notice.show();
    }

    function setBusy(busy, $button, label) {
        state.busy = busy;
        state.$modal.find('.tts-modal-footer .button, .tts-editor-toolbar .button, #tts-editor-language').prop('disabled', busy);
        if ($button) {
            if (busy) {
                $button.data('label', $button.html());
                $button.empty().append(
                    el('span', { 'class': 'dashicons dashicons-update wp-tts-spin', 'aria-hidden': 'true' }),
                    ' ' + label
                );
            } else if ($button.data('label')) {
                $button.html($button.data('label'));
            }
        }
    }

    function updateStats() {
        const text = $textarea().val();
        const chars = [...text].length;
        const words = countWords(text);
        const language = $('#tts-editor-language').val();
        const wpm = (LANGUAGE_RULES[language] || LANGUAGE_RULES.es).wordsPerMinute;
        const result = validate(text);

        $('#tts-char-count').text(numberFormat.format(chars));
        $('#tts-word-count').text(numberFormat.format(words));
        $('#tts-duration').text(formatDuration(words / wpm * 60));
        $('#tts-cost-estimate').text('$' + estimateCost(chars));
        $('#tts-editor-validation')
            .toggleClass('tts-valid', result.valid)
            .toggleClass('tts-invalid', !result.valid)
            .text((result.valid ? '✓ ' : '⚠ ') + result.message);
        $('#tts-editor-dirty').toggle(isDirty());
    }

    function setSourceInfo(source, editedAt) {
        const text = source === 'edited'
            ? (editedAt ? i18n.sourceEditedAt.replace('%s', editedAt) : i18n.sourceEdited)
            : i18n.sourceOriginal;
        $('#tts-editor-source').text(text);
        $('#tts-use-post-content').toggle(source === 'edited');
        // Meta box indicator next to the "Edit text" button.
        $('#tts-edited-text-indicator').toggle(source === 'edited');
    }

    function buildModal(data) {
        const language = data.language === 'en' ? 'en' : 'es';

        const $languageSelect = el('select', { id: 'tts-editor-language' }, [
            el('option', { value: 'es' }, [i18n.spanish]),
            el('option', { value: 'en' }, [i18n.english])
        ]).val(language);

        const $modal = el('div', { id: 'tts-editor-modal', 'class': 'tts-modal-backdrop' }, [
            el('div', {
                'class': 'tts-modal-container',
                role: 'dialog',
                'aria-modal': 'true',
                'aria-labelledby': 'tts-editor-title'
            }, [
                el('div', { 'class': 'tts-modal-header' }, [
                    el('h2', { id: 'tts-editor-title' }, [i18n.title]),
                    el('button', { type: 'button', 'class': 'tts-modal-close', 'aria-label': i18n.close }, ['×'])
                ]),
                el('div', { 'class': 'tts-modal-body' }, [
                    el('div', { 'class': 'tts-editor-info' }, [
                        el('strong', {}, [i18n.post + ' ']),
                        data.post_title || '',
                        el('div', { id: 'tts-editor-source', 'class': 'tts-editor-source' })
                    ]),
                    el('div', { id: 'tts-editor-notice', role: 'status', 'aria-live': 'polite', style: 'display:none' }),
                    el('div', { 'class': 'tts-editor-toolbar' }, [
                        el('label', { 'for': 'tts-editor-language', 'class': 'tts-editor-language' }, [i18n.language + ' ']).append($languageSelect),
                        button('tts-clean-text', 'admin-tools', i18n.cleanText, 'button-small'),
                        button('tts-reset-text', 'undo', i18n.resetOriginal, 'button-small'),
                        button('tts-use-post-content', 'trash', i18n.usePostContent, 'button-small')
                    ]),
                    el('p', { 'class': 'description tts-editor-help' }, [i18n.cleanHelp]),
                    el('label', { 'for': 'tts-editor-textarea', 'class': 'screen-reader-text' }, [i18n.textLabel]),
                    el('textarea', { id: 'tts-editor-textarea', rows: 15, 'class': 'large-text', spellcheck: 'true', lang: language }).val(data.text),
                    el('div', { id: 'tts-editor-validation', 'class': 'tts-validation-message' }),
                    el('div', { 'class': 'tts-editor-stats' }, [
                        el('span', { id: 'tts-char-count' }), ' ' + i18n.characters,
                        el('span', { 'class': 'tts-sep', 'aria-hidden': 'true' }, ['|']),
                        el('span', { id: 'tts-word-count' }), ' ' + i18n.words,
                        el('span', { 'class': 'tts-sep', 'aria-hidden': 'true' }, ['|']),
                        '~', el('span', { id: 'tts-duration' }), ' ' + i18n.minutes,
                        el('span', { 'class': 'tts-sep', 'aria-hidden': 'true' }, ['|']),
                        el('span', { id: 'tts-cost-estimate' }), ' ' + i18n.approxCost,
                        el('span', { id: 'tts-editor-dirty', 'class': 'tts-editor-dirty', style: 'display:none' }, [' • ' + i18n.unsaved])
                    ])
                ]),
                el('div', { 'class': 'tts-modal-footer' }, [
                    button('tts-save-and-generate', 'controls-play', i18n.saveAndGenerate, 'button-primary'),
                    button('tts-save-only', 'saved', i18n.saveOnly, 'button-secondary'),
                    el('button', { type: 'button', 'class': 'button tts-modal-cancel' }, [i18n.cancel])
                ])
            ])
        ]);

        return $modal;
    }

    function openModal(data, $trigger) {
        closeModal(true);

        state.$trigger = $trigger;
        state.original = data.original_text || data.text;
        // "Dirty" means changed since the modal opened or since the last save,
        // so opening and closing without changes never warns.
        state.lastSaved = data.text;
        state.beforeClean = null;

        state.$modal = buildModal(data).appendTo(document.body);
        $('body').addClass('tts-modal-open');
        setSourceInfo(data.source, data.edited_at);
        updateStats();

        $(document).on('keydown.ttsEditor', onKeydown);
        $textarea().trigger('focus').prop('selectionStart', 0).prop('selectionEnd', 0).scrollTop(0);
    }

    function closeModal(force) {
        if (!state.$modal) {
            return true;
        }
        if (!force && (state.busy || (isDirty() && !window.confirm(i18n.confirmDiscardChanges)))) {
            return false;
        }
        state.$modal.remove();
        state.$modal = null;
        $('body').removeClass('tts-modal-open');
        $(document).off('keydown.ttsEditor');
        if (state.$trigger) {
            state.$trigger.trigger('focus');
        }
        return true;
    }

    function onKeydown(e) {
        if (!state.$modal) {
            return;
        }
        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal(false);
            return;
        }
        // Ctrl/Cmd+S saves without generating.
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            if (!state.busy) {
                save(false);
            }
            return;
        }
        // Keep keyboard focus inside the dialog.
        if (e.key === 'Tab') {
            const $focusable = state.$modal.find('button, select, textarea, [href], input').filter(':visible:not(:disabled)');
            const first = $focusable.get(0);
            const last = $focusable.get($focusable.length - 1);
            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }
    }

    function ajax(action, data) {
        return $.ajax({
            url: cfg.ajaxUrl,
            type: 'POST',
            data: $.extend({ action: action, nonce: cfg.nonce, post_id: $('#post_ID').val() }, data)
        }).then(function (response) {
            if (response && response.success) {
                return response.data;
            }
            return $.Deferred().reject((response && response.data && response.data.message) || i18n.unknownError).promise();
        }, function (xhr) {
            const message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
            return $.Deferred().reject(message || i18n.connectionError + ' (HTTP ' + xhr.status + ')').promise();
        });
    }

    function save(generate) {
        const text = $textarea().val().trim();
        const check = validate(text);
        if (!check.valid) {
            notice('error', check.message);
            $textarea().trigger('focus');
            return;
        }

        const $button = generate ? $('#tts-save-and-generate') : $('#tts-save-only');
        setBusy(true, $button, generate ? i18n.generating : i18n.saving);
        notice('info', generate ? i18n.generatingLong : i18n.saving);

        ajax('tts_save_edited_text', { text: text, language: $('#tts-editor-language').val() })
            .then(function (data) {
                $textarea().val(text);
                state.lastSaved = text;
                setSourceInfo('edited', data.edited_at);
                updateStats();

                if (!generate) {
                    notice('success', data.message);
                    return null;
                }
                return ajax('tts_generate_from_edited', {
                    provider: $('#tts_voice_provider').val() || '',
                    voice: $('#tts_voice_id').val() || ''
                }).then(function (genData) {
                    notice('success', i18n.generated);
                    // The meta box (player, status) is rendered server-side.
                    setTimeout(function () {
                        window.location.reload();
                    }, 1200);
                    return genData;
                });
            })
            .fail(function (message) {
                notice('error', message);
            })
            .always(function () {
                setBusy(false, $button);
            });
    }

    // ------------------------------------------------------------------
    // Events
    // ------------------------------------------------------------------
    $(document).on('click', '#tts_edit_text', function () {
        const $trigger = $(this);
        if (!$('#post_ID').val()) {
            window.alert(i18n.savePostFirst);
            return;
        }

        $trigger.prop('disabled', true).attr('aria-busy', 'true');
        ajax('tts_extract_post_content', {})
            .then(function (data) {
                openModal(data, $trigger);
            })
            .fail(function (message) {
                window.alert(message);
            })
            .always(function () {
                $trigger.prop('disabled', false).removeAttr('aria-busy');
            });
    });

    $(document).on('input', '#tts-editor-textarea', function () {
        updateStats();
    });

    $(document).on('change', '#tts-editor-language', function () {
        $textarea().attr('lang', $(this).val());
        updateStats();
    });

    $(document).on('change', '#tts_voice_provider', function () {
        if (state.$modal) {
            updateStats();
        }
    });

    $(document).on('click', '#tts-clean-text', function () {
        const before = $textarea().val();
        const result = cleanForSpeech(before, $('#tts-editor-language').val());
        if (result.text === before.trim()) {
            notice('info', i18n.cleanNoChanges);
            return;
        }
        state.beforeClean = before;
        $textarea().val(result.text);
        updateStats();
        notice('success', i18n.cleanApplied.replace('%d', result.changes), {
            label: i18n.undo,
            onClick: function () {
                if (state.beforeClean !== null) {
                    $textarea().val(state.beforeClean);
                    state.beforeClean = null;
                    updateStats();
                    notice('info', i18n.cleanUndone);
                }
            }
        });
    });

    $(document).on('click', '#tts-reset-text', function () {
        if ($textarea().val() === state.original) {
            notice('info', i18n.alreadyOriginal);
            return;
        }
        if (window.confirm(i18n.confirmReset)) {
            $textarea().val(state.original);
            state.beforeClean = null;
            updateStats();
            notice('info', i18n.resetDone);
        }
    });

    $(document).on('click', '#tts-use-post-content', function () {
        if (!window.confirm(i18n.confirmUsePostContent)) {
            return;
        }
        const $button = $(this);
        setBusy(true, $button, i18n.saving);
        ajax('tts_discard_edited_text', {})
            .then(function (data) {
                state.original = data.original_text;
                state.lastSaved = data.original_text;
                $textarea().val(data.original_text);
                setSourceInfo('original', '');
                updateStats();
                notice('success', data.message);
            })
            .fail(function (message) {
                notice('error', message);
            })
            .always(function () {
                setBusy(false, $button);
            });
    });

    $(document).on('click', '#tts-save-only', function () {
        save(false);
    });

    $(document).on('click', '#tts-save-and-generate', function () {
        save(true);
    });

    $(document).on('click', '.tts-modal-close, .tts-modal-cancel', function () {
        closeModal(false);
    });

    $(document).on('mousedown', '.tts-modal-backdrop', function (e) {
        if (e.target === this) {
            closeModal(false);
        }
    });

    // Exposed for testing.
    window.wpTtsTextEditorCleanForSpeech = cleanForSpeech;
}(jQuery));
