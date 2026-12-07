![OpenVault Ver Más](.github/assets/banner.png)

# OpenVault Ver Más

![Version](https://img.shields.io/badge/version-1.5.2-c8ff3e) ![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

Adds a "Read more" button after the first paragraph of Elementor widgets with the "more" class and hides the rest until clicked.

**[Download the free plugin](https://openvault.pro/plugins/openvault-ver-mas?utm_source=github&utm_medium=readme&utm_campaign=openvault-ver-mas)** · [Plugin page and docs](https://openvault.pro/plugins/openvault-ver-mas?utm_source=github&utm_medium=readme&utm_campaign=openvault-ver-mas) · [All OpenVault plugins](https://openvault.pro/plugins?utm_source=github&utm_medium=readme&utm_campaign=openvault-ver-mas)

## Description

Long texts in Elementor make pages heavy to scan. Add the CSS class `more` to any
Elementor widget (Text Editor, Heading, Rich Text...) and this plugin shows only
the first paragraph, followed by a "Ver más..." button. Clicking it reveals the
rest of the text.

Features:

* Works with Elementor v3 and v4 widgets.
* Toggle mode (show more / show less) or expand-only mode.
* Configurable button texts, typography, text color and hover color.
* Optional highlighter-style underline with custom color or an Elementor Global Color.
* Button texts can be translated with WPML String Translation (domain `openvault-ver-mas`).
* Bundled translations: Catalan, German, English, French, Italian, Japanese, Dutch, Portuguese, Russian and Simplified Chinese.

All settings live in *Settings > OpenVault Ver Más*.

**[Try it live](https://openvault.pro/plugins/openvault-ver-mas?utm_source=github&utm_medium=readme&utm_campaign=read-more#rm-demo)**: a text with several paragraphs and a single paragraph split with two line breaks.

## Installation

1. Upload the `openvault-ver-mas` folder to `/wp-content/plugins/`, or install it from the Plugins screen.
2. Activate the plugin. Elementor must be active.
3. In Elementor, open a widget > **Advanced** > **CSS Classes** and add `more`.
   With Elementor v4 atomic elements, create a Global Class named `more` and apply it to a Paragraph (split at a blank line) or to a Flexbox / Div Block that holds several Paragraphs.
4. (Optional) Adjust texts and styles in *Settings > OpenVault Ver Más*.

## FAQ

### Which widgets can use it?

Any Elementor widget whose content has more than one paragraph. The first paragraph stays visible.

### Does it send data anywhere?

No. The plugin makes no external requests.

## More from OpenVault

- **[OpenVault Pro](https://openvault.pro/pricing?utm_source=github&utm_medium=readme&utm_campaign=openvault-ver-mas)**: every plugin in the catalogue, updated from your WordPress dashboard.
- **[AI Alt Text & Image Renamer](https://openvault.pro/plugins/openvault-ai-image-renamer?utm_source=github&utm_medium=readme&utm_campaign=openvault-ver-mas)**: alt text and SEO filenames for your media library, written by a vision model (OpenAI, Anthropic or Gemini). Free + Pro.
- **[AI Translator for WPML](https://openvault.pro/plugins/openvault-ai-translator-for-wpml?utm_source=github&utm_medium=readme&utm_campaign=openvault-ver-mas)**: translate your WordPress site with AI through WPML, with translation memory and cost per language.

Also on wordpress.org: [Cloudflare Turnstile for Elementor Forms](https://wordpress.org/plugins/openvault-human-check-for-elementor-forms/), [reCAPTCHA for Elementor Forms](https://wordpress.org/plugins/openvault-spam-shield-with-recaptcha-for-elementor/), [Mega Menu for Elementor](https://wordpress.org/plugins/openvault-mega-menu-for-elementor/), [Icon Button for Elementor](https://wordpress.org/plugins/openvault-icon-button-for-elementor/), [Mobile Carousel for Elementor](https://wordpress.org/plugins/openvault-mobile-carousel-for-elementor/).

All our wordpress.org plugins: [profiles.wordpress.org/openvault](https://profiles.wordpress.org/openvault/).

The changelog is in [readme.txt](readme.txt). Issues and pull requests are welcome.

Made by [OpenVault](https://openvault.pro?utm_source=github&utm_medium=readme&utm_campaign=openvault-ver-mas). Not affiliated with WordPress, Elementor or WPML; their names are trademarks of their owners.
