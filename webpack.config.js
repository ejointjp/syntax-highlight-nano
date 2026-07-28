/*
 * wp-scripts のデフォルト webpack 設定を継承し、
 * このプラグイン固有のエントリとテーマCSSのコピーを追加する。
 *
 * 出力名は wp-scripts の既定（JS: [name].js / CSS: [name].css）に従うため、
 * エントリ名がそのまま PHP 側の enqueue パスになる。
 */
const path = require( 'path' );
const CopyWebpackPlugin = require( 'copy-webpack-plugin' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		// editor.jsx / frontend.js はそれぞれ対応する CSS を import しているため、
		// build/editor.js + build/editor.css のように2ファイルが出力される
		editor: path.resolve( __dirname, 'src/js/editor.jsx' ),
		frontend: path.resolve( __dirname, 'src/js/frontend.js' ),
		admin: path.resolve( __dirname, 'src/js/admin.js' ),
	},
	plugins: [
		...defaultConfig.plugins,
		new CopyWebpackPlugin( {
			patterns: [
				{
					// highlight.js 由来の minified テーマCSS。
					// 加工せずそのまま build/themes/ へコピーする
					from: path.resolve( __dirname, 'src/css/themes' ),
					to: path.resolve( __dirname, 'build/themes' ),
				},
			],
		} ),
	],
};
