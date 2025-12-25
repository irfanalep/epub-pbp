// assets/js/theme-switcher.js

const toggleBtn = document.getElementById("theme-toggle");
const themeLink = document.getElementById("theme-style");
const iconSun = document.getElementById("icon-sun");
const iconMoon = document.getElementById("icon-moon");

function updateIcons(isDark) {
  if (isDark) {
    if (iconSun) iconSun.style.display = "block";
    if (iconMoon) iconMoon.style.display = "none";
  } else {
    if (iconSun) iconSun.style.display = "none";
    if (iconMoon) iconMoon.style.display = "block";
  }
}

function setTheme(mode) {
  if (!themeLink) return;

  const currentHref = themeLink.getAttribute("href");
  let newHref;

  // 1. Ganti Tampilan CSS
  if (mode === "dark") {
    newHref = currentHref.replace("style.css", "dark-mode.css");
    updateIcons(true);
  } else {
    newHref = currentHref.replace("dark-mode.css", "style.css");
    updateIcons(false);
  }

  themeLink.setAttribute("href", newHref);

  // 2. Simpan ke Database via AJAX
  // Kita gunakan fetch API
  const formData = new FormData();
  formData.append("theme_mode", mode);

  // Sesuaikan path ke api/update_theme.php
  // Gunakan path relatif absolute agar aman dipanggil dari mana saja
  fetch("/epub-reader/api/update-theme.php", {
    method: "POST",
    body: formData,
  })
    .then((response) => response.text())
    .then((data) => console.log("Theme saved:", data))
    .catch((error) => console.error("Error saving theme:", error));
}

// Event Listener Tombol
if (toggleBtn) {
  toggleBtn.addEventListener("click", function () {
    const currentHref = themeLink.getAttribute("href");
    // Cek apakah sedang dark mode (berdasarkan file css aktif)
    const isDarkMode = currentHref.includes("dark-mode.css");

    if (isDarkMode) {
      setTheme("light");
    } else {
      setTheme("dark");
    }
  });
}

// KITA TIDAK PERLU CEK LOCALSTORAGE LAGI SAAT LOAD
// KARENA PHP YANG AKAN MENENTUKAN CSS AWAL (LIHAT LANGKAH 5)
// Kita hanya perlu update Icon saat halaman selesai dimuat
const currentHrefInitial = themeLink.getAttribute("href");
if (currentHrefInitial.includes("dark-mode.css")) {
  updateIcons(true);
} else {
  updateIcons(false);
}
