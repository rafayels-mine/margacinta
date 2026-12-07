/*
 * Uji end-to-end (browser sungguhan) untuk modul Tahap 4.
 *
 * PERSIAPAN (memakai database terpisah agar data asli aman):
 *   1. mysql -uroot -e "CREATE DATABASE desamarga_e2e CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
 *   2. salin .env menjadi .env.e2e, lalu ubah DB_DATABASE=desamarga_e2e dan APP_DEBUG=true
 *   3. APP_ENV=e2e php artisan migrate --seed --force
 *   4. APP_ENV=e2e php artisan serve --port=8099      (biarkan berjalan)
 *   5. npm install            (puppeteer-core ada di devDependencies)
 *   6. node tests/e2e/run.js
 * Variabel opsional: E2E_BASE (default http://127.0.0.1:8099), CHROME_PATH.
 * Catatan: klik memakai klik DOM karena mouse Puppeteer tidak andal setelah beberapa navigasi.
 */
const puppeteer = require('puppeteer-core');
const BASE = process.env.E2E_BASE || 'http://127.0.0.1:8099';
const CHROME = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const hasil = [];
const galatJs = [];

const catat = (nama, ok, info = '') => { hasil.push({ nama, ok, info }); console.log((ok ? 'PASS ' : 'FAIL ') + nama + (info ? ' — ' + info : '')); };
const langkah = async (nama, fn) => { try { const r = await fn(); catat(nama, true, r || ''); } catch (e) { catat(nama, false, String(e.message).split('\n')[0]); } };
const tunggu = (ms) => new Promise(r => setTimeout(r, ms));

async function halaman(browser, w = 1366, h = 900) {
  const ctx = await browser.createBrowserContext();
  const page = await ctx.newPage();
  await page.setViewport({ width: w, height: h });
  page.on('pageerror', e => galatJs.push('pageerror @' + page.url().replace(BASE, '') + ': ' + e.message + ' | ' + String(e.stack || '').split(String.fromCharCode(10)).slice(0,3).join(' / ')));
  page.on('console', m => { if (m.type() === 'error' && !/favicon/.test(m.text())) galatJs.push('console @' + page.url().replace(BASE, '') + ': ' + m.text() + ' ' + (m.location().url||'').replace(BASE,'')); });
  page.on('response', r => { if (r.status() >= 400 && r.status() !== 403 && !/favicon/.test(r.url()) || r.status() >= 500) galatJs.push('HTTP ' + r.status() + ' ' + r.url()); });
  return page;
}

async function jsKlik(page, sel) { await page.waitForSelector(sel, { timeout: 8000 }); await page.$eval(sel, e => { e.scrollIntoView({ block: 'center' }); e.click(); }); }
async function ganti(page, sel, teks) { await page.waitForSelector(sel, { timeout: 8000 }); await page.focus(sel); await page.keyboard.down('Control'); await page.keyboard.press('KeyA'); await page.keyboard.up('Control'); await page.keyboard.type(teks); }
async function klikTeks(page, teks, sel = 'button,a') {
  const ok = await page.evaluate((teks, sel) => {
    const el = [...document.querySelectorAll(sel)].find(e => e.offsetParent !== null && e.textContent.replace(/\s+/g, ' ').trim().includes(teks));
    if (!el) return false; el.click(); return true;
  }, teks, sel);
  if (!ok) throw new Error('tombol/tautan tidak ditemukan: ' + teks);
}

async function adaTeks(page, teks, ms = 8000) {
  await page.waitForFunction(t => document.body.innerText.includes(t), { timeout: ms }, teks).catch(() => { throw new Error('teks tidak muncul: ' + teks); });
}

async function login(page, email) {
  await page.goto(BASE + '/login', { waitUntil: 'networkidle0' });
  await page.type('#f-email', email);
  await page.type('#f-password', 'password');
  await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), page.click('button[type=submit]')]);
}
async function masuk(browser, email, w = 1366, h = 900) {
  const ctx = await browser.createBrowserContext();
  const a = await ctx.newPage();
  await login(a, email);
  const b = await ctx.newPage();
  await b.setViewport({ width: w, height: h });
  b.on('pageerror', e => galatJs.push('pageerror @' + b.url().replace(BASE, '') + ': ' + e.message + ' | ' + String(e.stack || '').split(String.fromCharCode(10)).slice(0, 6).join(' / ')));
  b.on('console', m => { if (m.type() === 'error' && !/favicon|404/.test(m.text())) galatJs.push('console @' + b.url().replace(BASE, '') + ': ' + m.text()); });
  b.on('response', r => { if (r.status() >= 500) galatJs.push('HTTP ' + r.status() + ' ' + r.url()); });
  await a.close();
  return b;
}

(async () => {
  const browser = await puppeteer.launch({ executablePath: CHROME, headless: 'new', args: ['--no-sandbox'] });

  // ================= PEMILIK =================
  let p;
  await langkah('Login pemilik -> dashboard', async () => {
    p = await masuk(browser, 'pemilik@desamarga.test');
    await p.goto(BASE + '/dashboard', { waitUntil: 'networkidle0' });
    if (!p.url().endsWith('/dashboard')) throw new Error('url: ' + p.url());
    await adaTeks(p, 'Perkembangan Keuangan');
    const svg = await p.$('svg[role=img]');
    if (!svg) throw new Error('grafik tidak ada');
  });

  await langkah('Dashboard: tab grafik 30 Hari berpindah', async () => {
    await klikTeks(p, '30 Hari');
    await p.waitForFunction(() => { const s = [...document.querySelectorAll('figure svg[role=img]')].filter(e => e.getBoundingClientRect().width > 0); return s.length === 1 && /30 hari/.test(s[0].querySelector('title').textContent); }, { timeout: 5000 });
  });

  await langkah('Sidebar: grup Perhitungan dapat dibuka', async () => {
    await klikTeks(p, 'Perhitungan', 'aside button');
    await adaTeks(p, 'Analisis Keuntungan');
  });

  await langkah('Bahan baku: tambah lewat modal + input rupiah terformat', async () => {
    await p.goto(BASE + '/app/bahan-baku', { waitUntil: 'networkidle0' });
    await klikTeks(p, 'Tambah Bahan');
    await p.waitForSelector('#f-nama_bahan', { visible: true, timeout: 5000 });
    await p.type('#f-nama_bahan', 'E2E Tepung');
    await p.type('#f-satuan', 'kg');
    await p.type('#f-harga_beli', '12500');
    const tampil = await p.$eval('#f-harga_beli', e => e.value);
    if (tampil !== '12.500') throw new Error('format rupiah salah: ' + tampil);
    await klikTeks(p, 'Simpan', '#form-bahan ~ * button, button[form=form-bahan]');
    await adaTeks(p, 'Bahan baku tersimpan.');
    await p.waitForSelector('#f-nama_bahan', { hidden: true, timeout: 5000 });
    await adaTeks(p, 'E2E Tepung');
    return 'tersimpan Rp 12.500';
  });

  await langkah('Bahan baku: ubah mempertahankan nilai rupiah', async () => {
    await jsKlik(p, 'button[aria-label="Ubah E2E Tepung"]');
    await p.waitForSelector('#f-nama_bahan', { visible: true, timeout: 5000 });
    await tunggu(400);
    const v = await p.$eval('#f-harga_beli', e => e.value);
    if (v !== '12.500') throw new Error('nilai awal modal ubah: ' + v);
    await ganti(p, '#f-harga_beli', '15000');
    await klikTeks(p, 'Simpan', 'button[form=form-bahan]');
    await adaTeks(p, 'Bahan baku diperbarui.');
    await adaTeks(p, 'Rp 15.000');
  });

  await langkah('Bahan baku: validasi tampil bahasa Indonesia dan modal tetap terbuka', async () => {
    await klikTeks(p, 'Tambah Bahan');
    await p.waitForSelector('#f-nama_bahan', { visible: true });
    await klikTeks(p, 'Simpan', 'button[form=form-bahan]');
    await adaTeks(p, 'Nama bahan wajib diisi.');
    const terbuka = await p.$eval('#f-nama_bahan', e => e.offsetParent !== null);
    if (!terbuka) throw new Error('modal tertutup padahal validasi gagal');
    await p.keyboard.press('Escape');
    await p.waitForSelector('#f-nama_bahan', { hidden: true, timeout: 5000 });
  });

  await langkah('Bahan baku: hapus lewat dialog konfirmasi', async () => {
    await jsKlik(p, 'button[aria-label="Hapus E2E Tepung"]');
    await p.waitForSelector('[role=alertdialog]', { visible: true, timeout: 5000 });
    await adaTeks(p, 'Hapus data?');
    await klikTeks(p, 'Ya, hapus');
    await adaTeks(p, 'Bahan baku dihapus.');
    await p.waitForFunction(() => !document.body.innerText.includes('E2E Tepung'), { timeout: 5000 });
  });

  await langkah('Kalkulator HPP: hitung langsung + usulan + simpan', async () => {
    await p.goto(BASE + '/app/hpp', { waitUntil: 'networkidle0' });
    const val = await p.$eval('#f-id_produk', s => [...s.options].find(o => o.value).value);
    await p.select('#f-id_produk', val);
    await p.type('#jumlah_hasil', '10');
        await p.waitForFunction(() => document.querySelector('.text-4xl')?.textContent.includes('Rp') && !document.querySelector('.text-4xl').textContent.includes('—'), { timeout: 8000 });
    await klikTeks(p, 'Minta usulan sistem');
    await adaTeks(p, 'Usulan sistem');
    await tunggu(800);
    const hpp = await p.$eval('.text-4xl', e => e.textContent.trim());
    await klikTeks(p, 'Simpan HPP');
    await adaTeks(p, 'HPP tersimpan:');
    return 'HPP/unit ' + hpp;
  });

  await langkah('Simulasi margin: ubah target mengubah harga; guardrail', async () => {
    const id = await p.evaluate(() => [...document.querySelectorAll('a')].find(a => a.href.includes('/app/margin?hpp='))?.href);
    if (!id) throw new Error('tautan simulasi dari riwayat tidak ada');
    await p.goto(id, { waitUntil: 'networkidle0' });
    await p.waitForFunction(() => document.querySelector('#f-harga_akhir')?.value !== '', { timeout: 6000 });
    const awal = await p.$eval('#f-harga_akhir', e => e.value);
    await ganti(p, '#persen', '60');
    await p.waitForFunction(a => document.querySelector('#f-harga_akhir').value !== a, { timeout: 6000 }, awal);
    const baru = await p.$eval('#f-harga_akhir', e => e.value);
    await ganti(p, '#f-harga_akhir', '1');
    await adaTeks(p, 'Harga jual di bawah HPP');
    return `harga ${awal} -> ${baru}; peringatan muncul`;
  });

  await langkah('Simulasi margin: simpan rekomendasi lalu terima di halaman rekomendasi', async () => {
    await klikTeks(p, 'Simpan sebagai rekomendasi');
    await adaTeks(p, 'Rekomendasi dibuat');
    await p.goto(BASE + '/app/rekomendasi', { waitUntil: 'networkidle0' });
    await adaTeks(p, 'Terima dan terapkan');
    await klikTeks(p, 'Terima dan terapkan');
    await p.waitForSelector('[role=alertdialog]', { visible: true });
    await klikTeks(p, 'Ya, terapkan');
    await adaTeks(p, 'diperbarui menjadi');
  });

  await langkah('Pencatatan biaya: input suara -> konfirmasi -> simpan', async () => {
    await p.goto(BASE + '/app/biaya', { waitUntil: 'networkidle0' });
    await p.type('#teks', 'Beli gas 20 ribu');
    await klikTeks(p, 'Baca');
    await adaTeks(p, 'Periksa sebelum disimpan');
    const nominal = await p.evaluate(() => [...document.querySelectorAll('[role=dialog] input[inputmode=numeric]')].find(e => e.offsetParent)?.value);
    if (nominal !== '20.000') throw new Error('nominal hasil urai: ' + nominal);
    const kategoriKosong = await p.evaluate(() => { const s = [...document.querySelectorAll('[role=dialog] select')].find(e => e.offsetParent); return s && s.value === ''; });
    if (kategoriKosong) await p.evaluate(() => { const s = [...document.querySelectorAll('[role=dialog] select')].find(e => e.offsetParent); s.value = s.options[1].value; s.dispatchEvent(new Event('change', { bubbles: true })); });
    await klikTeks(p, 'Ya, simpan');
    await adaTeks(p, 'Tercatat:');
    return 'nominal 20.000 terbaca' + (kategoriKosong ? ' (kategori dipilih manual)' : '');
  });

  await langkah('Pembelian: tambah dan stok bahan naik', async () => {
    await p.goto(BASE + '/app/pembelian', { waitUntil: 'networkidle0' });
    await klikTeks(p, 'Catat Pembelian');
    await p.waitForSelector('#bb-bahan-0', { visible: true });
    const val = await p.$eval('#bb-bahan-0', s => [...s.options].find(o => o.value).value);
    await p.select('#bb-bahan-0', val);
    await p.waitForFunction(() => document.querySelector('#bb-harga-0').value !== '', { timeout: 5000 });
    await p.type('#bb-qty-0', '3');
    await tunggu(700);
    await klikTeks(p, 'Simpan pembelian', 'button[form=form-beli]');
    await adaTeks(p, 'tersimpan. Stok dan harga bahan diperbarui');
  });

  await langkah('Laporan keuangan tampil dengan grafik', async () => {
    await p.goto(BASE + '/app/laporan', { waitUntil: 'networkidle0' });
    await adaTeks(p, 'Arus kas bersih');
    if (!(await p.$('svg[role=img]'))) throw new Error('grafik laporan tidak ada');
  });

  await langkah('Produk: halaman memuat kartu produk dan editor BOM terbuka', async () => {
    await p.goto(BASE + '/app/produk', { waitUntil: 'networkidle0' });
    await klikTeks(p, 'BOM', 'button');
    await adaTeks(p, 'Komposisi Bahan (BOM)');
    await adaTeks(p, 'Estimasi biaya bahan per batch');
  });

  // ================= KASIR (desktop) =================
  let k;
  await langkah('Login kasir', async () => { k = await masuk(browser, 'kasir@desamarga.test'); });

  await langkah('Kasir: pilih gambar produk -> bayar tunai -> struk (desktop)', async () => {
    await k.goto(BASE + '/app/kasir', { waitUntil: 'networkidle0' });
    await k.waitForSelector('article[role=button]', { timeout: 6000 });
    await jsKlik(k, 'article[role=button]');
    await adaTeks(k, 'Subtotal');
    await klikTeks(k, 'Uang pas');
    await tunggu(500);
    await klikTeks(k, 'Simpan transaksi');
    await adaTeks(k, 'Transaksi berhasil');
    const nota = await k.evaluate(() => document.body.innerText.match(/NOTA-\d{8}-\d{4}/)?.[0]);
    if (!nota) throw new Error('nomor nota tidak tampil');
    await klikTeks(k, 'Transaksi baru');
    return nota;
  });

  await langkah('Kasir: tidak boleh membuka halaman pemilik', async () => {
    const r = await k.goto(BASE + '/app/hpp', { waitUntil: 'networkidle0' });
    if (r.status() !== 403) throw new Error('status ' + r.status());
  });

  // ================= KASIR (HP) =================
  let m;
  await langkah('Kasir di HP: bilah bawah -> lembar keranjang -> bayar', async () => {
    m = await masuk(browser, 'kasir@desamarga.test', 390, 844);
    await m.goto(BASE + '/app/kasir', { waitUntil: 'networkidle0' });
    await m.waitForSelector('article[role=button]');
    const overflow = await m.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
    if (overflow) throw new Error('halaman melebar melewati layar HP');
    await jsKlik(m, 'article[role=button]');
    await tunggu(600);
    await klikTeks(m, 'Keranjang (1)');
    await m.waitForFunction(() => [...document.querySelectorAll('[role=dialog]')].some(d => getComputedStyle(d).display !== 'none' && d.innerText.includes('Subtotal')), { timeout: 5000 });
    await klikTeks(m, 'Uang pas');
    await tunggu(500);
    await klikTeks(m, 'Simpan transaksi');
    await adaTeks(m, 'Transaksi berhasil');
  });

  await langkah('Dashboard dapat dibuka di HP tanpa overflow', async () => {
    const o = await masuk(browser, 'pemilik@desamarga.test', 390, 844);
    await o.goto(BASE + '/dashboard', { waitUntil: 'networkidle0' });
    const overflow = await o.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
    if (overflow) throw new Error('overflow horizontal di dashboard HP');
    await klikTeks(o, '', 'button[aria-label="Buka menu"]');
    await o.waitForSelector('#sidebar', { visible: true });
  });

  await browser.close();

  console.log('\n=== GALAT JS/HTTP ===');
  const unik = [...new Set(galatJs)];
  console.log(unik.length ? unik.join('\n') : '(tidak ada)');
  const gagal = hasil.filter(h => !h.ok).length;
  console.log(`\n${hasil.length - gagal}/${hasil.length} langkah lulus`);
  process.exit(gagal ? 1 : 0);
})();
