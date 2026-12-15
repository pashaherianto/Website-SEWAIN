// SEWAIN - interaksi sisi klien (vanilla JavaScript)
document.addEventListener('DOMContentLoaded', () => {
  const rupiah = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

  // 1. Filter katalog langsung saat mengetik (tanpa reload)
  const cari = document.getElementById('cariBarang');
  if (cari) cari.addEventListener('input', () => {
    const kata = cari.value.toLowerCase().trim();
    let tampil = 0;
    document.querySelectorAll('.item-barang').forEach(el => {
      const cocok = el.dataset.nama.includes(kata);
      el.classList.toggle('d-none', !cocok);
      if (cocok) tampil++;
    });
    document.getElementById('kosong').hidden = tampil > 0;
  });

  // 2. Cek ketersediaan unit lewat fetch (AJAX) + estimasi total biaya
  const form = document.getElementById('formCek');

  if (form) {
    const mulai = document.getElementById('mulai');
    const selesai = document.getElementById('selesai');
    const jumlah = document.getElementById('jumlah');
    const hasil = document.getElementById('hasilCek');
    const tombol = document.getElementById('btnTahan');
    const total = document.getElementById('total');
    const durasi = document.getElementById('durasi');

    let timer;
    let nomorPermintaan = 0;

    const tampil = (teks, kelas) => {
      hasil.className = 'alert py-2 mt-3 mb-2 small alert-' + kelas;
      hasil.textContent = teks;
    };

    const cek = async () => {
      const permintaan = ++nomorPermintaan;

      tombol.disabled = true;
      total.textContent = 'Rp 0';
      durasi.textContent = '';

      if (mulai.value) {
        selesai.min = mulai.value;
      }

      if (!mulai.value || !selesai.value) {
        return tampil(
          'Pilih tanggal untuk melihat unit yang tersedia.',
          'secondary'
        );
      }

      const jumlahDiminta = Number(jumlah.value);

      if (
        !Number.isInteger(jumlahDiminta) ||
        jumlahDiminta < 1
      ) {
        return tampil(
          'Jumlah unit minimal 1.',
          'danger'
        );
      }

      if (selesai.value < mulai.value) {
        return tampil(
          'Tanggal selesai tidak boleh sebelum tanggal mulai.',
          'danger'
        );
      }

      tampil('Memeriksa ketersediaan...', 'secondary');

      try {
        const parameter = new URLSearchParams({
          id: form.dataset.barang,
          mulai: mulai.value,
          selesai: selesai.value,
          jumlah: jumlahDiminta
        });

        const url = `${BASE_URL}api/cek-ketersediaan.php?${parameter}`;
        const respons = await fetch(url);

        if (!respons.ok) {
          throw new Error('Respons server tidak berhasil.');
        }

        const d = await respons.json();

        // Abaikan hasil permintaan lama jika pengguna sudah mengubah input.
        if (permintaan !== nomorPermintaan) return;

        if (!d.ok) {
          return tampil(d.pesan || 'Gagal memeriksa ketersediaan.', 'danger');
        }

        const stokKosong = Number(d.kosong);
        const hari = Number(d.hari);

        if (
          !Number.isFinite(stokKosong) ||
          !Number.isFinite(hari) ||
          stokKosong < 0 ||
          hari < 1
        ) {
          throw new Error('Data ketersediaan tidak valid.');
        }

        jumlah.max = stokKosong > 0 ? stokKosong : '';

        total.textContent = rupiah(
          hari * jumlahDiminta * Number(form.dataset.harga)
        );

        durasi.textContent = `${hari} hari Ã— ${jumlahDiminta} unit`;

        if (stokKosong === 0) {
          tampil(
            'Semua unit sudah terpakai pada tanggal itu. Coba tanggal lain.',
            'danger'
          );
        } else if (!d.cukup || jumlahDiminta > stokKosong) {
          tampil(
            `Hanya ${stokKosong} unit yang kosong. Kurangi jumlah atau ubah tanggal.`,
            'warning'
          );
        } else {
          tampil(
            `Tersedia ${stokKosong} unit pada tanggal tersebut.`,
            'success'
          );
          tombol.disabled = false;
        }

      } catch (e) {
        if (permintaan !== nomorPermintaan) return;

        tampil(
          'Gagal memeriksa ketersediaan. Coba lagi.',
          'danger'
        );
      }
    };

    [mulai, selesai, jumlah].forEach(el => {
      el.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(cek, 250);
      });
    });

    form.addEventListener('submit', e => {
      if (form.dataset.login === '0') {
        e.preventDefault();
        location.href = BASE_URL + 'login.php?kembali=' +
          encodeURIComponent(location.pathname + location.search);
      }
    });
  }

  // 3. Hitung mundur waktu penahanan (hold) unit
  const hm = document.getElementById('hitungMundur');
  if (hm) {
    let sisa = parseInt(hm.dataset.sisa, 10);
    const tick = () => {
      if (sisa <= 0) { location.reload(); return; }
      hm.textContent = String(Math.floor(sisa / 60)).padStart(2, '0') + ':' + String(sisa % 60).padStart(2, '0');
      sisa--;
    };
    tick(); setInterval(tick, 1000);
  }

  // 4. Ganti media utama (gambar/video) di halaman detail
  document.querySelectorAll('.thumb-media').forEach(b => b.addEventListener('click', () => {
    const box = document.getElementById('mediaUtama');
    box.innerHTML = b.dataset.jenis === 'video'
      ? `<video src="${b.dataset.src}" controls autoplay></video>`
      : `<img src="${b.dataset.src}" class="object-fit-cover" alt="">`;
  }));

  // 5. Validasi formulir Bootstrap + konfirmasi password
  document.querySelectorAll('.needs-validation').forEach(f => f.addEventListener('submit', e => {
    const p1 = f.querySelector('#password'), p2 = f.querySelector('#password2');
    if (p1 && p2) p2.setCustomValidity(p1.value === p2.value ? '' : 'Password tidak sama');
    if (!f.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
    f.classList.add('was-validated');
  }));

  // 6. Konfirmasi sebelum aksi penting (hapus, tolak, konfirmasi)
  document.querySelectorAll('[data-konfirmasi]').forEach(el =>
    el.addEventListener('click', e => { if (!confirm(el.dataset.konfirmasi)) e.preventDefault(); }));

  // 7. Pratinjau foto sebelum diunggah (penyedia)
  const input = document.getElementById('inputMedia');
  if (input) input.addEventListener('change', () => {
    const box = document.getElementById('previewMedia'); box.innerHTML = '';
    [...input.files].forEach(f => {
      if (f.type.startsWith('image/')) { const i = document.createElement('img'); i.src = URL.createObjectURL(f); i.width = 80; i.height = 60; i.className = 'rounded object-fit-cover'; box.appendChild(i); }
      else { const s = document.createElement('span'); s.className = 'badge text-bg-secondary align-self-center'; s.textContent = f.name; box.appendChild(s); }
    });
  });
});
