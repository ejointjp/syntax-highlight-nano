(function (wp) {
  const { addFilter } = wp.hooks;
  const { Fragment } = wp.element;
  const { InspectorControls } = wp.blockEditor;
  const { PanelBody, TextControl, SelectControl, ToggleControl } =
    wp.components;
  const { createHigherOrderComponent } = wp.compose;
  const { __ } = wp.i18n;

  // 対応言語のリスト
  const languages = [
    { label: __("自動検出", "syntax-highlight-nano"), value: "auto" },
    { label: "Bash", value: "bash" },
    { label: "C", value: "c" },
    { label: "C#", value: "csharp" },
    { label: "C++", value: "cpp" },
    { label: "CSS", value: "css" },
    { label: "Go", value: "go" },
    { label: "HTML", value: "html" },
    { label: "Java", value: "java" },
    { label: "JavaScript", value: "javascript" },
    { label: "JSON", value: "json" },
    { label: "JSX", value: "jsx" },
    { label: "Kotlin", value: "kotlin" },
    { label: "Less", value: "less" },
    { label: "Markdown", value: "markdown" },
    { label: "PHP", value: "php" },
    { label: "Plain Text", value: "plaintext" },
    { label: "PowerShell", value: "powershell" },
    { label: "Python", value: "python" },
    { label: "Ruby", value: "ruby" },
    { label: "Rust", value: "rust" },
    { label: "Sass", value: "sass" },
    { label: "SCSS", value: "scss" },
    { label: "Shell", value: "shell" },
    { label: "SQL", value: "sql" },
    { label: "Swift", value: "swift" },
    { label: "TSX", value: "tsx" },
    { label: "TypeScript", value: "typescript" },
    { label: "XML", value: "xml" },
    { label: "YAML", value: "yaml" },
  ];

  // テーマオプション
  const themes = [
    { label: __("GitHub Dark", "syntax-highlight-nano"), value: "github-dark" },
    { label: __("GitHub", "syntax-highlight-nano"), value: "github" },
    { label: __("VS Code Dark", "syntax-highlight-nano"), value: "vs2015" },
    { label: __("Monokai", "syntax-highlight-nano"), value: "monokai" },
    {
      label: __("Solarized Dark", "syntax-highlight-nano"),
      value: "solarized-dark",
    },
    {
      label: __("Solarized Light", "syntax-highlight-nano"),
      value: "solarized-light",
    },
    { label: __("Atom Dark", "syntax-highlight-nano"), value: "atom-one-dark" },
    {
      label: __("Atom Light", "syntax-highlight-nano"),
      value: "atom-one-light",
    },
    { label: __("Dracula", "syntax-highlight-nano"), value: "dracula" },
    {
      label: __("Tomorrow Night", "syntax-highlight-nano"),
      value: "tomorrow-night",
    },
    { label: __("Tomorrow", "syntax-highlight-nano"), value: "tomorrow" },
    { label: __("Agate", "syntax-highlight-nano"), value: "agate" },
  ];

  /**
   * カスタム属性を追加
   */
  function addAttributes(settings, name) {
    if (name !== "core/code") {
      return settings;
    }

    // PHPから渡されたデフォルト設定を取得
    const defaultOptions = window.syntaxHighlightNanoDefaults || {
      default_theme: "github-dark",
      default_language: "auto",
      default_show_header: true,
      default_show_line_numbers: false,
    };

    return {
      ...settings,
      attributes: {
        ...settings.attributes,
        language: {
          type: "string",
          default: defaultOptions.default_language || "auto",
        },
        filename: {
          type: "string",
          default: "",
        },
        showHeader: {
          type: "boolean",
          default: defaultOptions.default_show_header === true,
        },
        showLineNumbers: {
          type: "boolean",
          default: defaultOptions.default_show_line_numbers === true,
        },
        theme: {
          type: "string",
          default: defaultOptions.default_theme || "github-dark",
        },
      },
    };
  }

  addFilter(
    "blocks.registerBlockType",
    "syntax-highlight-nano/add-attributes",
    addAttributes
  );

  /**
   * インスペクターコントロールを追加
   */
  const withInspectorControls = createHigherOrderComponent((BlockEdit) => {
    return (props) => {
      if (props.name !== "core/code") {
        return <BlockEdit {...props} />;
      }

      const { attributes, setAttributes } = props;
      const {
        language = "",
        filename = "",
        showHeader = true,
        showLineNumbers = false,
        theme = "github-dark",
      } = attributes;

      return (
        <Fragment>
          <BlockEdit {...props} />
          <InspectorControls>
            <PanelBody
              title={__("シンタックスハイライト設定", "syntax-highlight-nano")}
              initialOpen={true}
            >
              <SelectControl
                label={__("プログラミング言語", "syntax-highlight-nano")}
                value={language}
                options={languages}
                onChange={(value) => setAttributes({ language: value })}
                help={__(
                  "コードの言語を選択します。autoの場合は自動検出されます。",
                  "syntax-highlight-nano"
                )}
              />
              <TextControl
                label={__("ファイル名", "syntax-highlight-nano")}
                value={filename}
                onChange={(value) => setAttributes({ filename: value })}
                help={__(
                  "ファイル名を入力すると、コードブロックのヘッダーに表示されます。",
                  "syntax-highlight-nano"
                )}
                placeholder="例: example.js"
              />
              <ToggleControl
                label={__("ヘッダーを表示", "syntax-highlight-nano")}
                checked={showHeader}
                onChange={(value) => setAttributes({ showHeader: value })}
                help={__(
                  "ファイル名または言語名を表示します。",
                  "syntax-highlight-nano"
                )}
              />
              <ToggleControl
                label={__("行番号を表示", "syntax-highlight-nano")}
                checked={showLineNumbers}
                onChange={(value) => setAttributes({ showLineNumbers: value })}
              />
              <SelectControl
                label={__("テーマ", "syntax-highlight-nano")}
                value={theme}
                options={themes}
                onChange={(value) => setAttributes({ theme: value })}
                help={__(
                  "シンタックスハイライトのテーマを選択します。",
                  "syntax-highlight-nano"
                )}
              />
            </PanelBody>
          </InspectorControls>
        </Fragment>
      );
    };
  }, "withInspectorControls");

  addFilter(
    "editor.BlockEdit",
    "syntax-highlight-nano/with-inspector-controls",
    withInspectorControls
  );

  /**
   * ブロックに追加のクラス名を設定
   */
  const withExtraClassName = createHigherOrderComponent((BlockListBlock) => {
    return (props) => {
      if (props.name !== "core/code") {
        return <BlockListBlock {...props} />;
      }

      const { attributes } = props;
      const {
        language = "",
        filename = "",
        showHeader = true,
        showLineNumbers = false,
      } = attributes;

      // カスタムクラスを追加
      const extraClasses = ["syntax-highlight-nano"];
      // if (showLineNumbers) {
      //   extraClasses.push("has-line-numbers");
      // }
      // if (showHeader) {
      //   extraClasses.push("has-header");
      // }
      // if (language) {
      //   extraClasses.push(`language-${language}`);
      // }
      // ファイル名がある場合はhas-filenameクラスを追加
      // if (filename) {
      //   extraClasses.push("has-filename");
      // }

      const newClassName = `${props.className || ""} ${extraClasses.join(" ")}`;

      // data属性でメタ情報を追加
      const wrapperProps = {
        ...props.wrapperProps,
        "data-language": language,
        "data-filename": filename,
        "data-show-header": showHeader,
        "data-show-line-numbers": showLineNumbers,
      };

      return (
        <BlockListBlock
          {...props}
          className={newClassName}
          wrapperProps={wrapperProps}
        />
      );
    };
  }, "withExtraClassName");

  addFilter(
    "editor.BlockListBlock",
    "syntax-highlight-nano/with-extra-classname",
    withExtraClassName
  );
})(window.wp);
