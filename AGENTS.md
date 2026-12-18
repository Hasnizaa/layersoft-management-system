# AGENTS.md — Layersoft Management System

Sistem pengurusan dalaman untuk staff Layersoft. Baca fail ini sepenuhnya sebelum buat sebarang perubahan.

## Stack
- PHP 8.3, Laravel 13 (Laravel 11 tidak lagi menerima security fix dan disekat oleh Composer), MySQL
- Auth: Laravel Breeze (Blade)
- Frontend: Blade + Tailwind CSS + Alpine.js
- PDF: barryvdh/laravel-dompdf. DOCX: phpoffice/phpword
- Queue: driver `database`. Email: SMTP (konfigurasi di `.env`)
- Calendar: spatie/laravel-google-calendar (fasa akhir)
- Drag-and-drop kanban: SortableJS

## Peraturan umum
- Bahasa UI: Dwibahasa Bahasa Melayu (`ms`, lalai) dan English (`en`). Semua teks UI mesti guna `__()` dengan kunci dalam `lang/en.json` dan `lang/ms.json`; modul baharu mesti ada kedua-duanya. Kod dan nama table/kolum dalam English.
- Satu modul satu masa. Setiap modul siap dengan: migration, model, Form Request, controller, policy/middleware, view, feature test.
- Guna Form Request untuk validasi. Logik berat letak dalam Service class (`app/Services`).
- Jangan hardcode `localhost` atau path. Guna `.env` dan `config()`.
- Jangan ubah modul lain tanpa diminta. Commit kecil dan jelas.
- Semua query ikut authorization. Jangan percaya input client.

## Role dan akses (fungsi USC)
- Dua role sahaja: `admin` dan `user` (kolum `is_admin` pada `users`).
- Admin tetapkan modul yang boleh dilihat oleh setiap user melalui matrix checkbox (baris = user, lajur = modul).
- Table `module_user` (user_id, module, can_view). Modul: `leave`, `claim`, `memo`, `project`, `helpdesk`, `calendar`, `documents`.
- Akses dikuatkuasakan dengan middleware `can.access:<module>` pada route. Menyembunyikan menu sahaja tidak cukup.
- Admin sentiasa boleh akses semua modul.
- Semua **approval** (cuti, claim) admin sahaja. User hanya apply dan lihat status sendiri.

## Struktur navigasi dan peraturan skop data
- Menu dijana daripada `config/navigation.php` (melalui `NavigationService`), tiga kumpulan: **Saya**, **Kerja**, **Pentadbiran**. Admin tidak mempunyai halaman peribadi cuti/tuntutan.
- Dokumen (akan datang): user dengan akses hanya nampak dokumen yang dicipta sendiri; admin nampak semua.
- Meja Bantuan (akan datang): staf hanya nampak tiket yang ditugaskan kepadanya; admin nampak semua dan boleh assign.
- Projek (akan datang): staf hanya nampak board yang beliau jadi ahli; admin nampak semua.
- Setiap modul baharu mesti mendaftar dalam `config/navigation.php`.

## Modul
1. User management + matrix akses modul + login (user dan admin)
2. Cuti: AL, MC (MC wajib attachment). Apply, admin approve/reject, notifikasi sistem + email
3. Memo: upload, senarai, susun ikut tarikh/kategori, lihat memo lama
4. Claim: borang + item + attachment resit, admin approve
5. Project management: gaya Trello (boards, columns, cards, assignee, due date, comment)
6. Help desk: form awam (tanpa login) untuk client. Auto cipta ticket, email pengesahan dengan link tracking (token). Staff assign, reply, tukar status
7. Calendar: sambung Google Calendar
8. Dokumen: quotation, invoice, delivery order, debit note. Auto generate, simpan sebagai PDF atau DOCX
9. Dashboard admin dan dashboard user

## Running number dokumen, status dan semakan (revision)
- Format: `LYSM.<KOD JENIS>.<tahun 2 digit>.<3 digit>`, contoh `LYSM.INV.26.001` (awalan dikonfigurasi di `config/documents.php`).
- Kod jenis: `INV` (invoice), `QUO` (quotation), `DN` (debit note), `DO` (delivery order; tiada harga/jumlah).
- Setiap jenis ada counter sendiri dan masing-masing mula dari `001` (contoh `LYSM.QUO.26.001` dan `LYSM.INV.26.001` wujud serentak).
- Counter reset setiap tahun mengikut tahun `doc_date`. Table `number_sequences` (`doc_type`, `year`, `last_number`), unique pada `(doc_type, year)`.
- Semua penjanaan nombor dilaksanakan dalam `app/Services/DocumentNumberService.php` menggunakan DB transaction + `lockForUpdate()`. Jangan guna `MAX(id)+1`.
- Model status dokumen (`documents.status`):
  - `draft`: dicipta dengan running number serta-merta; boleh diedit terus tanpa menambah revision.
  - `issued`: dikunci daripada edit terus (Policy memulangkan 403). Untuk mengubah dokumen `issued`, guna tindakan **Semakan Semula** (`revise`).
  - `void`: hanya **admin** boleh void (wajib `void_reason`). Dokumen tidak boleh dipadam supaya urutan nombor tidak berlubang; dokumen void tidak boleh diedit dan dicap `VOID` pada paparan serta PDF/Word.
- Peraturan revision (`DocumentService::revise`):
  - Semakan semula mencipta baris baharu (salin semua data & `document_items`) dengan `revision + 1` dan status `draft`, menandakan semua revision terdahulu `is_latest = false` (read-only dan dicap `SUPERSEDED`).
  - `full_number` accessor: `base_number` jika `revision = 0`, atau `{base_number}-{revision 2 digit}` (contoh `LYSM.INV.26.001-01`).
  - Pengiraan subtotal, diskaun, cukai dan jumlah menggunakan `bcmath` dalam `DocumentService::calculateTotals()`.
- Eksport PDF (`barryvdh/laravel-dompdf`) dan Word (`phpoffice/phpword`) dikendalikan oleh `DocumentExportService`; maklumat syarikat disimpan dalam `config/company.php`.

## Perlu dimuktamadkan (tanya pemilik projek, jangan assume)
- Templat quotation/invoice sedia ada.
- Dasar kelayakan cuti (hari AL, carry forward).

## Persekitaran
- Dev: local (Laragon, Windows). Deploy: server sendiri (Nginx + PHP-FPM + MySQL), backup `mysqldump` harian.
## Modul Projek (Trello-style, P1)
- Akses modul: ikut matrix `project` (`can.access:project`). Admin akses semua board tanpa semakan keahlian.
- Skop data: user biasa hanya nampak/akses board yang beliau jadi ahli (owner atau member) melalui `BoardPolicy`. Bukan ahli: 403.
- Peranan board: `owner` (pencipta) dan `member` (jadual `board_members`, unique `board_id+user_id`).
- Kebenaran:
  - Ahli board: lihat board, cipta/edit/alih/arkib kad, cipta/ubah/arkib senarai, urus label, tugaskan ahli board pada kad.
  - Admin atau owner board sahaja: ubah nama/warna/keterangan board, tambah/buang ahli board, arkib/pulih board.
  - Cipta board: admin sahaja secara lalai (`config/projects.php` `users_can_create_boards=false`); jika diaktifkan, pencipta menjadi owner.
- Peraturan data: hanya ahli board boleh ditugaskan pada kad; senarai/kad mesti milik board yang sama (tolak alih silang board 422). Semua endpoint disemak Policy; jangan percaya ID dari client.
- Struktur jadual: `boards`, `board_members`, `board_lists`, `cards`, `card_members`, `board_labels`, `card_label` (indeks pada `board_id`, `board_list_id`, `position`; cascade delete).
- Susun kedudukan (drag & drop): `position` integer berasaskan 0. Endpoint `POST /projects/lists/{list}/move {position}` dan `POST /projects/cards/{card}/move {board_list_id, position}` menyusun semula dalam DB transaction + `lockForUpdate()` untuk elak jurang/pertindihan (menyokong alih dalam senarai, antara senarai, dan ke senarai kosong).
- Arkib: kad/senarai/board guna flag `is_archived` (bukan padam); boleh dipulihkan.
- P2: checklist, komen, lampiran, aktiviti dan notifikasi telah dibina; gunakan polisi board yang sama untuk semua endpoint.
- Garis masa / progres / kesihatan (P3):
  - `boards` ada `start_date`, `end_date`, `status`; `board_lists.is_done_list` menandakan senarai siap; `cards` ada `start_at`, `due_at`, `completed_at`, `is_done`; jadual `board_milestones` menyimpan milestone board.
  - Kiraan progres, hari berbaki/lewat dan status kesihatan (`on_track`, `at_risk`, `overdue`, `completed`, `no_timeline`) hanya di `ProjectProgressService`. `at_risk_gap` dan `enforce_card_within_board_range` dikonfigurasi di `config/projects.php`.
  - Tarikh kad di luar julat board adalah amaran sahaja (nilai lalai `enforce_card_within_board_range=false`), bukan halangan simpanan.
  - `PATCH /projects/cards/{card}/dates` menyimpan `start_at`/`due_at` dengan Form Request dan `CardService::updateDates()`; perubahan direkod dalam `board_activities` (`card.dates_changed`).
  - Milestone hanya boleh ditambah/ubah/padam oleh admin atau owner board (`MilestoneController` + `BoardPolicy`).
  - Paparan Board/Timeline ditogol dengan query `?view=timeline`; penapis `q`, `member`, `label`, `due` dikekalkan semasa togol. Timeline guna `frappe-gantt` untuk skala hari/minggu/bulan; bar berkumpulan ikut senarai, milestone dan garis hari ini dipaparkan. Drag/move dan resize bar dikemas kini secara optimistik melalui `PATCH /projects/cards/{card}/dates`; jika server menolak, UI rollback ke tarikh asal.
  - Integrasi Kalendar Sistem: `ProjectTimelineProvider` menjana event board, milestone dan (secara opt-in) kad. Event kad lalai **OFF**; toggles disimpan dalam `localStorage` dan flag `include_project_cards=1` dihantar ke `GET /calendar/events` bila diaktifkan. Klik event projek/milestone/kad terus ke board (atau kad) berdasarkan `url` event.
  - Peringatan `projects:notify-due` menghantar notifikasi database + emel sekali bagi setiap fasa (`due_soon`/`overdue`) untuk kad, milestone dan tarikh akhir board; deduplikasi berdasarkan `type + id + phase` pada `data` notifikasi. Penerima: ahli board, owner dan admin aktif untuk milestone/tarikh akhir board.
  - Dokumentasi P3 ini mesti kekal selari dengan `lang/en.json`, `lang/ms.json`, migrasi dan feature test `ProjectTimelineTest.php`.

## Notifikasi bersatu (dalam sistem + emel)
- SEMUA notifikasi dalaman mesti melalui kelas asas `AppNotification` (`app/Notifications/AppNotification.php`) dan acaranya mesti didaftarkan dalam `config/notifications.php` (`events`). Jangan hantar `Notification`/`MailMessage` mentah dari service atau controller.
- Setiap acara mempunyai: `key`, `group` (modul), `label_key`, `description_key`, `audience` (`admin`|`user`|`both`), `default_channels` (`database`, `mail`) dan `locked` (acara wajib yang tidak boleh dimatikan).
- Kelas notifikasi mesti melaksanakan `eventKey()`, `title()`, `body()` dan `url()`; tambah `extraData()` jika perlu metadata. Muatan database piawai: `event`, `title`, `body`, `url`, `icon`, `module` (+ metadata).
- Pilihan pengguna disimpan dalam `notification_preferences` dan diselesaikan oleh `NotificationPreferenceService::channelsFor()` (lalai config -> override pengguna -> locked). Jangan baca pilihan terus dari DB di dalam notifikasi.
- Penerima tidak termasuk pelaku. Emel kepada klien Meja Bantuan (bukan pengguna sistem, `Notification::route('mail', ...)`) sentiasa dihantar dan tidak tertakluk kepada pilihan.
- Emel melalui queue (`AppNotification` implements `ShouldQueue`). Jalankan `php artisan queue:work` (Windows: terminal berasingan atau Task Scheduler). Untuk dev pantas boleh `QUEUE_CONNECTION=sync`; jangan guna `sync` di production.
- Templat emel berjenama berada di `resources/views/vendor/mail` dan `resources/views/vendor/notifications`; subjek mesti berawalan `[Layersoft]`. Kemas kini versi HTML dan teks serentak.
- UI berkaitan: loceng header (`partials/notifications-menu`), `/notifications`, `/settings/notifications`, dan `/admin/mail-settings` (admin). Semua teks guna `__()` dengan kunci `lang/en.json` dan `lang/ms.json` sepadan.
- Konfigurasi `MAIL_*` hanya di `.env`/`.env.example`. JANGAN sesekali log atau paparkan `MAIL_PASSWORD`; halaman Mail Settings hanya menunjukkan konfigurasi selamat dan menghantar emel ujian melalui throttle.
