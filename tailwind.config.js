/** @type {import('tailwindcss').Config} */
// Tampilan situs memakai CSS tulisan tangan di public/css (ui.css, portal.css),
// bukan Tailwind. Berkas ini hanya untuk kerangka Vite bawaan Laravel.
export default {
    content: ['./resources/**/*.blade.php', './resources/**/*.js'],
    theme: { extend: {} },
    plugins: [],
};
