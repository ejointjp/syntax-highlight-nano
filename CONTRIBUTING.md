# 開発ガイド

## セットアップ

### 1. 依存関係のインストール

```bash
# PHP依存関係
composer install

# Node.js依存関係（pnpm推奨）
pnpm install
```

### 2. アセットのビルド

```bash
# 本番用ビルド
pnpm run build

# 開発モード（ファイル監視）
pnpm run dev
```

## 開発ワークフロー

### アセットの編集

1. `src/js/` または `src/css/` 内のファイルを編集
2. `pnpm run dev` で自動ビルドを有効化（推奨）
3. または編集後に `pnpm run build` を実行

### PHP コードの編集

1. `syntax-highlight-nano.php` を編集
2. コーディング規約に従っているか確認：

```bash
composer phpcs
```

3. 自動修正が可能な問題を修正：

```bash
composer phpcbf
```

## ディレクトリ構造

```
syntax-highlight-nano/
├── src/                          # ソースファイル（編集対象）
│   ├── js/
│   │   ├── editor.jsx           # ブロックエディター用JavaScript
│   │   └── frontend.js          # フロントエンド用JavaScript
│   └── css/
│       ├── editor.css           # エディター用スタイル
│       └── frontend.css         # フロントエンド用スタイル
│
├── dist/                         # ビルド済みファイル（自動生成、編集禁止）
│   ├── js/
│   └── css/
│
├── vendor/                       # Composer依存関係
├── node_modules/                 # npm依存関係
│
├── syntax-highlight-nano.php    # メインプラグインファイル
├── composer.json                 # PHP依存関係定義
├── package.json                  # Node.js依存関係定義
└── vite.config.js               # Viteビルド設定
```

## ビルドシステム

### Vite 設定

プラグインは Vite を使用してアセットをビルドします：

- **入力**: `src/js/`, `src/css/`
- **出力**: `dist/js/`, `dist/css/`
- **機能**:
  - JSX トランスパイル
  - CSS 最適化
  - ソースマップ生成
  - コード圧縮

### ビルドコマンド

```bash
# 開発ビルド（ウォッチモード）
pnpm run dev

# 本番ビルド（最適化）
pnpm run build

# プレビュー
pnpm run preview
```

## コーディング規約

### PHP

- WordPress Coding Standards に準拠
- PHPCS で自動チェック
- PHP 7.4+ 互換

### JavaScript

- ES6+ 構文を使用
- Prettier でフォーマット推奨
- React JSX 構文（エディター用）

### CSS

- カスタムプロパティ（CSS 変数）を使用
- モバイルファーストアプローチ
- ダークモード対応

## テスト

### 手動テスト

1. WordPress サイトでプラグインを有効化
2. 新しい投稿/ページを作成
3. コードブロックを追加
4. 各設定オプションをテスト：
   - 言語選択（自動/手動）
   - ファイル名表示
   - 行番号表示
   - ヘッダー表示/非表示

### ブラウザテスト

- Chrome（最新版）
- Firefox（最新版）
- Safari（最新版）
- Edge（最新版）

## リリースプロセス

1. バージョン番号を更新：

   - `syntax-highlight-nano.php` のヘッダー
   - `package.json` の version
   - `README.md` の変更履歴

2. アセットをビルド：

   ```bash
   pnpm run build
   ```

3. コードスタイルをチェック：

   ```bash
   composer phpcs
   ```

4. 変更をコミット

5. タグを作成：
   ```bash
   git tag -a v1.0.0 -m "Release version 1.0.0"
   git push origin v1.0.0
   ```

## トラブルシューティング

### ビルドエラー

```bash
# キャッシュをクリア
rm -rf node_modules dist
pnpm install
pnpm run build
```

### PHP エラー

```bash
# 構文チェック
php -l syntax-highlight-nano.php

# コーディング規約チェック
composer phpcs
```

## 貢献

1. このリポジトリをフォーク
2. フィーチャーブランチを作成 (`git checkout -b feature/amazing-feature`)
3. 変更をコミット (`git commit -m 'Add amazing feature'`)
4. ブランチにプッシュ (`git push origin feature/amazing-feature`)
5. プルリクエストを作成

## ライセンス

GPL v2 or later
