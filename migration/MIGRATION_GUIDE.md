# Persiapan Migrasi SQLite ke MySQL

## 📋 Daftar Isi
1. [Persiapan Awal](#persiapan-awal)
2. [File-File Migrasi](#file-file-migrasi)
3. [Langkah-Langkah Migrasi](#langkah-langkah-migrasi)
4. [Perubahan Kode](#perubahan-kode)
5. [Testing & Validasi](#testing--validasi)
6. [Rollback Plan](#rollback-plan)

---

## 🛠️ Persiapan Awal

### 1. Backup Database SQLite
```bash
# Backup semua database SQLite
mkdir backup_$(date +%Y%m%d)
cp storage/database/articles.db backup_$(date +%Y%m%d)/
cp storage/database/users.db backup_$(date +%Y%m%d)/
cp storage/database/owners.db backup_$(date +%Y%m%d)/
```

### 2. Install MySQL Server
- Pastikan MySQL Server sudah terinstall
- Versi minimum: MySQL 5.7 atau MariaDB 10.2
- Pastikan service MySQL running

### 3. Buat Database MySQL
```sql
CREATE DATABASE mpc1_db 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;
```

### 4. Buat User MySQL (Opsional)
```sql
CREATE USER 'mpc1_user'@'localhost' IDENTIFIED BY 'password_anda';
GRANT ALL PRIVILEGES ON mpc1_db.* TO 'mpc1_user'@'localhost';
FLUSH PRIVILEGES;
```

---

## 📁 File-File Migrasi

### File yang Telah Dibuat:

1. **`migration/mysql_schema.sql`**
   - Schema MySQL lengkap untuk semua tabel
   - Indexing yang optimal
   - Foreign key constraints

2. **`config/config_mysql.php`**
   - Konfigurasi koneksi MySQL
   - Helper functions untuk database
   - Connection testing utilities

3. **`migration/migrate_to_mysql.php`**
   - Script otomatis untuk migrasi data
   - Batch processing untuk efisiensi
   - Error handling dan logging

4. **`app/DatabaseConnection.php`**
   - Wrapper class untuk dual database support
   - Compatibility layer SQLite ↔ MySQL
   - Helper functions untuk backward compatibility

---

## 🚀 Langkah-Langkah Migrasi

### Step 1: Backup Data
```bash
# Pastikan semua data ter-backup
php backup_sqlite_data.php  # (buat script ini jika perlu)
```

### Step 2: Buat Schema MySQL
```bash
# Import schema ke MySQL
mysql -u root -p mpc1_db < migration/mysql_schema.sql
```

Atau via PHPMyAdmin:
1. Buka PHPMyAdmin
2. Pilih database `mpc1_db`
3. Tab "Import" → pilih `mysql_schema.sql`
4. Execute

### Step 3: Update Konfigurasi MySQL
Edit file `config/config_mysql.php`:
```php
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'mpc1_db');
define('DB_USER', 'root');  // atau 'mpc1_user'
define('DB_PASS', '');       // password MySQL anda
```

### Step 4: Test Koneksi MySQL
```bash
php -r "require 'config/config_mysql.php'; print_r(testDatabaseConnection());"
```

Output yang diharapkan:
```
Array (
    [success] => 1
    [message] => Connected to MySQL
    [version] => 8.0.xx
)
```

### Step 5: Jalankan Migrasi Data
```bash
cd migration
php migrate_to_mysql.php
```

Proses ini akan:
- Membaca semua data dari SQLite
- Insert ke MySQL dalam batch
- Menampilkan progress real-time
- Log error jika ada

Output example:
```
[2026-02-28 10:00:00] Starting migration for table: articles
[2026-02-28 10:00:01] Total rows to migrate: 1500
[2026-02-28 10:00:02] Progress: 1000/1500 (66.67%)
[2026-02-28 10:00:03] SUCCESS: Completed migration for table: articles (1500 rows)
```

### Step 6: Verifikasi Data
```sql
-- Cek jumlah record di setiap tabel
SELECT 'articles' as tbl, COUNT(*) as count FROM articles
UNION ALL
SELECT 'users', COUNT(*) FROM users
UNION ALL
SELECT 'owners', COUNT(*) FROM owners
UNION ALL
SELECT 'hashtags', COUNT(*) FROM hashtags;
```

Compare dengan SQLite:
```bash
sqlite3 storage/database/articles.db "SELECT COUNT(*) FROM articles;"
```

### Step 7: Update Config Utama
Edit `config/config.php`, tambahkan di awal:
```php
// Pilih database type: 'mysql' atau 'sqlite'
define('DB_TYPE', 'mysql');

// Include MySQL config jika menggunakan MySQL
if (DB_TYPE === 'mysql') {
    require_once __DIR__ . '/config_mysql.php';
}
```

---

## 🔧 Perubahan Kode

### 1. Update Service Classes

#### Sebelum (SQLite):
```php
$dbPath = APP_PATH . '/storage/database/articles.db';
$pdo = new PDO("sqlite:" . $dbPath);
```

#### Sesudah (Dual Support):
```php
require_once APP_PATH . '/app/DatabaseConnection.php';
$db = new DatabaseConnection('articles');
$pdo = $db->getPDO();
```

Atau lebih sederhana:
```php
$pdo = getArticlesDB();
```

### 2. Update Query Syntax

#### AUTOINCREMENT
```php
// Sebelum
CREATE TABLE articles (
    id INTEGER PRIMARY KEY AUTOINCREMENT
)

// Sesudah (gunakan helper)
$autoInc = $db->getAutoIncrementSQL();
CREATE TABLE articles (
    id INT UNSIGNED PRIMARY KEY {$autoInc}
)
```

#### CURRENT_TIMESTAMP
```php
// Sebelum
datetime('now', 'localtime')

// Sesudah
CURRENT_TIMESTAMP

// Atau gunakan helper
$now = $db->getCurrentTimestampSQL();
```

### 3. File-File yang Perlu Update

**Priority HIGH** (Core files):
- [ ] `public/api/articles.php`
- [ ] `public/api/users.php`
- [ ] `app/services/ArticleService.php`
- [ ] `app/services/UserService.php`
- [ ] `app/services/OwnerService.php`

**Priority MEDIUM**:
- [ ] `app/controllers/PublicArticleController.php`
- [ ] `app/models/ArticleModel.php`
- [ ] `app/models/UserModel.php`
- [ ] `app/models/LoginTokenModel.php`

**Priority LOW** (Testing files):
- [ ] `test-searchByTitle.php`
- [ ] `test-direct.php`
- [ ] `cleanup_empty_titles.php`

---

## ✅ Testing & Validasi

### 1. Unit Testing
```bash
# Test koneksi database
php -r "require 'app/DatabaseConnection.php'; 
        \$db = new DatabaseConnection('articles'); 
        echo 'Type: ' . \$db->getType() . PHP_EOL;"
```

### 2. Functional Testing

**Test Create Article:**
```bash
curl -X POST "http://localhost:8897/api/articles.php?token=XXX&action=create" \
  -d "title=Test MySQL&content=Testing migration"
```

**Test Read Article:**
```bash
curl "http://localhost:8897/api/articles.php?token=XXX&action=getAll&limit=10"
```

**Test Search:**
```bash
curl "http://localhost:8897/api/articles.php?token=XXX&action=searchByTitle&title=Test"
```

### 3. Performance Testing
```sql
-- Test query performance
EXPLAIN SELECT * FROM articles WHERE is_publish = 1 ORDER BY date_add DESC LIMIT 20;

-- Check indexes
SHOW INDEX FROM articles;
```

### 4. Checklist Validasi

- [ ] Semua artikel ter-migrate dengan benar
- [ ] Users dan permissions tetap sama
- [ ] Owners/kepemilikan artikel tidak berubah
- [ ] Hashtags dan references artikel utuh
- [ ] Comments ter-migrate dengan parent_id yang benar
- [ ] Login tokens masih valid
- [ ] Search by title berfungsi
- [ ] Wiki links [[*Title]] berfungsi
- [ ] Upload image berfungsi
- [ ] Create/Edit/Delete artikel berfungsi
- [ ] User management berfungsi
- [ ] Dashboard statistics akurat

---

## 🔄 Rollback Plan

Jika terjadi masalah saat/setelah migrasi:

### 1. Rollback ke SQLite
Edit `config/config.php`:
```php
define('DB_TYPE', 'sqlite');  // kembali ke sqlite
```

### 2. Restore Backup (jika database rusak)
```bash
cp backup_YYYYMMDD/articles.db storage/database/
cp backup_YYYYMMDD/users.db storage/database/
cp backup_YYYYMMDD/owners.db storage/database/
```

### 3. Clear MySQL (untuk clean retry)
```sql
DROP DATABASE mpc1_db;
CREATE DATABASE mpc1_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

## 📊 Perbandingan SQLite vs MySQL

### SQLite (Current)
✅ Pros:
- Sederhana, tidak perlu server
- File-based, mudah backup
- Cocok untuk development

❌ Cons:
- Limited concurrency
- Tidak cocok untuk production scale
- Locking issues pada write-heavy operations

### MySQL (Target)
✅ Pros:
- Better concurrency & performance
- Production-ready
- Better untuk aplikasi dengan banyak user
- Full ACID compliance
- Replication & clustering support

❌ Cons:
- Perlu server MySQL
- Konfigurasi lebih complex
- Overhead lebih besar untuk small apps

---

## 🎯 Timeline Migrasi

### Fase 1: Persiapan (1-2 hari)
- [x] Buat schema MySQL
- [x] Buat config MySQL
- [x] Buat migration script
- [x] Buat DatabaseConnection wrapper
- [ ] Testing pada development server

### Fase 2: Migrasi (1 hari)
- [ ] Backup semua data
- [ ] Setup MySQL database
- [ ] Import schema
- [ ] Migrate data
- [ ] Validasi data

### Fase 3: Update Kode (2-3 hari)
- [ ] Update service classes
- [ ] Update API endpoints
- [ ] Update models
- [ ] Testing setiap module

### Fase 4: Testing (2 hari)
- [ ] Unit testing
- [ ] Integration testing
- [ ] Performance testing
- [ ] User acceptance testing

### Fase 5: Deployment (1 hari)
- [ ] Deploy ke production
- [ ] Monitor logs
- [ ] Performance monitoring
- [ ] Fix issues (jika ada)

**Total estimasi: 7-9 hari kerja**

---

## 📞 Support & Troubleshooting

### Common Issues

**1. Connection Error: "Access denied"**
```bash
# Fix: Update credentials di config_mysql.php
# Atau grant privileges:
GRANT ALL PRIVILEGES ON mpc1_db.* TO 'user'@'localhost';
```

**2. Character Encoding Issues**
```sql
-- Check database charset
SHOW CREATE DATABASE mpc1_db;

-- Fix if needed
ALTER DATABASE mpc1_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

**3. Migration Stuck/Slow**
```bash
# Increase batch size di migrate_to_mysql.php
$BATCH_SIZE = 5000; // dari 1000
```

**4. Foreign Key Constraint Errors**
```sql
-- Temporarily disable foreign key checks
SET FOREIGN_KEY_CHECKS=0;
-- Run migration
SET FOREIGN_KEY_CHECKS=1;
```

---

## 📚 Resources

- [MySQL Official Documentation](https://dev.mysql.com/doc/)
- [PDO PHP Manual](https://www.php.net/manual/en/book.pdo.php)
- [SQLite to MySQL Migration Guide](https://www.convert-in.com/sqlite-to-mysql.htm)

---

## ✍️ Notes

- Simpan file backup SQLite minimal 1 bulan setelah migrasi
- Monitor performance MySQL selama 1 minggu pertama
- Dokumentasikan setiap issue yang ditemukan
- Update dokumentasi ini jika ada perubahan

---

**Last Updated:** 2026-02-28  
**Version:** 1.0  
**Author:** Migration Team
