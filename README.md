# Syntax Highlight Nano

Syntax highlighting for the core Code block in WordPress, powered by [highlight.js](https://highlightjs.org/).

It extends the block you already use, so the code in your existing posts is highlighted without editing them.

[WordPress.org plugin page](https://wordpress.org/plugins/syntax-highlight-nano/) | [Support forum](https://wordpress.org/support/plugin/syntax-highlight-nano/) | [日本語](#日本語)

![A JavaScript code block with a header, line numbers, and a dark theme](.wordpress-org/screenshot-2.png)

## Features

- Works on the core Code block (`core/code`). There is no custom block to switch to.
- Detects the language automatically, or lets you choose one for each block.
- Shows a header with the filename or language, line numbers, and a copy button.
- Includes 10 color themes, such as GitHub, Monokai, Solarized, and Catppuccin.
- Loads its scripts and styles only on single posts and pages that contain a Code block.
- Makes no requests to external services. highlight.js and the themes are bundled.

## Requirements

- WordPress 6.0 or later
- PHP 7.4 or later

## Installation

In your WordPress admin, go to **Plugins > Add New** and search for "Syntax Highlight Nano".

This repository contains the source only, without the built files. To run the plugin from source, clone and build it as described below.

## Development

You need Node.js 24 and [pnpm](https://pnpm.io/). Clone the repository into `wp-content/plugins/`, then build it:

```bash
git clone https://github.com/ejointjp/syntax-highlight-nano.git
cd syntax-highlight-nano
pnpm install
pnpm build
```

- `pnpm start` rebuilds when a file changes.
- `pnpm lint:all` checks the JavaScript, CSS, and PHP. The PHP check needs `phpcs` with the [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards) installed globally.
- `pnpm i18n` regenerates the translation files. It needs [WP-CLI](https://wp-cli.org/) and GNU gettext.

## Support

Please use the [support forum](https://wordpress.org/support/plugin/syntax-highlight-nano/) for questions, bug reports, and feature requests.

## License

[GPL-2.0-or-later](LICENSE)

This plugin bundles [highlight.js](https://github.com/highlightjs/highlight.js) (BSD 3-Clause License). The Catppuccin themes are based on [@catppuccin/highlightjs](https://github.com/catppuccin/highlightjs) (MIT License).

## 日本語

WordPress標準のコードブロックに、highlight.jsのシンタックスハイライトを足すプラグインです。ブロックを置き換える必要はなく、公開済みの記事のコードにもそのまま色が付きます。

管理画面の「プラグイン」の新規追加で「Syntax Highlight Nano」を検索すると、インストールできます。設定画面とエディターは日本語で使えます。

質問や不具合の報告は、[サポートフォーラム](https://wordpress.org/support/plugin/syntax-highlight-nano/)に書いてください。
