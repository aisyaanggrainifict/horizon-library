<article class="reading-guide">
    <header class="reading-guide-intro">
        <span class="eyebrow">Materi belajar perpustakaan</span>
        <h2>Dasar-Dasar Pemrograman</h2>
        <p>Panduan ringkas orisinal untuk memahami cara menyusun instruksi bagi komputer. Materi ini bukan salinan dari buku cetak dengan judul yang sama.</p>
    </header>

    <nav class="reading-guide-toc" aria-label="Daftar isi">
        <a href="#berpikir">1. Berpikir komputasional</a>
        <a href="#data">2. Data dan variabel</a>
        <a href="#alur">3. Percabangan dan perulangan</a>
        <a href="#fungsi">4. Fungsi dan pengujian</a>
        <a href="#latihan">5. Latihan proyek</a>
    </nav>

    <section id="berpikir">
        <h2>1. Berpikir komputasional</h2>
        <p>Pemrograman dimulai dari masalah, bukan dari mengetik kode. Tuliskan hasil yang ingin dicapai, informasi yang tersedia, dan aturan yang harus diikuti. Pecah pekerjaan besar menjadi langkah-langkah kecil yang bisa diperiksa satu per satu.</p>
        <p>Contoh: untuk menghitung total belanja, langkahnya adalah menerima daftar harga, menjumlahkan setiap harga, menerapkan diskon jika ada, lalu menampilkan total. Urutan yang jelas membuat solusi lebih mudah dipahami dan diperbaiki.</p>
        <ul><li><strong>Dekomposisi:</strong> bagi masalah menjadi bagian kecil.</li><li><strong>Pola:</strong> cari langkah yang berulang.</li><li><strong>Abstraksi:</strong> fokus pada informasi yang diperlukan.</li><li><strong>Algoritma:</strong> susun instruksi yang berurutan dan berhingga.</li></ul>
    </section>

    <section id="data">
        <h2>2. Data dan variabel</h2>
        <p>Variabel adalah nama untuk nilai yang digunakan program. Pilih nama yang menjelaskan maksudnya, misalnya <code>jumlah_buku</code> atau <code>total_harga</code>. Nilainya dapat berupa bilangan bulat, bilangan desimal, teks, atau nilai benar/salah.</p>
        <pre><code>judul = "Belajar Pemrograman"
jumlah_halaman = 120
sudah_dibaca = False

print(judul)
print(jumlah_halaman)</code></pre>
        <p>Operasi harus sesuai dengan jenis data. Bilangan dapat dijumlahkan, sedangkan teks biasanya digabungkan. Jika masukan berasal dari pengguna, periksa dan ubah tipenya sebelum melakukan perhitungan.</p>
    </section>

    <section id="alur">
        <h2>3. Percabangan dan perulangan</h2>
        <p>Percabangan memilih tindakan berdasarkan kondisi. Kondisi menghasilkan nilai benar atau salah sehingga program dapat menangani keadaan berbeda.</p>
        <pre><code>stok = 4

if stok &gt; 0:
    print("Buku tersedia")
else:
    print("Buku sedang habis")</code></pre>
        <p>Perulangan menjalankan langkah yang sama untuk banyak data. Gunakan perulangan <code>for</code> ketika daftar nilai sudah diketahui. Pastikan perulangan berhenti; kondisi berhenti yang keliru dapat membuat program berjalan tanpa akhir.</p>
        <pre><code>daftar_harga = [12000, 8000, 15000]
total = 0

for harga in daftar_harga:
    total = total + harga

print(total)</code></pre>
    </section>

    <section id="fungsi">
        <h2>4. Fungsi dan pengujian</h2>
        <p>Fungsi memberi nama pada satu tugas. Fungsi dapat menerima masukan, mengolahnya, dan mengembalikan hasil. Dengan memisahkan tugas, kode lebih mudah digunakan ulang dan diuji.</p>
        <pre><code>def hitung_total(harga, jumlah):
    return harga * jumlah

total = hitung_total(12000, 3)
print(total)</code></pre>
        <p>Uji fungsi dengan contoh normal, nilai batas seperti nol, dan masukan yang tidak valid. Ketika hasil salah, telusuri nilai pada setiap langkah, bukan menebak-nebak perubahan sekaligus.</p>
    </section>

    <section id="latihan">
        <h2>5. Latihan proyek: pencatat bacaan</h2>
        <ol><li>Buat daftar kosong untuk menyimpan judul bacaan.</li><li>Tambahkan tiga judul contoh ke daftar.</li><li>Tampilkan setiap judul dengan nomor urut.</li><li>Buat fungsi yang menghitung jumlah judul.</li><li>Uji hasil ketika daftar kosong dan ketika berisi beberapa judul.</li></ol>
        <p>Setelah latihan berhasil, tambahkan fitur pencarian judul. Catat masukan, proses, dan keluaran yang diharapkan sebelum menulis solusinya.</p>
    </section>
</article>
