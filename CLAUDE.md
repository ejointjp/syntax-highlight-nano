# Syntax Highlight Nano

@~/.claude/standards/wordpress.md を読むこと

## プロジェクト概要

WordPress 標準の `core/code` ブロックに highlight.js のシンタックスハイライトを足すプラグイン。
エディタとフロントで同じ見た目になることと、既存の投稿に手を入れずに効くことを重視している。

**譲れない方針**（実装判断に迷ったらこちらを選ぶ）:

- **独自ブロックを作らない。** `core/code` を `render_block` フィルタと
  `blocks.registerBlockType` の拡張で強化する。ユーザーがブロックを差し替える必要が
  無いことがこのプラグインの存在理由なので、カスタムブロック化は選択肢に入れない
- **外部通信を増やさない。** highlight.js もテーマ CSS もすべて同梱してビルドする。
  CDN 参照・フォント取得・バージョン確認の通信を追加しない
- **コードブロックが無いページでは何も読み込まない。** `has_code_block()` による
  早期 return を壊さないこと。テーマ CSS も設定値に応じて 1 枚だけ出す
- **PHP 7.4 互換を保つ。** `match` 式・nullsafe 演算子・コンストラクタプロモーション・
  `enum` は使えない。上げるときは readme.txt の `Requires PHP` と合わせて判断する

## 識別子

| 用途 | 値 |
|---|---|
| 表示名 | Syntax Highlight Nano |
| slug / テキストドメイン | `syntax-highlight-nano` |
| 定数接頭辞 | `SYNANO_` |
| 関数・オプション接頭辞 | `synano_` |
| クラス接頭辞 | `Synano` / `Synano_Admin` |
| PHP 名前空間 | 使わない（クラス接頭辞で代替） |
| GitHub | `ejointjp/syntax-highlight-nano` |
| wordpress.org slug | `syntax-highlight-nano` |

**接頭辞は slug からの機械導出（`syntax_highlight_nano_`）ではなく短縮形 `synano_` を正とする。**
v1.1.x で旧接頭辞から移行済みで、`migrate_legacy_options()` が公開済みユーザーの
`syntax_highlight_nano_options` を `synano_options` へ引き継いでいる。
**この移行メソッドを消さないこと。** 逆方向へ戻すと既存ユーザーの設定が失われる。

JS 側へ渡すグローバルも同じ接頭辞に揃える（`synanoDefaults` / `synanoLanguages` /
`synanoLanguageLabels`）。

## 構成

- `syntax-highlight-nano.php` — エントリ。定数定義・フック登録・`render_block` での
  コードブロック描画・アセットの enqueue
- `includes/admin.php` — 設定ページ（Settings API）、テーマ／言語一覧の transient キャッシュ、
  設定リセットの AJAX
- `src/js/` — `editor.jsx`（ブロック拡張）/ `frontend.js` / `admin.js`
- `src/css/` — `editor.css` / `frontend.css` / `themes/*.css`（ハイライトテーマ）
- `build/` — webpack の出力。**gitignore 済みで、CI が `pnpm build` で生成する**
- `languages/` — `.pot` と ja の `.po` / `.mo` / `.l10n.php` / `.json`
- `bin/i18n.sh` — 翻訳カタログの再生成（`pnpm i18n`）。配布物には含めない
- `.wordpress-org/` — wordpress.orgのプラグインページ用のアイコンとバナー。原本は`bin/wordpress-org-assets/`のSVGで、
  `render.sh`がPNGを作る（`bash bin/wordpress-org-assets/render.sh`）。配布物には含めない。
  リリースせずに画像だけwordpress.orgへ反映するときは`gh workflow run assets.yml`（手動実行のworkflow）
- `readme.txt`（wordpress.org 用）/ `readme-ja.txt`（日本語版。配布物には含めない）
- 仕様の詳細はコミット済みコードと readme.txt を正とする

## 開発ルール（プロジェクト固有）

- i18n: **する**（表示文字列はすべて `__()` 系、テキストドメイン `syntax-highlight-nano`）。
  文字列を足したら **`pnpm i18n` で再生成する。`wp i18n make-pot` を直に叩かないこと。**
  JS 側は `wp_set_script_translations()` が md5(`build/*.js` の相対パス) で JSON を
  探すため、make-pot が出す `src/js/*` 参照のままだと丸ごと未翻訳になる。
  加えて make-json は `admin.js` を `a.js` に化かす（WP-CLI の正規表現バグ）。
  この 2 つの補正が `bin/i18n.sh` に入っていて、最後に md5 の一致を検証する
- phpcs の ruleset ファイル名: `.phpcs.xml.dist`
- **phpcs は `languages/` を除外している。** `.l10n.php` は `wp i18n make-php` の
  生成物で、走査すると整形ルールだけで 139 件出る（`--fix` をかけないこと）
- **`lint:css` の対象は `src/css/*.css` だけ。`src/css/themes/` は意図的に外している。**
  テーマ CSS は highlight.js 由来の圧縮済みファイルで、`src/css/**/*.css` に広げると
  整形ルールだけで 826 件出る。`--fix` をかけて上流との差分を作らないこと
- **`src/` を触ったら `pnpm build` を通すこと。** JS の enqueue は
  `build/*.asset.php` から依存と版を読むため、ビルドしないと変更が反映されない
  （CSS の版は `SYNANO_VERSION`）
- `enqueue_editor_assets()` は `build/editor.asset.php` の依存に手書きリストを
  マージしている。`wp.blockEditor` 等をグローバル経由で使うと webpack が検出できないため。
  依存を追加したらこのマージ先も更新する
- 配布物は `build/` を含み、`src/` と `package.json` / `webpack.config.js` は
  **`.distignore` で除外している**（配布の実体は `/wp-plugin-publish` の担当）
- テーマ CSS を追加するときは `src/css/themes/` に置く。`webpack.config.js` の
  copy 設定と設定ページの選択肢の両方に反映が要る
