import { propertyGroups } from "stylelint-config-clean-order";

const propertiesOrder = propertyGroups.map((properties) => ({
  noEmptyLineBetween: true, // プロパティグループ内で空行を入れない
  emptyLineBefore: "always", // プロパティグループ間に空行を入れるか 'always' または 'never'
  properties, // プロパティの配列
}));

export default {
  extends: ["stylelint-config-standard", "stylelint-config-clean-order"],
  plugins: ["stylelint-declaration-block-no-ignored-properties"],
  rules: {
    // セレクタの詳細度の降順違反を無効化（Tailwind やユーティリティの都合で発生しやすいため）。
    "no-descending-specificity": null,
    // 同一セレクタの重複定義を禁止（意図しない上書きを防ぐ）。
    "no-duplicate-selectors": true,
    // display などにより無視されるプロパティの組み合わせを検出して警告。
    "plugin/declaration-block-no-ignored-properties": true,
    // ベンダープレフィックスの手書きを許可（PostCSS やブラウザ要件によっては必要なケースに対応）。
    "property-no-vendor-prefix": null,
    // @import は url() でなく文字列指定を強制（推奨構文）。
    "import-notation": "string",
    "custom-property-pattern": null,

    // CSSプロパティの順序チェック（clean-orderベース）
    "order/properties-order": [
      propertiesOrder, // 上記で定義したプロパティ順序
      {
        severity: "warning", // エラーではなく警告として表示
        unspecified: "bottomAlphabetical", // 未定義プロパティは末尾にアルファベット順で配置,
      },
    ],
  },
};
