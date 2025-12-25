async function translateCurrentPage() {
  const resultDiv = document.getElementById("translation-result");
  const langTarget = document.getElementById("lang-target").value;
  const btn = document.getElementById("btn-do-translate");

  const contents = rendition.getContents()[0];
  if (!contents) return;

  // 1. Ambil teks dan bersihkan dari spasi berlebih
  let fullText = contents.document.body.innerText.replace(/\s+/g, " ").trim();

  if (!fullText) {
    resultDiv.innerText = "Tidak ada teks untuk diterjemahkan.";
    return;
  }

  // 2. Pecah teks menjadi potongan maksimal 450 karakter (aman di bawah 500)
  const maxLength = 450;
  // Opsi pembagian yang lebih rapi (berdasarkan tanda titik)
  const textChunks = fullText.match(/[^\.!\?]+[\.!\?]+/g) || [fullText];
  for (let i = 0; i < fullText.length; i += maxLength) {
    textChunks.push(fullText.substring(i, i + maxLength));
  }

  // UI Loading
  resultDiv.innerHTML = `<em>Menerjemahkan ${textChunks.length} bagian...</em>`;
  btn.disabled = true;
  let translatedFullBody = "";

  try {
    // 3. Kirim permintaan satu per satu (Looping)
    for (let i = 0; i < textChunks.length; i++) {
      resultDiv.innerHTML = `<em>Menerjemahkan bagian ${i + 1} dari ${
        textChunks.length
      }...</em>`;

      const apiUrl = `https://api.mymemory.translated.net/get?q=${encodeURIComponent(
        textChunks[i]
      )}&langpair=autodetect|${langTarget}`;

      const response = await fetch(apiUrl);
      const data = await response.json();

      if (data.responseData) {
        translatedFullBody += data.responseData.translatedText + " ";
      }
    }

    // 4. Tampilkan hasil gabungan
    resultDiv.innerHTML = `<strong>Hasil Terjemahan:</strong><br><br>${translatedFullBody}`;
  } catch (error) {
    console.error("Translation Error:", error);
    resultDiv.innerText = "Terjadi kesalahan koneksi atau kuota API habis.";
  } finally {
    btn.disabled = false;
  }
}
