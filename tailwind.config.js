/** Design tokens DESAMARGA — mengikuti mockup dashboard: hijau hutan (brand) + krem + aksen oranye/ungu. */
module.exports = {
  content: [
    './resources/views/**/*.blade.php',
    './public/js/app.js',
    './config/navigation.php',
  ],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#f1f8f2', 100: '#ddeee0', 200: '#bddcc3', 300: '#92c19c', 400: '#63a074',
          500: '#3f8a55', 600: '#2f7144', 700: '#255b37', 800: '#1f4a2d', 900: '#173a23',
        },
        sun: { 50: '#fffbeb', 100: '#fef3c7', 400: '#fbbf24', 500: '#f59e0b', 600: '#d97706', 700: '#b45309' },
        canvas: '#fcf8f3',
      },
      fontFamily: {
        // Font sistem: tanpa unduhan, tetap cepat pada jaringan tidak stabil (NFR-07).
        sans: ['system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'Helvetica Neue', 'Arial', 'sans-serif'],
      },
      fontSize: { base: ['1rem', '1.5rem'] },
      minHeight: { tap: '3rem' },   // 48px: target sentuh minimum (NFR-06)
      minWidth: { tap: '3rem' },
      boxShadow: {
        card: '0 1px 2px rgb(15 23 42 / .06), 0 1px 3px rgb(15 23 42 / .08)',
        pop: '0 10px 30px rgb(15 23 42 / .18)',
      },
      borderRadius: { xl: '0.875rem', '2xl': '1.125rem' },
    },
  },
  // Kelas varian dibentuk dinamis di komponen Blade (btn-$variant, badge-$tone): wajib di-safelist.
  safelist: [{ pattern: /^(btn|badge)-/ }],
  plugins: [],
};
