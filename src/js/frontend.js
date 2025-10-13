/**
 * Syntax Highlight Nano - Frontend JavaScript
 * Using highlight.js
 */
import hljs from "highlight.js/lib/core";

// 主要な言語をインポート
import javascript from "highlight.js/lib/languages/javascript";
import typescript from "highlight.js/lib/languages/typescript";
import php from "highlight.js/lib/languages/php";
import python from "highlight.js/lib/languages/python";
import ruby from "highlight.js/lib/languages/ruby";
import java from "highlight.js/lib/languages/java";
import c from "highlight.js/lib/languages/c";
import cpp from "highlight.js/lib/languages/cpp";
import csharp from "highlight.js/lib/languages/csharp";
import go from "highlight.js/lib/languages/go";
import rust from "highlight.js/lib/languages/rust";
import swift from "highlight.js/lib/languages/swift";
import kotlin from "highlight.js/lib/languages/kotlin";
import xml from "highlight.js/lib/languages/xml"; // HTML, XML
import css from "highlight.js/lib/languages/css";
import scss from "highlight.js/lib/languages/scss";
import less from "highlight.js/lib/languages/less";
import json from "highlight.js/lib/languages/json";
import yaml from "highlight.js/lib/languages/yaml";
import markdown from "highlight.js/lib/languages/markdown";
import sql from "highlight.js/lib/languages/sql";
import bash from "highlight.js/lib/languages/bash";
import powershell from "highlight.js/lib/languages/powershell";

// 言語を登録
hljs.registerLanguage("javascript", javascript);
hljs.registerLanguage("typescript", typescript);
hljs.registerLanguage("php", php);
hljs.registerLanguage("python", python);
hljs.registerLanguage("ruby", ruby);
hljs.registerLanguage("java", java);
hljs.registerLanguage("c", c);
hljs.registerLanguage("cpp", cpp);
hljs.registerLanguage("csharp", csharp);
hljs.registerLanguage("go", go);
hljs.registerLanguage("rust", rust);
hljs.registerLanguage("swift", swift);
hljs.registerLanguage("kotlin", kotlin);
hljs.registerLanguage("xml", xml);
hljs.registerLanguage("html", xml); // HTMLはXMLと同じ
hljs.registerLanguage("css", css);
hljs.registerLanguage("scss", scss);
hljs.registerLanguage("less", less);
hljs.registerLanguage("json", json);
hljs.registerLanguage("yaml", yaml);
hljs.registerLanguage("markdown", markdown);
hljs.registerLanguage("sql", sql);
hljs.registerLanguage("bash", bash);
hljs.registerLanguage("shell", bash); // shellはbashと同じ
hljs.registerLanguage("powershell", powershell);

// JSX/TSX用のエイリアス（JavaScriptとして処理）
hljs.registerLanguage("jsx", javascript);
hljs.registerLanguage("tsx", typescript);

/**
 * 行番号を追加
 */
function addLineNumbers(codeElement) {
  const preElement = codeElement.closest("pre.syntax-highlight-nano");
  if (!preElement || !preElement.classList.contains("has-line-numbers")) {
    return;
  }

  // 既に行番号が追加されている場合はスキップ
  if (codeElement.querySelector(".hljs-ln")) {
    return;
  }

  // ハイライト済みのHTMLを保持
  const originalHTML = codeElement.innerHTML;
  const lines = originalHTML.split("\n");

  // テーブル形式で再構築
  let tableHTML = '<table class="hljs-ln"><tbody>';
  lines.forEach((lineHTML, index) => {
    const lineNum = index + 1;
    tableHTML += `<tr>
      <td class="hljs-ln-numbers"><div class="hljs-ln-line" data-line-number="${lineNum}">${lineNum}</div></td>
      <td class="hljs-ln-code"><div class="hljs-ln-line">${
        lineHTML || "&nbsp;"
      }</div></td>
    </tr>`;
  });
  tableHTML += "</tbody></table>";

  codeElement.innerHTML = tableHTML;
}

/**
 * コピーボタンを追加
 */
function addCopyButton(preElement) {
  // 既にボタンが追加されている場合はスキップ
  if (preElement.querySelector(".syntax-highlight-nano-copy-button")) {
    return;
  }

  // コピーアイコンSVG
  const copyIcon = `
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
      <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
    </svg>
  `;

  // チェックマークアイコンSVG
  const checkIcon = `
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <polyline points="20 6 9 17 4 12"></polyline>
    </svg>
  `;

  // コピーボタンを作成
  const button = document.createElement("button");
  button.className = "syntax-highlight-nano-copy-button";
  button.innerHTML = `${copyIcon}<span>Copy</span>`;
  button.setAttribute("aria-label", "Copy code to clipboard");

  // クリックイベント
  button.addEventListener("click", async () => {
    const codeElement = preElement.querySelector("code");
    if (!codeElement) return;

    try {
      // コードのテキストを取得（行番号を除く）
      let code;
      if (preElement.classList.contains("has-line-numbers")) {
        // 行番号がある場合、.hljs-ln-codeからテキストを取得
        const codeLines = preElement.querySelectorAll(".hljs-ln-code");
        code = Array.from(codeLines)
          .map((line) => line.textContent)
          .join("\n");
      } else {
        code = codeElement.textContent;
      }

      // クリップボードにコピー
      await navigator.clipboard.writeText(code);

      // 成功フィードバック
      button.innerHTML = `${checkIcon}<span>Copied!</span>`;
      button.classList.add("copied");

      // 2秒後に元に戻す
      setTimeout(() => {
        button.innerHTML = `${copyIcon}<span>Copy</span>`;
        button.classList.remove("copied");
      }, 2000);
    } catch (err) {
      console.error("Failed to copy:", err);
      button.innerHTML = `${copyIcon}<span>Failed</span>`;
      setTimeout(() => {
        button.innerHTML = `${copyIcon}<span>Copy</span>`;
      }, 2000);
    }
  });

  preElement.appendChild(button);
}

/**
 * コードブロックをハイライト
 */
function highlightCode() {
  // すべてのコードブロックを取得
  const codeBlocks = document.querySelectorAll(
    "pre.syntax-highlight-nano code[class*='language-']"
  );

  codeBlocks.forEach((block) => {
    // 既にハイライト済みの場合はスキップ
    if (block.classList.contains("hljs")) {
      return;
    }

    // ハイライトを適用
    hljs.highlightElement(block);

    // 行番号を追加
    addLineNumbers(block);

    // コピーボタンを追加
    const preElement = block.closest("pre.syntax-highlight-nano");
    if (preElement) {
      addCopyButton(preElement);
    }
  });
}

/**
 * 初期化とイベント設定
 */
function init() {
  // 初回実行
  highlightCode();

  // 動的コンテンツ対応
  if (window.MutationObserver) {
    const observer = new MutationObserver(() => {
      highlightCode();
    });

    observer.observe(document.body, {
      childList: true,
      subtree: true,
    });
  }
}

// DOMContentLoaded時に実行
if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", init);
} else {
  init();
}

// グローバルに公開（デバッグ用）
window.syntaxHighlightNano = {
  hljs,
  refresh: highlightCode,
};
