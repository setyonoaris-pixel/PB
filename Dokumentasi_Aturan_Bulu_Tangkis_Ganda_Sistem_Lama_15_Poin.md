# 🏸 Dokumentasi Sistem: Aturan Permainan Bulu Tangkis Ganda Versi Lama (Sistem 15 Poin Serve-Scoring)

## 1. Ringkasan Sistem

Sistem ini adalah aturan resmi bulu tangkis ganda yang berlaku sebelum tahun 2006. Ciri utamanya: hanya pihak yang melakukan servis yang bisa memperoleh poin, dan setiap pihak dalam ganda memiliki dua kesempatan servis per giliran.

| Komponen | Ketentuan |
|----------|-----------|
| Jumlah poin per game | 15 poin |
| Format pertandingan | Best of 3 (tiga game dua kemenangan) |
| Perolehan poin | Hanya oleh pihak yang melakukan servis |
| Kesempatan servis | 2 per pihak (kecuali servis pertama di awal game) |
| Setting 13-13 | Lebih dulu mencapai 5 poin tambahan (total 18) |
| Setting 14-14 | Lebih dulu mencapai 3 poin tambahan (total 17) |
| Area servis | Lapangan servis kanan/kiri bergantian |
| Penerima servis | Berdiri di lapangan servis diagonal berlawanan |

## 2. Penjelasan Detail Setiap Aturan

### 2.1 Sistem Poin

Pertandingan dimainkan dalam 3 game, pihak yang menang 2 game pertama menjadi pemenang.

Hanya pihak yang melakukan servis yang dapat menambah poin. Jika pihak yang servis kalah rally, mereka kehilangan hak servis, dan lawan tidak mendapat poin.

Pihak yang menerima servis hanya bisa memperoleh poin setelah mereka memegang hak servis dan memenangkan rally.

**Implikasi:** Skor bisa tetap sama dalam beberapa rally berturut-turut jika pihak yang servis terus kalah rally (terjadi pergantian servis tanpa poin).

### 2.2 Dua Kesempatan Servis

Dalam ganda, setiap pihak memiliki dua kesempatan servis per giliran.

**Alur:**

Pemain A1 melakukan servis.
- Jika A1 kalah rally → hak servis berpindah ke pasangannya, A2 (kesempatan kedua).
- Jika A2 juga kalah rally → hak servis berpindah ke lawan (B).

**Pengecualian:** Pada servis pertama di awal game, hanya ada satu kesempatan (pihak yang servis pertama tidak mendapat kesempatan kedua sebelum lawan mendapat giliran).

### 2.3 Aturan Setting

**Skor 13-13:** Pihak yang lebih dulu mencapai 13 poin dapat memilih setting → game diperpanjang, pihak yang lebih dulu mencapai 5 poin tambahan (total 18) menang. Jika tidak setting → tetap 15 poin menang.

**Skor 14-14:** Pihak yang lebih dulu mencapai 14 poin dapat memilih setting → pihak yang lebih dulu mencapai 3 poin tambahan (total 17) menang.

Keputusan setting diambil saat skor mencapai angka tersebut, sebelum servis berikutnya dilakukan.

### 2.4 Posisi Servis dan Penerimaan

- Pihak yang servis melakukan servis dari lapangan servis kanan pada servis pertama atau ketika skor pihak yang servis **genap**; dari kiri ketika skor pihak yang servis **ganjil**.
- Setelah memperoleh poin, posisi servis bergantian kiri dan kanan.
- Penerima servis berdiri di lapangan servis diagonal berlawanan.
- Setelah servis dikembalikan, kedua pihak bebas memukul shuttlecock di area mana pun di lapangan sendiri.

**Catatan penting:** Dalam ganda, posisi pemain (kiri/kanan) menentukan siapa yang menerima servis. Pergantian posisi terjadi setelah pihak yang servis memperoleh poin.

## 3. Workflow / Alur Kerja Sistem

### 3.1 Diagram Alur Utama (Flowchart Teks)

```
[MULAI GAME]
     │
     ▼
Tentukan pihak yang servis pertama (undian)
     │
     ▼
Servis pertama: HANYA 1 kesempatan servis
     │
     ▼
┌─────────────────────────────────────────┐
│           LOOP RALLY                    │
│                                         │
│  Pihak yang servis melakukan servis     │
│           │                             │
│           ▼                             │
│  Rally berlangsung                      │
│           │                             │
│     ┌─────┴─────┐                       │
│     ▼           ▼                       │
│  Servis       Servis                   │
│  menang       kalah                    │
│     │           │                       │
│     ▼           ▼                       │
│  Poin +1    Cek kesempatan servis      │
│  (servis    │                           │
│  tetap)     ├─ Masih ada kesempatan?    │
│     │       │   Ya → pasangan servis    │
│     │       │   Tidak → lawan servis    │
│     │       │                           │
│     ▼       ▼                           │
│  Cek skor mencapai 15?                  │
│     │                                   │
│     ├─ Ya → GAME SELESAI                │
│     └─ Tidak → ulangi loop              │
└─────────────────────────────────────────┘
```

### 3.2 Workflow Operasional (Langkah demi Langkah)

**Langkah 1 — Persiapan Game**

- Tentukan pihak yang servis pertama melalui undian.
- Tentukan posisi awal pemain (kiri/kanan) sesuai strategi tim.
- Pihak yang servis pertama hanya memiliki 1 kesempatan servis.

**Langkah 2 — Pelaksanaan Servis**

- Pemain yang berhak servis berdiri di lapangan servis (kanan pada servis pertama / skor genap).
- Penerima servis berdiri di lapangan diagonal berlawanan.
- Servis dilakukan; rally dimulai.

**Langkah 3 — Penentuan Hasil Rally**

Jika pihak yang servis menang rally:
- Poin bertambah 1 untuk pihak yang servis.
- Pihak yang servis tetap memegang hak servis.
- Posisi servis bergantian (kanan ↔ kiri).
- Lanjut ke Langkah 4 (cek skor).

Jika pihak yang servis kalah rally:
- Tidak ada poin diberikan.
- Cek kesempatan servis:
  - Jika masih ada kesempatan kedua → pasangan melakukan servis.
  - Jika tidak → hak servis berpindah ke lawan (lawan mendapat 2 kesempatan servis).
- Lanjut ke Langkah 4 (cek skor).

**Langkah 4 — Cek Skor dan Setting**

- Jika skor mencapai 13-13 → pihak yang lebih dulu mencapai 13 memilih setting atau tidak.
- Jika skor mencapai 14-14 → pihak yang lebih dulu mencapai 14 memilih setting atau tidak.
- Jika skor mencapai 15 (tanpa setting) → game selesai.
- Jika setting aktif → game berlanjut hingga poin target tercapai (18 atau 17).

**Langkah 5 — Akhir Game dan Pertandingan**

- Game dinyatakan selesai saat salah satu pihak mencapai target poin.
- Catat pemenang game.
- Jika salah satu pihak telah menang 2 game → pertandingan selesai.
- Jika belum → lanjut ke game berikutnya, pihak yang menang game sebelumnya melakukan servis pertama di game baru.

## 4. Tabel Keputusan Cepat

| Situasi | Aksi |
|---------|------|
| Servis menang rally | +1 poin, servis tetap, posisi bergantian |
| Servis kalah, kesempatan ke-1 | Pasangan servis (kesempatan ke-2) |
| Servis kalah, kesempatan ke-2 | Lawan mendapat hak servis (2 kesempatan) |
| Skor 13-13 | Pihak pertama capai 13 pilih setting (target +5) |
| Skor 14-14 | Pihak pertama capai 14 pilih setting (target +3) |
| Skor 15 (tanpa setting) | Game selesai |
| Skor 18 (setting 13-13) | Game selesai |
| Skor 17 (setting 14-14) | Game selesai |

## 5. Contoh Simulasi Pertandingan

**Skenario:** Tim A (A1, A2) vs Tim B (B1, B2). Tim A servis pertama.

| Rally | Servis | Hasil | Skor | Keterangan |
|-------|--------|-------|------|------------|
| 1 | A1 | A menang | A 1-0 | A tetap servis, posisi bergantian |
| 2 | A1 | A menang | A 2-0 | A tetap servis |
| 3 | A1 | A kalah | A 2-0 | Kesempatan ke-1 habis → A2 servis |
| 4 | A2 | A kalah | A 2-0 | Kesempatan ke-2 habis → B servis |
| 5 | B1 | B menang | A 2-1 | B tetap servis |
| 6 | B1 | B kalah | A 2-1 | Kesempatan ke-1 habis → B2 servis |
| 7 | B2 | B menang | A 2-3 | B tetap servis, posisi bergantian |
| ... | ... | ... | ... | ... |

**Catatan:**
- Perhatikan bahwa pada rally 3–4, skor tidak berubah meskipun terjadi dua kali pergantian servis. Ini adalah ciri utama sistem 15 poin: hanya pihak yang servis yang bisa mencetak poin.
- Pada rally 7, B2 servis dan B menang rally, sehingga B memperoleh poin (skor berubah dari A 2-1 menjadi A 2-3).
