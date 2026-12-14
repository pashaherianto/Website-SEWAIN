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
    const mulai = document.getElementById('mulai'), selesai = document.getElementById('selesai'), jumlah = document.getElementById('jumlah');
    const hasil = document.getElementById('hasilCek'), tombol = document.getElementById('btnTahan');
    let timer;
    const tampil = (teks, kelas) => { hasil.className = 'alert py-2 mt-3 mb-2 small alert-' + kelas; hasil.textContent = teks; };

    const cek = async () => {
      tombol.disabled = true;
      document.getElementById('total').textContent = 'Rp 0';
      document.getElementById('durasi').textContent = '';
      if (mulai.value) selesai.min = mulai.value;
      if (!mulai.value || !selesai.value) return tampil('Pilih tanggal untuk melihat unit yang tersedia.', 'secondary');
      tampil('Memeriksa ketersediaan...', 'secondary');
      try {
        const url = `${BASE_URL}api/cek-ketersediaan.php?id=${form.dataset.barang}&mulai=${mulai.value}&selesai=${selesai.value}&jumlah=${jumlah.value || 1}`;
        const d = await (await fetch(url)).json();
        if (!d.ok) return tampil(d.pesan, 'danger');
        jumlah.max = d.kosong;
        document.getElementById('total').textContent = rupiah(d.hari * jumlah.value * form.dataset.harga);
        document.getElementById('durasi').textContent = `${d.hari} hari × ${jumlah.value} unit`;
        if (d.kosong === 0) tampil('Semua unit sudah terpakai pada tanggal itu. Coba tanggal lain.', 'danger');
        else if (!d.cukup) tampil(`Hanya ${d.kosong} unit yang kosong. Kurangi jumlah atau ubah tanggal.`, 'warning');
        else { tampil(`Tersedia ${d.kosong} unit pada tanggal tersebut.`, 'success'); tombol.disabled = false; }
      } catch (e) { tampil('Gagal memeriksa ketersediaan. Coba lagi.', 'danger'); }
    };
    [mulai, selesai, jumlah].forEach(el => el.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(cek, 250); }));
    form.addEventListener('submit', e => { if (form.dataset.login === '0') { e.preventDefault(); location.href = BASE_URL + 'login.php?kembali=' + encodeURIComponent(location.pathname + location.search); } });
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
