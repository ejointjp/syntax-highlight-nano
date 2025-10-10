# Syntax Highlight Nano

WordPress 標準の code ブロックにモダンなシンタックスハイライト機能を追加するプラグインです。

## 特徴

✨ **主な機能**

- 🎨 **モダンなデザイン** - 美しく読みやすいコードブロック
- 🌓 **ダークモード対応** - システムの設定に自動的に対応
- 🔍 **自動言語検出** - コードの内容から自動的に言語を判定
- 📝 **ファイル名表示** - ファイル名や言語名をヘッダーに表示
- 🔢 **行番号表示** - オン/オフ切り替え可能
- 🎯 **30 以上の言語をサポート** - JavaScript, TypeScript, PHP, Python, Ruby など
- ⚡ **軽量** - CDN 経由の Prism.js で高速読み込み
- ♿ **アクセシビリティ対応** - WCAG 準拠

## インストール

1. このプラグインを `/wp-content/plugins/syntax-highlight-nano/` ディレクトリにアップロード
2. WordPress の「プラグイン」メニューからプラグインを有効化
3. ブロックエディターで code ブロックを使用すると、自動的にシンタックスハイライトが適用されます

## 使い方

### 基本的な使い方

1. ブロックエディターで「コード」ブロックを追加
2. コードを入力
3. 右サイドバーの「シンタックスハイライト設定」パネルで設定を調整

### 設定オプション

#### プログラミング言語

- **自動検出**: コードの内容から自動的に言語を判定（デフォルト）
- **手動選択**: 30 以上の言語から手動で選択可能

#### ファイル名

- ファイル名を入力すると、コードブロックのヘッダーに表示されます
- 例: `example.js`, `config.php`, `styles.css`

#### 表示オプション

- **ヘッダーを表示**: ファイル名または言語名を表示（デフォルト: ON）
- **行番号を表示**: 行番号の表示/非表示を切り替え（デフォルト: ON）
- **自動言語検出**: 言語が未選択の場合に自動検出を有効化（デフォルト: ON）

## 対応言語

### プログラミング言語

- JavaScript / JSX
- TypeScript / TSX
- PHP
- Python
- Ruby
- Java
- C / C++ / C#
- Go
- Rust
- Swift
- Kotlin

### マークアップ・スタイル

- HTML
- CSS / SCSS / Sass / Less
- XML
- JSON
- YAML
- Markdown

### その他

- SQL
- Bash / Shell
- PowerShell
- Plain Text

## カスタマイズ

### CSS カスタマイズ

#### テーマの変更

`src/css/frontend.css` で highlight.js のテーマを変更できます：

```css
/* GitHub Dark（デフォルト） */
@import "highlight.js/styles/github-dark.css";

/* 他のテーマ例 */
/* @import "highlight.js/styles/atom-one-dark.css"; */
/* @import "highlight.js/styles/nord.css"; */
/* @import "highlight.js/styles/monokai.css"; */
```

利用可能なテーマは 240 以上！
詳細: https://highlightjs.org/static/demo/

#### カスタム変数

カラースキームをさらにカスタマイズする場合：

```css
:root {
  --shn-bg-primary: #ffffff;
  --shn-bg-code: #f8f9fa;
  --shn-bg-header: #e9ecef;
  --shn-text-primary: #212529;
  --shn-text-secondary: #6c757d;
  --shn-border-color: #dee2e6;
  --shn-accent-color: #0d6efd;
}
```

## 技術仕様

- **highlight.js**: v11.11.1（ローカルバンドル）
- **highlight.php**: v9.18（PHP 用言語検出）
- **ビルドツール**: Vite v5.4
- **パッケージマネージャー**: pnpm
- **対応 WordPress**: 6.0 以上
- **対応 PHP**: 7.4 以上
- **ライセンス**: GPL v2 or later

## 開発

### 必要環境

- PHP 7.4+
- Composer
- Node.js 18+ (開発時のみ)
- pnpm (推奨)

### セットアップ

```bash
# PHP依存関係のインストール
composer install

# Node.js依存関係のインストール
pnpm install

# アセットのビルド
pnpm run build

# 開発モード（ウォッチモード）
pnpm run dev

# コードスタイルチェック
composer phpcs

# コード自動修正
composer phpcbf
```

### ディレクトリ構造

```
syntax-highlight-nano/
├── src/                    # ソースファイル
│   ├── js/                # JavaScript/JSX
│   └── css/               # CSS
├── dist/                  # ビルド済みファイル（自動生成）
│   ├── js/
│   └── css/
├── vendor/                # PHP依存関係
├── node_modules/          # Node.js依存関係
└── syntax-highlight-nano.php  # メインプラグインファイル
```

## 変更履歴

### 1.0.0

- 初回リリース
- 自動言語検出機能
- ダークモード対応
- 30 以上の言語サポート
- 行番号表示機能
- ファイル名表示機能

## ライセンス

GPL v2 or later

## サポート

問題が発生した場合は、GitHub の Issues ページでご報告ください。

## クレジット

- シンタックスハイライト: [highlight.js](https://highlightjs.org/)
- PHP 言語検出: [highlight.php](https://github.com/scrivo/highlight.php)
- 開発: Your Name
