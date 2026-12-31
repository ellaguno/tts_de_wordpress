=== TTS SesoLibre ===
Contributors: ellaguno
Tags: text-to-speech, tts, audio, accessibility, podcast
Requires at least: 6.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.5.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Convert your posts to audio using multiple TTS providers (Google, Azure, Amazon Polly, ElevenLabs, Cartesia), in Spanish or English.

== Description ==

TTS SesoLibre converts your articles to speech and embeds an audio player in your posts. It supports multiple text-to-speech providers with per-post voice selection, cost-aware provider choice, and optional podcast publishing.

Features:

* Five TTS providers: Google Cloud, Microsoft Azure, Amazon Polly, ElevenLabs and Cartesia. OpenAI remains only for sites already using it, until OpenAI shuts down its text-to-speech models on January 6, 2027.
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

== External services ==

This plugin does not generate speech by itself: it sends text to the third-party text-to-speech service you configure and stores the audio it returns. Nothing is sent to any service until you enter that service's credentials in Settings → TTS Settings and enable it. Requests are made only from your server, when you (or the category auto-generation you set up) generate audio for a post, when you load the voice list, or when you press "Test connection" on a provider card. The plugin author does not receive any of this data.

= OpenAI Text-to-Speech =
Being retired: OpenAI shuts down its text-to-speech models on January 6, 2027, and the plugin no longer offers this provider to new sites. Used to synthesize audio when OpenAI is the selected provider. Sent to api.openai.com: the post text (or your edited text), the selected voice, model and speed, and your API key.
Terms of use: https://openai.com/policies/terms-of-use
Privacy policy: https://openai.com/policies/privacy-policy

= Google Cloud Text-to-Speech =
Used to synthesize audio and list voices when Google Cloud is the selected provider. A signed token request (service-account email and a signature made with its private key, which never leaves your server) is sent to oauth2.googleapis.com to obtain an access token. Then the post text, voice, speaking rate and pitch are sent to texttospeech.googleapis.com.
Terms of service: https://cloud.google.com/terms
Privacy notice: https://cloud.google.com/terms/cloud-privacy-notice

= Microsoft Azure AI Speech =
Used to synthesize audio and list voices when Azure is the selected provider. Sent to the regional endpoints {region}.api.cognitive.microsoft.com (token) and {region}.tts.speech.microsoft.com (speech): the post text as SSML, the selected voice and your subscription key.
Terms: https://azure.microsoft.com/en-us/support/legal/
Privacy statement: https://privacy.microsoft.com/privacystatement

= Amazon Polly =
Used to synthesize audio when Amazon Polly is the selected provider. Sent to polly.{region}.amazonaws.com: the post text, voice, engine and output format, in requests signed with your AWS access key (the secret key itself is never transmitted).
Service terms: https://aws.amazon.com/service-terms/
Privacy notice: https://aws.amazon.com/privacy/

= ElevenLabs =
Used to synthesize audio and list voices when ElevenLabs is the selected provider. Sent to api.elevenlabs.io: the post text, voice, model and voice settings, and your API key.
Terms of use: https://elevenlabs.io/terms-of-use
Privacy policy: https://elevenlabs.io/privacy-policy

= Cartesia =
Used to synthesize audio and list voices when Cartesia is the selected provider. Sent to api.cartesia.ai: the post text, voice, model, language and speed, and your API key.
Terms of service: https://cartesia.ai/legal/terms
Privacy policy: https://cartesia.ai/legal/privacy

= Buzzsprout (optional) =
Used only if you enable Buzzsprout as audio storage, to publish the generated audio as a podcast episode. Sent to www.buzzsprout.com: the audio file, the episode title, description and publication settings, your podcast ID and your API token. When the player plays an episode hosted there, the visitor's browser loads the audio from Buzzsprout.
Terms of service: https://www.buzzsprout.com/tos
Privacy policy: https://www.buzzsprout.com/privacy

== Frequently Asked Questions ==

= Is the plugin free? Do I need an account with a provider? =

The plugin is free. To generate audio you need an account and API credentials with at least one of the supported text-to-speech services; each service bills you directly according to its own pricing (several offer a free tier).

= Which providers are supported? =

Google Cloud Text-to-Speech, Microsoft Azure Speech, Amazon Polly, ElevenLabs and Cartesia (Sonic). Each needs its own API credentials.

= What happened to OpenAI? =

OpenAI shuts down its text-to-speech models (tts-1, tts-1-hd and gpt-4o-mini-tts) on January 6, 2027. The replacement it recommends works only through its Realtime API and may not read the text word for word, so the plugin is retiring this provider. If you use it, choose another provider in Settings → TTS Settings and in any post where you selected OpenAI. Audio files you already generated keep working.

= Where is the audio stored? =

Locally in `wp-content/uploads/tts-audio/` by default. You can also publish episodes automatically to Buzzsprout.

= Are my API keys safe? =

Provider keys are encrypted at rest (AES-256-GCM, keyed from your WordPress salts) before being stored in the database.

== Changelog ==

= 2.5.3 =
* When updating from 2.5.0 or earlier, the custom CSS of the enhanced player is no longer lost: it is moved to the Additional CSS of WordPress, and a notice tells you where it is.

= 2.5.2 =
* OpenAI is being retired as a provider because OpenAI shuts down its text-to-speech models on January 6, 2027. Sites already using it see a notice in the settings and can keep generating audio until that day; new sites are no longer offered it. After the shutdown, generating audio or testing the connection with OpenAI explains what happened instead of showing the raw API error. Existing audio files are not affected.

= 2.5.1 =
* The free-form "Custom CSS" setting of the enhanced player was removed. The player keeps its color options, and its colors are validated again when the player is shown. For further styling, the settings page lists the player's CSS selectors for use with the Additional CSS tool included in WordPress. (Since 2.5.3, custom CSS saved by earlier versions is moved to Additional CSS on update.)

= 2.5.0 =
* Google Cloud and Amazon Polly now use their REST APIs directly through the WordPress HTTP API. The bundled Composer libraries (about 69 MB) were removed; no Composer step is needed and existing settings keep working.
* Security: nonce and input handling tightened in the post editor box and AJAX handlers; exception messages are escaped.
* The post editor no longer writes submitted form data to the debug log.
* Removed unused code, including an unused deactivation hook that could notify an external URL.
* Readme: documented every external service the plugin can contact.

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

= 2.5.3 =
Custom CSS from the player settings of 2.5.0 or earlier is moved to Appearance → Customize → Additional CSS. If you use OpenAI, choose another provider before January 6, 2027.

= 2.5.2 =
OpenAI shuts down its text-to-speech models on January 6, 2027. If you use OpenAI, choose another provider before then. Existing audio is not affected.

= 2.5.1 =
The enhanced player's "Custom CSS" box was removed. Update to 2.5.3 or later to have that CSS moved to Appearance → Customize → Additional CSS.

= 2.0.0 =
Restores and improves features from the 1.9.x series (category auto-generation, Gutenberg filtering, Buzzsprout CORS fix) on top of the 1.7.0 refactor. Update from any prior version.

= 1.7.0 =
Major internal refactor (configuration, players, security). Settings are migrated automatically; review your provider configuration after updating.
