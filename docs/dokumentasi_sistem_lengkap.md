# Dokumentasi Sistem Sleman Akses (Ringkas + Teknis)

> Tanggal: Mei 2026
> Platform: Web Admin + Web Publik + Mobile (API)
> Backend: Laravel 12 (PHP 8.2) + MySQL

Dokumen ini merangkum arsitektur, daftar routes, dan dokumentasi per modul/folder dengan konteks arsitektur MVC + Service + Repository.

## 1. Ringkasan Arsitektur

Pola utama: MVC + Service + Repository.

Alur umum:

1. Client (Web/Mobile) mengirim HTTP request.
2. Controller memvalidasi input dan memanggil Service.
3. Service menjalankan business logic dan memanggil Repository.
4. Repository berinteraksi dengan Model (Eloquent) dan database.
5. Controller mengembalikan View (Web) atau JSON Resource (API).

Layer utama:

- Controller: app/Http/Controllers
- Service: app/Services
- Repository: app/Repositories
- Model: app/Models
- View: resources/views
- Routes: routes/web.php dan routes/api.php
- Form Request (validasi): app/Http/Requests/Api
- API Resource (formatter): app/Http/Resources

## 2. Daftar Routes

### 2.1 Web Routes (routes/web.php)

Public:

- GET / -> PublicMapController@index (name: public.map)

Auth:

- GET /login -> LoginController@showForm (name: login)
- POST /login -> LoginController@login
- POST /logout -> LoginController@logout (name: logout)

Admin (prefix /admin, middleware: auth + role:admin, name: admin.):

- GET /admin/dashboard -> DashboardController@index (admin.dashboard)
- GET /admin/reports -> Admin\ReportController@index (admin.reports.index)
- GET /admin/reports/{id} -> Admin\ReportController@show (admin.reports.show)
- POST /admin/reports/{id}/validate -> Admin\ValidationController@store (admin.reports.validate)
- GET /admin/map -> Admin\MapController@index (admin.map.index)
- DELETE /admin/map/{id} -> Admin\MapController@destroy (admin.map.destroy)
- GET /admin/categories -> Admin\CategoryController@index (admin.categories.index)
- POST /admin/categories -> Admin\CategoryController@store (admin.categories.store)
- PUT /admin/categories/{id} -> Admin\CategoryController@update (admin.categories.update)
- DELETE /admin/categories/{id} -> Admin\CategoryController@destroy (admin.categories.destroy)
- GET /admin/users -> Admin\UserController@index (admin.users.index)
- GET /admin/moderation -> Admin\ModerationController@index (admin.moderation.index)
- GET /admin/export/reports/csv -> Admin\ReportExportController@csv (admin.export.csv)
- GET /admin/export/reports/geojson -> Admin\ReportExportController@geojson (admin.export.geojson)
- GET /admin/export/reports/pdf -> Admin\ReportExportController@pdf (admin.export.pdf)
- GET /reset-password/{token} -> Auth\PasswordResetController@showForm (password.reset)
- POST /reset-password -> Auth\PasswordResetController@reset (password.update)
- GET /kebijakan-privasi -> PublicController@privacy (public.privacy)
- GET /syarat-ketentuan -> PublicController@terms (public.terms)
- GET /download -> PublicController@download (public.download)
- GET /download/apk -> PublicController@downloadApk (public.download.apk)

### 2.2 API Routes (routes/api.php)

Prefix: /api/v1

Public:

- POST /api/v1/auth/register -> Api\AuthController@register
- POST /api/v1/auth/login -> Api\AuthController@login
- POST /api/v1/auth/forgot-password -> Api\AuthController@forgotPassword
- POST /api/v1/auth/reset-password -> Api\AuthController@resetPassword
- GET /api/v1/categories -> Api\CategoryController@index
- GET /api/v1/map -> Api\MapController@index
- GET /api/v1/map/{id} -> Api\MapController@show

Protected (middleware: auth:sanctum):

- POST /api/v1/auth/logout -> Api\AuthController@logout
- GET /api/v1/profile -> Api\ProfileController@show
- PUT /api/v1/profile -> Api\ProfileController@update
- PUT /api/v1/profile/password -> Api\ProfileController@updatePassword
- GET /api/v1/reports/stats -> Api\ReportController@stats
- GET /api/v1/reports -> Api\ReportController@index
- POST /api/v1/reports -> Api\ReportController@store
- GET /api/v1/reports/{id} -> Api\ReportController@show
- GET /api/v1/media -> Api\MediaController@index
- POST /api/v1/media/upload -> Api\MediaController@upload
- DELETE /api/v1/media/{id} -> Api\MediaController@destroy
- GET /api/v1/notifications -> Api\NotificationController@index
- POST /api/v1/notifications/read-all -> Api\NotificationController@markAllAsRead
- POST /api/v1/notifications/device-token -> Api\NotificationController@registerDeviceToken
- DELETE /api/v1/notifications/device-token -> Api\NotificationController@removeDeviceToken
- PATCH /api/v1/notifications/{id}/read -> Api\NotificationController@markAsRead
- DELETE /api/v1/notifications/{id} -> Api\NotificationController@destroy

Public (tambahan):

- GET /api/v1/news -> Api\NewsController@index
- GET /api/v1/news/{id} -> Api\NewsController@show

## 3. Dokumentasi Modul (MVC + Service + Repository)

### 3.1 Modul Public Map (Web Publik)

Tujuan: Menampilkan peta publik dengan marker fasilitas yang sudah disetujui.

Komponen:

- Controller: app/Http/Controllers/PublicMapController.php
- Service: app/Services/MapLocationService.php, app/Services/CategoryService.php
- Repository: app/Repositories/MapLocationRepository.php, app/Repositories/CategoryRepository.php
- Model: app/Models/MapLocation.php, app/Models/Validation.php, app/Models/Report.php, app/Models/ReportDetail.php, app/Models/FacilityCategory.php
- View: resources/views/public/map.blade.php
- Layout: resources/views/layouts/public.blade.php

Alur ringkas:

- Controller memanggil MapLocationService untuk data lokasi terpublikasi.
- Data marker dirapikan (kategori, ikon, fasilitas) dan dikirim ke view.
- Maptiler API key dibaca dari config services.maptiler.key.

### 3.2 Modul Auth Web (Admin Login)

Tujuan: Login admin untuk akses dashboard.

Komponen:

- Controller: app/Http/Controllers/Auth/LoginController.php
- View: resources/views/auth/login.blade.php
- Middleware: auth + role:admin (di routes/web.php)

Alur ringkas:

- GET /login menampilkan form login.
- POST /login memvalidasi kredensial + role=admin.
- POST /logout menghapus session.

### 3.3 Modul Dashboard Admin

Tujuan: Ringkasan statistik laporan dan aktivitas.

Komponen:

- Controller: app/Http/Controllers/Admin/DashboardController.php
- Model: app/Models/Validation.php, app/Models/User.php
- Service: app/Services/MapLocationService.php
- View: resources/views/admin/dashboard/index.blade.php
- Components: resources/views/components/stat-card.blade.php

Data utama:

- Total laporan, status pending/approved/rejected, total user.
- Grafik laporan bulanan.
- 5 lokasi terakhir yang dipublikasikan.

### 3.4 Modul Laporan (Admin)

Tujuan: Meninjau dan melihat detail laporan masuk.

Komponen:

- Controller: app/Http/Controllers/Admin/ReportController.php
- Repository: app/Repositories/ReportRepository.php
- View: resources/views/admin/reports/index.blade.php, resources/views/admin/reports/show.blade.php
- Component: resources/views/components/badge-status.blade.php

Fitur:

- Filter laporan berdasarkan status (pending/approved/rejected).
- Detail laporan dengan data fasilitas dan bukti foto.

### 3.5 Modul Validasi Laporan (Admin)

Tujuan: Approve/Reject laporan dan publikasi ke peta.

Komponen:

- Controller: app/Http/Controllers/Admin/ValidationController.php
- Service: app/Services/ValidationService.php
- Repository: app/Repositories/ValidationRepository.php, app/Repositories/MapLocationRepository.php, app/Repositories/ReportRepository.php
- Model: app/Models/Validation.php, app/Models/MapLocation.php

Alur ringkas:

- Admin mengirim status approved/rejected + catatan.
- Jika approved, sistem membuat MapLocation.

### 3.6 Modul Peta Admin

Tujuan: Menampilkan lokasi yang sudah dipublikasikan dan menghapus lokasi.

Komponen:

- Controller: app/Http/Controllers/Admin/MapController.php
- Service: app/Services/MapLocationService.php
- Repository: app/Repositories/MapLocationRepository.php
- View: resources/views/admin/map/index.blade.php

Fitur:

- Tampilkan daftar lokasi terpublikasi.
- Hapus lokasi (delete).

### 3.7 Modul Kategori Fasilitas

Tujuan: CRUD kategori fasilitas umum.

Komponen:

- Controller: app/Http/Controllers/Admin/CategoryController.php
- Service: app/Services/CategoryService.php
- Repository: app/Repositories/CategoryRepository.php
- Model: app/Models/FacilityCategory.php
- View: resources/views/admin/categories/index.blade.php

Fitur:

- Tambah, ubah, hapus kategori (name + icon).

### 3.8 Modul Pengguna (Admin)

Tujuan: Daftar user mobile dan jumlah laporan.

Komponen:

- Controller: app/Http/Controllers/Admin/UserController.php
- Model: app/Models/User.php
- View: resources/views/admin/users/index.blade.php

Fitur:

- List user role=user, count reports, pagination.

### 3.9 Modul API Auth & Profil (Mobile)

Komponen:

- Controller: app/Http/Controllers/Api/AuthController.php
- Service: app/Services/AuthService.php
- Request: app/Http/Requests/Api/RegisterRequest.php, LoginRequest.php
- Controller: app/Http/Controllers/Api/ProfileController.php
- Request: app/Http/Requests/Api/UpdateProfileRequest.php
- Repository: app/Repositories/UserRepository.php

Validasi request:

- Register: full_name, email unik, password min 8 + confirmed.
- Login: email + password.
- Update profile: field opsional, email unik, password min 8 + confirmed.

### 3.10 Modul API Laporan (Mobile)

Komponen:

- Controller: app/Http/Controllers/Api/ReportController.php
- Service: app/Services/ReportService.php
- Repository: app/Repositories/ReportRepository.php, ValidationRepository.php
- Request: app/Http/Requests/Api/StoreReportRequest.php
- Resource: app/Http/Resources/ReportResource.php
- Service pendukung: app/Services/PhotoUploadService.php

Validasi request:

- latitude, longitude (range valid)
- photo_url (string URL HTTPS hasil upload endpoint `/api/v1/media/upload`)
- categories[]: id (exists) + available (boolean)

Alur ringkas:

- Upload foto via `POST /api/v1/media/upload` (multipart `photo`, jpg/jpeg/png, max 5MB) -> server resize & upload ke Cloudinary -> simpan report dengan `photo_url` -> detail -> init validation pending.

#### 3.10.1 Storage Foto (Cloudinary)

- Penyimpanan foto laporan menggunakan Cloudinary (secure CDN). Foto di-resize dulu di server, lalu di-upload ke Cloudinary.
- Aplikasi mobile tidak menyimpan `CLOUDINARY_API_SECRET`; seluruh upload foto laporan melewati endpoint backend terautentikasi `POST /api/v1/media/upload` (Sanctum + middleware akun aktif).
- `photo_url` yang disimpan dan dikembalikan oleh API adalah URL HTTPS dari Cloudinary (`secure_url`).
- Pengaturan Cloudinary disimpan di environment variables: `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET`, dan opsional `CLOUDINARY_FOLDER` (default: `reports`).
- Saat laporan dihapus atau rollback dibuat, service akan menghapus file di Cloudinary menggunakan `public_id` yang diekstrak dari URL (mendukung beberapa URL yang dipisah koma).

Contoh request (curl) untuk membuat laporan dengan foto:

```
# 1) Upload foto melalui backend
curl -X POST "http://localhost:8000/api/v1/media/upload" \
	-H "Authorization: Bearer <TOKEN>" \
	-F "photo=@/path/to/photo.jpg"

# 2) Buat laporan memakai photo_url dari respons upload
curl -X POST "http://localhost:8000/api/v1/reports" \
	-H "Authorization: Bearer <TOKEN>" \
	-F "latitude=-7.75" \
	-F "longitude=110.366" \
	-F "photo_url=https://res.cloudinary.com/<cloud_name>/image/upload/v.../reports/<user_id>/<uuid>.jpg" \
	-F "categories[0][id]=1" \
	-F "categories[0][available]=true"
```

Respons sukses (201) — contoh ringkas:

```
{
	"success": true,
	"message": "Laporan berhasil dikirim.",
	"data": {
		"report_id": 123,
		"latitude": -7.75,
		"longitude": 110.366,
		"photo_url": "https://res.cloudinary.com/<cloud_name>/image/upload/v167xxxx/reports/123/uuid.jpg",
		"timestamp": "2026-05-21T12:34:56Z",
		"validation_status": "pending",
		"details": [ ... ]
	}
}
```

#### 3.10.2 API Media (upload, daftar & hapus foto)

- `POST /api/v1/media/upload` (protected — `auth:sanctum` + `active`): Menerima multipart `photo` (jpg/jpeg/png, max 5MB), melakukan resize di server, mengunggah ke Cloudinary, dan mengembalikan `data.photo_url`.
- `GET /api/v1/media` (protected — `auth:sanctum`): Mengembalikan daftar foto yang di-upload oleh user.
- `DELETE /api/v1/media/{id}` (protected — `auth:sanctum`): Menghapus seluruh foto pada laporan dengan `id` tersebut (mendukung `photo_url` berisi beberapa URL dipisah koma). Server akan menghapus foto dari Cloudinary dan mengosongkan `photo_url` pada record laporan.

Contoh `GET /media`:

```
curl -X GET "http://localhost:8000/api/v1/media" -H "Authorization: Bearer <TOKEN>"

Response:
{
	"success": true,
	"message": "Daftar foto berhasil diambil.",
	"data": [
		{ "report_id": 123, "photo_url": "https://res.cloudinary.com/.../reports/123/uuid.jpg", "timestamp": "2026-05-21T12:34:56Z" }
	]
}
```

Contoh `DELETE /media/{id}`:

```
curl -X DELETE "http://localhost:8000/api/v1/media/123" -H "Authorization: Bearer <TOKEN>"

Response:
{
	"success": true,
	"message": "Foto berhasil dihapus dari Cloudinary dan laporan diperbarui."
}
```

### 3.11 Modul API Peta & Kategori

Komponen:

- Controller: app/Http/Controllers/Api/MapController.php
- Resource: app/Http/Resources/MapLocationResource.php
- Controller: app/Http/Controllers/Api/CategoryController.php
- Resource: app/Http/Resources/CategoryResource.php

Fitur:

- List lokasi terpublikasi (hanya status aktif; lokasi nonaktif disembunyikan dari publik & mobile).
- Detail lokasi terpublikasi.
- List kategori fasilitas.

### 3.12 Modul API Notifikasi (Mobile)

Komponen:

- Controller: app/Http/Controllers/Api/NotificationController.php
- Notification: app/Notifications/ReportStatusNotification.php
- Tabel: `notifications` (Laravel database notifications)
- Pemicu: `ValidationService` saat admin approve/reject laporan

Endpoint (protected `auth:sanctum`):

- `GET /api/v1/notifications` -> daftar notifikasi + `unread_count`
- `POST /api/v1/notifications/read-all` -> tandai semua dibaca
- `PATCH /api/v1/notifications/{id}/read` -> tandai satu dibaca
- `DELETE /api/v1/notifications/{id}` -> hapus notifikasi

### 3.13 Modul API Berita (Mobile)

Komponen:

- Controller: app/Http/Controllers/Api/NewsController.php
- Service: app/Services/ArticleService.php, app/Services/NewsScraperService.php
- Resource: app/Http/Resources/ArticleResource.php

Endpoint (public):

- `GET /api/v1/news` -> daftar berita terpublikasi (filter `category`, `search`, pagination)
- `GET /api/v1/news/{id}` -> detail berita berdasarkan ID atau slug (increment views)

### 3.14 Modul Push Notification (FCM) & Reset Password

- `PushNotificationService` mengirim notifikasi Firebase Cloud Messaging HTTP v1 saat status laporan berubah (approved/rejected).
- Device token mobile didaftarkan melalui `POST /api/v1/notifications/device-token` dan dihapus melalui `DELETE /api/v1/notifications/device-token`. Payload register menerima `sound_enabled` (boolean, default `true`) untuk memilih channel senyap saat suara notifikasi dimatikan.
- Preferensi mobile disinkronkan ke backend: mematikan toggle "Status Laporan" akan menghapus device token sehingga push background berhenti; mematikan "Suara Notifikasi" membuat backend memakai channel `sleman_akses_reports_silent`.
- Konfigurasi backend: `FIREBASE_PROJECT_ID`, `FIREBASE_SERVICE_ACCOUNT_JSON` atau `FIREBASE_SERVICE_ACCOUNT_PATH`.
- Reset password: `POST /api/v1/auth/forgot-password` mengirim tautan reset (Laravel Password Broker) dan `POST /api/v1/auth/reset-password` mengatur ulang kata sandi serta mencabut token Sanctum.
- Pengiriman email reset memakai transport kustom Brevo API (`App\Mail\Transport\BrevoApiTransport`, mailer `brevo`). Isi `BREVO_API_KEY` dari Brevo (SMTP & API > API Keys), pastikan `MAIL_FROM_ADDRESS` atau `BREVO_SENDER_EMAIL` adalah pengirim yang sudah diverifikasi di Brevo, dan biarkan `MAIL_MAILER=brevo`. Untuk debugging lokal tanpa mengirim email, ubah `MAIL_MAILER=log`.
- Pengiriman push FCM nyata memerlukan kredensial Firebase asli: `google-services.json` (mobile) serta `FIREBASE_PROJECT_ID` dan `FIREBASE_SERVICE_ACCOUNT_JSON`/`FIREBASE_SERVICE_ACCOUNT_PATH` (backend). Tanpa kredensial tersebut, notifikasi in-app tetap berjalan dan push dilewati dengan aman.
- Middleware `active` (`EnsureUserIsActive`) memblokir akun nonaktif pada seluruh rute API protected.

### 3.15 Modul Export Laporan Pemda (TA-4)

- `ReportExportService` + `Admin\ReportExportController` menyediakan unduhan:
  - CSV seluruh laporan + hasil validasi + fasilitas;
  - GeoJSON fasilitas terpublikasi;
  - PDF ringkasan eksekutif untuk Dinas Sosial (statistik, disparitas 17 kapanewon hasil DBSCAN, daftar fasilitas).
- Tombol unduh tersedia di Dashboard Admin dan header Analitik Spasial.

### 3.16 Modul Moderasi Cerdas Crowdsourcing (TA-5)

- `ModerationService` + `ModerationRepository`:
  - deteksi duplikasi radius 15 meter dalam 24 jam (Haversine);
  - flag `outside_sleman` dan `rapid_submission`;
  - skor integritas kontributor (0–100: approval rate, aktivitas, penalti duplikat).
- Hasil moderasi disimpan di `reports.moderation_flags`, `integrity_score`, `duplicate_of_report_id`.
- Halaman admin `/admin/moderation` menampilkan laporan yang ditandai dan skor integritas kontributor.

## 4. Dokumentasi Per Folder Utama

### 4.1 app/Http/Controllers

- Api/: controller untuk REST API (Mobile).
- Admin/: controller untuk dashboard admin (Web).
- Auth/: controller login web admin.
- PublicMapController: peta publik.

### 4.2 app/Services

- AuthService: register, login, logout token.
- ReportService: create report + detail + validation.
- ValidationService: approve/reject + publish map.
- MapLocationService: fetch/delete map locations.
- CategoryService: CRUD kategori.
- PhotoUploadService: upload/resize/hapus foto.
- `NotificationController`: list/mark-read/mark-all/delete notifikasi pengguna.
- `ValidationService`: mengirim `ReportStatusNotification` ke pelapor setelah keputusan admin.
- `PhotoUploadService`: upload/resize/hapus foto di Cloudinary (Intervention Image v4 `decodePath`).
- `AuthService`: menolak login akun nonaktif (`is_active = false`); `UserController` mencabut token saat akun dinonaktifkan.

### 4.3 app/Repositories

- Contracts/: definisi interface repository.
- Implementasi untuk User, Report, Validation, MapLocation, Category.

### 4.4 app/Models

- User, Report, ReportDetail, Validation, MapLocation, FacilityCategory.

### 4.5 app/Http/Requests/Api

- RegisterRequest, LoginRequest, UpdateProfileRequest, StoreReportRequest.

### 4.6 app/Http/Resources

- CategoryResource, ReportResource, MapLocationResource, UserResource.

### 4.7 routes

- web.php: public map + admin web.
- api.php: REST API (mobile).

### 4.8 resources/views

- layouts/: layout umum (app/public).
- components/: komponen tampilan (alert, badge-status, stat-card).
- public/: peta publik.
- auth/: login admin.
- admin/: dashboard, reports, map, categories, users.

### 4.9 database

- migrations/: struktur tabel dan relasi.
- seeders/: data awal kategori + admin.

### 3.15 Pengaduan Perubahan, Komunitas, dan Sinkronisasi CRDT

#### Tabel baru
- `facility_feedback_categories`: master kategori checkbox pengaduan (`not_exist`, `not_relevant`, `not_accessible`, `condition_changed`, `photo_outdated`, `location_wrong`, `category_wrong`, `other`).
- `facility_feedbacks`: pengaduan perubahan fasilitas (wajib login, `uuid` unik/idempoten, kategori JSON, catatan, foto opsional, `status` pending/approved/rejected, `admin_id`, `evaluation_note`, metadata CRDT `crdt_clock`/`crdt_node_id`).
- `facility_confirmations`: konfirmasi komunitas `still_valid`/`changed` + komentar & foto opsional, satu baris per `(map_location_id, user_id)`, `is_visible` untuk moderasi admin, metadata CRDT.
- `map_location_histories`: audit trail perubahan fasilitas (`action`, `before_data`, `after_data`, pelaku, pengaduan terkait).
- Kolom baru `map_locations`: `photo_url` (override foto), `inactive_at`, `inactive_reason`, `inactive_feedback_id`, `community_recommended_at`.

#### Endpoint API
- `GET /api/v1/facility-feedback-categories` (protected)
- `GET /api/v1/facility-feedbacks`, `POST /api/v1/facility-feedbacks` (protected, idempotent)
- `POST /api/v1/facility-confirmations` (protected, LWW-Register per user+fasilitas)
- `GET /api/v1/map/{id}/community` (publik: ringkasan + komentar tampil; fasilitas nonaktif 404)
- Admin web: `/admin/facility-feedbacks` (index/show/approve/reject), `/admin/community` (rekomendasi, moderasi visibilitas komentar, notifikasi admin).
- Notifikasi: `FacilityFeedbackStatusNotification` ke pelapor saat pengaduan diputuskan; `CommunityRecommendationNotification` ke admin saat jumlah `Sudah Berubah` mencapai ambang (`COMMUNITY_RECOMMENDATION_THRESHOLD`, default 3) **tanpa mengubah status fasilitas otomatis**.

#### Perilaku offline-first & CRDT
- Mobile memakai Hive outbox baru: `facility_feedback_outbox_box`, `facility_confirmation_outbox_box` (diinisialisasi `CommunitySyncService`), plus `crdt_meta_box` untuk Lamport clock & node id perangkat (`CrdtClockService`).
- Laporan, pengaduan, dan konfirmasi dikirim dengan UUID idempotent + `crdt_clock` + `crdt_node_id`; retry otomatis saat koneksi kembali (`connectivity_plus`).
- Konflik perubahan konfirmasi antar perangkat diselesaikan dengan **LWW-Register** deterministik (`App\Services\Crdt\LwwRegister`: clock lebih tinggi menang; bila clock sama, `node_id` leksikografis lebih besar menang).
- Pengaduan/laporan bersifat append-only set oleh UUID idempotent (setara OR-Set grow-only) sehingga duplikasi tidak menciptakan data ganda.

#### Aturan fasilitas tidak aktif
- Jika pengaduan "tidak ada/tidak relevan/tidak dapat diakses" disetujui admin → `map_locations.status = inactive`, `inactive_at`, `inactive_reason`, `inactive_feedback_id` disimpan + history.
- Fasilitas nonaktif hilang dari peta/daftar publik web & mobile (`getAllPublished`, `MapController@show` 404), dan dikecualikan dari agregat: GeoJSON, PDF/DBSCAN/kapanewon, dashboard, statistik landing.
- Admin tetap melihat fasilitas dengan label **Tidak Aktif** di halaman Peta Kelola.
- Tidak ada aturan waktu/basi otomatis; status hanya berubah melalui keputusan admin.

## 5. Catatan Konfigurasi

- Auth API menggunakan Laravel Sanctum (auth:sanctum di API).
- Maptiler API Key: config/services.php -> services.maptiler.key.
- Storage publik untuk foto: storage/app/public (diakses melalui /storage).

## 6. Dokumen Pendukung

- Dokumen rancangan sistem: docs/dokumen_rancangan_sistem.md
- Rencana implementasi backend: docs/implementation_plan_backend.md
- Rencana implementasi web/mobile: docs/implementation_plan_web.md, docs/implementation_plan_mobile.md
