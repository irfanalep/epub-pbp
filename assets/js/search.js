/**
 * Fitur Pencarian Teks dalam Buku
 * Anggota 3 - Project ePub Reader
 */

async function searchInBook(book, query) {
  if (!query || query.trim() === "") return [];

  // Mengambil semua item dalam spine (bab-bab buku)
  const spineItems = book.spine.spineItems;

  // Proses pencarian di setiap bab
  const searchPromises = spineItems.map((item) =>
    item
      .load(book.load.bind(book))
      .then(item.find.bind(item, query))
      .finally(item.unload.bind(item))
  );

  // Menunggu semua proses pencarian selesai
  const results = await Promise.all(searchPromises);

  // Menggabungkan hasil (flat array)
  return [].concat.apply([], results);
}

/**
 * Menampilkan hasil ke UI
 */
function displaySearchResults(results, containerId, rendition, query) {
  const container = document.getElementById(containerId);
  container.innerHTML = "";

  if (results.length === 0) {
    container.innerHTML =
      "<li style='color: #999; border:none;'>Tidak ditemukan hasil.</li>";
    return;
  }

  results.forEach((res) => {
    const li = document.createElement("li");

    // Highlight kata yang dicari di dalam potongan teks (excerpt)
    const excerpt = res.excerpt.replace(
      new RegExp(query, "gi"),
      (match) =>
        `<b style="background-color: yellow; color: black;">${match}</b>`
    );

    li.innerHTML = `"...${excerpt}..."`;
    li.style.cursor = "pointer";

    // Klik untuk lompat ke lokasi teks
    li.onclick = () => {
      rendition.display(res.cfi);
      // Anda bisa menambahkan highlight visual di reader jika perlu
    };

    container.appendChild(li);
  });
}
