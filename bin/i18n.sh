#!/usr/bin/env bash
#
# 翻訳カタログ（.pot / .po / .mo / .l10n.php / .json）を再生成する。
#
# wp i18n make-pot → make-json を素直に回すだけでは JS 側の翻訳が読み込まれない。
# 補正が 2 か所必要なので、理由をここに残す。手で make-pot し直さないこと。
#
# 1. 参照パスを src → build に付け替える
#    wp_set_script_translations() が探す JSON のファイル名は
#    md5( プラグインルートからの相対パス ) で決まる。enqueue しているのは
#    build/*.js なので、参照が src/js/*.js のままだと WordPress が探す名前と
#    一致せず、JS の文字列が丸ごと未翻訳になる。
#    build/frontend.js は highlight.js を同梱した巨大な 1 行で make-pot が
#    文字列を拾えないため、抽出は src から行い、参照だけ build に差し替える。
#
# 2. build/admin.js が build/a.js に化けるのを直す
#    wp i18n make-json（WP-CLI 2.12.0 で確認）の ".min.js" を落とす正規表現が
#    ドットをエスケープしておらず、"?min.js" で終わる名前を巻き込む。
#    admin.js が a.js 扱いになりファイル名の md5 がずれるので、生成後に戻す。
#
set -euo pipefail

cd "$(dirname "$0")/.."

SLUG="syntax-highlight-nano"
POT="languages/${SLUG}.pot"
TMP_POT="$(mktemp -t "${SLUG}.pot")"
TMP_PO="$(mktemp -t "${SLUG}.po")"
trap 'rm -f "$TMP_POT" "$TMP_PO"' EXIT

echo "==> .pot を生成"
wp i18n make-pot . "$TMP_POT" --slug="$SLUG" --exclude=build,node_modules,.claude,languages

echo "==> JS の参照を src/js/*.js{,x} から build/*.js に付け替え"
sed -E 's|^#: src/js/([A-Za-z0-9_-]+)\.jsx?(:[0-9]+)?$|#: build/\1.js|' "$TMP_POT" |
	awk '!(($0 ~ /^#: /) && $0 == prev) { print } { prev = $0 }' >"$POT"

echo "==> 各 .po を .pot に追従"
for po in languages/"${SLUG}"-*.po; do
	msgmerge --update --backup=none "$po" "$POT"
	msgattrib --no-obsolete "$po" -o "$TMP_PO" && cp "$TMP_PO" "$po"
done

echo "==> .mo を再ビルド"
for po in languages/"${SLUG}"-*.po; do
	msgfmt --check --check-format --statistics -o "${po%.po}.mo" "$po"
done

echo "==> .json を再生成（--no-purge で .po/.mo から JS 文字列を消させない）"
rm -f languages/"${SLUG}"-*-*.json
wp i18n make-json languages/ --no-purge

echo "==> make-json が化けさせたファイル名を戻す"
php -r '
$slug = $argv[1];
$map  = array( "build/a.js" => "build/admin.js" );
foreach ( glob( "languages/$slug-*-*.json" ) as $file ) {
	$raw  = file_get_contents( $file );
	$data = json_decode( $raw, true );
	$src  = isset( $data["source"] ) ? $data["source"] : "";
	if ( ! isset( $map[ $src ] ) ) {
		continue;
	}
	$fixed = $map[ $src ];
	$raw   = str_replace( json_encode( $src ), json_encode( $fixed ), $raw );
	$dest  = preg_replace( "/-[0-9a-f]{32}\.json$/", "-" . md5( $fixed ) . ".json", $file );
	file_put_contents( $dest, $raw );
	unlink( $file );
	printf( "    %s -> %s\n", $src, $fixed );
}
' "$SLUG"

echo "==> .l10n.php を再ビルド"
rm -f languages/"${SLUG}"-*.l10n.php
wp i18n make-php languages/

echo "==> 検証: JSON のファイル名が enqueue しているパスの md5 と一致するか"
php -r '
$slug = $argv[1];
$ng   = 0;
foreach ( glob( "languages/$slug-*-*.json" ) as $file ) {
	$data = json_decode( file_get_contents( $file ), true );
	$src  = isset( $data["source"] ) ? $data["source"] : "";
	$ok   = basename( $file ) === preg_replace( "/-[0-9a-f]{32}\.json$/", "-" . md5( $src ) . ".json", basename( $file ) );
	printf( "    [%s] %s (%s)\n", $ok ? "OK" : "NG", basename( $file ), $src );
	$ng += $ok ? 0 : 1;
}
if ( $ng ) {
	fwrite( STDERR, "JSON のファイル名が md5( 相対パス ) と一致しません\n" );
	exit( 1 );
}
' "$SLUG"

echo "==> 完了"
