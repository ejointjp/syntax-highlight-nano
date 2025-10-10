/**
 * Syntax Highlight Nano - Frontend JavaScript
 */
(function () {
  "use strict";

  /**
   * Prism.jsの自動ローダーを設定
   */
  if (window.Prism) {
    // Prism.jsのCDNパスを設定（自動ローダー用）
    window.Prism.plugins.autoloader.languages_path =
      "https://cdnjs.cloudflare.com/ajax/libs/prism/1.29.0/components/";

    // 既存のコードブロックをハイライト
    window.Prism.highlightAll();
  }

  /**
   * DOMContentLoaded後に再度ハイライトを実行
   */
  document.addEventListener("DOMContentLoaded", function () {
    if (window.Prism) {
      window.Prism.highlightAll();
    }
  });

  /**
   * 動的に追加されたコンテンツに対応
   */
  if (window.MutationObserver) {
    const observer = new MutationObserver(function (mutations) {
      mutations.forEach(function (mutation) {
        if (mutation.addedNodes.length && window.Prism) {
          mutation.addedNodes.forEach(function (node) {
            if (node.nodeType === 1) {
              // Element node
              const codeBlocks = node.querySelectorAll(
                'pre code[class*="language-"]'
              );
              codeBlocks.forEach(function (block) {
                window.Prism.highlightElement(block);
              });
            }
          });
        }
      });
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true,
    });
  }
})();
