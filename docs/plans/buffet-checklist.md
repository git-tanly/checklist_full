# Plan: Buffet Checklist (Checklist Buffet Tanpa Login)

## Ringkasan

Menambahkan **Buffet Checklist** ke modul Operational Checklist yang sudah ada (lihat `docs/plans/active.md`). Satu area/section buffet berisi daftar item yes/no (default 7 item, bisa ditambah/edit/hapus) dan 1 item repeatable berisi **nama food + suhu** (input teks manual).

Berbeda dengan checklist harian biasa, buffet **tidak terikat sesi** (breakfast/lunch/dinner). Staff memilih sendiri **jam pengisian**, dan sistem menyimpan **jam pilihan** (`scheduled_time`) sekaligus **jam aktual submit** (`checked_at`). Satu area buffet boleh diisi **berkali-kali dalam sehari** (contoh: 08:00, 09:00, 10:00) — tidak ada aturan duplikat.

Pengisian tetap dibatasi **rentang jam operasional buffet** yang diatur Super Admin per outlet (dengan default global), menggunakan pola yang sama seperti session windows.

## Keputusan Desain (Disepakati)

- **Penempatan:** section buffet **terpisah** dari section biasa, ditandai `checklist_sections.is_buffet`. Area buffet dibuat sebagai section baru (mis. "BUFFET LINE 1").
- **Frekuensi:** tidak terikat sesi, boleh berkali-kali per hari, **tanpa unique constraint**.
- **Jam pengisian:** staff memilih jam; server memvalidasi jam berada di dalam rentang operasional buffet yang berlaku.
- **Jam operasional buffet:** tabel baru `checklist_buffet_windows`, mengikuti pola session windows (baris `restaurant_id = NULL` = default global, override per outlet menang). Hanya satu baris per scope.
- **Item buffet:** disimpan sebagai `checklist_questions` (`answer_type = yes_no`, tanpa threshold) dan **dikelola per area** lewat halaman "Kelola Item Buffet" (tambah/edit/hapus/urutkan) — khusus Super Admin. Remarks **wajib** bila jawaban No (validasi server).
- **Seed sekali:** 7 item standar hanya dibuat sekali saat section menjadi buffet. Kolom `checklist_sections.buffet_template_seeded_at` mencegah item default muncul lagi setelah sengaja dihapus admin.
- **Hapus item:** jawaban lama tetap menyimpan snapshot (`check_point`, `key_check_point`); item hanya hilang dari pengisian berikutnya. `question_id` menjadi null.
- **Hapus area buffet:** diblokir bila area sudah punya riwayat `buffetChecks`; admin harus menonaktifkan area (`is_active = false`).
- **Item 8:** tabel baru `checklist_buffet_temperatures` (repeatable, relasional — bukan JSON), berisi `food_name` (string manual, **bukan dropdown**) dan `temperature` decimal. **Tidak dinilai OK/NOT OK** — hanya log suhu.
- **Kolom `session_type` pada pertanyaan buffet:** diisi nilai tetap (`breakfast`) tanpa mengubah skema lama; semua query buffet **wajib memfilter `is_buffet`** agar tidak bocor ke checklist sesi.
- **Status:** `pending / verified / rejected` sama seperti submission biasa; reject → staff mengisi ulang (membuat baris baru, riwayat ditolak tetap tersimpan).
- **Tanpa upload foto** — cukup data teks.
- **Verifikasi:** digabung di `/operational-checklists` dengan **tab "Sesi" dan "Buffet"**.
- **Keamanan:** halaman publik tetap memakai `restaurant:checklist_token` + `throttle:60,1`, tanpa login, CSRF aktif. Employee wajib milik outlet (validasi server).

## Last Checkpoint (Auto-Updated by AI)

- **Status Terakhir:** Step 10 **SELESAI — seluruh Step 1–10 `docs/plans/buffet-checklist.md` tuntas.** Fitur Buffet Checklist lengkap: DB & model, service, master section/item/jam operasional, halaman publik tanpa login, verifikasi tab Buffet, route/menu, test end-to-end, README, dan session log. Regresi **102 passed (384 assertions)**; Pint PASS 27 file; pemeriksaan manual bersih.
- **File Rujukan:** `docs/plans/active.md` (modul checklist dasar), `app/Services/Operational/ChecklistSessionResolver.php` (pola window), `app/Services/Operational/ChecklistAnswerEvaluator.php`, `app/Http/Controllers/Operational/OperationalChecklistController.php`, `app/Http/Controllers/Operational/OperationalChecklistReviewController.php`, `resources/views/operational/*`, `resources/views/operational-checklists/*`.
- **Catatan Penting:** test modul memakai base class `tests/Feature/OperationalChecklistTestCase.php` (koneksi `mysql` diarahkan ke SQLite in-memory + `migrate:fresh` per test) — **jangan dihapus/diubah**, cukup extend. Jangan jalankan `migrate:fresh`/`db:wipe` pada database development. Known issue lama `SloWebhookController` masih membuat `php artisan route:list` gagal (di luar lingkup) — route diverifikasi lewat router collection & feature test.
- **Next Step:** Tidak ada. Fitur siap diuji manual di browser (`php artisan serve`) dan di-commit. Saran commit: `feat: add buffet checklist module`.

## Skema Database

### 1. `checklist_sections` — tambah kolom

| Kolom | Tipe | Catatan |
|---|---|---|
| `is_buffet` | boolean, default false, setelah `is_active` | `true` = section buffet |
| `buffet_template_seeded_at` | timestamp nullable | Penanda 7 item default sudah pernah di-seed (cegah seed ulang setelah item dihapus) |

Index tambahan `(restaurant_id, is_buffet, is_active)`.

### 2. `checklist_buffet_windows` (baru)

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint PK | |
| `restaurant_id` | FK nullable, `cascadeOnDelete` | `NULL` = default global |
| `start_time` | time | |
| `end_time` | time | `end_time < start_time` = lintas tengah malam |
| `is_active` | boolean, default true | |
| `timestamps` | | |

Unik `(restaurant_id)` **divalidasi di Form Request** (MySQL menganggap `NULL` berbeda-beda). Index `(restaurant_id, is_active)`.

### 3. `checklist_buffet_checks` (baru)

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint PK | |
| `restaurant_id` | FK `cascadeOnDelete` | denormalisasi untuk filter verifikasi |
| `section_id` | FK `cascadeOnDelete` | area buffet |
| `employee_id` | FK nullable, `nullOnDelete` | staff pengisi |
| `date` | date | tanggal bisnis pengisian |
| `scheduled_time` | time | jam yang **dipilih** staff |
| `checked_at` | timestamp | **jam aktual** submit |
| `status` | enum `pending,verified,rejected`, default `pending` | |
| `verified_by` | FK users nullable, `nullOnDelete` | |
| `verified_at` | timestamp nullable | |
| `verification_note` | text nullable | |
| `timestamps` | | |

**Tanpa unique** (boleh berkali-kali per hari). Index `(section_id, date)` dan `(restaurant_id, date, status)`.

### 4. `checklist_buffet_answers` (baru)

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint PK | |
| `buffet_check_id` | FK `cascadeOnDelete` | |
| `question_id` | FK nullable, `nullOnDelete` | |
| `answer_boolean` | boolean | Item buffet (yes/no) |
| `remarks` | text nullable | Wajib bila `no` (validasi server) |
| `result` | enum `ok,not_ok` | `yes` → `ok`, `no` → `not_ok` |
| `check_point` | text | Snapshot |
| `key_check_point` | text nullable | Snapshot |
| `sort_order` | unsigned smallint, default 0 | Snapshot urutan |
| `timestamps` | | |

Unique `(buffet_check_id, question_id)`.

### 5. `checklist_buffet_temperatures` (baru)

| Kolom | Tipe | Catatan |
|---|---|---|
| `id` | bigint PK | |
| `buffet_check_id` | FK `cascadeOnDelete` | |
| `food_name` | string(120) | ditulis manual oleh staff |
| `temperature` | decimal(5,2) | suhu (°C) |
| `sort_order` | unsigned smallint, default 0 | urutan baris |
| `timestamps` | | |

Index `(buffet_check_id, sort_order)`.

## Aturan Bisnis

### Resolusi jam operasional buffet
- Window dianggap berlaku `[start_time, end_time)`.
- `end_time < start_time` → melewati tengah malam (mis. 06:00–01:00).
- Window outlet menang; bila tidak ada, pakai window global (`restaurant_id IS NULL`).
- `is_active = false` → window diabaikan.
- Di luar semua window → halaman menampilkan "di luar jam operasional buffet" + jam operasional hari ini; submit ditolak **di server**.
- **Tanggal bisnis** = tanggal mulai window (sama seperti resolver sesi).

### Pengisian
- Staff wajib memilih staff (employee outlet) dan **jam pengisian** di dalam rentang operasional.
- Tidak ada aturan duplikat: area yang sama boleh diisi berapa kali pun pada tanggal yang sama.
- Semua item buffet aktif wajib dijawab (yes/no). Remarks **wajib** bila `no` (min 3 karakter), boleh kosong bila `yes`.
- Item 8: wajib minimal **1 baris** suhu; setiap baris wajib `food_name` (min 2 karakter) + `temperature` numerik (−50 s.d. 150).
- Jika area buffet tidak memiliki item aktif, halaman publik menampilkan empty state dan submit ditolak **di server**.
- Seluruh penyimpanan (check + answers + temperatures) dalam **satu `DB::transaction`**.

### Manajemen item buffet
- Item buffet dikelola **per area** oleh Super Admin: tambah, edit, hapus, dan atur urutan (`sort_order`).
- Hanya `answer_type = yes_no`; threshold tidak dipakai; `session_type` diisi placeholder di server dan tidak ditampilkan di UI.
- 7 item standar dibuat **sekali** saat section menjadi buffet (ditandai `buffet_template_seeded_at`); setelah itu bebas diubah dan tidak akan di-seed ulang otomatis.
- Item baru otomatis dipakai pada pengisian berikutnya; jawaban lama tidak berubah.
- Hapus item **tidak** menghapus riwayat: snapshot `check_point`/`key_check_point` tetap tampil di verifikasi (`question_id` menjadi null).
- Area buffet yang sudah memiliki riwayat `buffetChecks` **tidak boleh dihapus**; admin harus menonaktifkannya.

### Verifikasi
- Super Admin (semua outlet) + Restaurant Manager (outlet di pivot `restaurant_user`), sama seperti submission biasa.
- Verify hanya untuk status `pending`; reject wajib catatan (min 5 karakter).
- Setelah reject, staff mengisi ulang → **baris baru** berstatus `pending`; baris `rejected` tetap tersimpan sebagai riwayat.

### Keamanan
- Section wajib milik outlet pada token (abort 404).
- Section wajib `is_buffet = true` (abort 404 bila bukan).
- Item yang dikirim wajib milik section buffet yang dipilih dan berstatus aktif.
- Employee wajib milik outlet tersebut (validasi `Rule::exists` + `restaurant_id`).
- Jam yang dipilih divalidasi ulang di server (bukan hanya diisi di form).
- Threshold **tidak** dipakai/dikirim ke halaman publik.

## Rencana Route

### Publik (grup `throttle:60,1`, di luar `auth`)

| Method | URI | Nama |
|---|---|---|
| GET | `/o/{restaurant:checklist_token}/b/{section}` | `operational.buffet` |
| POST | `/o/{restaurant:checklist_token}/b/{section}` | `operational.buffet.submit` |

### Master data (`auth` + `can:access-checklist-app` + `role:Super Admin`)

| Method | URI | Nama |
|---|---|---|
| GET/PUT | `/operational/buffet-windows` | `operational.buffet-windows.edit/update` |
| GET | `/operational/buffet-sections/{section}/items` | `operational.buffet-items.index` |
| POST | `/operational/buffet-sections/{section}/items` | `operational.buffet-items.store` |
| GET | `/operational/buffet-items/{question}/edit` | `operational.buffet-items.edit` |
| PUT | `/operational/buffet-items/{question}` | `operational.buffet-items.update` |
| DELETE | `/operational/buffet-items/{question}` | `operational.buffet-items.destroy` |

> Item buffet hanya bisa dikelola untuk section dengan `is_buffet = true` (404 bila bukan).

### Verifikasi (`auth` + `role:Super Admin|Restaurant Manager`)

| Method | URI | Nama |
|---|---|---|
| GET | `/operational-checklists` (tab Buffet via `?tab=buffet`) | `operational-checklists.index` |
| GET | `/operational-checklists/buffet/{buffetCheck}` | `operational-checklists.buffet.show` |
| PATCH | `/operational-checklists/buffet/{buffetCheck}/verify` | `operational-checklists.buffet.verify` |
| PATCH | `/operational-checklists/buffet/{buffetCheck}/reject` | `operational-checklists.buffet.reject` |

> Route `buffet/...` didaftarkan **sebelum** `/operational-checklists/{submission}` agar tidak tertangkap route model binding submission.

## File yang Akan Dibuat / Diubah

**Baru — Migration (6):** 5 migration buffet (sudah dijalankan pada Step 1) + `add_buffet_template_seeded_at_to_checklist_sections_table` (Step 4A).

**Baru — Model (4):** `ChecklistBuffetWindow`, `ChecklistBuffetCheck`, `ChecklistBuffetAnswer`, `ChecklistBuffetTemperature`.

**Baru — Service (2):** `Operational/ChecklistBuffetResolver` (resolve window + `activeWindow()` + `isWithin()`), `Operational/ChecklistBuffetTemplate` (7 item default + seed sekali via `buffet_template_seeded_at`).

**Baru — Controller (3):** `Operational/OperationalBuffetChecklistController` (publik: form + submit), `Operational/ChecklistBuffetWindowController` (master jam operasional), `Operational/ChecklistBuffetItemController` (CRUD item buffet per area).

**Baru — Form Request (4):** `StoreChecklistBuffetRequest`, `UpdateChecklistBuffetWindowsRequest`, `StoreChecklistBuffetItemRequest`, `RejectChecklistBuffetRequest` (opsional, bila logika reject dipisah).

**Baru — View (6):** `operational/buffet`, `operational/buffet-submitted`, `operational/buffet-windows/edit`, `operational/buffet-items/{index,edit}`, `operational-checklists/buffet-show`.

**Baru — Test (5):** `ChecklistBuffetResolverTest` & `ChecklistBuffetTemplateTest` (sudah ada), `ChecklistBuffetItemTest`, `OperationalBuffetFlowTest`, `OperationalBuffetReviewTest`.

**Diubah:** `app/Models/ChecklistSection.php` (+`is_buffet`, `buffet_template_seeded_at`, `buffetChecks()`), `app/Models/Restaurant.php` (+`checklistBuffetChecks()`), `app/Services/Operational/ChecklistBuffetTemplate.php` (seed sekali), `app/Http/Requests/StoreChecklistSectionRequest.php` (+`is_buffet`), `app/Http/Controllers/Operational/ChecklistSectionController.php` (+provisioning & proteksi hapus), `app/Http/Controllers/Operational/OperationalChecklistController.php` (entry: pisahkan section buffet), `app/Http/Controllers/Operational/OperationalChecklistReviewController.php` (index: dukung tab), `resources/views/operational/entry.blade.php`, `resources/views/operational/sections/{index,create,edit}.blade.php`, `resources/views/operational-checklists/index.blade.php`, `resources/views/layouts/portal.blade.php` (+menu Buffet Windows), `routes/web.php`, `README.md`, `docs/session-log.md`.

---

## Langkah Kerja Atomik

### Step 1 — Migrasi database

**Tujuan:** struktur tabel buffet tersedia tanpa menyentuh data lama.

- [x] 1.1 Buat migration `add_is_buffet_to_checklist_sections_table`: `boolean('is_buffet')->default(false)->after('is_active')` + index `(restaurant_id, is_buffet, is_active)`; `down()`: drop index + column.
- [x] 1.2 Buat migration `create_checklist_buffet_windows_table` sesuai skema (`restaurant_id` nullable + FK cascade, index `(restaurant_id, is_active)`).
- [x] 1.3 Buat migration `create_checklist_buffet_checks_table` (FK `restaurant_id`, `section_id`, `employee_id`, `verified_by`; kolom `date`, `scheduled_time`, `checked_at`, `status`; index `(section_id, date)` dan `(restaurant_id, date, status)`; **tanpa unique**).
- [x] 1.4 Buat migration `create_checklist_buffet_answers_table` (FK `buffet_check_id` cascade, `question_id` nullOnDelete, unique `(buffet_check_id, question_id)`, kolom snapshot).
- [x] 1.5 Buat migration `create_checklist_buffet_temperatures_table` (FK `buffet_check_id` cascade, `food_name`, `temperature` decimal(5,2), `sort_order`, index).
- [x] 1.6 Pastikan `down()` berurutan: anak (`temperatures`, `answers`, `checks`) dulu, lalu `windows`, lalu kolom `is_buffet`. Guard `Schema::hasTable`/`hasColumn` agar aman di SQLite test.
- [x] 1.7 Jalankan `php artisan migrate` (bukan `migrate:fresh`) dan pastikan tidak ada error FK.

**Hasil verifikasi Step 1:** 5 migration dijalankan pada batch 9 (`2026_12_08_083754`–`2026_12_08_083800`). Kolom `checklist_sections.is_buffet` + 4 tabel buffet ada, FK & index terpasang (unique `(buffet_check_id, question_id)` terverifikasi). Data existing utuh: 2 sections, 2 questions, 2 submissions, 4 answers. `php -l` & Pint PASS untuk 5 file. Regresi test modul: **42 passed (163 assertions)** — migrasi baru juga berjalan di SQLite in-memory.

**Kriteria selesai:** 4 tabel baru + 1 kolom baru ada; data checklist existing utuh; `php artisan migrate:status` bersih.

### Step 2 — Model & relasi

- [x] 2.1 `ChecklistSection`: tambah `is_buffet` ke `$fillable`, cast `boolean`, relasi `buffetChecks()`.
- [x] 2.2 `ChecklistBuffetWindow`: `$fillable`, cast `start_time`/`end_time` string + `is_active` bool, scope `global()`, `forRestaurant($id)`.
- [x] 2.3 `ChecklistBuffetCheck`: `$fillable`, cast `date` date, `checked_at`/`verified_at` datetime, relasi `restaurant()`, `section()`, `employee()`, `verifier()`, `answers()`, `temperatures()`, scope `status()`.
- [x] 2.4 `ChecklistBuffetAnswer`: `$fillable`, cast `answer_boolean` bool, `result` string, relasi `check()`, `question()`.
- [x] 2.5 `ChecklistBuffetTemperature`: `$fillable`, cast `temperature` decimal:2, `sort_order` int, relasi `check()`.
- [x] 2.6 Tambah `Restaurant::checklistBuffetChecks()` (`hasMany`).
- [x] 2.7 Verifikasi semua relasi via `php artisan tinker` (tanpa menulis data).

**Hasil verifikasi Step 2:** 4 model baru dibuat; `ChecklistSection` (+`is_buffet`, `buffetChecks()`) dan `Restaurant` (+`checklistBuffetChecks()`) diperbarui. Tinker memverifikasi seluruh relasi (`HasMany`/`BelongsTo`), scope SQL (`global`: `restaurant_id is null`, `forRestaurant`: parameter terikat, `status`), serta casts (`date`/`checked_at` → Carbon, `scheduled_time` string, `is_buffet` boolean, `temperature` decimal). `php -l` & Pint PASS 6 file. Regresi modul: **42 passed (163 assertions)**. Tidak ada penulisan data.

**Kriteria selesai:** relasi & scope dapat dipanggil tanpa error.

### Step 3 — Service: resolver & template + unit test

- [x] 3.1 `ChecklistBuffetTemplate::ITEMS` — 7 baris (check point + key check point) sesuai daftar item, dengan placeholder `{outlet}` pada item 3.
- [x] 3.2 `ChecklistBuffetTemplate::provision(ChecklistSection $section): void` — membuat 7 pertanyaan (`answer_type = yes_no`, `session_type = breakfast`, `is_active = true`, `sort_order` 1..7) secara idempoten (lewati bila sudah ada pertanyaan `is_buffet` di section tersebut).
- [x] 3.3 `ChecklistBuffetResolver::windowsFor(Restaurant $r): array` — window outlet menang, fallback global, `is_active` diabaikan bila false.
- [x] 3.4 `ChecklistBuffetResolver::activeWindow(Restaurant $r, CarbonInterface $now): ?array` — kembalikan `['date' => ..., 'start' => ..., 'end' => ...]` atau `null`; dukung `end_time < start_time` (cek juga window hari sebelumnya).
- [x] 3.5 `ChecklistBuffetResolver::isWithin(CarbonInterface $moment, ...)` — helper validasi jam pilihan + jam aktual.
- [x] 3.6 Tulis `tests/Unit/ChecklistBuffetResolverTest.php`: dalam window, tepat di `start_time`, tepat di `end_time` (tidak masuk), lintas tengah malam, override outlet menang, window nonaktif diabaikan, di luar window → `null`.
- [x] 3.7 Tulis unit test `ChecklistBuffetTemplate`: provisioning membuat 7 pertanyaan, idempoten (tidak duplikat saat dipanggil 2×), teks item 3 memuat nama outlet.
- [x] 3.8 Jalankan `php artisan test --filter=ChecklistBuffet`.

**Hasil verifikasi Step 3:** dua service dibuat:
- `ChecklistBuffetTemplate`: 7 item sesuai daftar; item 3 memakai nama outlet (bukan hardcode "209 Dining"); provisioning idempoten (`questions()->exists()` → skip) dan tidak menimpa pertanyaan yang sudah diedit; dibungkus `DB::transaction`.
- `ChecklistBuffetResolver`: `windowsFor()` mengembalikan `global/outlet/effective`; `windowFor()` → window efektif; `activeWindow()` mendukung `[start,end)`, lintas tengah malam + tanggal bisnis kemarin; `isWithin()` untuk validasi jam pilihan.
- **Catatan path test:** test ditempatkan di `tests/Feature/` (bukan `tests/Unit/`) karena membutuhkan database dan mengikuti pola `ChecklistSessionResolverTest`. File: `ChecklistBuffetResolverTest` (10 test) dan `ChecklistBuffetTemplateTest` (4 test).
- **Verifikasi:** `php artisan test --filter=ChecklistBuffet` → **14 passed (31 assertions)**. Regresi modul → **56 passed (194 assertions)**. `php -l` & Pint PASS 4 file. Tidak ada penulisan data development.

**Kriteria selesai:** resolver & template terbukti benar untuk kasus batas; tidak ada duplikasi pertanyaan.

### Step 4A — Master data: Section buffet + seed sekali

**Tujuan:** section buffet bisa ditandai, 7 item default dibuat sekali, dan area ber-riwayat tidak bisa dihapus.

- [x] 4A.1 Buat migration `add_buffet_template_seeded_at_to_checklist_sections_table`: `timestamp('buffet_template_seeded_at')->nullable()->after('is_buffet')`; `down()`: dropColumn (guard `hasColumn`).
- [x] 4A.2 `ChecklistSection`: tambah `buffet_template_seeded_at` ke `$fillable` + cast `datetime`.
- [x] 4A.3 `StoreChecklistSectionRequest`: `is_buffet` nullable boolean + normalisasi `(bool)`; jangan izinkan `buffet_template_seeded_at` diisi dari request.
- [x] 4A.4 `ChecklistBuffetTemplate::provision`: hanya jalan bila `buffet_template_seeded_at` masih null; setelah 7 item dibuat, set flag `now()` di dalam transaksi. Tetap tidak menimpa item yang sudah ada.
- [x] 4A.5 `ChecklistSectionController@store/update`: simpan `is_buffet`; panggil `provision()` saat buffet & flag null. Toggle `is_buffet` ke false **tidak** menghapus item (area hanya disembunyikan dari publik).
- [x] 4A.6 `ChecklistSectionController@destroy`: bila section `is_buffet` dan `buffetChecks()->exists()`, tolak (redirect + `error`); selain itu hapus seperti biasa (cascade item).
- [x] 4A.7 `ChecklistSectionController@index`: badge "Buffet" + filter opsional `?type=buffet|regular`.
- [x] 4A.8 View `operational/sections/{create,edit}`: switch "Area Buffet" + keterangan "7 item standar dibuat sekali; setelah itu dikelola manual".
- [x] 4A.9 View `operational/sections/index`: badge Buffet + tombol "Kelola Item Buffet" untuk baris buffet (link disiapkan untuk Step 4B).
- [x] 4A.10 Test: seed sekali, tidak re-seed setelah item dihapus, toggle off tidak menghapus item, hapus area ber-riwayat ditolak, area tanpa riwayat bisa dihapus.

**Hasil verifikasi Step 4A:** migration flag dijalankan batch 10. `ChecklistBuffetTemplate::provision` kini dicek via `buffet_template_seeded_at` (set flag dalam transaksi; item yang sudah ada tidak ditimpa; setelah semua item dihapus tidak di-seed ulang). Form section punya switch "Area Buffet"; index punya badge & filter Tipe. Hapus area buffet ber-riwayat ditolak dengan flash `error`; area tanpa riwayat tetap bisa dihapus (item cascade). Tombol "Kelola Item Buffet" dirender kondisional (`Route::has`) sampai route Step 4B tersedia.
- **Test baru:** `ChecklistBuffetSectionTest` (7 test) + 1 test re-seed di `ChecklistBuffetTemplateTest`.
- **Verifikasi:** `php artisan test --filter=ChecklistBuffet` → **22 passed (68 assertions)**; regresi modul → **64 passed (231 assertions)**. `php -l` & Pint PASS 10 file. Tidak ada penulisan data development (migration hanya menambah kolom).

**Kriteria selesai:** section buffet bisa dibuat/ditandai; 7 item default muncul sekali; hapus area ber-riwayat diblokir.

### Step 4B — CRUD Item Buffet per area

**Tujuan:** Super Admin bisa tambah/edit/hapus/urutkan item buffet per area.

- [x] 4B.1 Buat `StoreChecklistBuffetItemRequest`: `check_point` required string max 2000; `key_check_point` nullable string max 2000; `sort_order` nullable integer 0..65535; `is_active` nullable boolean; pesan Bahasa Indonesia.
- [x] 4B.2 `ChecklistBuffetItemController@index`: pastikan section `is_buffet = true` (404 bila bukan); daftar item urut `sort_order, id`; kirim section ke view.
- [x] 4B.3 `store`: paksa `answer_type = yes_no`, `session_type = 'breakfast'` (placeholder), threshold null; simpan lalu kembali ke halaman item section.
- [x] 4B.4 `edit/update`: pastikan item milik section buffet; paksa jawaban yes/no; update teks/urutan/status.
- [x] 4B.5 `destroy`: hapus item; riwayat lama aman (snapshot + FK `question_id` nullOnDelete); redirect + success.
- [x] 4B.6 Route `operational.buffet-items.*` (index/store/edit/update/destroy) di grup `role:Super Admin`.
- [x] 4B.7 View `operational/buffet-items/index.blade.php`: header section + form tambah (check point, key check point, urutan, aktif) + tabel item (no, check point, key check point, urutan, status, aksi edit/hapus), tema portal.
- [x] 4B.8 View `operational/buffet-items/edit.blade.php`: form edit + tombol Batal/Perbarui, tema portal.
- [x] 4B.9 Section index: tombol "Kelola Item Buffet" hanya untuk baris buffet menuju `operational.buffet-items.index`; tombol "Kelola Pertanyaan" tetap untuk section biasa.
- [x] 4B.10 `ChecklistQuestionController`: tolak section buffet (404) agar item buffet hanya dikelola dari halaman khusus.
- [x] 4B.11 Test `ChecklistBuffetItemTest`: tambah/edit/hapus, urutan tampil, non-buffet 404, hapus item mempertahankan snapshot jawaban lama.

**Hasil verifikasi Step 4B:** CRUD item buffet lengkap:
- `ChecklistBuffetItemController` (index/store/edit/update/destroy) + `StoreChecklistBuffetItemRequest`; jawaban selalu `yes_no`, `session_type = breakfast`, threshold null (dipaksa server).
- 5 route `operational.buffet-items.*` di grup `role:Super Admin`.
- View index (form tambah + tabel item + empty state) dan edit, tema portal.
- `ChecklistQuestionController` menolak section/item buffet (404) agar tidak tercampur dengan checklist sesi.
- Tombol "Kelola Item Buffet" di section index sudah aktif (route tersedia).
- **Test baru:** `ChecklistBuffetItemTest` (9 test) — urutan tampil, store/update/delete, default inactive, validasi check point, non-buffet 404, guard question controller, dan snapshot riwayat tetap utuh saat item dihapus.
- **Verifikasi:** `php artisan test --filter=ChecklistBuffetItemTest` → **9 passed (47 assertions)**; regresi modul → **73 passed (278 assertions)**. `php -l` & Pint PASS 8 file. Catatan: `php artisan route:list` masih terhalang known issue lama `SloWebhookController`.

**Kriteria selesai:** item buffet per area bisa dikelola penuh; perubahan hanya berlaku untuk pengisian berikutnya, riwayat lama tidak berubah.

### Step 5 — Master data: Jam operasional buffet

- [x] 5.1 Buat `UpdateChecklistBuffetWindowsRequest` (`restaurant_id` nullable exists, `start_time`/`end_time` format `H:i`, `is_active` boolean, tolak `start == end`).
- [x] 5.2 `ChecklistBuffetWindowController@edit`: pemilih scope (global/outlet), tampilkan window efektif per outlet (pola `ChecklistSessionWindowController` — scope global **wajib** memakai `->global()`).
- [x] 5.3 `update`: `updateOrCreate` per scope dalam `DB::transaction`; dukung "Hapus Override" untuk outlet.
- [x] 5.4 Buat view `operational/buffet-windows/edit.blade.php` (pola `session-windows/edit`, tema portal).
- [x] 5.5 Daftarkan route di grup `role:Super Admin` + menu "Buffet Windows" di `layouts/portal.blade.php` (desktop & mobile).

**Hasil verifikasi Step 5:** jam operasional buffet hanya satu window per scope:
- `UpdateChecklistBuffetWindowsRequest` memvalidasi `restaurant_id` exists, format `H:i`, dan menolak `start == end`; normalisasi menyimpan `:00` dan boolean.
- `ChecklistBuffetWindowController@edit` memilih scope via `?restaurant_id=`; scope global hanya membaca `restaurant_id IS NULL`; outlet tanpa override prefill dari global; badge "Override aktif"/"Memakai global"; tabel "Jam Efektif per Outlet" memakai resolver.
- `update` memakai `updateOrCreate` dalam `DB::transaction`; "Hapus Override" menghapus baris outlet.
- View baru bertema portal (switch Aktif, jam mulai/selesai, badge Normal/Lintas malam/Nonaktif).
- 2 route `operational.buffet-windows.*` di grup `role:Super Admin`; menu "Buffet Windows" ditambahkan di desktop & mobile.
- **Test baru:** `ChecklistBuffetWindowTest` (11 test) — render, global tidak menampilkan override outlet, prefill global, override tampil, simpan global/inactive, durasi nol ditolak, outlet tidak dikenal 404, global save tidak mengubah override, buat/hapus override, tabel efektif.
- **Verifikasi:** `php artisan test --filter=ChecklistBuffetWindowTest` → **11 passed (40 assertions)**; regresi modul → **84 passed (318 assertions)**. `php -l` & Pint PASS 6 file. Tidak ada migration baru; tidak ada data development yang diubah.

**Kriteria selesai:** jam operasional buffet dapat diatur global & per outlet, tumpang tindih tidak relevan (hanya 1 window per scope).

### Step 6 — Halaman publik buffet

- [x] 6.1 `OperationalChecklistController@entry`: pisahkan section buffet dari section sesi; kirim `$buffetSections` + jumlah pengisian hari ini per section (`withCount` pada `buffetChecks`).
- [x] 6.2 `entry.blade.php`: tambah blok "Area Buffet" (kartu terpisah, tetap tampil walau di luar jam sesi biasa) dengan label jumlah pengisian hari ini.
- [x] 6.3 Buat `OperationalBuffetChecklistController@create` (route `operational.buffet`): validasi section milik outlet + `is_buffet`; resolve `activeWindow`; bila di luar window → tampilkan state "di luar jam operasional buffet" (tanpa form); muat employee + item buffet aktif (urut `sort_order`, `id`) + window untuk dirender. Tolak (empty state) bila tidak ada item aktif.
- [x] 6.4 Buat view `operational/buffet.blade.php` (layout `layouts.checklist`): pilih staff, input **jam pengisian** (`type="time"`, `min`/`max` dari window), kartu yes/no untuk setiap item aktif, textarea remarks (wajib saat No via JS + server), card "Food Temperature" dengan baris dinamis (tambah/hapus, `food_name` + `temperature`), tombol submit.
- [x] 6.5 `OperationalBuffetChecklistController@store` + `StoreChecklistBuffetRequest`: validasi section, employee outlet, jam di dalam window (re-resolve di server), item yang dikirim wajib milik section buffet & aktif, remarks wajib saat No, minimal 1 baris suhu; simpan dalam `DB::transaction` (check + answers + temperatures). Tolak bila tidak ada item aktif.
- [x] 6.6 Redirect ke `operational.buffet.submitted` dengan ringkasan (jumlah OK/NOT OK + jumlah food dicatat).
- [x] 6.7 Buat view `operational/buffet-submitted.blade.php` (pola `operational/submitted`).
- [x] 6.8 Pastikan tampilan 360px tanpa horizontal scroll; target sentuh ≥ 40px.

**Hasil verifikasi Step 6:** alur publik buffet lengkap:
- **Entry:** section biasa difilter `is_buffet = false`; blok "Area Buffet" selalu tampil (walau di luar sesi) dengan jumlah item aktif + pengisian hari ini.
- **Halaman buffet:** tiga state — di luar jam operasional (menampilkan jam efektif), tidak ada item aktif, dan form. Form berisi pilih staff, jam pengisian, item yes/no, remarks (muncul & wajib saat No), dan log suhu dinamis.
- **Submit:** `StoreChecklistBuffetRequest` memvalidasi employee outlet, format jam, jawaban yes/no, remarks wajib saat No, dan minimal 1 baris suhu; controller mengulang resolusi window & jam pilihan di server, memastikan item sesuai, lalu menyimpan `check + answers + temperatures` dalam satu transaksi. Ditolak bila di luar jam / tidak ada item aktif.
- **Ringkasan:** `operational/buffet-submitted` menampilkan OK/NOT OK, jumlah food, jam pilihan, tanggal bisnis, dan status menunggu verifikasi.
- **Route publik:** `operational.buffet`, `operational.buffet.submit`, `operational.buffet.submitted` (di grup `throttle:60,1`).
- **Test flow:** `OperationalBuffetFlowTest` (7 test) — entry/form render, submit sukses + snapshot, remarks wajib saat No, multiple checks per hari, state tutup, section beda outlet 404, item selundupan ditolak. Akan diperluas pada Step 9.
- **Verifikasi:** `php artisan test --filter=OperationalBuffetFlowTest` → **7 passed (26 assertions)**; regresi modul → **91 passed (344 assertions)**. `php -l` & Pint PASS 8 file. Tidak ada migration baru.

**Kriteria selesai:** staff dapat mengisi buffet beberapa kali sehari dengan jam pilihan dan jam aktual tersimpan; di luar jam operasional ditolak di server.

### Step 7 — Verifikasi manager (tab Buffet)

- [x] 7.1 `OperationalChecklistReviewController@index`: tambah `$tab` (`sesi|buffet`, default `sesi`); untuk tab buffet, query `ChecklistBuffetCheck` dengan filter tanggal/outlet/status + scope pivot manager + `withCount(answers not_ok)` + `withCount(temperatures)`.
- [x] 7.2 `buffetShow`: cek `canReview`, muat `answers`, `temperatures`, `employee`, `verifier`; tampilkan tabel seluruh jawaban item + remarks + tabel suhu + info verifikator/catatan.
- [x] 7.3 `buffetVerify`: hanya `pending` → `verified` + `verified_by`/`verified_at`.
- [x] 7.4 `buffetReject`: wajib catatan min 5 karakter → `rejected` + catatan.
- [x] 7.5 `operational-checklists/index.blade.php`: tambah tab "Sesi"/"Buffet" (query string) dengan badge jumlah; pertahankan tampilan sesi existing.
- [x] 7.6 Buat view `operational-checklists/buffet-show.blade.php` (pola `show.blade.php`, tema portal).

**Hasil verifikasi Step 7:** verifikasi buffet terintegrasi di halaman existing:
- **Index:** tab "Checklist Sesi" / "Buffet" dengan badge jumlah (query `tab` dipertahankan saat filter/reset). Tab sesi tetap memakai tabel lama; tab buffet menampilkan tanggal, outlet, area, staff, jam pilihan, jumlah item, jumlah suhu, NOT OK, status, dan aksi detail. Scope pivot manager tetap berlaku.
- **Detail:** `buffetShow` menampilkan info pengisian (outlet, staff, jam pilihan/aktual, tanggal bisnis), tabel seluruh jawaban + remarks + OK/NOT OK, dan tabel log suhu. Info verifikator / catatan penolakan ditampilkan bila ada.
- **Aksi:** verify hanya untuk `pending`; reject wajib catatan min 5 karakter (SweetAlert2). Reject menyimpan `verified_by`/`verified_at`/`verification_note`.
- **Route:** `operational-checklists.buffet.show/verify/reject` didaftarkan **sebelum** `/operational-checklists/{submission}` di grup `role:Super Admin|Restaurant Manager`.
- **Test baru:** `OperationalBuffetReviewTest` (8 test) — scope manager, tab terpisah, detail, akses lintas outlet ditolak, Super Admin bisa verify, hanya pending bisa diverifikasi, reject wajib catatan, reject sukses.
- **Verifikasi:** `php artisan test --filter="OperationalBuffetReviewTest|OperationalBuffetFlowTest"` → **15 passed (58 assertions)**; regresi modul → **99 passed (376 assertions)**. `php -l` & Pint PASS 5 file. Tidak ada migration baru.

**Kriteria selesai:** manager hanya melihat & memverifikasi buffet outletnya; reject wajib catatan.

### Step 8 — Route, menu, akses

- [x] 8.1 Daftarkan route publik buffet di grup `throttle:60,1` (sebelum grup `auth`).
- [x] 8.2 Daftarkan route `operational.buffet-windows.*` di grup `role:Super Admin`.
- [x] 8.3 Daftarkan route verifikasi buffet di grup `role:Super Admin|Restaurant Manager`, **sebelum** `/operational-checklists/{submission}`.
- [x] 8.4 Tambah menu "Buffet Windows" pada `layouts/portal.blade.php` (desktop + mobile).
- [x] 8.5 Jalankan `php artisan route:list --name=operational` dan pastikan nama route unik serta urutan benar.

**Hasil verifikasi Step 8:** audit route & akses:
- **Publik (3):** `operational.buffet`, `operational.buffet.submit`, `operational.buffet.submitted` → middleware `web|throttle:60,1`, **tanpa auth**.
- **Master data (7):** 2 route buffet windows + 5 route buffet items → `web|auth|can:access-checklist-app|role:Super Admin`.
- **Verifikasi (7):** index + show/verify/reject sesi + 3 route buffet → `role:Super Admin|Restaurant Manager`; ketiga route buffet berada **sebelum** `operational-checklists.show` (urutan terverifikasi).
- Total **82 named route**, **tidak ada duplikat**.
- Menu **"Buffet Windows"** ditambahkan di `layouts/portal` dan `layouts/mantis` (desktop + mobile), termasuk state aktif dropdown.
- `php artisan route:list` masih gagal karena known issue lama `SloWebhookController`; audit dilakukan via router collection (`getRoutes/getName/gatherMiddleware`), dan `php artisan view:cache` berhasil mengompilasi seluruh Blade.
- **Verifikasi:** regresi modul **99 passed (376 assertions)**; Pint PASS 1 file. Tidak ada perubahan data.

**Kriteria selesai:** seluruh route terdaftar dengan middleware sesuai; halaman publik tetap di luar `auth`.

### Step 9 — Feature test

- [x] 9.1 `OperationalBuffetFlowTest`: entry menampilkan area buffet; form dapat dibuka tanpa login saat dalam jam operasional.
- [x] 9.2 Submit sukses: `checklist_buffet_checks` + seluruh jawaban item aktif + N temperatures tersimpan, `scheduled_time` & `checked_at` benar, `result` yes/no benar.
- [x] 9.3 Submit dua kali di tanggal sama (jam berbeda) → **dua baris** (tidak ditolak).
- [x] 9.4 Submit di luar jam operasional → ditolak dengan pesan.
- [x] 9.5 Remarks kosong saat jawaban No → validasi gagal; remarks terisi → sukses.
- [x] 9.6 Section bukan buffet / milik outlet lain → 404.
- [x] 9.7 Item dari section lain diselundupkan → validasi gagal.
- [x] 9.8 `OperationalBuffetReviewTest`: manager outlet A tidak bisa verify buffet outlet B; Super Admin bisa; reject tanpa catatan gagal; tab buffet pada index hanya menampilkan outlet manager.
- [x] 9.9 Jalankan `php artisan test --filter="Buffet|Checklist|Operational"` dan pastikan tidak ada regresi.

**Hasil verifikasi Step 9:** cakupan test end-to-end buffet:
- **`OperationalBuffetFlowTest` (10 test):** entry tanpa login + blok area buffet; form render (item + temperature); submit sukses (tanggal bisnis, `scheduled_time`, `checked_at`, 2 answers, 1 not_ok, 1 temperature); remarks wajib saat No; dua pengisian di hari yang sama; state tutup tanpa tombol submit; submit di luar jam ditolak; item tidak lengkap ditolak; section non-buffet 404; section outlet lain 404; item selundupan ditolak.
- **`OperationalBuffetReviewTest` (8 test):** manager hanya melihat outletnya; tab sesi/buffet terpisah; detail buffet; akses lintas outlet ditolak (show & verify); Super Admin bisa verify; hanya `pending` bisa diverifikasi; reject wajib catatan; reject sukses menyimpan status/catatan/verifikator.
- **Verifikasi:** `php artisan test --filter="Buffet|Checklist|Operational"` → **102 passed (384 assertions)**. Pint PASS 1 file. Tidak ada migration baru; tidak ada data development yang diubah.

**Kriteria selesai:** seluruh test hijau, termasuk 42 test modul checklist existing.

### Step 10 — Dokumentasi & finalisasi

- [x] 10.1 Tambah bagian "Buffet Checklist" di `README.md` (alur, jam operasional, pengelolaan item per area, route).
- [x] 10.2 Catat entri baru di `docs/session-log.md` (entri terbaru di atas, gabungkan bila masih dalam sesi yang sama).
- [x] 10.3 Perbarui `Last Checkpoint` di file rencana ini setelah setiap step selesai.
- [x] 10.4 Jalankan `php vendor/bin/pint` hanya pada file yang dibuat/diubah.
- [x] 10.5 Review manual: tidak ada `dd()`/`dump()`, tidak ada secret, threshold tidak bocor, validasi jam & employee hanya di server.

**Hasil verifikasi Step 10:** finalisasi selesai:
- **README:** TOC + baris Fitur Utama + bagian **Buffet Checklist** (alur, item, aturan jam, route, master data, test).
- **Session log:** entri `[2026-12-08 12:02] - Implementasi Buffet Checklist (Step 5–10)` ditambahkan di atas entri Step 1–4B.
- **Plan:** Last Checkpoint & seluruh checkbox diperbarui.
- **Pint:** PASS 27 file (model, service, controller, request, route, test).
- **Review manual:** grep tidak menemukan `dd()`/`dump()`/`var_dump()`/`console.log`, tidak ada password/secret; view publik buffet **tidak** merender `std_min`/`std_max`/`temp_max`; validasi jam & employee hanya di server.
- **Regresi final:** `php artisan test --filter="Buffet|Checklist|Operational"` → **102 passed (384 assertions)**.
- **DB:** tidak ada migration baru setelah batch 10 dan tidak ada operasi destruktif/data development yang diubah.
- **Known issue:** `php artisan route:list` masih gagal karena `SloWebhookController` (di luar lingkup); audit route via router collection sudah dilakukan di Step 8.

**Kriteria selesai:** dokumentasi diperbarui, format rapi, semua test hijau, tidak ada perubahan di luar lingkup.

---

## Execution Checklist

- [x] Step 1: Migrasi database (kolom `is_buffet` + 4 tabel buffet)
- [x] Step 2: Model & relasi (4 model + relasi di Section/Restaurant)
- [x] Step 3: Service `ChecklistBuffetResolver` & `ChecklistBuffetTemplate` + unit test
- [x] Step 4A: Master data — Section buffet, seed sekali, proteksi hapus
- [x] Step 4B: Master data — CRUD item buffet per area
- [x] Step 5: Master data — Jam operasional buffet (global + override outlet)
- [x] Step 6: Halaman publik buffet (form, jam pilihan, log suhu, submit)
- [x] Step 7: Verifikasi manager — tab Buffet (index, show, verify, reject)
- [x] Step 8: Route, menu, dan pengecekan akses
- [x] Step 9: Feature test end-to-end buffet
- [x] Step 10: Dokumentasi, Pint, dan finalisasi
