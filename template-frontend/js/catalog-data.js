window.FJB_STORAGE_KEY = "fjb_itenas_saved_ids";

window.FJB_SUBCATEGORIES = {
  "Semua": [],
  "Elektronik": ["Kamera", "Laptop", "Aksesoris"],
  "Buku / Diktat": ["Buku Kuliah", "Diktat & Modul"],
  "Kos": ["Meja & Kursi", "Perlengkapan"],
  "Jasa Kampus": ["Print & Jilid", "Desain Grafis"],
  "Fesyen": ["Jaket", "Overshirt"]
};

window.FJB_ICONS = {
  camera: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2v11Z" stroke="var(--color-ink-2)" stroke-width="1.6" stroke-linejoin="round"/><circle cx="12" cy="13" r="4" stroke="var(--color-accent)" stroke-width="1.8"/></svg>`,
  jacket: `<svg viewBox="0 0 280 220" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M98 22c14 14 70 14 84 0l26 8 44 48-34 30-26-26v116H88V82l-26 26-34-30 44-48 26-8Z" fill="var(--color-shirt-olive)"/><path d="M140 34v164" stroke="var(--color-shirt-stitch)" stroke-width="2" stroke-dasharray="6 5"/><rect x="98" y="92" width="32" height="36" rx="3" stroke="var(--color-shirt-stitch)" stroke-width="1.6"/><rect x="150" y="92" width="32" height="36" rx="3" stroke="var(--color-shirt-stitch)" stroke-width="1.6"/></svg>`,
  book: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="var(--color-muted)" stroke-width="1.6"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z" stroke="var(--color-ink-2)" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 7h7M9 11h5" stroke="var(--color-accent)" stroke-width="1.6" stroke-linecap="round"/></svg>`,
  laptop: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="4" width="18" height="12" rx="2" stroke="var(--color-ink-2)" stroke-width="1.6"/><path d="M2 20h20M7 16l-1 4M17 16l1 4" stroke="var(--color-accent)" stroke-width="1.6" stroke-linecap="round"/></svg>`,
  calc: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="4" y="2" width="16" height="20" rx="2" stroke="var(--color-ink-2)" stroke-width="1.6"/><rect x="7" y="5" width="10" height="4" rx="1" stroke="var(--color-accent)" stroke-width="1.6"/><circle cx="9" cy="14" r="1" fill="var(--color-muted)"/><circle cx="15" cy="14" r="1" fill="var(--color-accent)"/><circle cx="9" cy="18" r="1" fill="var(--color-muted)"/><circle cx="15" cy="18" r="1" fill="var(--color-muted)"/></svg>`,
  desk: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="7" width="18" height="4" rx="1" stroke="var(--color-ink-2)" stroke-width="1.6"/><path d="M6 11l-2 9M18 11l2 9M9 14h6" stroke="var(--color-accent)" stroke-width="1.6" stroke-linecap="round"/></svg>`,
  mouse: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="6" y="3" width="12" height="18" rx="6" stroke="var(--color-ink-2)" stroke-width="1.6"/><path d="M12 7v4" stroke="var(--color-accent)" stroke-width="1.8" stroke-linecap="round"/></svg>`,
  print: `<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" stroke="var(--color-ink-2)" stroke-width="1.6"/><rect x="6" y="14" width="12" height="8" rx="1" stroke="var(--color-accent)" stroke-width="1.6"/></svg>`,
  hoodie: `<svg viewBox="0 0 280 220" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M96 26c14 14 74 14 88 0l26 8 42 46-32 28-24-24v114H84V84L60 108 28 80l42-46 26-8Z" fill="var(--color-ink-2)"/><path d="M140 38v160" stroke="var(--color-shirt-stitch)" stroke-width="2"/></svg>`
};

window.FJB_PRODUCTS = [
  {
    id: "jaket-olive",
    title: "Jaket Overshirt Katun Ripstop Warna Olive",
    price: 235000,
    category: "Fesyen",
    subcategory: "Overshirt",
    condition: "Baru",
    status: "Tersedia",
    seller: "Kirana Safitri",
    dept: "Mahasiswa Informatika",
    zone: "24. Cafetaria",
    postedOrder: 1,
    icon: "jacket",
    href: "./detail-barang.html"
  },
  {
    id: "sony-a6000",
    title: "Kamera Mirrorless Sony A6000 Kit 16-50mm",
    price: 5200000,
    category: "Elektronik",
    subcategory: "Kamera",
    condition: "Seperti Baru",
    status: "Tersedia",
    seller: "Fajar Nugroho",
    dept: "Mahasiswa Informatika",
    zone: "9. UPT - Perpustakaan, Ruang Kuliah Umum (Sekitar Kandang Gajah)",
    postedOrder: 2,
    icon: "camera",
    href: "./detail-barang.html"
  },
  {
    id: "jaket-hmif",
    title: "Jaket Himpunan HMIF Itenas Size L",
    price: 185000,
    category: "Fesyen",
    subcategory: "Jaket",
    condition: "Seperti Baru",
    status: "Booking COD",
    seller: "Alya Putri",
    dept: "Mahasiswa Informatika",
    zone: "22. Student Center",
    postedOrder: 3,
    icon: "hoodie",
    href: "./detail-barang.html"
  },
  {
    id: "kalkulus-purcell",
    title: "Buku Kalkulus Purcell Edisi 9 Jilid 1 & 2",
    price: 85000,
    category: "Buku / Diktat",
    subcategory: "Buku Kuliah",
    condition: "Bekas",
    status: "Tersedia",
    seller: "Raka Pratama",
    dept: "Mahasiswa Teknik Sipil",
    zone: "23. Masjid Itenas",
    postedOrder: 4,
    icon: "book",
    href: "./detail-barang.html"
  },
  {
    id: "thinkpad-t480",
    title: "Laptop Lenovo ThinkPad T480 i5 RAM 16GB",
    price: 4350000,
    category: "Elektronik",
    subcategory: "Laptop",
    condition: "Bekas",
    status: "Tersedia",
    seller: "Bima Sakti",
    dept: "Mahasiswa Teknik Elektro",
    zone: "24. Cafetaria",
    postedOrder: 5,
    icon: "laptop",
    href: "./detail-barang.html"
  },
  {
    id: "casio-991ex",
    title: "Kalkulator Scientific Casio fx-991EX",
    price: 265000,
    category: "Elektronik",
    subcategory: "Aksesoris",
    condition: "Seperti Baru",
    status: "Tersedia",
    seller: "Nadia Salsabila",
    dept: "Mahasiswa Teknik Industri",
    zone: "24. Cafetaria",
    postedOrder: 6,
    icon: "calc",
    href: "./detail-barang.html"
  },
  {
    id: "meja-lipat",
    title: "Meja Belajar Lipat Kost Kayu Minimalis",
    price: 110000,
    category: "Kos",
    subcategory: "Meja & Kursi",
    condition: "Bekas",
    status: "Tersedia",
    seller: "Dina Kartika",
    dept: "Mahasiswa Arsitektur",
    zone: "Lap. Basket & Futsal (sekitar Tribun)",
    postedOrder: 7,
    icon: "desk",
    href: "./detail-barang.html"
  },
  {
    id: "logitech-m331",
    title: "Mouse Wireless Logitech M331 Silent",
    price: 145000,
    category: "Elektronik",
    subcategory: "Aksesoris",
    condition: "Bekas",
    status: "Terjual",
    seller: "Dimas Arya",
    dept: "Mahasiswa Teknik Mesin",
    zone: "9. UPT - Perpustakaan, Ruang Kuliah Umum (Sekitar Kandang Gajah)",
    postedOrder: 8,
    icon: "mouse",
    href: "./detail-barang.html"
  },
  {
    id: "jasa-print",
    title: "Jasa Print & Jilid Laporan TA Express",
    price: 25000,
    category: "Jasa Kampus",
    subcategory: "Print & Jilid",
    condition: "Baru",
    status: "Tersedia",
    seller: "Koperasi Mhs Itenas",
    dept: "Unit Usaha Kampus",
    zone: "22. Student Center",
    postedOrder: 9,
    icon: "print",
    href: "./detail-barang.html"
  },
  {
    id: "diktat-statistika",
    title: "Diktat & Modul Statistika Teknik Lengkap",
    price: 45000,
    category: "Buku / Diktat",
    subcategory: "Diktat & Modul",
    condition: "Bekas",
    status: "Tersedia",
    seller: "Siti Rahma",
    dept: "Mahasiswa Teknik Industri",
    zone: "9. UPT - Perpustakaan, Ruang Kuliah Umum (Sekitar Kandang Gajah)",
    postedOrder: 10,
    icon: "book",
    href: "./detail-barang.html"
  }
];

window.fjbFormatRp = function (num) {
  return "Rp" + Number(num).toLocaleString("id-ID");
};

window.fjbGetSavedIds = function () {
  try {
    const raw = localStorage.getItem(window.FJB_STORAGE_KEY);
    if (!raw) return ["jaket-olive", "sony-a6000"];
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : [];
  } catch {
    return ["jaket-olive", "sony-a6000"];
  }
};

window.fjbSaveIds = function (ids) {
  try {
    localStorage.setItem(window.FJB_STORAGE_KEY, JSON.stringify(ids));
  } catch {
    /* ignore storage error in private mode */
  }
};

window.fjbToggleSaved = function (id) {
  const current = window.fjbGetSavedIds();
  const exists = current.includes(id);
  const next = exists ? current.filter((x) => x !== id) : [...current, id];
  window.fjbSaveIds(next);
  return !exists;
};
