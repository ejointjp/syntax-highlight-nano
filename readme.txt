=== Syntax Highlight Nano ===
Contributors: ejointjp
Tags: syntax highlighting, code block, gutenberg, highlight.js, code
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds modern syntax highlighting to WordPress's standard code block using the robust highlight.js library.

== Description ==

Syntax Highlight Nano adds beautiful, customizable syntax highlighting to WordPress's core code block.
It integrates seamlessly with the Gutenberg editor, providing a consistent look and feel between the editor and the frontend.
Because it extends the existing "Code" block, there is no need for a separate custom block or switching between different block types.
This plugin is built on top of **highlight.js**, ensuring accurate and performant syntax highlighting for a wide variety of languages.

= Features =
* **Automatic language detection**: Intelligently detects the programming language of your code.
* **Customizable header**: Optionally display a header above the code block with a filename or language name.
* **Line numbers**: Toggle line numbers on or off to improve code readability.
* **Copy to clipboard button**: A convenient button appears on hover, allowing users to copy the code with a single click.
* **10 color themes**: Choose from light and dark themes including GitHub, Monokai, Solarized, and Catppuccin.
* **Lightweight and performant**: Uses highlight.js for efficient, optimized syntax highlighting.
* **WordPress best practices**: Built following WordPress development standards.

= How to Use =
1. Install and activate the plugin.
2. In the WordPress editor, add a standard "Code" block.
3. Enter your code.
4. In the block settings sidebar, you can:
   * Select a programming language (or leave it for automatic detection).
   * Add a filename.
   * Toggle header visibility.
   * Toggle line number visibility.
5. The code block will be automatically highlighted on the frontend.

== Installation ==

1. Log in to your WordPress admin dashboard.
2. Go to **Plugins > Add New**.
3. Search for "Syntax Highlight Nano".
4. Click **Install Now**, then click **Activate**.

== Frequently Asked Questions ==

= What programming languages are supported? =
Syntax Highlight Nano supports a wide range of languages including JavaScript, TypeScript, PHP, Python, Ruby, Java, C#, C++, C, Go, Rust, Swift, Kotlin, HTML, CSS, SCSS, Less, JSON, XML, YAML, Markdown, SQL, Bash, Shell, PowerShell, and AppleScript.

= Will this affect my existing code blocks? =
Yes. This plugin enhances all standard WordPress `core/code` blocks. Existing code blocks are automatically highlighted based on your settings.

= Is it compatible with my theme? =
The plugin uses its own scoped CSS to minimize conflicts with themes. It is designed to be as non‑intrusive as possible. If you encounter any styling issues, please report them.

= Does it impact website performance? =
The plugin is optimized for performance. Highlight.js is only loaded on pages that contain code blocks, and editor assets are only loaded in the WordPress admin.

= Can I customize the styling? =
Yes. You can override the default styles by adding custom CSS to your theme's `style.css` or via the WordPress Customizer. The plugin uses CSS variables to make theme adjustments easier.

== Screenshots ==

1. Code block in the WordPress editor with syntax highlight settings.
2. Frontend display with syntax highlighting, header, and line numbers.
3. Copy‑to‑clipboard button appearing on hover.
4. Block settings panel with language selection and customization options.

== Changelog ==

= 1.2.3 =
* Fixed multi-line comments and strings losing their colors after the first line when line numbers are shown.

= 1.2.2 =
* Compatible with WordPress 7.2.
* Fixed HTML entities in code being shown as the characters they stand for.
* Fixed shortcodes in code being run instead of shown as they are.
* Fixed unwanted characters in blank lines when copying code with line numbers.
* Fixed a duplicate notice when resetting the settings fails.

= 1.2.1 =
* Fixed the support link, which pointed to a repository that does not exist. Support is now handled on the WordPress.org support forum.

= 1.2.0 =
* New: Four color themes added: Solarized Light, Solarized Dark, Catppuccin Latte, and Catppuccin Mocha. Pick one under Settings > Syntax Highlight Nano.
* Tested up to WordPress 7.1.

= 1.1.6 =
* Bug fix: Translations for the block editor and the settings screen were never applied on non-English sites, because the translation catalogs did not match the built scripts. Japanese now displays correctly.
* Improvement: Bundled PHP translation files (.l10n.php) so translations load faster on WordPress 6.5 and above.
* Improvement: Removed development files and screenshot assets from the plugin package, reducing the download size by about 500 KB.

= 1.1.5 =
* Tested up to WordPress 7.0.

= 1.1.4 =
* Bug fix: Line numbers, header, and copy button now take their color from the selected highlight.js theme instead of the site theme, so they stay readable when a dark code theme is used on a light site (and vice versa).
* Bug fix: The checkmark shown after a successful copy is now colored correctly.
* Build: Switched the build pipeline to @wordpress/scripts.

= 1.1.3 =
* Style: Migrated to CSS custom properties based on design tokens.

= 1.1.2 =
* Bug fix: Resolved 500 fatal error on code block save caused by undefined settings array keys in PHP 8.1+.

= 1.1.1 =
* Bug Fix.

= 1.1.0 =
* Added support for AppleScript.
* Update CSS.

= 1.0.4 =
* Bug Fix.

= 1.0.3 =
* Added copy and checkmark icons to the copy button for better visual feedback.
* Improved language detection accuracy with proper language name mapping.

= 1.0.2 =
* Implemented a "Copy to clipboard" button that appears when hovering over code blocks.
* Added `has-filename` CSS class to support filename-based headers.

= 1.0.1 =
* Optimized the frontend HTML structure to use the `<pre>` tag directly for styling.
* Improved CSS for better integration and responsive behavior.
* Switched to client-side language auto-detection using highlight.js.

= 1.0.0 =
* Initial release of Syntax Highlight Nano.
* Added syntax highlighting, custom headers, and line numbers to WordPress code blocks.

== Upgrade Notice ==

= 1.0.3 =
Improved language detection and copy button experience.

= 1.0.2 =
Added copy-to-clipboard functionality and filename support.

= 1.0.1 =
Major performance improvements and better language detection.

= 1.0.0 =
Initial release with core syntax highlighting features.

== Privacy ==

This plugin does not collect any personal data. It does not set cookies or connect to external services. All processing happens locally on your server and in the user's browser.

== Credits ==

This plugin uses highlight.js (BSD 3‑Clause License).
Copyright (c) 2006, Ivan Sagalaev
https://github.com/highlightjs/highlight.js

The Catppuccin themes are based on @catppuccin/highlightjs (MIT License).
Copyright (c) 2021 Catppuccin
https://github.com/catppuccin/highlightjs

== Support ==

For support, feature requests, and bug reports, please use the support forum: https://wordpress.org/support/plugin/syntax-highlight-nano/
