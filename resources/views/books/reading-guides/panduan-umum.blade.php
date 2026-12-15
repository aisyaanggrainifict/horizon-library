<article class="reading-guide">
    <header class="reading-guide-intro">
        <span class="eyebrow">Bacaan pendamping orisinal · bukan teks lengkap buku</span>
        <h2>{{ $book->judul }}</h2>
        <p>Disusun sebagai bahan belajar pendamping untuk koleksi ini. Teks berikut adalah materi orisinal perpustakaan, bukan transkripsi atau ringkasan yang mengaku mewakili isi buku terbitan.</p>
        <p><strong>Penulis katalog:</strong> {{ $book->penulis }} · <strong>Kategori:</strong> {{ $book->category?->nama_category ?? 'Umum' }}</p>
    </header>

    @if ($book->deskripsi && ! str_starts_with(strtolower($book->deskripsi), 'data contoh'))
        <section>
            <h2>Informasi katalog</h2>
            <p>{{ $book->deskripsi }}</p>
        </section>
    @endif

    <nav class="reading-guide-toc" aria-label="Daftar isi panduan baca">
        <a href="#tujuan">1. Menetapkan tujuan membaca</a>
        <a href="#membaca">2. Membaca secara aktif</a>
        <a href="#catatan">3. Membuat catatan yang berguna</a>
        <a href="#memeriksa">4. Memeriksa pemahaman</a>
        <a href="#praktik">5. Latihan dan refleksi</a>
    </nav>

    <section id="tujuan">
        <h2>1. Menetapkan tujuan membaca</h2>
        <p>Sebelum mulai, tuliskan satu pertanyaan yang ingin kamu jawab dari bacaan terkait <strong>{{ $book->judul }}</strong>. Tujuan yang spesifik membantu memilih bagian penting dan membuat kegiatan membaca lebih terarah. Contohnya: “Gagasan apa yang paling berguna untuk tugas atau pekerjaan saya?”</p>
        <p>Lihat judul, nama penulis, kategori, dan informasi katalog untuk memperkirakan bidang bahasannya. Bedakan informasi yang benar-benar tercantum dari dugaan pribadi. Jika koleksi fisik sedang tersedia, kamu dapat meminjamnya untuk memeriksa isi buku aslinya.</p>
    </section>

    <section id="membaca">
        <h2>2. Membaca secara aktif</h2>
        <p>Bagi waktu membaca menjadi sesi singkat. Pada setiap sesi, cari satu gagasan utama, istilah penting, dan contoh yang membantu menjelaskan gagasan tersebut. Hubungkan konsep baru dengan pengetahuan atau pengalaman yang sudah kamu miliki.</p>
        <ul>
            <li>Berhenti sejenak setelah satu bagian untuk mengingat kembali inti bacaan tanpa melihat halaman.</li>
            <li>Tandai istilah yang belum dipahami dan cari definisinya dari sumber tepercaya.</li>
            <li>Periksa apakah contoh benar-benar mendukung gagasan yang sedang dibahas.</li>
            <li>Catat pertanyaan yang belum terjawab agar dapat ditelusuri kemudian.</li>
        </ul>
        <p>Jika sebuah klaim penting, catat halaman dan edisi sumber saat membaca buku aslinya. Kebiasaan ini membantu memeriksa kembali konteks dan membuat kutipan dengan benar.</p>
    </section>

    <section id="catatan">
        <h2>3. Membuat catatan yang berguna</h2>
        <p>Catatan belajar yang baik tidak perlu menyalin paragraf panjang. Gunakan kata-katamu sendiri untuk merekam gagasan, alasan, contoh, dan pertanyaan. Tabel sederhana berikut dapat dipakai untuk setiap topik.</p>
        <div class="table-scroll">
            <table class="data-table">
                <thead><tr><th>Gagasan</th><th>Bukti atau contoh</th><th>Pertanyaan saya</th></tr></thead>
                <tbody>
                    <tr><td>Apa inti konsepnya?</td><td>Contoh atau data dari bacaan</td><td>Apa yang masih belum jelas?</td></tr>
                    <tr><td>Bagaimana konsep ini digunakan?</td><td>Situasi yang relevan</td><td>Apakah ada pengecualian?</td></tr>
                </tbody>
            </table>
        </div>
        <p>Tambahkan nomor halaman dari buku yang benar-benar sedang dibaca. Jangan menganggap panduan pendamping ini sebagai kutipan atau isi resmi buku.</p>
    </section>

    <section id="memeriksa">
        <h2>4. Memeriksa pemahaman</h2>
        <p>Setelah satu sesi, coba jelaskan kembali topiknya seolah-olah kamu sedang membantu teman. Jika penjelasan tersendat, kembali ke bagian yang relevan dan temukan istilah atau langkah yang belum dipahami.</p>
        <ol>
            <li>Apa satu hal baru yang saya pelajari?</li>
            <li>Bagian mana yang mendukung kesimpulan saya?</li>
            <li>Apakah ada pendapat berbeda atau keterbatasan informasi?</li>
            <li>Bagaimana saya dapat menguji gagasan ini dengan contoh lain?</li>
        </ol>
        <p>Periksa jawaban dengan bacaan aslinya. Diskusikan perbedaan interpretasi dengan teman atau pengajar, dan perbarui catatan jika menemukan bukti baru.</p>
    </section>

    <section id="praktik">
        <h2>5. Latihan dan refleksi</h2>
        <p>Pilih satu konsep dari buku yang kamu pinjam atau sumber resmi yang tersedia. Buat contoh kecil yang menerapkan konsep tersebut, jelaskan langkah-langkahnya, lalu minta orang lain memeriksa apakah penjelasanmu mudah diikuti.</p>
        <p>Di akhir sesi, tuliskan ringkasan tiga kalimat dengan kata-katamu sendiri: gagasan utama, bukti atau contoh, dan satu pertanyaan lanjutan. Simpan catatan beserta identitas sumber agar kamu dapat kembali ke informasi yang tepat.</p>
        <p>Gunakan halaman ini sebagai pendamping belajar. Untuk membaca teks lengkap, gunakan buku fisik yang dipinjam atau versi digital resmi yang memang tersedia dan diizinkan penerbit atau penulis.</p>
    </section>
</article>
