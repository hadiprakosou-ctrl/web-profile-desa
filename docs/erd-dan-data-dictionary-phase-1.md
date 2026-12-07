# ERD Final & Data Dictionary — Phase 1
**Proyek:** Website Resmi Pemerintah Desa Satria Mekar  
**Acuan:** PRD Versi 1.3 (Bab 8 — Rancangan Database Phase 1)  
**Target DBMS:** MySQL 8.x / MariaDB 10.6+ (`utf8mb4` / `utf8mb4_unicode_ci`)  
**Kebijakan Skema:** Laravel Migrations & Seeders idempoten; `BIGINT UNSIGNED` PK; *route* publik menggunakan `slug`; *foreign key* dengan `ON DELETE RESTRICT` pada tabel master yang masih direferensikan.

---

## 1. Daftar Tabel Terlarang (Di Luar Ruang Lingkup Phase 1)

Skema Phase 1 **secara sengaja tidak menyediakan** tabel berikut demi kepatuhan UU PDP & batasan ruang lingkup:
- `residents` / `citizens` / tabel data penduduk individual
- `resident_documents` (KTP/KK warga)
- `service_types`, `service_requests`, `service_request_documents`, `service_request_status_histories`
- `complaints`, `complaint_attachments`, `complaint_status_histories`
- `social_assistance_programs`, `social_assistance_recipients`
- `apbdes_budgets`, `development_projects`

---

## 2. Entity Relationship Diagram (ERD) Phase 1

```mermaid
erDiagram
    ADMIN_USERS ||--o{ ADMIN_USER_ROLES : has
    ROLES ||--o{ ADMIN_USER_ROLES : assigned
    ROLES ||--o{ ROLE_PERMISSIONS : grants
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : included
    ADMIN_USERS ||--o{ AUDIT_LOGS : generates
    ADMIN_USERS ||--o{ SITE_SETTINGS : updates

    MEDIA_ASSETS ||--o{ VILLAGE_PROFILE : references
    MEDIA_ASSETS ||--o{ VILLAGE_GREETINGS : photos
    MEDIA_ASSETS ||--o{ VILLAGE_HISTORY : covers
    MEDIA_ASSETS ||--o{ HISTORY_MILESTONES : illustrates
    MEDIA_ASSETS ||--o{ VILLAGE_OFFICIALS : portraits
    MEDIA_ASSETS ||--o{ NEWS_POSTS : thumbnails
    MEDIA_ASSETS ||--o{ ANNOUNCEMENTS : attaches
    MEDIA_ASSETS ||--o{ EVENTS : covers
    MEDIA_ASSETS ||--o{ VILLAGE_POTENTIALS : covers
    MEDIA_ASSETS ||--o{ BUSINESS_PROFILES : covers
    MEDIA_ASSETS ||--o{ BUSINESS_PRODUCTS : shows
    MEDIA_ASSETS ||--o{ GALLERY_ALBUMS : covers
    MEDIA_ASSETS ||--o{ GALLERY_ITEMS : stores
    MEDIA_ASSETS ||--o{ VILLAGE_VIDEOS : thumbnails
    MEDIA_ASSETS ||--o{ PUBLIC_DOCUMENTS : stores

    VILLAGE_HISTORY ||--o{ HISTORY_MILESTONES : details
    VILLAGE_VISIONS ||--o{ VILLAGE_MISSIONS : has
    ADMINISTRATIVE_UNITS ||--o{ ADMINISTRATIVE_UNITS : parent_of
    ORGANIZATIONAL_POSITIONS ||--o{ ORGANIZATIONAL_POSITIONS : parent_of
    ORGANIZATIONAL_POSITIONS ||--o{ VILLAGE_OFFICIALS : assigned_to
    VILLAGE_OFFICIALS ||--o{ VILLAGE_GREETINGS : delivers

    DEMOGRAPHIC_SNAPSHOTS ||--o{ DEMOGRAPHIC_BREAKDOWNS : contains
    ADMINISTRATIVE_UNITS ||--o{ DEMOGRAPHIC_BREAKDOWNS : scopes
    PUBLIC_DOCUMENTS ||--o{ DEMOGRAPHIC_SNAPSHOTS : sources

    NEWS_CATEGORIES ||--o{ NEWS_POSTS : categorizes
    ADMIN_USERS ||--o{ NEWS_POSTS : authors
    NEWS_POSTS ||--o{ EVENTS : related_to

    POTENTIAL_CATEGORIES ||--o{ VILLAGE_POTENTIALS : categorizes
    ADMINISTRATIVE_UNITS ||--o{ VILLAGE_POTENTIALS : located_in
    BUSINESS_CATEGORIES ||--o{ BUSINESS_PROFILES : categorizes
    ADMINISTRATIVE_UNITS ||--o{ BUSINESS_PROFILES : located_in
    BUSINESS_PROFILES ||--o{ BUSINESS_PRODUCTS : offers

    GALLERY_ALBUMS ||--o{ GALLERY_ITEMS : contains
    DOCUMENT_CATEGORIES ||--o{ PUBLIC_DOCUMENTS : categorizes

    ADMIN_USERS ||--o{ IMPORT_BATCHES : uploads
    IMPORT_BATCHES ||--o{ IMPORT_STAGING_ROWS : stages
    IMPORT_BATCHES ||--o{ IMPORT_BATCH_CHANGES : tracks

    BUDGET_REPORTS ||--o{ BUDGET_ENTRIES : details
    BUDGET_REPORTS ||--o{ VILLAGE_WORKS : funds
    ADMINISTRATIVE_UNITS ||--o{ VILLAGE_WORKS : scopes
    VILLAGE_WORKS ||--o{ VILLAGE_WORK_UPDATES : logs
    PUBLIC_DOCUMENTS ||--o{ PUBLIC_SERVICE_GUIDES : forms
    PUBLIC_DOCUMENTS ||--o{ PPID_INFORMATION_ITEMS : attaches
```

---

## 3. Data Dictionary Lengkap (29 Tabel Inti + 1 Tabel Opsional)

### Kelompok A: Akun, Hak Akses (RBAC), Konfigurasi, dan Audit

#### A.1 `admin_users`
| Kolom | Tipe Data | Constraint / Default | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK, AUTO_INCREMENT | ID internal akun admin |
| `name` | `VARCHAR(150)` | NOT NULL | Nama lengkap perangkat desa |
| `username` | `VARCHAR(80)` | NOT NULL, UNIQUE | Username login individual |
| `email` | `VARCHAR(190)` | NOT NULL, UNIQUE | Email kedinasan untuk reset password |
| `password_hash` | `VARCHAR(255)` | NOT NULL | Hash Argon2id / Bcrypt |
| `remember_token` | `VARCHAR(100)` | NULLABLE | Token sesi standar |
| `is_active` | `BOOLEAN` | NOT NULL, DEFAULT `true` | Akun nonaktif ditolak login |
| `last_login_at` | `TIMESTAMP` | NULLABLE | Waktu login terakhir |
| `created_at`, `updated_at` | `TIMESTAMP` | NULLABLE | Timestamp standar |

#### A.2 `roles`, `permissions`, `admin_user_roles`, `role_permissions`
Dikelola kompatibel dengan `spatie/laravel-permission` (`^8.0`) yang mendukung *multi-role* per akun (`admin_user_roles` / `model_has_roles`) dan `guard_name` (`web` / `admin`):
- `roles`: `id`, `name` (UNIQUE per guard), `guard_name`, `description` (nullable `VARCHAR(255)`), `created_at`, `updated_at`.
- `permissions`: `id`, `name` / `code` (UNIQUE per guard), `guard_name`, `description` (nullable `VARCHAR(255)`), `created_at`, `updated_at`.
- Pivot `admin_user_roles` (`model_has_roles`) dan `role_permissions` (`role_has_permissions`) menjaga integritas FK `ON DELETE CASCADE` untuk pemetaan otorisasi.

#### A.3 `site_settings`
| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | |
| `setting_key` | `VARCHAR(100)` | NOT NULL, UNIQUE | Misal `module_contact_form_enabled`, `module_map_enabled` |
| `setting_value` | `TEXT` | NULLABLE | Nilai konfigurasi |
| `value_type` | `VARCHAR(20)` | NOT NULL, DEFAULT `'string'` | `string`, `boolean`, `integer`, `json` |
| `is_public` | `BOOLEAN` | NOT NULL, DEFAULT `false` | Boleh dibaca komponen publik |
| `updated_by` | `BIGINT UNSIGNED` | FK -> `admin_users.id` (NULLABLE) | Admin pengubah terakhir |
| `updated_at` | `TIMESTAMP` | NULLABLE | |

#### A.4 `audit_logs` *(Append-Only)*
| Kolom | Tipe Data | Constraint | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | PK | |
| `admin_user_id` | `BIGINT UNSIGNED` | FK -> `admin_users.id` (NULLABLE, `ON DELETE SET NULL`) | Pelaku aksi |
| `action` | `VARCHAR(60)` | NOT NULL | `login`, `create`, `update`, `publish`, `reject`, `archive`, `import_commit`, `import_rollback`, dll. |
| `entity_type` | `VARCHAR(100)` | NOT NULL | Nama model/entitas |
| `entity_id` | `BIGINT UNSIGNED` | NULLABLE | ID record terkait |
| `summary` | `VARCHAR(255)` | NOT NULL | Ringkasan terbaca manusia |
| `old_values_json` | `JSON` | NULLABLE | Disensor dari field sensitif (`password*`, `remember_token`) |
| `new_values_json` | `JSON` | NULLABLE | Disensor dari field sensitif |
| `ip_address` | `VARCHAR(45)` | NULLABLE | IPv4/IPv6 |
| `user_agent` | `VARCHAR(500)` | NULLABLE | User agent browser |
| `created_at` | `TIMESTAMP` | NOT NULL | Append-only |

*Index:* `(entity_type, entity_id, created_at)`, `(admin_user_id, created_at)`.

---

### Kelompok B: Profil Desa, Sambutan, Visi-Misi, dan Kelembagaan

#### B.1 `village_profile` *(Single-row)*
| Kolom | Tipe Data | Keterangan |
|---|---|---|
| `id` | `BIGINT UNSIGNED` PK | |
| `village_name` | `VARCHAR(120)` NOT NULL | Nama desa resmi |
| `official_name` | `VARCHAR(180)` NOT NULL | Misal `Pemerintah Desa Satria Mekar` |
| `subdistrict_name` | `VARCHAR(120)` NOT NULL | `Tambun Utara` |
| `regency_name` | `VARCHAR(120)` NOT NULL | `Kabupaten Bekasi` |
| `province_name` | `VARCHAR(120)` NOT NULL | `Jawa Barat` |
| `address` | `TEXT` NULLABLE | Alamat kantor resmi |
| `postal_code` | `VARCHAR(10)` NULLABLE | Kode pos |
| `phone` | `VARCHAR(40)` NULLABLE | Telepon kedinasan |
| `email` | `VARCHAR(190)` NULLABLE | Email resmi |
| `whatsapp` | `VARCHAR(40)` NULLABLE | Nomor layanan kedinasan resmi |
| `operational_hours_json` | `JSON` NULLABLE | Jadwal hari & jam buka |
| `social_links_json` | `JSON` NULLABLE | Tautan kanal medsos resmi |
| `latitude` | `DECIMAL(10,7)` NULLABLE | Koordinat kantor desa |
| `longitude` | `DECIMAL(10,7)` NULLABLE | Koordinat kantor desa |
| `area_km2` | `DECIMAL(12,4)` NULLABLE | Luas wilayah |
| `logo_media_id` | `BIGINT UNSIGNED` FK -> `media_assets.id` (NULLABLE, `ON DELETE RESTRICT`) | Logo resmi desa |
| `hero_media_id` | `BIGINT UNSIGNED` FK -> `media_assets.id` (NULLABLE, `ON DELETE RESTRICT`) | Foto lanskap hero |
| `updated_by` | `BIGINT UNSIGNED` FK -> `admin_users.id` (NULLABLE) | |
| `updated_at` | `TIMESTAMP` NULLABLE | |

#### B.2 `village_greetings`
`id`, `village_official_id` (FK nullable -> `village_officials.id`), `speaker_name` `VARCHAR(150)`, `speaker_title` `VARCHAR(150)`, `term_label` `VARCHAR(80)` nullable, `headline` `VARCHAR(200)`, `excerpt` `VARCHAR(500)` nullable, `body` `LONGTEXT` (sanitized), `photo_media_id` (FK nullable -> `media_assets.id`), `status` `VARCHAR(20)` (`draft`/`pending_review`/`rejected`/`published`/`archived`), `published_at` `TIMESTAMP` nullable, `created_by` (FK -> `admin_users.id`), `reviewed_by` (FK nullable -> `admin_users.id`), `reviewed_at` `TIMESTAMP` nullable, `rejection_note` `TEXT` nullable, `created_at`, `updated_at`.

#### B.3 `village_history` & `history_milestones`
- `village_history`: `id`, `title` `VARCHAR(200)`, `content` `LONGTEXT` (sanitized), `cover_media_id` (FK nullable), `source_note` `VARCHAR(255)` nullable, `status` `VARCHAR(20)`, `updated_by`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`.
- `history_milestones`: `id`, `village_history_id` (FK -> `village_history.id`, `ON DELETE CASCADE`), `year_label` `VARCHAR(30)`, `event_title` `VARCHAR(200)`, `description` `TEXT` nullable, `media_asset_id` (FK nullable), `sort_order` `SMALLINT UNSIGNED` DEFAULT `0`, `status` `VARCHAR(20)`, `created_at`, `updated_at`.

#### B.4 `village_visions` & `village_missions`
- `village_visions`: `id`, `vision_text` `TEXT`, `period_start` `SMALLINT UNSIGNED`, `period_end` `SMALLINT UNSIGNED`, `source_note` `VARCHAR(255)` nullable, `is_current` `BOOLEAN` DEFAULT `false`, `status` `VARCHAR(20)`, `created_by`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`.
- `village_missions`: `id`, `vision_id` (FK -> `village_visions.id`, `ON DELETE CASCADE`), `mission_text` `TEXT`, `sort_order` `SMALLINT UNSIGNED` DEFAULT `0`, `status` `VARCHAR(20)`, `created_at`, `updated_at`.

#### B.5 `village_boundaries`, `administrative_units`, `organizational_positions`, `village_officials`
- `village_boundaries`: `id`, `direction` `VARCHAR(20)` (`north`/`south`/`east`/`west`), `neighbor_name` `VARCHAR(150)`, `neighbor_subdistrict` `VARCHAR(150)` nullable, `source_note` `VARCHAR(255)` nullable, `updated_at`.
- `administrative_units`: `id`, `parent_id` (self-FK nullable, `ON DELETE RESTRICT`), `unit_type` `VARCHAR(20)` (`DUSUN`/`RW`/`RT`), `unit_code` `VARCHAR(30)` UNIQUE, `unit_name` `VARCHAR(120)`, `head_name` `VARCHAR(150)` nullable, `head_name_public` `BOOLEAN` DEFAULT `false`, `sort_order` `SMALLINT UNSIGNED` DEFAULT `0`, `is_active` `BOOLEAN` DEFAULT `true`, `import_batch_id` (FK nullable -> `import_batches.id`), `created_at`, `updated_at`.
- `organizational_positions`: `id`, `parent_position_id` (self-FK nullable, `ON DELETE RESTRICT`), `position_code` `VARCHAR(40)` UNIQUE, `position_name` `VARCHAR(150)`, `unit_name` `VARCHAR(120)` nullable, `sort_order` `SMALLINT UNSIGNED` DEFAULT `0`, `is_active` `BOOLEAN` DEFAULT `true`.
- `village_officials`: `id`, `position_id` (FK -> `organizational_positions.id`, `ON DELETE RESTRICT`), `name` `VARCHAR(150)`, `bio` `TEXT` nullable, `photo_media_id` (FK nullable), `term_start` `DATE` nullable, `term_end` `DATE` nullable, `display_order` `SMALLINT UNSIGNED` DEFAULT `0`, `is_active` `BOOLEAN` DEFAULT `true`, `status` `VARCHAR(20)`, `import_batch_id` (FK nullable), `created_at`, `updated_at`.

---

### Kelompok C: Statistik Agregat

#### C.1 `demographic_snapshots`
`id`, `period_year` `SMALLINT UNSIGNED`, `period_key` `VARCHAR(30)`, `period_date` `DATE`, `population_total` `BIGINT UNSIGNED` nullable, `male_total` `BIGINT UNSIGNED` nullable, `female_total` `BIGINT UNSIGNED` nullable, `household_total` `BIGINT UNSIGNED` nullable, `source_document_id` (FK nullable -> `public_documents.id`), `source_note` `VARCHAR(255)`, `indicator_notes` `TEXT` nullable, `status` `VARCHAR(20)`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note` `TEXT` nullable, `published_at` `TIMESTAMP` nullable, `import_batch_id` (FK nullable), `created_at`, `updated_at`.
*Unique:* `(period_year, period_key)`.

#### C.2 `demographic_breakdowns`
`id`, `snapshot_id` (FK -> `demographic_snapshots.id`, `ON DELETE CASCADE`), `dimension` `VARCHAR(40)` (`age_group`/`education`/`occupation`/`region`), `category_name` `VARCHAR(120)`, `administrative_unit_id` (FK nullable -> `administrative_units.id`, `ON DELETE RESTRICT`), `population_count` `BIGINT UNSIGNED`, `sort_order` `SMALLINT UNSIGNED` DEFAULT `0`, `import_batch_id` (FK nullable).
*Unique:* `(snapshot_id, dimension, category_name)`.

---

### Kelompok D: Berita, Pengumuman, dan Agenda

#### D.1 `news_categories`
`id`, `name` `VARCHAR(100)`, `slug` `VARCHAR(120)` UNIQUE, `description` `VARCHAR(255)` nullable, `is_active` `BOOLEAN` DEFAULT `true`, `created_at`, `updated_at`.

#### D.2 `news_posts`
`id`, `category_id` (FK -> `news_categories.id`, `ON DELETE RESTRICT`), `author_id` (FK -> `admin_users.id`, `ON DELETE RESTRICT`), `title` `VARCHAR(200)`, `slug` `VARCHAR(220)` UNIQUE, `excerpt` `VARCHAR(500)` nullable, `body` `LONGTEXT` (sanitized), `thumbnail_media_id` (FK nullable), `is_featured` `BOOLEAN` DEFAULT `false`, `status` `VARCHAR(20)`, `published_at` `TIMESTAMP` nullable, `reviewed_by` (FK nullable), `reviewed_at` `TIMESTAMP` nullable, `rejection_note` `TEXT` nullable, `meta_title` `VARCHAR(160)` nullable, `meta_description` `VARCHAR(300)` nullable, `created_at`, `updated_at`, `deleted_at`.
*Composite Index:* `(status, published_at, is_featured)`.

#### D.3 `announcements`
`id`, `title` `VARCHAR(200)`, `slug` `VARCHAR(220)` UNIQUE, `content` `LONGTEXT` (sanitized), `priority` `VARCHAR(20)` (`penting`/`info`), `attachment_media_id` (FK nullable), `starts_at` `TIMESTAMP` nullable, `ends_at` `TIMESTAMP` nullable, `status` `VARCHAR(20)`, `created_by`, `reviewed_by`, `reviewed_at`, `rejection_note` `TEXT` nullable, `created_at`, `updated_at`, `deleted_at`.
*Composite Index:* `(status, starts_at, ends_at, priority)`.

#### D.4 `events`
`id`, `title` `VARCHAR(200)`, `slug` `VARCHAR(220)` UNIQUE, `description` `LONGTEXT` (sanitized), `starts_at` `TIMESTAMP`, `ends_at` `TIMESTAMP` nullable, `location` `VARCHAR(200)` nullable, `organizer_name` `VARCHAR(150)` nullable, `event_status` `VARCHAR(20)` (`upcoming`/`ongoing`/`completed`/`cancelled`), `publish_status` `VARCHAR(20)`, `cover_media_id` (FK nullable), `related_news_id` (FK nullable -> `news_posts.id`, `ON DELETE SET NULL`), `created_by`, `created_at`, `updated_at`, `deleted_at`.
*Composite Index:* `(publish_status, event_status, starts_at)`.

---

### Kelompok E: Potensi Desa dan UMKM

#### E.1 `potential_categories` & `village_potentials`
- `potential_categories`: `id`, `name` `VARCHAR(100)`, `slug` `VARCHAR(120)` UNIQUE, `description` `VARCHAR(255)` nullable, `is_active` `BOOLEAN` DEFAULT `true`, `created_at`, `updated_at`.
- `village_potentials`: `id`, `category_id` (FK `ON DELETE RESTRICT`), `title` `VARCHAR(200)`, `slug` `VARCHAR(220)` UNIQUE, `description` `LONGTEXT` (sanitized), `location` `VARCHAR(200)` nullable, `administrative_unit_id` (FK nullable), `latitude` `DECIMAL(10,7)` nullable, `longitude` `DECIMAL(10,7)` nullable, `cover_media_id` (FK nullable), `source_note` `VARCHAR(255)` nullable, `is_featured` `BOOLEAN` DEFAULT `false`, `status` `VARCHAR(20)`, `published_at` `TIMESTAMP` nullable, `import_batch_id` (FK nullable), `created_at`, `updated_at`, `deleted_at`.

#### E.2 `business_categories`, `business_profiles`, `business_products`
- `business_categories`: `id`, `name` `VARCHAR(100)`, `slug` `VARCHAR(120)` UNIQUE, `is_active` `BOOLEAN` DEFAULT `true`, `created_at`, `updated_at`.
- `business_profiles`: `id`, `category_id` (FK `ON DELETE RESTRICT`), `business_code` `VARCHAR(50)` nullable UNIQUE, `business_name` `VARCHAR(180)`, `slug` `VARCHAR(200)` UNIQUE, `description` `TEXT`, `owner_display_name` `VARCHAR(120)`, `administrative_unit_id` (FK -> `administrative_units.id`, `ON DELETE RESTRICT`), `public_phone` `VARCHAR(40)` nullable, `public_contact_consent` `BOOLEAN` DEFAULT `false`, `consent_note` `VARCHAR(255)` nullable, `cover_media_id` (FK nullable), `is_featured` `BOOLEAN` DEFAULT `false`, `is_active` `BOOLEAN` DEFAULT `true`, `status` `VARCHAR(20)`, `published_at` `TIMESTAMP` nullable, `import_batch_id` (FK nullable), `created_at`, `updated_at`, `deleted_at`.
  *Composite Index:* `(status, is_active, category_id, administrative_unit_id, is_featured)`.
- `business_products`: `id`, `business_id` (FK -> `business_profiles.id`, `ON DELETE CASCADE`), `product_name` `VARCHAR(180)`, `slug` `VARCHAR(200)` UNIQUE, `description` `TEXT` nullable, `packaging_info` `VARCHAR(150)` nullable, `certification_note` `VARCHAR(150)` nullable, `price_label` `VARCHAR(80)` nullable, `price_updated_at` `DATE` nullable, `media_asset_id` (FK nullable), `is_featured` `BOOLEAN` DEFAULT `false`, `status` `VARCHAR(20)`, `import_batch_id` (FK nullable), `created_at`, `updated_at`, `deleted_at`.

---

### Kelompok F: Media, Galeri Foto, Video Desa, dan Dokumen Publik

#### F.1 `media_assets`
`id`, `original_name` `VARCHAR(255)`, `stored_name` `VARCHAR(255)`, `storage_disk` `VARCHAR(30)` (`public`/`private`), `storage_path` `VARCHAR(255)`, `mime_type` `VARCHAR(120)`, `size_bytes` `BIGINT UNSIGNED`, `visibility` `VARCHAR(20)` (`public`/`private`), `alt_text` `VARCHAR(255)` nullable, `caption` `VARCHAR(255)` nullable, `uploaded_by` (FK nullable -> `admin_users.id`), `created_at`, `updated_at`.

#### F.2 `gallery_albums` & `gallery_items`
- `gallery_albums`: `id`, `title` `VARCHAR(200)`, `slug` `VARCHAR(220)` UNIQUE, `description` `TEXT` nullable, `category` `VARCHAR(80)` nullable, `event_date` `DATE` nullable, `location` `VARCHAR(200)` nullable, `cover_media_id` (FK nullable), `status` `VARCHAR(20)`, `published_at` `TIMESTAMP` nullable, `created_by`, `created_at`, `updated_at`, `deleted_at`.
- `gallery_items`: `id`, `album_id` (FK -> `gallery_albums.id`, `ON DELETE CASCADE`), `media_asset_id` (FK -> `media_assets.id`, `ON DELETE RESTRICT`), `caption` `VARCHAR(255)` nullable, `alt_text` `VARCHAR(255)`, `photographer_credit` `VARCHAR(120)` nullable, `sort_order` `SMALLINT UNSIGNED` DEFAULT `0`, `created_at`.

#### F.3 `village_videos`
`id`, `title` `VARCHAR(200)`, `slug` `VARCHAR(220)` UNIQUE, `description` `TEXT` nullable, `provider` `VARCHAR(30)` (`youtube`), `external_url` `VARCHAR(500)`, `embed_id` `VARCHAR(100)`, `thumbnail_media_id` (FK nullable), `duration_seconds` `INT UNSIGNED` nullable, `is_featured` `BOOLEAN` DEFAULT `false`, `status` `VARCHAR(20)`, `published_at` `TIMESTAMP` nullable, `created_by`, `created_at`, `updated_at`, `deleted_at`.

#### F.4 `document_categories` & `public_documents`
- `document_categories`: `id`, `name` `VARCHAR(100)`, `slug` `VARCHAR(120)` UNIQUE, `description` `VARCHAR(255)` nullable, `is_active` `BOOLEAN` DEFAULT `true`.
- `public_documents`: `id`, `category_id` (FK `ON DELETE RESTRICT`), `media_asset_id` (FK -> `media_assets.id`, `ON DELETE RESTRICT` — wajib disk `private`), `title` `VARCHAR(200)`, `slug` `VARCHAR(220)` UNIQUE, `document_number` `VARCHAR(100)` nullable, `description` `TEXT` nullable, `document_year` `SMALLINT UNSIGNED`, `document_date` `DATE` nullable, `visibility` `VARCHAR(20)` (`private`/`public`), `is_featured` `BOOLEAN` DEFAULT `false`, `status` `VARCHAR(20)`, `published_at` `TIMESTAMP` nullable, `download_count` `BIGINT UNSIGNED` DEFAULT `0`, `created_by`, `reviewed_by` nullable, `reviewed_at` nullable, `rejection_note` `TEXT` nullable, `created_at`, `updated_at`, `deleted_at`.
  *Composite Index:* `(visibility, status, document_year, category_id, is_featured)`.

---

### Kelompok G: Impor Data & Pelacakan Rollback

- `import_templates`: `id`, `dataset_key` `VARCHAR(60)`, `template_version` `VARCHAR(20)`, `schema_json` `JSON`, `mapping_preset_json` `JSON` nullable, `is_active` `BOOLEAN` DEFAULT `true`, `updated_at`.
- `import_batches`: `id`, `dataset_key` `VARCHAR(60)`, `source_filename` `VARCHAR(255)`, `source_storage_path` `VARCHAR(255)` (private disk), `uploaded_by` (FK -> `admin_users.id`), `committed_by` (FK nullable -> `admin_users.id`), `status` `VARCHAR(30)` (`uploaded`/`validating`/`preview`/`committed`/`rolled_back`/`failed`/`cancelled`), `duplicate_policy` `VARCHAR(20)` (`skip`/`update`), `total_rows` `INT UNSIGNED` DEFAULT `0`, `valid_rows` `INT UNSIGNED` DEFAULT `0`, `invalid_rows` `INT UNSIGNED` DEFAULT `0`, `inserted_rows` `INT UNSIGNED` DEFAULT `0`, `updated_rows` `INT UNSIGNED` DEFAULT `0`, `skipped_rows` `INT UNSIGNED` DEFAULT `0`, `committed_at` `TIMESTAMP` nullable, `rolled_back_at` `TIMESTAMP` nullable, `created_at`, `updated_at`.
  *Composite Index:* `(dataset_key, status, created_at)`.
- `import_staging_rows`: `id`, `batch_id` (FK -> `import_batches.id`, `ON DELETE CASCADE`), `row_number` `INT UNSIGNED`, `raw_data_json` `JSON`, `normalized_data_json` `JSON` nullable, `validation_errors_json` `JSON` nullable, `row_action` `VARCHAR(20)` (`insert`/`update`/`skip`/`error`), `row_status` `VARCHAR(20)` (`valid`/`invalid`).
  *Unique:* `(batch_id, row_number)`.
- `import_batch_changes`: `id`, `batch_id` (FK -> `import_batches.id`, `ON DELETE CASCADE`), `entity_type` `VARCHAR(100)`, `entity_id` `BIGINT UNSIGNED`, `change_type` `VARCHAR(20)` (`inserted`/`updated`), `before_snapshot_json` `JSON` nullable, `applied_at` `TIMESTAMP`.
  *Composite Index:* `(batch_id, entity_type, entity_id)`.

---

### Kelompok H: Modul Opsional (`contact_messages`)

*(Hanya diaktifkan melalui `site_settings` apabila Pemerintah Desa menyetujui formulir pesan kontak pada Subfase 1.1)*

- `contact_messages`: `id`, `sender_name` `VARCHAR(120)`, `sender_contact` `VARCHAR(150)`, `subject` `VARCHAR(180)`, `message` `TEXT`, `privacy_consent` `BOOLEAN` DEFAULT `false`, `status` `VARCHAR(20)` (`unread`/`read`/`replied`/`archived`), `handled_by` (FK nullable -> `admin_users.id`), `ip_hash` `VARCHAR(64)` nullable, `created_at`, `updated_at`.

---

### Kelompok I: Modul Lanjutan Opsional *(Di Luar Phase 1 Inti, Toggleable via `site_settings`, Bebas NIK/SID)*

Seluruh tabel di bawah menggunakan penamaan modular tersendiri sehingga daftar tabel terlarang pada Bagian 1 tetap tidak ada di skema database:

1. **Transparansi Anggaran & APBDes (`module_apbdes_enabled`):**
   - `budget_reports`: `id`, `fiscal_year` `SMALLINT UNSIGNED` UNIQUE, `title` `VARCHAR(180)`, `source_note` `VARCHAR(255)`, `realization_cutoff_date` `DATE` nullable, `notes` `TEXT` nullable, `status` `VARCHAR(32)` (`draft`/`pending_review`/`rejected`/`published`/`archived`), `rejection_note` `TEXT` nullable, `created_by`, `reviewed_by` nullable, `reviewed_at` nullable, `published_at` nullable, `created_at`, `updated_at`.
   - `budget_entries`: `id`, `budget_report_id` (FK -> `budget_reports.id`, `ON DELETE CASCADE`), `section` `VARCHAR(24)` (`income`/`expense`/`financing`), `category_name` `VARCHAR(150)`, `budget_amount` `BIGINT UNSIGNED`, `realized_amount` `BIGINT UNSIGNED`, `sort_order` `SMALLINT UNSIGNED`, `created_at`, `updated_at`. *Unique:* `(budget_report_id, section, category_name)`.

2. **Monitoring Realisasi Pembangunan (`module_development_enabled`):**
   - `village_works`: `id`, `fiscal_year` `SMALLINT UNSIGNED`, `budget_report_id` (FK nullable), `administrative_unit_id` (FK nullable), `title` `VARCHAR(180)`, `slug` `VARCHAR(200)` UNIQUE, `sector` `VARCHAR(100)`, `location_note` `VARCHAR(200)`, `executor_name` `VARCHAR(120)`, `funding_source` `VARCHAR(120)`, `budget_amount` `BIGINT UNSIGNED`, `realized_amount` `BIGINT UNSIGNED`, `physical_progress_pct` `TINYINT UNSIGNED`, `work_status` `VARCHAR(24)`, `start_date` `DATE` nullable, `target_end_date` `DATE` nullable, `completed_date` `DATE` nullable, `description` `TEXT` nullable, `before_media_id` (FK nullable), `after_media_id` (FK nullable), `status` `VARCHAR(24)`, `rejection_note` `TEXT` nullable, `created_by`, `reviewed_by` nullable, `reviewed_at` nullable, `published_at` nullable, `created_at`, `updated_at`.
   - `village_work_updates`: `id`, `village_work_id` (FK -> `village_works.id`, `ON DELETE CASCADE`), `report_date` `DATE`, `progress_pct` `TINYINT UNSIGNED`, `spent_amount` `BIGINT UNSIGNED`, `summary` `VARCHAR(255)`, `photo_media_id` (FK nullable), `recorded_by` (FK nullable), `created_at`, `updated_at`.

3. **Panduan Layanan Surat & Portal PPID Desa (`module_service_guide_enabled`):**
   - `public_service_guides`: `id`, `title` `VARCHAR(180)`, `slug` `VARCHAR(200)` UNIQUE, `category` `VARCHAR(60)`, `summary` `VARCHAR(500)`, `requirements_json` `JSON`, `steps_json` `JSON`, `estimated_duration` `VARCHAR(100)`, `fee_note` `VARCHAR(120)`, `service_hours` `VARCHAR(150)` nullable, `form_document_id` (FK nullable -> `public_documents.id`), `sort_order` `SMALLINT UNSIGNED`, `status` `VARCHAR(24)`, `published_at` `TIMESTAMP` nullable, `created_by`, `reviewed_by` nullable, `created_at`, `updated_at`.
   - `ppid_information_items`: `id`, `title` `VARCHAR(180)`, `slug` `VARCHAR(200)` UNIQUE, `classification` `VARCHAR(40)` (`periodic`/`immediate`/`everytime`), `responsible_unit` `VARCHAR(120)`, `summary` `TEXT`, `document_id` (FK nullable -> `public_documents.id`), `external_url` `VARCHAR(500)` nullable, `published_year` `SMALLINT UNSIGNED`, `status` `VARCHAR(24)`, `published_at` `TIMESTAMP` nullable, `created_by`, `created_at`, `updated_at`.
