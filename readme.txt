=== Syntax Highlight Nano ===
Contributors: takashifujisaki
Tags: syntax highlighting, code block, gutenberg, highlight.js, code
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds modern syntax highlighting to WordPress's standard code block.

== Description ==

Syntax Highlight Nano enhances the default WordPress code block with beautiful, customizable syntax highlighting.
It integrates seamlessly with the Gutenberg editor, providing a consistent look and feel between the editor and the frontend.

= Features =
* **Automatic Language Detection**: Intelligently detects the programming language of your code.
* **Customizable Header**: Display filenames or language names above your code blocks.
* **Line Numbers**: Easily toggle line numbers for better code readability.
* **Copy to Clipboard Button**: A convenient button appears on hover to copy code with a single click.
* **Lightweight & Performant**: Optimized for speed, using highlight.js for efficient highlighting.
* **WordPress Best Practices**: Built with WordPress development standards in mind.

= How to Use =
1. Install and activate the plugin.
2. In the WordPress editor, add a "Code" block.
3. Enter your code.
4. In the block settings sidebar, you can:
   * Select a programming language (or leave it for auto-detection).
   * Add a filename.
   * Toggle header visibility.
   * Toggle line number visibility.
5. The code block will be automatically highlighted on the frontend.

== Installation ==

= Automatic Installation =
1. Log in to your WordPress admin panel.
2. Navigate to **Plugins > Add New**.
3. Search for "Syntax Highlight Nano".
4. Click "Install Now" and then "Activate".

= Manual Installation (FTP) =
1. Download the plugin ZIP file.
2. Unzip the file.
3. Upload the `syntax-highlight-nano` folder to the `/wp-content/plugins/` directory on your server.
4. Log in to your WordPress admin panel.
5. Navigate to **Plugins**.
6. Find "Syntax Highlight Nano" in the list and click "Activate".

== Frequently Asked Questions ==

= What programming languages are supported? =
The plugin supports a wide range of languages including JavaScript, TypeScript, PHP, Python, Ruby, Java, C#, C++, C, Go, Rust, Swift, Kotlin, HTML, CSS, SCSS, Less, JSON, XML, YAML, Markdown, SQL, Bash, Shell, and PowerShell.

= How accurate is the automatic language detection? =
The plugin uses highlight.js's robust auto-detection algorithm, which is highly accurate for most common programming languages. If a language is explicitly selected, that setting will override auto-detection.

= Will this affect my existing code blocks? =
Yes, this plugin enhances all standard WordPress `core/code` blocks. Your existing code blocks will automatically gain syntax highlighting, headers, and line numbers based on their settings.

= Is it compatible with my theme? =
The plugin uses its own isolated CSS to minimize conflicts with themes. It's designed to be as non-intrusive as possible. If you encounter any styling issues, please report them.

= Does it impact website performance? =
The plugin is optimized for performance. Highlight.js is loaded only on pages that contain code blocks, and the editor assets are loaded only in the admin area.

= Can I customize the styling? =
Yes, you can override the default styles by adding custom CSS to your theme's `style.css` or via the WordPress Customizer. The plugin uses CSS variables for easy theme adjustments.

== Screenshots ==

1. Frontend code block showcasing GitHub Dark theme with header and line numbers
2. Syntax Highlight settings panel in the block sidebar with filename and toggles
3. Plugin settings screen for selecting theme, default language, header and line numbers
4. Gutenberg editor view of a code block using Syntax Highlight Nano styling

== Changelog ==

= 1.0.3 =
* Added copy and checkmark icons to the copy button for better visual feedback.
* Improved language detection accuracy with proper language name mapping.

= 1.0.2 =
* Implemented a "Copy to Clipboard" button that appears on hover for code blocks.
* Added support for filename-based headers with `has-filename` CSS class.

= 1.0.1 =
* Optimized frontend HTML structure to use `<pre>` tag directly for styling.
* Improved CSS for better integration and responsiveness.
* Switched to client-side language auto-detection using highlight.js.

= 1.0.0 =
* Initial release of Syntax Highlight Nano.
* Adds syntax highlighting, custom headers, and line numbers to WordPress code blocks.

== Upgrade Notice ==

= 1.0.3 =
Improved language detection and copy button functionality.

= 1.0.2 =
Added copy-to-clipboard functionality and filename support.

= 1.0.1 =
Major performance improvements and better language detection.

= 1.0.0 =
Initial release with core syntax highlighting features.

== Privacy ==

This plugin does not collect any personal data. It does not set any cookies, nor does it connect to any external services. All processing is done locally on your server and in the user's browser.

== Credits ==

This plugin uses highlight.js (BSD 3-Clause License)
Copyright (c) 2006, Ivan Sagalaev
https://github.com/highlightjs/highlight.js

== Support ==

For support, feature requests, or bug reports, please visit:
https://github.com/takashifujisaki/syntax-highlight-nano/issues
