import { defineConfig } from "vite";
import { resolve } from "path";

export default defineConfig({
  build: {
    // 出力ディレクトリ
    outDir: "dist",
    // アセットのインライン化を無効化
    assetsInlineLimit: 0,
    // ソースマップを生成
    sourcemap: true,
    // rollupのオプション
    rollupOptions: {
      input: {
        editor: resolve(__dirname, "src/js/editor.jsx"),
        "editor-preview": resolve(__dirname, "src/js/editor-preview.js"),
        frontend: resolve(__dirname, "src/js/frontend.js"),
        "frontend-style": resolve(__dirname, "src/css/frontend.css"),
      },
      output: {
        // エントリーポイントごとに個別のファイルを出力
        entryFileNames: "js/[name].js",
        chunkFileNames: "js/[name]-[hash].js",
        assetFileNames: (assetInfo) => {
          // CSSファイルは css/ ディレクトリに出力
          if (assetInfo.name.endsWith(".css")) {
            return "css/[name][extname]";
          }
          return "assets/[name]-[hash][extname]";
        },
        // ES形式で出力
        format: "es",
      },
    },
    // マニフェストを生成
    manifest: true,
  },
  // CSSの設定
  css: {
    devSourcemap: true,
  },
});
