<?php
/**
 * Syntax Highlight Nano Uninstaller
 *
 * アンインストール時に実行されるスクリプト
 * プラグインのキャッシュをデータベースから削除します
 * ユーザーの設定は保持されます（再インストール時に設定が残ります）
 *
 * @package SyntaxHighlightNano
 */

// WordPress経由でない場合は終了
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * シングルサイトまたはマルチサイトの各サイトのデータを削除
 */
function synano_uninstall_site() {
	// 注意: ユーザーの設定（synano_options）は削除しません
	// 再インストール時に設定が保持されるため、ユーザーフレンドリーです

	// 利用可能なすべてのロケールのキャッシュを削除
	$locales = array( 'en_US', 'ja' );

	// インストール済みの言語を取得
	if ( function_exists( 'get_available_languages' ) ) {
		$available_languages = get_available_languages();
		if ( is_array( $available_languages ) ) {
			$locales = array_merge( $locales, $available_languages );
		}
	}

	// 重複を削除
	$locales = array_unique( $locales );

	// 各ロケールのキャッシュを削除
	foreach ( $locales as $locale ) {
		delete_transient( 'synano_themes_' . $locale );
		delete_transient( 'synano_languages_' . $locale );
	}
}

/**
 * マルチサイトかどうかを判定して適切に削除
 */
if ( is_multisite() ) {
	// マルチサイトの場合、すべてのサイトでデータを削除
	global $wpdb;

	// すべてのブログIDを取得（WordPressの標準関数を使用）
	$blog_ids = get_sites( array( 'fields' => 'ids' ) );

	// $blog_id は WordPress のグローバルと同名で、このファイルは
	// グローバルスコープで実行されるため上書きしてしまう。接頭辞を付ける
	foreach ( $blog_ids as $synano_blog_id ) {
		switch_to_blog( $synano_blog_id );
		synano_uninstall_site();
		restore_current_blog();
	}
} else {
	// シングルサイトの場合
	synano_uninstall_site();
}
