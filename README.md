# TTS SesoLibre

A WordPress plugin that turns your posts into audio with the text-to-speech (TTS) provider of your choice and embeds an accessible audio player in the post. It was built with Spanish-language sites in mind and works just as well for English.

## Features

- **Five TTS providers**: Google Cloud Text-to-Speech, Microsoft Azure Speech, Amazon Polly, ElevenLabs and Cartesia (Sonic).
- **Per-post provider and voice**, chosen from the post editor.
- **Text editor before generation**: review and edit the text that will be read, clean it for speech in Spanish or English, and see characters, words, estimated duration and estimated cost.
- **Long articles**: text is split into chunks within each provider's limits and the audio is joined.
- **Four player styles** (classic, SesoLibre, minimal, enhanced) with keyboard-accessible controls.
- **Intro, outro and background music** mixing.
- **Auto-generation** for posts published in selected categories.
- **Podcast publishing** of generated audio as Buzzsprout episodes (optional).
- **Connection test** for every provider from the settings page, with no synthesis credits used.
- **Provider API keys encrypted at rest** (AES-256-GCM, keyed from your WordPress salts).
- **Bilingual**: the whole plugin (settings, tools, post editor and player) is in English, with a bundled Spanish translation used for every `es_*` locale.

## Requirements

- WordPress 6.1 or later
- PHP 7.4 or later, with the `openssl` extension

No Composer libraries are needed: every provider is called through the WordPress HTTP API.

## Installation

1. Download the plugin from this repository (or build the ZIP with `bin/build-zip.sh`).
2. Upload it to `wp-content/plugins/tts-sesolibre/`, or upload the ZIP in **Plugins → Add New → Upload Plugin**.
3. Activate it on the **Plugins** screen.
4. Go to **Settings → TTS Settings**, enable at least one provider, enter its credentials, save, and use **Test connection** to check them.
5. Edit a post, enable TTS in the *Text to Speech* box and click **Generate Audio Now**.

## Provider configuration

| Provider | What you need | Notes |
|---|---|---|
| **OpenAI** (being retired) | API key | Only for sites already using it: OpenAI shuts down its text-to-speech models on January 6, 2027. |
| **Google Cloud TTS** | Path to a service-account JSON file | Voices are loaded from the API (Neural2, WaveNet, Studio…). |
| **Microsoft Azure** | Subscription key and region | Neural voices for es-MX, es-ES, en-US, en-GB and more. |
| **Amazon Polly** | AWS access key, secret key and region | Neural and standard voices. |
| **ElevenLabs** | API key | Your account's voices are listed from the API. |
| **Cartesia** | API key (`sk_car_…` from [play.cartesia.ai](https://play.cartesia.ai/keys)) | Sonic 3.6 / 3.5 / 3 models, language/accent and speed (0.6–1.5). Voices for the chosen language, including your cloned voices, are listed from the API. |

### Storage

- **Local** (default): `wp-content/uploads/tts-audio/`.
- **Buzzsprout**: API token and podcast ID; episodes can be published automatically.

## Usage

### From the post editor

1. In the *Text to Speech* box choose a provider and a voice (or keep the defaults).
2. Optionally click **Edit Text Before Generate** to review the text:
   - **Text language**: detected automatically (Spanish or English) and can be changed.
   - **Clean text for speech** removes links and formatting marks, expands abbreviations and symbols for that language (*Dr.*, *etc.*, *e.g.*, *%*, *&*, *°C*…) and ends headings and list items with a period so they are read with a pause. It can be undone.
   - **Save Only** stores the edited text, and it is used instead of the post content from then on. **Use post content instead** discards it.
3. Click **Generate Audio Now** (or **Save & Generate Audio** in the editor).

### Shortcode

The player is added to posts automatically. You can also place it manually:

```text
[wp_tts_player]
[wp_tts_player post_id="123" style="minimal"]
```

`style` accepts `classic`, `sesolibre`, `minimal` or `enhanced_sesolibre`. By default it uses the style set in the settings.

## Translations

The text domain is `tts-sesolibre`. Translation files live in `languages/`:

- `tts-sesolibre.pot`: template with every translatable string.
- `tts-sesolibre-es_ES.po` / `.mo`: complete Spanish translation. Other Spanish locales (`es_MX`, `es_AR`, `es_CO`…) fall back to it automatically.

To regenerate the template after changing strings:

```bash
wp i18n make-pot . languages/tts-sesolibre.pot --exclude=vendor
```

The admin language follows each user's profile language (**Users → Profile → Language**), so English and Spanish editors can work on the same site.

## Architecture

```text
src/
├── Admin/        # Settings, tools and post-editor AJAX endpoints
├── Core/         # Plugin bootstrap, configuration, storage factory
├── Exceptions/   # Provider and storage exceptions
├── Interfaces/   # TTS and storage provider contracts
├── Providers/    # TTS providers (OpenAI, Google, Azure, Polly, ElevenLabs, Cartesia) and storage (local, Buzzsprout)
├── Services/     # TTSService, cache, round-robin
└── Utils/        # Text processing, chunking, security, logging
assets/           # Admin and player CSS/JS
templates/        # Post meta box and player templates
languages/        # Translation template and Spanish translation
```

Main components:

- **TTSService**: provider selection, generation, caching, storage and connection tests.
- **TextProcessor**: extracts readable text from posts (filters Gutenberg blocks, shortcodes and excluded elements), validates it and detects its language.
- **ConfigurationManager**: the single `wp_tts_config` option, with defaults and validation.
- **SecurityManager**: nonces, capabilities and encryption of API keys.

## Development

```bash
git clone https://github.com/ellaguno/tts_de_wordpress.git
cd tts_de_wordpress
composer install   # optional: only installs PHP_CodeSniffer / WPCS for `composer phpcs`
bin/build-zip.sh   # builds dist/tts-sesolibre-<version>.zip without development files
```

Contributions are welcome. Fork the repository, create a branch, commit your changes and open a pull request.

## Support this project

☕ If you find this project useful, you can support it: [buy me a coffee](https://buymeacoffee.com/ellaguno).

## License

GPL v2 or later.

## Support

Please open an issue in this repository for questions and bug reports.

## Changelog

See `readme.txt` for the full changelog.
