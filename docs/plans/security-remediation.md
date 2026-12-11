# Plan: Security Remediation (Perbaikan Bertahap Hasil Audit)

## Ringkasan

Rencana perbaikan bertahap untuk temuan audit keamanan pada repository `checklist_full`. Audit dilakukan source-only pada commit `f2f6b85a67c7fe3f9e65cd17850a15abc0ac66e3` (branch `dev`) dan menghasilkan **5 temuan confirmed** serta **7 lead needs-validation**.

Fokus rencana:

- **Fase 1–2 (wajib):** menutup 5 temuan confirmed — 2 High dan 3 Medium.
- **Fase 3 (sebagian butuh keputusan):** hardening SSO, webhook SLO, dan kebijakan linking/offboarding.
- **Fase 4 (disarankan):** hardening data, output, dan otorisasi yang tidak masuk temuan confirmed.
- **Fase 5 (deployment/owner):** konfigurasi aman, security header, dan verifikasi deployment.

Rencana ini **belum mengubah kode apa pun**. Setiap step mengikuti siklus TDD: tulis regression test → pastikan gagal → fix → test lulus → Pint → commit.

## Sumber Audit

- `security/REPORT.md` — laporan utama.
- `security/FINDINGS-DETAIL.md` — trace, reproduksi, dampak, dan perbaikan 5 temuan confirmed.
- `security/findings.json` — record machine-readable.
- `security/NEEDS-VALIDATION.md` — 7 lead yang belum bisa dipastikan dari source.
- `security/coverage-ledger.json` — 29 unit (17 covered, 12 candidate).
- `security/architecture.md` — ringkasan arsitektur dan trust boundary.

## Lingkup & Batasan

- **Dalam lingkup:** source aplikasi, route, controller, model, view Blade, config, migration, seeder, dan test.
- **Di luar lingkup:** `vendor/`, `node_modules/`, `public/build/`, `storage/logs/`, `.env`, `.git/`.
- **Tidak dilakukan:** exploit live, request ke deployment, perubahan database production, atau perubahan secret.
- **Fakta deployment** (TLS/proxy, nilai `.env`, kebijakan Portal SSO, isi database aktual, perilaku spreadsheet client) tetap menjadi **owner action** dan tidak dipaksa diselesaikan dari kode.
- Test memakai SQLite in-memory. **Jangan** menjalankan `migrate:fresh`/`db:wipe` terhadap database di `.env`.

## Keputusan Desain (Disepakati / Perlu Disepakati)

### Prinsip kerja

- Satu step = satu regression test + fix + verifikasi.
- Commit terpisah per step dengan format `fix:`, `test:`, `refactor:`, atau `chore:`.
- Tidak menambah dependency baru tanpa alasan kuat.
- Tidak mengubah arsitektur di luar temuan.
- Tidak menampilkan detail exception ke user; log detail di server.

### Keputusan yang perlu disepakati sebelum Fase 3

1. **Kebijakan linking SSO** — rekomendasi: cari user berdasarkan `sso_id` lebih dulu; **jangan auto-link berdasarkan email**; tolak tabrakan email dan minta admin menautkan. Ini mencegah pre-hijack, tetapi butuh migrasi untuk user legacy tanpa `sso_id`.
2. **Soft delete/arsip data audit** — rekomendasi: dipisah menjadi proyek tersendiri karena mengubah skema dan perilaku cascade delete.
3. **Security header** — mulai dari header non-CSP (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`); CSP ditunda karena banyak inline script.
4. **Test Breeze lama** — 19 test `Auth/*`, `ProfileTest`, dan `ExampleTest` sudah gagal sebelum fitur checklist karena route password tidak terdaftar. Putuskan: hapus, sesuaikan ke alur SSO, atau biarkan sebagai known failure.

## Last Checkpoint (Auto-Updated by AI)

- **Status Terakhir:** **Step 1.2, 1.3, 2.1, 2.2, 2.3, dan 3.1 SELESAI (2026-12-10).** Step 1.2: sanitasi field JSON Daily Report + escaping sink `innerHTML`. Step 1.3: seluruh embedding `{!! json_encode(...) !!}` di blok `<script>` partial Daily Report diganti `@js(...)`, termasuk varian IRD. Step 2.1: OAuth callback mewajibkan state non-kosong yang cocok sebelum token exchange. Step 2.2: filter `restaurant_id` dashboard divalidasi terhadap pivot user. Step 2.3: nama user di konfirmasi revoke di-encode dengan `@js(...)`. Step 3.1: konfigurasi SSO dipindahkan ke `config/services.php` dan controller gagal tertutup bila konfigurasi kosong. Step 1.1 belum dikerjakan.
- **File berubah Step 1.2:** `app/Http/Controllers/DailyReportController.php` (sanitizer rekursif), `resources/views/daily-reports/edit.blade.php`, `resources/views/daily-reports/create.blade.php`, `tests/Feature/DailyReportStoredXssTest.php`.
- **File berubah Step 1.3:** 8 partial `resources/views/daily-reports/partials/{form-209,form-bqt,form-chamas,form-ird,form-jm,form-nagano,form-voda,form-xfh}.blade.php` (106 occurrence diganti `@js`), `tests/Feature/DailyReportStoredXssTest.php` (tambah test IRD + assertion `assertDontSee`).
- **File berubah Step 2.1:** `app/Http/Controllers/AuthController.php` (state check wajib + `hash_equals`), `tests/Feature/Auth/OAuthCallbackStateTest.php` (baru, 4 test).
- **File berubah Step 2.2:** `app/Http/Controllers/DashboardController.php` (validasi filter outlet terhadap pivot), `tests/Feature/DashboardOutletScopeTest.php` (baru, 3 test).
- **File berubah Step 2.3:** `resources/views/users/index.blade.php` (nama user di-encode dengan `@js`), `tests/Feature/UserIndexXssTest.php` (baru, 1 test).
- **File berubah Step 3.1:** `config/services.php` (+blok `sso`), `app/Http/Controllers/AuthController.php` (config + fail closed 503), `app/Http/Api/SloWebhookController.php` (config + fail closed secret kosong), `resources/views/layouts/{portal,mantis}.blade.php` (link profil SSO pakai config), `tests/Feature/Auth/OAuthCallbackStateTest.php` (+3 test config/fail-closed).
- **Verifikasi Step 1.2 + 1.3:** `php artisan test --filter=DailyReportStoredXssTest` → **6 passed (31 assertions)**. Regresi modul checklist/buffet → **119 passed (441 assertions)**. `php artisan view:cache` → **Blade templates cached successfully**. `grep "{!! json_encode" resources/views/daily-reports` → **tidak ada hasil**.
- **Verifikasi Step 2.1:** `php artisan test --filter=OAuthCallbackStateTest` → **4 passed (26 assertions)**; sebelum fix, test tanpa state gagal dengan 500 karena callback tetap menukar token.
- **Verifikasi Step 2.2:** `php artisan test --filter=DashboardOutletScopeTest` → **3 passed (10 assertions)**; sebelum fix, manager A request outlet B mendapat 200, bukan 403.
- **Verifikasi Step 2.3:** `php artisan test --filter=UserIndexXssTest` → **1 passed (3 assertions)**; sebelum fix, response memuat `onclick="return confirm('... user &#039;);alert(document.domain);// ...')"` yang dieksekusi setelah HTML entity didekode. Setelah fix, nama di-encode sebagai `\u0027...` di dalam string JavaScript.
- **Verifikasi Step 3.1:** `php artisan test --filter=OAuthCallbackStateTest` → **8 passed (35 assertions)**. `php artisan config:cache` berhasil, test OAuth tetap hijau dengan config cache, lalu `php artisan config:clear`. `php artisan view:cache` berhasil. `grep "env('SSO_"` di `app/` dan `resources/views/layouts` → tidak ada hasil; env hanya tersisa di `config/services.php`.
- **Verifikasi full suite:** **143 passed, 19 failed**; 19 kegagalan tetap test Breeze lama (`Auth/*`, `ProfileTest`, `ExampleTest`) karena `routes/auth.php` tidak di-require, bukan regresi.
- **Catatan:** Test baru meng-extend `OperationalChecklistTestCase` langsung (Daily Report, Dashboard, Users) dan `RefreshDatabase` (OAuth); `SecurityTestCase` belum dibuat (bisa menyusul di Fase 0). `docs/session-log.md` sengaja belum diperbarui (menunggu permintaan). Commit Step 1.2, 1.3, 2.1, 2.2, 2.3, dan 3.1 belum dibuat.
- **Known issue lama:** `app/Http/Api/SloWebhookController.php` namespace tidak sesuai PSR-4 sehingga `php artisan route:list` gagal; `RoleAndUserSeeder`/`UserSeeder` masih memakai kolom `nik`; scope `UpsellingItem` memakai `users.restaurant_id` yang sudah di-drop. Dua yang pertama disentuh di Fase 3, yang ketiga di Fase 4.
- **Next Step:** Step 1.1 (cross-date overwrite) atau Step 3.2 (path SLO webhook).

## Matriks Temuan

| Fingerprint | Severity | Verdict | Fase | File utama |
|---|---|---|---|---|
| `daily-report-upselling-stored-xss` | High | confirmed | 1 | `DailyReportController.php`, `edit.blade.php`, `create.blade.php` |
| `checklist-cross-date-overwrite` | High | confirmed | 1 | `OperationalChecklistController.php` |
| `auth-oauth-state-bypass` | Medium | confirmed | 2 | `AuthController.php` |
| `dashboard-cross-outlet-targets` | Medium | confirmed | 2 | `DashboardController.php` |
| `users-index-stored-xss` | Medium | confirmed | 2 | `resources/views/users/index.blade.php` |
| `daily-report-vip-remarks-stored-xss` | — | needs validation | 1 | `form-ird.blade.php`, `edit.blade.php`, `create.blade.php` |
| `slo-webhook-class-path` | — | needs validation | 3 | `app/Http/Api/SloWebhookController.php` |
| `slo-webhook-empty-secret` | — | needs validation | 3 | `SloWebhookController.php` |
| `sso-app-access-not-enforced` | — | needs validation | 3 | `AuthController.php`, `AppServiceProvider.php` |
| `auth-email-account-linking` | — | needs validation | 3 | `AuthController.php`, `ProfileController.php` |
| `daily-report-excel-formula-injection` | — | needs validation | 4 | `DailyReportsExport.php` |
| `session-cookie-transport` | — | needs validation | 5 | `config/session.php`, `.env.example` |

## Aturan Test

- Base class `tests/Feature/OperationalChecklistTestCase.php` **tidak boleh dihapus/diubah**; ia menangani remap koneksi `mysql` ke SQLite in-memory dan `migrate:fresh` per test.
- Buat `tests/Feature/SecurityTestCase.php` yang **extends** `OperationalChecklistTestCase`, lalu tambahkan helper:
  - `makeRole(string $name): Role`
  - `makeUserWithRole(string $role, array $restaurantIds = []): User`
- Test yang tidak membutuhkan `Restaurant` boleh memakai `RefreshDatabase` biasa.
- Jalankan test spesifik dengan `php artisan test --filter=<NamaTest>`.
- Jalankan Pint hanya pada file yang diubah: `php vendor/bin/pint <file>`.
- Jangan menjalankan test yang menyentuh database development.

---

## Fase 0 — Baseline & Test Harness

**Tujuan:** mengetahui kondisi awal dan menyiapkan base test tanpa menyentuh base class checklist.

### Step 0.1 — Baseline

- [ ] 0.1.1 Buat branch kerja `security/remediation` (atau worktree terpisah).
- [ ] 0.1.2 Jalankan `php artisan test` dan catat hasilnya di `Last Checkpoint`.
- [ ] 0.1.3 Bedakan **pre-existing failure** (19 test Breeze/Auth/Profile/Example) dari failure baru.
- [ ] 0.1.4 Jalankan `php artisan route:list`; catat bahwa route:list gagal karena SLO controller (akan diperbaiki Fase 3).

**Kriteria selesai:** baseline tercatat; tidak ada failure baru yang tidak diketahui.

### Step 0.2 — SecurityTestCase

- [ ] 0.2.1 Buat `tests/Feature/SecurityTestCase.php` yang extends `OperationalChecklistTestCase`.
- [ ] 0.2.2 Tambah `makeRole()` dan `makeUserWithRole()`.
- [ ] 0.2.3 Pastikan `php artisan test --filter=OperationalChecklistFlowTest` tetap hijau.

**Kriteria selesai:** test keamanan baru bisa membuat role/user/restaurant tanpa mengubah base class lama.

### Step 0.3 — (Opsional) Rapikan test Breeze mati

- [ ] 0.3.1 Inventarisasi test `tests/Feature/Auth/*`, `ProfileTest`, `ExampleTest` yang menguji route tidak terdaftar.
- [ ] 0.3.2 Putuskan: hapus, tandai skip dengan alasan, atau daftarkan route jika memang diinginkan.
- [ ] 0.3.3 Jangan campur keputusan ini dengan fix keamanan.

**Kriteria selesai:** keputusan tercatat; tidak ada test yang dihapus tanpa persetujuan.

---

## Fase 1 — High Severity (Wajib)

### Step 1.1 — Perbaiki penimpaan checklist lintas tanggal

**File:** `app/Http/Controllers/Operational/OperationalChecklistController.php:187-202`

**Masalah:** `updateOrCreate` memakai key `(restaurant_id, section_id, session_type)` tanpa `date`. Jika hanya ada baris tanggal sebelumnya, baris itu dipilih, tanggalnya diubah, jawabannya diganti, dan status verifikasinya direset.

**Perubahan:** masukkan `date` ke key:

```php
[
    'restaurant_id' => $restaurant->id,
    'section_id' => $section->id,
    'session_type' => $session['session_type'],
    'date' => $session['business_date'],
]
```

- [ ] 1.1.1 Tulis `tests/Feature/ChecklistCrossDateTest.php`:
  - submit section/sesi di tanggal D;
  - tandai baris D sebagai `verified` + `verified_by` + `verified_at` + `verification_note`;
  - travel ke D+1, submit section/sesi yang sama;
  - assert 2 baris, baris D tidak berubah, baris D+1 `pending`.
- [ ] 1.1.2 Jalankan test; pastikan **gagal** sebelum fix.
- [ ] 1.1.3 Terapkan perubahan key.
- [ ] 1.1.4 Jalankan test; pastikan **lulus**.
- [ ] 1.1.5 Pint file yang diubah; commit `fix: prevent checklist submission overwriting prior date`.

**Kriteria selesai:** submit tanggal baru tidak pernah mengubah baris tanggal lama; status verifikasi historis tetap utuh.

### Step 1.2 — Sanitasi Stored XSS Daily Report

**File:**
- `app/Http/Controllers/DailyReportController.php` — `sanitizeSessionData()` (baris 378-409)
- `resources/views/daily-reports/edit.blade.php` — baris 267, 374-375, 472
- `resources/views/daily-reports/create.blade.php` — baris 329, 436-437, 534

**Masalah:** `upselling_data`, `vip_remarks`, dan `staff_on_duty` di-decode tanpa validasi nested, lalu nama/posisi dimasukkan ke `innerHTML` tanpa `escapeHtml()`. Jalur draft melewati validasi konten.

**Perubahan:**
- [x] 1.2.1 Di `sanitizeSessionData()`, pastikan `$data` adalah array; untuk `upselling_data`, `vip_remarks`, dan `staff_on_duty`:
  - validasi bentuk array;
  - `strip_tags()` pada `name`/`position`/staff name;
  - batas panjang 255;
  - cast `pax`/`qty` ke integer;
  - drop item yang tidak valid;
  - jangan 500 untuk payload malformed.
- [x] 1.2.2 Di `renderUpsellingTable`, `renderVipTable`, `renderStaffTable` (edit + create), bungkus semua nilai turunan JSON dengan `escapeHtml(String(value ?? ''))`.
- [x] 1.2.3 Pastikan `escapeHtml` tersedia di kedua halaman (sudah ada; jangan duplikasi implementasi baru).
- [x] 1.2.4 Tulis `tests/Feature/DailyReportStoredXssTest.php`:
  - `test_draft_submission_sanitizes_malicious_json_fields`: POST draft dengan `<img src=x onerror=...>`; assert DB tidak mengandung `<`/`onerror`.
  - `test_safe_json_values_are_preserved`: memastikan teks sah tidak berubah.
  - `test_malformed_session_payload_does_not_error`: kirim `session[breakfast]` bukan array; assert tidak 500.
  - `test_create_renderer_escapes_json_derived_values` dan `test_edit_renderer_escapes_json_derived_values`: memastikan renderer memakai `escapeHtml`.
- [x] 1.2.5 Jalankan test; pastikan gagal sebelum fix, lulus setelah fix.
- [x] 1.2.6 Jalankan Pint pada file yang diubah (PASS).
- [ ] 1.2.7 Commit `fix: sanitize and escape daily report JSON fields` (menunggu instruksi).

**Hasil verifikasi Step 1.2:** sanitizer rekursif membersihkan `staff_on_duty`, `upselling_data`, dan `vip_remarks` (termasuk struktur Nagano per floor), membatasi panjang teks, dan tidak error untuk payload malformed. Renderer edit/create memakai `escapeHtml(String(...))`. Test baru **5 passed (27 assertions)**; regresi modul **119 passed (441 assertions)**; full suite **130 passed, 19 failed** (19 failure Breeze lama).

**Kriteria selesai:** payload HTML tidak tersimpan mentah dan tidak dieksekusi saat halaman edit/create dibuka.

### Step 1.3 — Embedding JSON aman + varian IRD

**File:** semua partial `resources/views/daily-reports/partials/*.blade.php` yang punya `{!! json_encode(...) !!}` di blok `<script>` (minimal `form-209`, `form-ird`, `form-xfh`, `form-nagano`).

**Masalah:** `{!! json_encode(...) !!}` menaruh data user mentah ke dalam script. Walaupun `json_encode` meng-escape `/`, praktik yang lebih aman adalah `@js()` yang meng-encode `<`, `>`, kutip, dan karakter berbahaya.

**Perubahan:**
- [x] 1.3.1 Ganti `{!! json_encode($value) !!}` di blok `<script>` menjadi `@js($value)`.
- [x] 1.3.2 Jangan ubah `json_encode` yang dirender di atribut `value="{{ ... }}"` (sudah di-escape Blade).
- [x] 1.3.3 Verifikasi dengan `grep "{!! json_encode" resources/views/daily-reports` — tidak ada hasil; `json_encode` yang tersisa hanya di atribut `value="{{ ... }}"` dan variabel PHP.
- [x] 1.3.4 Ini sekaligus menutup varian `daily-report-vip-remarks-stored-xss` (IRD) karena renderer-nya sama.
- [x] 1.3.5 Tambah assertion di `DailyReportStoredXssTest`: HTML edit tidak mengandung payload `<img ...>` mentah dari data legacy; ditambah test khusus outlet IRD.
- [x] 1.3.6 Jalankan Pint pada file test (PASS); partial Blade tidak diproses Pint.
- [ ] 1.3.7 Commit `fix: embed daily report JSON with @js` (menunggu instruksi).

**Hasil verifikasi Step 1.3:** 106 occurrence `{!! json_encode(...) !!}` pada 8 partial diganti `@js(...)`. `@js` memakai `JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT`, sehingga `<`, `>`, `&`, kutip tunggal/ganda di-encode dan data tidak bisa keluar dari konteks `<script>`. Test `DailyReportStoredXssTest` **6 passed (31 assertions)**; full suite **131 passed, 19 failed** (19 failure Breeze lama). `php artisan view:cache` berhasil mengompilasi seluruh Blade.

**Kriteria selesai:** data user tidak bisa keluar dari konteks script; varian IRD tercakup.

**Gate Fase 1:** `php artisan test --filter="ChecklistCrossDateTest|DailyReportStoredXssTest"` hijau; manual browser check tidak memunculkan `alert()`.

---

## Fase 2 — Medium Severity (Wajib)

### Step 2.1 — Perbaiki OAuth state bypass

**File:** `app/Http/Controllers/AuthController.php:33-36`

**Masalah:** state hanya dibandingkan jika `strlen($state) > 0`; state sesi kosong melewati pengecekan dan callback tetap menukar kode lalu `Auth::login()`.

**Perubahan:**
- [x] 2.1.1 Wajibkan `$state` non-kosong dan `$incoming` berupa string.
- [x] 2.1.2 Bandingkan dengan `hash_equals`.
- [x] 2.1.3 Tolak sebelum penukaran token jika state hilang, bukan string, atau tidak cocok.

```php
$state = $request->session()->pull('state');
$incomingState = $request->input('state');

if (!is_string($state) || $state === '' || !is_string($incomingState) || !hash_equals($state, $incomingState)) {
    return redirect('/')->withErrors(['error' => 'State mismatch. Silakan coba login kembali.']);
}
```

- [x] 2.1.4 Tulis `tests/Feature/Auth/OAuthCallbackStateTest.php`:
  - state kosong → redirect error, `Http::assertNothingSent()`, tetap guest;
  - state mismatch → sama;
  - `state[]=x` (array) → ditolak tanpa TypeError;
  - state cocok + `Http::fake()` → berhasil login.
- [x] 2.1.5 Jalankan test; pastikan gagal sebelum fix, lulus setelah fix.
- [x] 2.1.6 Jalankan Pint pada file yang diubah (PASS).
- [ ] 2.1.7 Commit `fix: require matching OAuth state on callback` (menunggu instruksi).

**Hasil verifikasi Step 2.1:** sebelum fix, callback tanpa state sesi tetap menukar token dan berakhir 500 (`Trying to access array offset on value of type null`). Setelah fix, callback dengan state kosong/mismatch/array ditolak sebelum HTTP call; state yang cocok tetap login. Test **4 passed (26 assertions)**; full suite **135 passed, 19 failed** (19 failure Breeze lama).

**Kriteria selesai:** callback tanpa state selalu ditolak sebelum token exchange.

### Step 2.2 — Perbaiki kebocoran target/budget lintas outlet

**File:** `app/Http/Controllers/DashboardController.php:19-20, 226-233`

**Masalah:** `restaurant_id` dari query string tidak divalidasi terhadap pivot `restaurant_user`; manager outlet A bisa memuat outlet B dan menghitung target/budget B.

**Perubahan:**
- [x] 2.2.1 Setelah membaca `restaurant_id`, hitung himpunan outlet yang diizinkan:
  - Super Admin: semua outlet (tidak dibatasi);
  - lainnya: `$user->restaurants->pluck('id')`.
- [x] 2.2.2 Jika ID di luar himpunan → `abort(403, 'Unauthorized outlet filter.')`; ID non-integer juga ditolak.
- [x] 2.2.3 Pastikan `Restaurant::where('id', ...)`, `calculateProratedTarget()`, dan loop breakdown hanya memakai ID yang lolos.
- [x] 2.2.4 Tulis `tests/Feature/DashboardOutletScopeTest.php`:
  - manager A request B → 403;
  - manager A request A → 200;
  - Super Admin request B → 200;
  - response untuk A tidak memuat target B.
- [x] 2.2.5 Jalankan Pint pada file yang diubah (PASS).
- [ ] 2.2.6 Commit `fix: scope dashboard restaurant filter to user outlets` (menunggu instruksi).

**Hasil verifikasi Step 2.2:** filter `restaurant_id` sekarang divalidasi sebagai integer dan dicek terhadap pivot `restaurant_user` untuk non-Super-Admin. Manager A request outlet B → 403; manager A request outlet A → 200; Super Admin request B → 200. Test **3 passed (10 assertions)**; full suite **138 passed, 19 failed** (19 failure Breeze lama).

**Kriteria selesai:** filter outlet tidak bisa dipakai untuk membaca target/budget outlet lain.

### Step 2.3 — Perbaiki Stored XSS konfirmasi Revoke User

**File:** `resources/views/users/index.blade.php:180`

**Masalah:** nama user diinterpolasi ke string JavaScript dalam `onclick`; HTML escaping Blade didekode sebelum parser JavaScript.

**Perubahan:**
- [x] 2.3.1 Ganti interpolasi mentah dengan `@js(...)`:

```blade
onclick="return confirm(@js('Apakah Anda yakin ingin mencabut hak akses user '.$user->name.' dari aplikasi ini?'))"
```

- [x] 2.3.2 Alternatif `data-user-name` + event listener tidak diperlukan; implementasi memakai `@js`.
- [x] 2.3.3 Tulis `tests/Feature/UserIndexXssTest.php`:
  - buat user dengan nama `');alert(document.domain);//`;
  - acting sebagai Super Admin, GET `/users`;
  - assert response OK dan nama di-encode sebagai `\u0027...` di handler, bukan `&#039;...`.
- [x] 2.3.4 Jalankan Pint pada file yang diubah (PASS).
- [ ] 2.3.5 Commit `fix: encode user name in revoke confirmation` (menunggu instruksi).

**Hasil verifikasi Step 2.3:** sebelum fix, handler revoke berisi `user &#039;);alert(document.domain);//` — HTML entity didekode browser menjadi kutip yang memutus string JavaScript. Setelah fix, `@js` meng-encode nama menjadi `\u0027...` di dalam string, dan nama di tabel tetap di-escape Blade. Test **1 passed (3 assertions)**; full suite **139 passed, 19 failed** (19 failure Breeze lama). `php artisan view:cache` berhasil.

**Kriteria selesai:** nama user diperlakukan sebagai data, bukan kode JavaScript.

**Gate Fase 2:** `php artisan test --filter="OAuthCallbackStateTest|DashboardOutletScopeTest|UserIndexXssTest"` hijau; tidak ada failure baru.

---

## Fase 3 — SSO & Webhook Hardening

> Sebagian step di fase ini membutuhkan keputusan produk/deployment. Jangan implementasi step 3.4–3.6 tanpa persetujuan.

### Step 3.1 — Pindahkan konfigurasi SSO ke `config/services.php`

- [x] 3.1.1 Tambah konfigurasi `sso` di `config/services.php`:
  - `client_id`, `client_secret`, `redirect_uri`, `portal_url`, `webhook_secret` dari env.
- [x] 3.1.2 Ganti semua `env('SSO_*')` di `AuthController` (redirect, callback, logout), `SloWebhookController`, dan link profil di layout portal/mantis dengan `config('services.sso.*')`.
- [x] 3.1.3 Fail closed bila konfigurasi wajib kosong: `abort(503)` di `AuthController`; webhook SLO mengembalikan 503 bila secret kosong.
- [x] 3.1.4 Sesuaikan test OAuth/SLO memakai `config([...])`, bukan `env()`.
- [x] 3.1.5 Verifikasi `config:cache` tidak memutus login (test OAuth tetap hijau dengan config cache).
- [ ] 3.1.6 Commit `refactor: move SSO configuration to services config` (menunggu instruksi).

**Hasil verifikasi Step 3.1:** konfigurasi SSO kini hanya dibaca dari `config('services.sso.*')`; `env('SSO_*')` hanya tersisa di `config/services.php`. `AuthController` menolak dengan 503 bila `portal_url`/`client_id`/`client_secret`/`redirect_uri` kosong. `SloWebhookController` mengembalikan 503 bila `webhook_secret` kosong. Test `OAuthCallbackStateTest` **8 passed (35 assertions)**; `config:cache` berhasil dan test tetap hijau; full suite **143 passed, 19 failed** (19 failure Breeze lama).

**Kriteria selesai:** `config:cache` tidak memutus login/HMAC; konfigurasi kosong tidak menghasilkan request ke URL kosong.

### Step 3.2 — Perbaiki path class SLO webhook

- [ ] 3.2.1 Pindahkan `app/Http/Api/SloWebhookController.php` → `app/Http/Controllers/Api/SloWebhookController.php` (namespace sudah benar).
- [ ] 3.2.2 Hapus file lama; pastikan `routes/api.php` tetap mengimpor namespace yang benar.
- [ ] 3.2.3 Tulis `tests/Feature/SloWebhookTest.php`:
  - signature salah → 401;
  - secret kosong → 503;
  - signature valid + user/sesi dummy → baris `sessions` terhapus, 200.
- [ ] 3.2.4 Jalankan `php artisan route:list`; pastikan tidak lagi gagal karena SLO controller.
- [ ] 3.2.5 Commit `fix: move SLO webhook controller to PSR-4 path`.

**Kriteria selesai:** route SLO resolve; revoke sesi berfungsi saat signature valid.

### Step 3.3 — Fail closed untuk secret SLO + rate limit

- [ ] 3.3.1 Di `SloWebhookController`, baca secret dari config; jika kosong → log error + `503`.
- [ ] 3.3.2 Jangan pernah memanggil `hash_hmac` dengan secret kosong.
- [ ] 3.3.3 Tambah `throttle:60,1` pada `POST /api/sso/slo`.
- [ ] 3.3.4 Tambah `throttle:30,1` pada `/auth/callback` (dan pertimbangkan `/auth/redirect`).
- [ ] 3.3.5 Sanitasi `sso_id` di log (jangan log nilai mentah tanpa batas/karakter kontrol).
- [ ] 3.3.6 Test: secret kosong → 503; signature dengan secret kosong tidak diterima.
- [ ] 3.3.7 Commit `fix: fail closed and rate limit SSO webhook`.

**Kriteria selesai:** endpoint tidak bisa dipakai dengan secret kosong; pengulangan request dibatasi.

### Step 3.4 — Keputusan: kebijakan linking SSO

**Butuh persetujuan.** Rekomendasi:

- [ ] 3.4.1 Cari user berdasarkan `sso_id` terlebih dahulu.
- [ ] 3.4.2 **Jangan auto-link berdasarkan email.** Jika email sudah dipakai akun lokal dengan `sso_id` berbeda/kosong → tolak login dan minta admin menautkan.
- [ ] 3.4.3 User baru dibuat hanya jika email belum terpakai.
- [ ] 3.4.4 Buat test pre-hijack: user lokal dengan email korban + `sso_id` null; login SSO korban → ditolak, bukan terikat.
- [ ] 3.4.5 Siapkan rencana migrasi user legacy yang belum punya `sso_id` (admin-assisted linking).

**Kriteria selesai:** identitas Portal tidak bisa mengikat akun lokal hanya dengan email yang bisa diklaim.

### Step 3.5 — Keputusan: flag akses Portal & middleware mati

- [ ] 3.5.1 Jika payload Portal menyediakan `access_checklist`/`is_active`, enforce sebelum `Auth::login()`.
- [ ] 3.5.2 Jika tidak tersedia, hapus `CheckGlobalChecklistAccess` (dead code) atau implementasikan method yang benar.
- [ ] 3.5.3 Jangan biarkan gate `access-checklist-app` menerima user yang seharusnya tidak punya akses aplikasi.
- [ ] 3.5.4 Test dengan profil palsu: `is_active=false` / `access_checklist=false` → ditolak (jika flag tersedia).

**Kriteria selesai:** tidak ada middleware mati yang memberi rasa aman palsu; keputusan Portal tercatat.

### Step 3.6 — Keputusan: offboarding durable

- [ ] 3.6.1 Putuskan: penanda deny lokal (`access_revoked_at`/soft delete) atau revoke di Portal.
- [ ] 3.6.2 Pastikan `UserController::destroy` tidak hanya menghapus baris lokal yang bisa di-JIT-create ulang.
- [ ] 3.6.3 Test: user yang di-offboard tidak bisa login SSO lagi sampai diaktifkan kembali.

**Kriteria selesai:** offboarding tidak kembali hidup hanya karena user login SSO lagi.

**Gate Fase 3:** `php artisan route:list` berhasil; test SLO/OAuth hijau; keputusan 3.4–3.6 tercatat.

---

## Fase 4 — Hardening Data & Output

### Step 4.1 — Batasi rentang tanggal dashboard/export

- [ ] 4.1.1 Validasi `start_date`/`end_date` di `DashboardController::index`, `exportExcel`, `exportPdfBulk`.
- [ ] 4.1.2 Tolak rentang lebih dari batas (mis. 366 hari) dengan 422/redirect error.
- [ ] 4.1.3 Test `tests/Feature/DashboardDateRangeTest.php`: rentang 10 tahun → ditolak.
- [ ] 4.1.4 Commit `fix: bound dashboard and export date ranges`.

### Step 4.2 — Perbaiki `contains($id)` pada koleksi model

**File:** `app/Http/Controllers/DashboardController.php:483`, `app/Http/Controllers/RevenueTargetController.php:52`

- [ ] 4.2.1 Ganti `contains($id)` dengan `contains('id', $id)` atau closure `contains(fn ($r) => (int) $r->id === (int) $id)`.
- [ ] 4.2.2 Test: manager bisa akses analytics outlet sendiri; manager bisa menyimpan target outlet sendiri; outlet asing tetap 403.
- [ ] 4.2.3 Commit `fix: correct outlet membership checks`.

### Step 4.3 — Batasi transisi reject Daily Report

**File:** `app/Http/Controllers/DailyReportController.php:299-316`

- [ ] 4.3.1 Hanya izinkan reject dari status `submitted`.
- [ ] 4.3.2 Test `tests/Feature/DailyReportRejectTransitionTest.php`: report `approved` tidak berubah menjadi `draft`; report `submitted` bisa di-reject.
- [ ] 4.3.3 Commit `fix: restrict report rejection to submitted status`.

### Step 4.4 — Netralisasi formula injection di export Excel

**File:** `app/Exports/DailyReportsExport.php:105-123`

- [ ] 4.4.1 Gunakan `setCellValueExplicit(..., DataType::TYPE_STRING)` untuk sel teks.
- [ ] 4.4.2 Prefix `'` untuk nilai yang dimulai `=`, `+`, `-`, `@`, tab, atau CR.
- [ ] 4.4.3 Terapkan pada `staffNames`, `remarks`, `user->name`, `approver->name`, dan `restaurant->name`.
- [ ] 4.4.4 Test `tests/Feature/DailyReportExcelExportTest.php`: remarks `=1+1`, staff `+cmd`; export; baca XLSX; assert sel bertipe string, bukan formula.
- [ ] 4.4.5 Commit `fix: neutralize spreadsheet formulas in exports`.

### Step 4.5 — Perbaiki toast & flash exception

**File:** `resources/views/layouts/portal.blade.php:651`, `resources/views/layouts/mantis.blade.php:651`, `app/Http/Controllers/DailyReportController.php` (catch block).

- [ ] 4.5.1 Ganti `toast.innerHTML` dengan pembuatan elemen + `textContent` untuk pesan.
- [ ] 4.5.2 Untuk pesan validasi multi-baris, bangun `<ul>`/`<li>` dengan `textContent`, bukan `innerHTML`.
- [ ] 4.5.3 Di catch block, log exception dan flash pesan generik; jangan tampilkan `$e->getMessage()` ke user.
- [ ] 4.5.4 Test: flash error berisi `<img>` tidak muncul mentah dan tidak dieksekusi.
- [ ] 4.5.5 Commit `fix: render toast messages as text`.

### Step 4.6 — Guard last Super Admin

**File:** `app/Http/Controllers/UserController.php:31-62`

- [ ] 4.6.1 Saat update, jika target satu-satunya Super Admin dan role baru bukan Super Admin → tolak.
- [ ] 4.6.2 Test `tests/Feature/UserManagementGuardTest.php`: satu admin tidak bisa diturunkan; dua admin bisa.
- [ ] 4.6.3 Commit `fix: prevent demoting the last super admin`.

### Step 4.7 — Perbaiki scope `UpsellingItem` yang basi

**File:** `app/Models/UpsellingItem.php:27`, `app/Http/Controllers/DailyReportController.php:177`

- [ ] 4.7.1 Ganti `$user->restaurant_id` dengan pivot `$user->restaurants->pluck('id')` (atau hapus scope dan filter eksplisit).
- [ ] 4.7.2 Test: manager A tidak melihat item B.
- [ ] 4.7.3 Commit `fix: scope upselling items by outlet pivot`.

### Step 4.8 — Opsional (butuh keputusan)

- [ ] 4.8.1 Soft delete/arsip untuk `DailyReport`, `ChecklistSubmission`, `User` agar cascade delete tidak menghapus riwayat audit.
- [ ] 4.8.2 Block pindah outlet section jika sudah ada submission/pertanyaan.
- [ ] 4.8.3 Transaksi & backup pada `app:import-sync-users`.

**Gate Fase 4:** seluruh test Fase 4 hijau; tidak ada perubahan perilaku di luar yang diminta.

---

## Fase 5 — Config & Deployment

### Step 5.1 — `.env.example` & default cookie aman

- [ ] 5.1.1 Set `APP_DEBUG=false` di `.env.example`.
- [ ] 5.1.2 Dokumentasikan `SESSION_SECURE_COOKIE=true` untuk production dan `SESSION_SAME_SITE=lax`.
- [ ] 5.1.3 Di `config/session.php`, beri default aman: `'secure' => env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')`.
- [ ] 5.1.4 Jangan ubah `.env` aktual.
- [ ] 5.1.5 Commit `chore: harden example environment defaults`.

### Step 5.2 — Security headers (non-CSP)

- [ ] 5.2.1 Buat `app/Http/Middleware/SecurityHeaders.php`.
- [ ] 5.2.2 Tambah header: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`.
- [ ] 5.2.3 HSTS hanya jika `$request->isSecure()` dan production.
- [ ] 5.2.4 Daftarkan middleware di `bootstrap/app.php` (web group).
- [ ] 5.2.5 Test `tests/Feature/SecurityHeadersTest.php`.
- [ ] 5.2.6 Commit `feat: add security headers middleware`.

### Step 5.3 — Checklist deployment/owner

- [ ] 5.3.1 HTTPS-only; verifikasi TLS/proxy dan `TrustProxies`.
- [ ] 5.3.2 `APP_DEBUG=false`; `config:cache` dengan nilai SSO yang benar.
- [ ] 5.3.3 Pastikan `SSO_WEBHOOK_SECRET` kuat dan non-kosong.
- [ ] 5.3.4 Rotasi password seed `superadmin@tanly.id`.
- [ ] 5.3.5 Hapus/blokir `public/template/dist/**` dari document root.
- [ ] 5.3.6 Verifikasi kebijakan akses/offboarding Portal.
- [ ] 5.3.7 Cek outlet IRD dan kebijakan spreadsheet client.
- [ ] 5.3.8 Verifikasi cookie session `Secure`/`HttpOnly`/`SameSite` di browser.

**Gate Fase 5:** config aman; header terpasang; checklist deployment ditandatangani owner.

---

## Matriks Regression Test

| Test | Menutup | Perintah |
|---|---|---|
| `ChecklistCrossDateTest` | cross-date overwrite | `php artisan test --filter=ChecklistCrossDateTest` |
| `DailyReportStoredXssTest` | upselling/VIP/staff XSS + IRD | `php artisan test --filter=DailyReportStoredXssTest` |
| `OAuthCallbackStateTest` | OAuth state bypass | `php artisan test --filter=OAuthCallbackStateTest` |
| `DashboardOutletScopeTest` | cross-outlet target/budget | `php artisan test --filter=DashboardOutletScopeTest` |
| `UserIndexXssTest` | revoke user XSS | `php artisan test --filter=UserIndexXssTest` |
| `SloWebhookTest` | SLO path/secret/session revoke | `php artisan test --filter=SloWebhookTest` |
| `DashboardDateRangeTest` | date range amplification | `php artisan test --filter=DashboardDateRangeTest` |
| `DailyReportRejectTransitionTest` | reject approved report | `php artisan test --filter=DailyReportRejectTransitionTest` |
| `DailyReportExcelExportTest` | formula injection | `php artisan test --filter=DailyReportExcelExportTest` |
| `UserManagementGuardTest` | last Super Admin | `php artisan test --filter=UserManagementGuardTest` |
| `SecurityHeadersTest` | header presence | `php artisan test --filter=SecurityHeadersTest` |

## Manual Verification Checklist

- [ ] Buka halaman edit/create Daily Report dengan payload `<img src=x onerror=alert(1)>`; tidak ada `alert()`, nama tampil sebagai teks.
- [ ] Buka `/users` sebagai Super Admin dengan nama user berisi `');alert(1);//`; klik Revoke; tidak ada eksekusi.
- [ ] Login SSO dengan callback tanpa state → ditolak; dengan state yang cocok → berhasil.
- [ ] Manager outlet A request `/dashboard?restaurant_id=<B>` → 403; request A → normal.
- [ ] Kirim SLO webhook dengan signature salah → 401; secret kosong → 503; signature valid → sesi terhapus.
- [ ] Export Excel dengan remarks `=1+1`; buka di spreadsheet; sel diperlakukan sebagai teks.
- [ ] Periksa `Set-Cookie` session: `Secure`, `HttpOnly`, `SameSite` sesuai kebijakan.
- [ ] Jalankan `php artisan route:list`; tidak ada error.

## Risiko & Catatan

- **SSO linking** (Step 3.4) berpotensi memblokir user legacy yang belum punya `sso_id`; butuh rencana migrasi.
- **Soft delete** (Step 4.8) mengubah skema dan query; pisahkan dari perbaikan keamanan inti.
- **Security header/CSP** (Step 5.2) bisa memblokir inline script; mulai dari header non-CSP.
- **Perubahan `.env.example`** bisa memengaruhi setup lokal; dokumentasikan dengan jelas.
- **19 test Breeze lama** sudah gagal sebelum pekerjaan ini; jangan dianggap regresi baru.
- **Test harness:** `OperationalChecklistTestCase` tidak boleh diubah; test keamanan baru meng-extend lewat `SecurityTestCase`.
- **Known issue:** `route:list` gagal sebelum Step 3.2; jangan menilai route sebelum perbaikan itu.
- **Tidak ada sandbox OS** pada audit awal; verifikasi runtime/browser tetap diperlukan untuk XSS dan cookie.

## Execution Checklist

- [ ] Fase 0: Baseline, `SecurityTestCase`, inventarisasi test Breeze
- [ ] Fase 1: Cross-date overwrite, Daily Report XSS, embedding `@js`
- [ ] Fase 2: OAuth state, dashboard outlet scope, users revoke XSS
- [ ] Fase 3: SSO config, SLO path/secret/rate limit, keputusan linking/access/offboarding
- [ ] Fase 4: Date range, `contains($id)`, reject transition, Excel formula, toast, last admin, UpsellingItem scope
- [ ] Fase 5: `.env.example`, cookie default, security headers, checklist deployment
