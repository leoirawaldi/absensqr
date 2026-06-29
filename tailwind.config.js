/** @type {import('tailwindcss').Config} */
module.exports = {
  content: [
    "./*.php",          // Memindai semua file PHP di folder utama (seperti index.php, rekap.php, dll)
    "./src/**/*.css"    // Memindai semua file CSS di dalam folder src secara mendalam
  ],
  theme: {
    extend: {},
  },
  plugins: [],
}