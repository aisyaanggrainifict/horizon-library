<article class="reading-guide">
    <header class="reading-guide-intro">
        <span class="eyebrow">Materi belajar perpustakaan</span>
        <h2>Belajar Database PostgreSQL</h2>
        <p>Panduan ringkas orisinal untuk mengenal basis data relasional dan SQL di PostgreSQL. Materi ini bukan salinan dari buku cetak dengan judul yang sama.</p>
    </header>

    <nav class="reading-guide-toc" aria-label="Daftar isi">
        <a href="#relasional">1. Model relasional</a>
        <a href="#struktur">2. Membuat struktur data</a>
        <a href="#query">3. Membaca dan mengubah data</a>
        <a href="#gabung">4. Relasi dan ringkasan</a>
        <a href="#transaksi">5. Transaksi dan latihan</a>
    </nav>

    <section id="relasional">
        <h2>1. Model relasional</h2>
        <p>Basis data relasional menyimpan informasi dalam tabel. Baris mewakili satu catatan, sedangkan kolom mewakili sifat catatan tersebut. Contohnya, tabel <code>buku</code> dapat memiliki kolom <code>id_buku</code>, <code>judul</code>, dan <code>stok</code>.</p>
        <p>Kunci utama (<em>primary key</em>) membedakan setiap baris. Kunci asing (<em>foreign key</em>) menghubungkan baris pada tabel berbeda, misalnya buku dengan kategori. Relasi ini membantu menghindari penulisan ulang informasi yang sama.</p>
    </section>

    <section id="struktur">
        <h2>2. Membuat struktur data</h2>
        <p>Berikan tipe data yang sesuai dan batasi nilai yang tidak masuk akal. Contoh berikut membuat tabel sederhana dengan stok yang tidak boleh negatif.</p>
        <pre><code>CREATE TABLE buku (
    id_buku BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    judul TEXT NOT NULL,
    stok INTEGER NOT NULL DEFAULT 0 CHECK (stok &gt;= 0)
);</code></pre>
        <p>Gunakan <code>NOT NULL</code> untuk nilai wajib dan <code>UNIQUE</code> untuk nilai yang tidak boleh berulang, seperti kode inventaris. Rancang tabel berdasarkan kebutuhan penggunaan, bukan sekadar menambahkan kolom sebanyak mungkin.</p>
    </section>

    <section id="query">
        <h2>3. Membaca dan mengubah data</h2>
        <p>Perintah <code>SELECT</code> mengambil data. Pilih kolom yang diperlukan, lalu gunakan <code>WHERE</code> untuk menyaring baris dan <code>ORDER BY</code> untuk mengatur urutan.</p>
        <pre><code>SELECT judul, stok
FROM buku
WHERE stok &gt; 0
ORDER BY judul;</code></pre>
        <p>Perintah <code>INSERT</code> menambah catatan, <code>UPDATE</code> mengubahnya, dan <code>DELETE</code> menghapusnya. Pada perubahan data, selalu periksa kondisi <code>WHERE</code> terlebih dahulu agar tidak mengubah seluruh tabel tanpa sengaja.</p>
        <pre><code>UPDATE buku
SET stok = stok - 1
WHERE id_buku = 10
  AND stok &gt; 0;</code></pre>
    </section>

    <section id="gabung">
        <h2>4. Relasi dan ringkasan</h2>
        <p><code>JOIN</code> menggabungkan data dari tabel yang berhubungan. Hubungkan kunci asing ke kunci utama untuk menampilkan informasi kategori bersama judul buku.</p>
        <pre><code>SELECT buku.judul, kategori.nama
FROM buku
JOIN kategori ON kategori.id_kategori = buku.id_kategori;</code></pre>
        <p>Fungsi seperti <code>COUNT</code>, <code>SUM</code>, dan <code>AVG</code> membuat ringkasan. Gabungkan dengan <code>GROUP BY</code> untuk mendapatkan jumlah buku per kategori. Gunakan <code>HAVING</code> untuk menyaring hasil setelah pengelompokan.</p>
    </section>

    <section id="transaksi">
        <h2>5. Transaksi dan latihan</h2>
        <p>Transaksi mengelompokkan beberapa perubahan agar berhasil seluruhnya atau dibatalkan seluruhnya. Ini penting saat peminjaman harus membuat catatan transaksi sekaligus mengurangi stok.</p>
        <pre><code>BEGIN;

UPDATE buku
SET stok = stok - 1
WHERE id_buku = 10 AND stok &gt; 0;

INSERT INTO peminjaman (id_buku, status)
VALUES (10, 'dipinjam');

COMMIT;</code></pre>
        <p>Dalam aplikasi nyata, pastikan stok memang berhasil dikurangi sebelum menyimpan transaksi; jika tidak, lakukan <code>ROLLBACK</code>. Latihan: buat tabel kategori, hubungkan dengan buku, masukkan beberapa data, lalu tampilkan jumlah buku per kategori.</p>
    </section>
</article>
