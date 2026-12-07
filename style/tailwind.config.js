import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
        "./resources/js/**/*.js",
    ],

    // Colores de badges generados desde PHP (Order/Shipment/Payment).
    // Tailwind no los detecta en el escaneo: se protegen con safelist.
    safelist: [
        "bg-[#FEF3C7]",
        "text-[#B45309]",
        "bg-[#DBEAFE]",
        "text-[#1E40AF]",
        "bg-[#EDE9FE]",
        "text-[#5B21B6]",
        "bg-[#CCFBF1]",
        "text-[#0F766E]",
        "bg-[#D1FAE5]",
        "text-[#065F46]",
        "bg-[#FEE2E2]",
        "text-[#991B1B]",
        // Pago pendiente: gris azulado neutro, distinto al resto de badges.
        "bg-[#F1F5F9]",
        "text-[#334155]",
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ["Figtree", ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
