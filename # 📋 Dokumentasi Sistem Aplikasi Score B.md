# 📋 Dokumentasi Sistem Aplikasi Score Bulu Tangkis

## 1. Overview Aplikasi

Aplikasi web berbasis **Laravel** untuk mencatat skor pertandingan bulu tangkis secara real-time, mendukung dua sistem penilaian (Rally Point & Sistem Lama), serta menampilkan informasi server dan posisi servis.

---

## 2. Ruang Lingkup Fitur

### 2.1 Fitur Utama
| No | Fitur | Deskripsi |
|----|-------|-----------|
| 1 | Pilih Sistem Skor | Rally Point (21 poin) / Sistem Lama (15 poin) |
| 2 | Input Pemain | Single (1v1) atau Ganda (2v2) |
| 3 | Live Scoring | Tambah poin per rally |
| 4 | Indikator Server | Menampilkan nama pemain yang servis |
| 5 | Indikator Posisi Servis | Kanan / Kiri (berdasarkan skor) |
| 6 | Riwayat & Hasil | Log rally, skor akhir, pemenang |

### 2.2 Di Luar Ruang Lingkup (v1)
- Login/multi-user
- Turnamen/bracket
- Statistik lanjutan (smash, error, dll)
- Live streaming / share link publik

---

## 3. Aturan Bisnis (Business Rules)

### 3.1 Sistem Rally Point (BWF)
- Poin diberikan ke pemenang rally (baik server maupun receiver).
- Game dimenangkan oleh pemain yang mencapai **21 poin**.
- Jika 20-20 → **deuce**, selisih 2 poin untuk menang (max 30).
- Menang 2 game → menang match (best of 3).
- **Server**: pemain yang memenangkan rally terakhir.
- **Posisi servis**:
  - Skor server **genap** → servis dari **kanan**
  - Skor server **ganjil** → servis dari **kiri**
- **Ganda**: 
  - Server di kanan → receiver di kanan (dari sisi server)
  - Server di kiri → receiver di kiri
  - Setelah menang rally, server berpindah posisi (kanan↔kiri) tapi tetap orang yang sama
  - Jika server kalah rally, servis pindah ke lawan, dan pemain lawan yang berada di posisi sesuai skor yang jadi server

### 3.2 Sistem Lama (Side-out / Classic)
- Hanya **server** yang bisa mencetak poin.
- Jika receiver menang rally → **servis pindah**, tidak ada poin.
- Game dimenangkan oleh pemain yang mencapai **15 poin**.
- **Posisi servis**:
  - Skor server **genap** → servis dari **kanan**
  - Skor server **ganjil** → servis dari **kiri**
- **Ganda**: 
  - Server di kanan → receiver di kanan
  - Server di kiri → receiver di kiri
  - Jika server menang rally → tetap servis, pindah posisi
  - Jika server kalah → servis pindah ke lawan, posisi sesuai skor

### 3.3 Aturan Umum
- Setiap game: pemain bertukar sisi lapangan.
- Game ke-3 (jika ada): bertukar sisi saat poin mencapai 11 (Rally Point) atau 8 (Sistem Lama).

---

## 4. Arsitektur Sistem

### 4.1 Tech Stack
| Komponen | Teknologi |
|----------|-----------|
| Backend | Laravel 11.x |
| Frontend | Blade + Alpine.js + Tailwind CSS |
| Database | MySQL / SQLite (dev) |
| Real-time (opsional v2) | Laravel Reverb / Pusher |
| State Management | Server-side session + DB |

### 4.2 Struktur Modul
```
app/
├── Models/
│   ├── Match.php
│   ├── Player.php
│   ├── Team.php
│   ├── Game.php
│   └── Rally.php
├── Services/
│   ├── Scoring/
│   │   ├── ScoringEngineInterface.php
│   │   ├── RallyPointEngine.php
│   │   └── ClassicEngine.php
│   ├── ServerResolver.php      (menentukan server & posisi)
│   └── MatchService.php
├── Http/
│   ├── Controllers/
│   │   ├── MatchSetupController.php
│   │   ├── ScoreboardController.php
│   │   └── RallyController.php
│   └── Requests/
└── Policies/
```

---

## 5. Desain Database (ERD Konseptual)

### Tabel `matches`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint | PK |
| system | enum('rally_point','classic') | sistem skor |
| match_type | enum('single','double') | tipe pertandingan |
| status | enum('setup','ongoing','finished') | status |
| current_game | int | game aktif (1-3) |
| winner_team_id | bigint nullable | FK teams |
| created_at / updated_at | timestamp | |

### Tabel `teams`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint | PK |
| match_id | bigint | FK matches |
| side | enum('A','B') | sisi tim |
| name | string nullable | nama tim (opsional) |

### Tabel `players`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint | PK |
| team_id | bigint | FK teams |
| name | string | nama pemain |
| position | int | 1 atau 2 (untuk ganda) |

### Tabel `games`
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint | PK |
| match_id | bigint | FK matches |
| game_number | int | 1,2,3 |
| score_a | int | skor tim A |
| score_b | int | skor tim B |
| winner_team_id | bigint nullable | |
| is_finished | boolean | |

### Tabel `rallies` (log untuk audit & undo)
| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | bigint | PK |
| game_id | bigint | FK games |
| rally_number | int | urutan |
| winner_team_id | bigint | tim yang menang rally |
| server_player_id | bigint | pemain yang servis |
| server_side | enum('left','right') | posisi servis |
| score_a_after | int | snapshot |
| score_b_after | int | snapshot |
| created_at | timestamp | |

---

## 6. Alur Kerja Aplikasi (User Flow)

### 6.1 Flow Setup Match
```
[Dashboard Awal]
      │
      ▼
[Pilih Sistem Skor] ── Rally Point / Sistem Lama
      │
      ▼
[Pilih Tipe Match] ── Single / Ganda
      │
      ▼
[Input Nama Pemain]
  ├─ Single: Tim A (1), Tim B (1)
  └─ Ganda:  Tim A (2), Tim B (2)
      │
      ▼
[Pilih Server Pertama] (otomatis: Tim A pemain 1)
      │
      ▼
[Scoreboard Live]
```

### 6.2 Flow Live Scoring
```
[Scoreboard]
  ├─ Tampilkan: Skor A | Skor B | Game ke-N
  ├─ Tampilkan: "Server: [Nama] - Sisi: [Kanan/Kiri]"
  ├─ Tampilkan: "Receiver: [Nama] - Sisi: [Kanan/Kiri]"
  │
  ├─ Tombol: [+ Poin Tim A] [+ Poin Tim B]  (Rally Point)
  │   atau
  │   Tombol: [Server Menang] [Receiver Menang] (Sistem Lama)
  │
  ├─ Setiap klik → panggil ScoringEngine
  │     ├─ update skor
  │     ├─ tentukan server & posisi berikutnya
  │     ├─ cek game point / match point
  │     └─ simpan rally log
  │
  ├─ Jika game selesai → tampilkan modal "Game X dimenangkan Tim Y"
  │     └─ Lanjut ke game berikutnya / Match selesai
  │
  └─ Tombol [Undo] → hapus rally terakhir & rollback state
```

---

## 7. Alur Logika Server & Posisi Servis

### 7.1 Rally Point
```
Input: rally_winner_team, current_score_team, current_server

1. Jika rally_winner == current_server_team:
   - server tetap
   - skor server +1
   - posisi servis = (skor_server % 2 == 0) ? 'right' : 'left'
2. Jika rally_winner != current_server_team:
   - skor pemenang rally +1
   - server pindah ke tim pemenang
   - jika single: server = pemain tunggal tim tersebut
   - jika double: server = pemain tim tersebut yang berada
     di posisi sesuai skor tim (genap=kanan, ganjil=kiri)
   - posisi servis = (skor_server % 2 == 0) ? 'right' : 'left'
```

### 7.2 Sistem Lama (Classic)
```
Input: rally_winner_team, current_server, current_score_team

1. Jika rally_winner == current_server_team:
   - skor server +1
   - server tetap di tim yang sama
   - posisi servis = (skor_server % 2 == 0) ? 'right' : 'left'
2. Jika rally_winner != current_server_team:
   - tidak ada poin
   - server pindah ke tim pemenang rally
   - pemain yang jadi server = pemain tim tersebut yang berada
     di posisi sesuai skor (genap=kanan, ganjil=kiri)
   - posisi servis = (skor_server % 2 == 0) ? 'right' : 'left'
```

---

## 8. Struktur Halaman (UI/UX)

### 8.1 Halaman 1: Dashboard Setup
- Card pilih sistem: **Rally Point** vs **Sistem Lama**
- Card pilih tipe: **Single** vs **Ganda**
- Form input nama pemain (dinamis sesuai tipe)
- Tombol **Mulai Pertandingan**

### 8.2 Halaman 2: Scoreboard
- **Header**: Info match (sistem, tipe, game ke-N)
- **Skor Besar**: Tim A | Tim B
- **Panel Server**: 
  - Nama server + badge "KANAN" / "KIRI"
  - Nama receiver + badge posisi
- **Panel Kontrol**:
  - Tombol poin (2 tombol besar untuk A/B, atau Server/Receiver)
  - Tombol **Undo**
  - Tombol **Reset Match**
- **Footer**: Riwayat rally (scrollable)
- **Modal Game/Match Selesai**

---

## 9. Workflow Pengerjaan (Development Roadmap)

### Phase 1: Fondasi (Hari 1-2)
- [ ] Setup project Laravel 11
- [ ] Konfigurasi database (.env)
- [ ] Install Tailwind CSS + Alpine.js
- [ ] Buat migration & model (matches, teams, players, games, rallies)
- [ ] Buat seeder untuk testing

### Phase 2: Domain Logic (Hari 3-5)
- [ ] Buat `ScoringEngineInterface`
- [ ] Implementasi `RallyPointEngine`
- [ ] Implementasi `ClassicEngine`
- [ ] Implementasi `ServerResolver`
- [ ] Buat unit test untuk kedua engine (PHPUnit)
  - Test deuce rally point
  - Test perpindahan server ganda
  - Test posisi servis genap/ganjil
- [ ] Implementasi `MatchService` (orkestrasi)

### Phase 3: Backend API/Controller (Hari 6-7)
- [ ] `MatchSetupController` (store match)
- [ ] `ScoreboardController` (show)
- [ ] `RallyController` (store rally, undo)
- [ ] Form Request validation
- [ ] Resource routes

### Phase 4: Frontend (Hari 8-10)
- [ ] Halaman setup (Blade + Alpine)
- [ ] Halaman scoreboard
- [ ] Komponen panel server
- [ ] Ajax submit rally (fetch/Axios)
- [ ] Modal game/match selesai
- [ ] Styling responsive

### Phase 5: Testing & Polish (Hari 11-12)
- [ ] Feature test end-to-end
- [ ] Test manual semua skenario
- [ ] Handle edge cases (undo saat game selesai, dll)
- [ ] UI polish & animasi
- [ ] Dokumentasi README

### Phase 6: (Opsional) Enhancement
- [ ] Export hasil ke PDF
- [ ] Riwayat match
- [ ] Dark mode
- [ ] Real-time via WebSocket

---

## 10. Skenario Pengujian Penting

| No | Skenario | Expected |
|----|----------|----------|
| 1 | Rally Point: skor 20-20, A menang 2x berturut | A menang 22-20 |
| 2 | Rally Point: skor 29-29, A menang | A menang 30-29 |
| 3 | Classic: receiver menang rally | Skor tetap, servis pindah |
| 4 | Ganda: server kalah, pemain lawan mana yang servis? | Pemain di posisi sesuai skor tim |
| 5 | Skor server genap | Servis dari kanan |
| 6 | Skor server ganjil | Servis dari kiri |
| 7 | Game 3, skor 11 (RP) / 8 (Classic) | Prompt tukar sisi |
| 8 | Undo saat game sudah selesai | Rollback game & status |
| 9 | Match 2 game selesai | Match selesai, tampil pemenang |

---

## 11. Keputusan Teknis Penting

1. **Scoring Engine pattern (Strategy)** — memisahkan logika Rally Point vs Classic agar mudah di-extend (misal tambah sistem 11 poin).
2. **Rally log table** — memungkinkan fitur **Undo** dan **audit trail** tanpa harus menghitung ulang dari nol.
3. **State disimpan di DB, bukan session** — aman dari refresh, mendukung multi-tab.
4. **Alpine.js untuk interaksi ringan** — cukup untuk scoreboard, hindari kompleksitas SPA.
5. **Posisi servis dihitung on-the-fly** dari skor (tidak disimpan) — mengurangi inkonsistensi data.

---

## 12. Pertanyaan Terbuka (untuk dikonfirmasi sebelum coding)

1. Apakah perlu **login admin** atau cukup single-user lokal?
2. Apakah **Undo** hanya 1 langkah atau multi-undo?
3. Bagaimana perilaku **tukar sisi** di game 3 — otomatis atau manual?
4. Apakah perlu **nama tim** selain nama pemain?
5. Apakah hasil match perlu **disimpan permanen** (riwayat) atau cukup sesi?
6. Apakah sistem lama menggunakan **15 poin** (klasik) atau **11 poin** (versi lama BWF)?
7. Apakah butuh **suara/notifikasi** saat poin atau game selesai?

---

Setelah Anda konfirmasi pertanyaan terbuka di bagian 12, saya bisa lanjut ke **Phase 1: Setup & Migration** dan mulai coding.