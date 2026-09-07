import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/js/app.js",
                // Page-specific CSS, loaded on-demand via @vite() from
                // @push('styles') in individual full-page Livewire views.
                "resources/css/pages/aging-list.css",
                "resources/css/pages/booking-show.css",
                "resources/css/pages/booking-list.css",
                "resources/css/pages/document-list.css",
                "resources/css/pages/goods-return-slip-list.css",
                "resources/css/pages/history-list.css",
                "resources/css/pages/picklist-list.css",
                "resources/css/pages/replacement-list.css",
                "resources/css/pages/zret-return-list.css",
                "resources/css/pages/zret-return-show.css",
                "resources/css/pages/credit-memo-list.css",
            ],
            refresh: true,
        }),
    ],
});
