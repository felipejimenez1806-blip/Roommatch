import js from "@eslint/js";
import globals from "globals";
import pluginVue from "eslint-plugin-vue";
import { defineConfig } from "eslint/config";

export default defineConfig([
  // 1) Carpetas que no son del proyecto: no se analizan
  { ignores: ["vendor/**", "node_modules/**", "public/build/**", "storage/**"] },

  {
    files: ["**/*.{js,mjs,cjs,vue}"],
    plugins: { js },
    extends: ["js/recommended"],
    // 2) API_BASE se define en otro archivo: se declara como variable global
    languageOptions: { globals: { ...globals.browser, API_BASE: "readonly" } },
  },
  { files: ["**/*.{js,mjs,cjs,vue}"], extends: [pluginVue.configs["flat/essential"]] },

  // 3) Los catch (e) sin usar ya no se marcan; las demás variables sin usar sí
  {
    files: ["**/*.{js,mjs,cjs,vue}"],
    rules: { "no-unused-vars": ["error", { caughtErrors: "none" }] },
  },
]);
