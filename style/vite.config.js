import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/js/app.js",
                "resources/js/dashboard.js",
                "resources/js/shop/navbar.js",
                "resources/js/shop/shop.js",
                "resources/js/shop/product-show.js",
                "resources/js/shop/size-guide-modal.js",
                "resources/js/shop/back-to-top.js",
                "resources/js/shop/contact.js",
                "resources/js/shop/cart-page.js",
                "resources/js/shop/auth.js",
                "resources/js/shop/account.js",
                "resources/js/shop/checkout.js",
            ],
            refresh: true,
        }),
    ],
});
