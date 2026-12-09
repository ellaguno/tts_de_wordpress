=== TTS SesoLibre ===
Contributors: ellaguno
Tags: text-to-speech, tts, audio, accessibility, podcast
Requires at least: 6.1
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 2.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Convert your posts to audio using multiple TTS providers (OpenAI, Google, Azure, Amazon Polly, ElevenLabs, Cartesia), in Spanish or English.

== Description ==

TTS SesoLibre converts your articles to speech and embeds an audio player in your posts. It supports multiple text-to-speech providers with per-post voice selection, cost-aware provider choice, and optional podcast publishing.

Features:

* Six TTS providers: OpenAI, Google Cloud, Microsoft Azure, Amazon Polly, ElevenLabs and Cartesia.
* Automatic chunking of long articles with audio concatenation.
* Four front-end player styles (classic, SesoLibre, minimal, enhanced) with keyboard-accessible controls.
* Intro, outro and background-music mixing.
* Optional publishing of generated audio as Buzzsprout podcast episodes.
* Text editing before generation, with per-provider cost estimates.
* Provider API keys encrypted at rest.
* Text editor before generation with language-aware cleaning for Spanish and English (abbreviations, symbols, links, headings).
* English interface with a complete bundled Spanish translation.

Languages: the plugin is written in English and includes a complete Spanish translation, used for every Spanish locale (es_ES, es_MX, es_AR…).

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/tts-sesolibre/`, or install through the WordPress plugins screen.
2. Activate the plugin through the 'Plugins' screen.
3. Go to Settings → TTS Settings to configure at least one provider (API key) and choose a player style.
4. Edit any post, enable TTS in the "Text to Speech" box and generate the audio.

== Frequently Asked Questions ==

= Which providers are supported? =

OpenAI TTS, Google Cloud Text-to-Speech, Microsoft Azure Speech, Amazon Polly, ElevenLabs and Cartesia (Sonic). Each needs its own API credentials.

= Where is the audio stored? =

Locally in `wp-content/uploads/tts-audio/` by default. You can also publish episodes automatically to Buzzsprout.

= Are my API keys safe? =

Provider keys are encrypted at rest (AES-256-GCM, keyed from your WordPress salts) before being stored in the database.

== Changelog ==

= 2.4.0 =
* Numbers in Spanish text are read as written: new "Number format" setting (Defaults tab). With the default decimal-point format (Mexico, Central America, Caribbean) "4.7 millones" is read "cuatro punto siete millones" and "1,000" is read "mil"; the decimal-comma format (Spain, Argentina, Chile, Colombia…) handles "4,7" and "1.000". Dates, IP addresses and version numbers are left alone, and English text is not changed.

= 2.3.0 =
* Settings, tools and all remaining admin and server messages now use English as the source language; the bundled Spanish translation covers the whole plugin, so English sites get an English admin and Spanish sites keep the same Spanish texts as before.
* Admin JavaScript messages (voice loading, tools, connection tests) are translatable.
* The tools page test result no longer inserts server messages as HTML.

= 2.2.0 =
* Rewritten "Edit Text for TTS Generation" editor: text language (Spanish/English, auto-detected), language-aware "Clean text for speech" (links, formatting marks, abbreviations, symbols, headings) with undo, estimated audio duration, unsaved-changes warning, in-dialog messages instead of pop-ups, keyboard support (Esc, Ctrl+S) and accessible dialog markup.
* "Reset to original" now restores the post content even when an edited text was loaded; new "Use post content instead" discards the edited text.
* The meta box shows when an edited text replaces the post content.
* Fixed: post text was inserted into the editor as HTML, so content with "<", "&lt;" or "</textarea>" was altered or broke the dialog.
* Fixed: character and word counts used bytes and ASCII words, miscounting Spanish text (accents, ñ).
* Post editor box and front-end player strings are now English-source and translatable; bundled Spanish translation (es_ES, also used for es_MX and other Spanish locales). Updated translation template.
* Player script messages (errors, play/pause labels) are translatable.

= 2.1.1 =
* "Probar conexión" button on every provider card: makes a real authenticated request with the saved credentials (lists models/voices or issues a token; no audio is synthesized, so no credits are used) and shows the API's error message and latency.
* Fixed: loading Google Cloud voices crashed with the current Google SDK (listVoices() was called without the required ListVoicesRequest).

= 2.1.0 =
* New provider: Cartesia (Sonic 3.6 / 3.5 / 3). Spanish voices (and your own cloned voices) are listed from the API; model, language/locale and speed are configurable.
* Fixed: unchecking "Enable" for a provider in the settings did not disable it (disabled fields were not submitted).
* Fixed: saving a provider no longer drops stored settings that are not shown in its card.
* Fixed: provider names shown in the player and editor box ("Azure_tts", "Amazon polly") now use proper labels.
* Fixed: default configuration and validation used key names (api_key / credentials_json, azure / polly) that did not match the ones the plugin actually reads.
* Security: voice names returned by provider APIs are escaped when building voice selectors in the admin.

= 2.0.1 =
* Exclude elements from narration by CSS selector and aria-hidden.

= 2.0.0 =
* Auto-generation of audio for posts published in selected categories (new "Auto-Generación" settings tab).
* Gutenberg block filtering before narration: images, embeds, custom HTML, forms, buttons and standalone URLs are no longer read aloud.
* Google Cloud TTS voices are fetched dynamically from the API (full Wavenet/Neural2/Studio catalog), with static fallback.
* Fixed CORS error when loading Buzzsprout-hosted audio in the player.
* Rate limiting for manual audio generation (10 requests/min per user, filterable).
* Formatted service statistics table in Tools (providers, cache size, posts with audio).
* Fixed the Settings link on the Plugins page pointing to the wrong admin URL.

= 1.7.0 =
* Unified configuration into a single option with automatic migration.
* Consolidated the player variants into one shared engine with accessibility improvements.
* Long-text chunking for OpenAI, Google and ElevenLabs (no more silent truncation).
* Provider API keys encrypted at rest.
* Security hardening: output escaping, path traversal fixes, per-post capability checks.
* Honest generation progress and inline notices in the editor.

= 1.6.8 =
* Buzzsprout episode details and automatic publishing, configurable from settings.

== Upgrade Notice ==

= 2.0.0 =
Restores and improves features from the 1.9.x series (category auto-generation, Gutenberg filtering, Buzzsprout CORS fix) on top of the 1.7.0 refactor. Update from any prior version.

= 1.7.0 =
Major internal refactor (configuration, players, security). Settings are migrated automatically; review your provider configuration after updating.
