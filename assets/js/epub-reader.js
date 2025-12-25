/**
 * EPUB Reader Core Logic - Updated Version
 * Creator: Anggota 3
 */

class EpubReader {
  constructor(bookPath, viewerElementId, options = {}) {
    this.bookPath = bookPath;
    this.viewerId = viewerElementId;

    // Inisialisasi ePub.js
    this.book = ePub(this.bookPath);
    this.rendition = this.book.renderTo(this.viewerId, {
      width: "100%",
      height: "100%",
      flow: options.flow || "paginated",
      manager: options.manager || "default",
    });

    this.init();
  }

  init() {
    this.registerThemes();
    this.loadMetadata();
    this.loadTOC();
    this.setupKeybindings();
    this.setupLocationTracker();

    // UPDATE: Langsung tampilkan halaman pertama saat siap
    this.rendition.display().then(() => {
      console.log("Reader: Halaman Pertama Ditampilkan");
    });
  }

  loadMetadata() {
    this.book.loaded.metadata.then((meta) => {
      const titleElem = document.getElementById("display-title");
      if (titleElem) titleElem.innerText = meta.title;
    });
  }

  loadTOC() {
    this.book.loaded.navigation.then((nav) => {
      const tocContainer = document.getElementById("toc-list");
      if (!tocContainer) return;

      tocContainer.innerHTML = "";
      nav.toc.forEach((chapter) => {
        const li = document.createElement("li");
        li.textContent = chapter.label;
        li.onclick = () => {
          this.rendition.display(chapter.href);
          if (window.toggleSidebar) window.toggleSidebar("toc-sidebar");
        };
        tocContainer.appendChild(li);
      });
    });
  }

  next() {
    this.rendition.next();
  }
  prev() {
    this.rendition.prev();
  }

  registerThemes() {
    this.rendition.themes.register("dark", {
      body: { color: "#d1d5db !important", background: "#1a1a1a !important" },
    });
    this.rendition.themes.register("sepia", {
      body: { color: "#5b4636 !important", background: "#f4ecd8 !important" },
    });
  }

  applyTheme(themeName) {
    this.rendition.themes.select(themeName);
  }

  setupLocationTracker() {
    this.book.opened.then(() => {
      return this.book.locations.generate(1024);
    });

    this.rendition.on("relocated", (location) => {
      const progress = this.book.locations.percentageFromCfi(
        location.start.cfi
      );
      const percentage = Math.floor(progress * 100);

      const progressVal = document.getElementById("progress-val");
      if (progressVal) progressVal.innerText = `Progres: ${percentage}%`;

      // UPDATE: window.saveReadingProgress dihapus sesuai permintaan
    });
  }

  /**
   * UPDATE: Keybindings diperbaiki agar bekerja di dalam iframe
   */
  setupKeybindings() {
    // Listener untuk halaman utama
    document.addEventListener("keyup", (e) => this.handleKey(e));

    // Listener untuk bagian dalam iframe buku (PENTING)
    this.rendition.on("keyup", (e) => this.handleKey(e));
  }

  handleKey(e) {
    if (e.key === "ArrowLeft") this.prev();
    if (e.key === "ArrowRight") this.next();
  }
}
