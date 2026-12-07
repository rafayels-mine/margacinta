/* DESAMARGA — perilaku UI global: toast, dialog konfirmasi, modal, status koneksi.
   Dimuat sebelum Alpine (defer) agar store siap pada saat `alpine:init`. */

document.addEventListener('alpine:init', () => {
  // ---------- Toast ----------
  Alpine.store('toast', {
    items: [],
    seq: 0,
    push(type, message, ms = 5000) {
      const id = ++this.seq;
      this.items.push({ id, type, message });
      if (ms > 0) setTimeout(() => this.remove(id), ms);
    },
    remove(id) { this.items = this.items.filter(t => t.id !== id); },
    success(m) { this.push('success', m); },
    error(m) { this.push('error', m, 8000); },
    warning(m) { this.push('warning', m, 7000); },
    info(m) { this.push('info', m); },
  });

  // ---------- Dialog konfirmasi (berbasis Promise) ----------
  Alpine.store('dialog', {
    open: false, title: '', message: '', confirmText: 'Ya, lanjutkan', cancelText: 'Batal', tone: 'danger', _resolve: null,
    confirm(opts = {}) {
      Object.assign(this, {
        title: 'Anda yakin?', message: '', confirmText: 'Ya, lanjutkan', cancelText: 'Batal', tone: 'danger',
      }, opts);
      this.open = true;
      return new Promise(resolve => { this._resolve = resolve; });
    },
    answer(value) {
      this.open = false;
      if (this._resolve) { this._resolve(value); this._resolve = null; }
    },
  });

  // ---------- Status koneksi (NFR-07) ----------
  Alpine.store('network', {
    online: navigator.onLine,
    init() {
      window.addEventListener('online', () => { this.online = true; Alpine.store('toast').success('Koneksi kembali tersambung.'); });
      window.addEventListener('offline', () => { this.online = false; });
    },
  });

  // ---------- Input rupiah: tampil "1.250.000", nilai yang dikirim angka murni ----------
  // Mode form biasa : hidden input name=...   Mode Livewire: model = nama properti ($wire.set); live = kirim langsung.
  Alpine.data('rupiah', (initial = '', model = null, live = false) => ({
    _t: null,
    raw: initial === null ? '' : String(initial),
    init() {
      if (!model) return;
      this.raw = String(this.$wire.get(model) ?? '');
      this.$wire.$watch(model, (v) => { const s = String(v ?? ''); if (s !== this.raw) this.raw = s; });
    },
    get display() {
      const digits = String(this.raw).replace(/[^\d]/g, '');
      return digits === '' ? '' : Number(digits).toLocaleString('id-ID');
    },
    set display(v) {
      this.raw = String(v).replace(/[^\d]/g, '');
      if (!model) return;
      // live: kirim ke server setelah jeda ketik singkat (mis. peringatan guardrail harus langsung muncul).
      if (live) { clearTimeout(this._t); this._t = setTimeout(() => this.$wire.set(model, this.raw, true), 300); }
      else this.$wire.set(model, this.raw, false);
    },
  }));
});

window.toast = (type, message) => window.Alpine && Alpine.store('toast').push(type, message);

// ---------- Form: konfirmasi sebelum kirim + cegah klik ganda ----------
// <form data-confirm="Hapus bahan ini?"> ; tambahkan data-confirm-title / data-confirm-text bila perlu.
document.addEventListener('submit', async (e) => {
  const form = e.target;
  if (!(form instanceof HTMLFormElement)) return;

  if (form.dataset.confirm && !form.dataset.confirmed) {
    e.preventDefault();
    const ok = await Alpine.store('dialog').confirm({
      title: form.dataset.confirmTitle || 'Anda yakin?',
      message: form.dataset.confirm,
      confirmText: form.dataset.confirmText || 'Ya, lanjutkan',
      tone: form.dataset.confirmTone || 'danger',
    });
    if (ok) { form.dataset.confirmed = '1'; form.requestSubmit(e.submitter || undefined); }
    return;
  }

  // Cegah kirim ganda pada jaringan lambat; tombol menampilkan spinner.
  form.querySelectorAll('[data-loading-btn]').forEach(btn => {
    btn.disabled = true;
    btn.setAttribute('aria-busy', 'true');
    btn.querySelector('[data-spinner]')?.classList.remove('hidden');
  });
});

// Halaman yang dibuka dari cache "back" jangan menyisakan tombol terkunci.
window.addEventListener('pageshow', (e) => {
  if (!e.persisted) return;
  document.querySelectorAll('form[data-confirmed]').forEach(f => delete f.dataset.confirmed);
  document.querySelectorAll('[data-loading-btn]').forEach(b => { b.disabled = false; b.removeAttribute('aria-busy'); b.querySelector('[data-spinner]')?.classList.add('hidden'); });
});

// ---------- Jembatan Livewire -> toast: $this->dispatch('toast', type: 'success', message: '...') ----------
window.addEventListener('toast', (e) => {
  const d = e.detail || {};
  if (window.Alpine && d.message) Alpine.store('toast').push(d.type || 'info', d.message, d.type === 'error' ? 8000 : 5000);
});

// ---------- Input suara (FR-10). Hasil hanya DIUSULKAN; pengguna wajib memeriksa & mengonfirmasi (BR-08) ----------
document.addEventListener('alpine:init', () => {
  Alpine.data('suara', () => ({
    mendengar: false,
    pesan: '',
    get didukung() { return !!(window.SpeechRecognition || window.webkitSpeechRecognition); },
    mulai() {
      const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
      if (!SR) { this.pesan = 'Peramban ini belum mendukung input suara. Ketik atau pilih ikon kategori.'; return; }
      const r = new SR();
      r.lang = 'id-ID';
      r.interimResults = false;
      r.maxAlternatives = 1;
      this.pesan = '';
      this.mendengar = true;
      r.onresult = (e) => { this.$wire.urai(e.results[0][0].transcript); };
      r.onerror = () => { this.pesan = 'Suara tidak terdengar jelas. Coba lagi atau ketik manual.'; };
      r.onend = () => { this.mendengar = false; };
      r.start();
    },
  }));
});
