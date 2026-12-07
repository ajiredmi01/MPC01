# ✅ Checklist Persiapan Migrasi MySQL

## 📋 Pre-Migration Checklist

### 1. Backup & Safety
- [ ] Backup semua file SQLite database
  ```bash
  cp storage/database/articles.db backup/
  cp storage/database/users.db backup/
  cp storage/database/owners.db backup/
  ```
- [ ] Export data ke SQL/JSON untuk safety backup
- [ ] Dokumentasi struktur database saat ini
- [ ] Commit semua perubahan ke Git
- [ ] Tag current version: `git tag pre-mysql-migration`

### 2. MySQL Setup
- [ ] Install MySQL Server (min v5.7) atau MariaDB (min v10.2)
- [ ] Verify MySQL service is running
  ```bash
  # Windows
  net start MySQL80
  
  # Linux
  systemctl status mysql
  ```
- [ ] Create database MySQL
  ```sql
  CREATE DATABASE mpc1_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  ```
- [ ] Create MySQL user (optional)
  ```sql
  CREATE USER 'mpc1_user'@'localhost' IDENTIFIED BY 'secure_password';
  GRANT ALL PRIVILEGES ON mpc1_db.* TO 'mpc1_user'@'localhost';
  ```

### 3. Configuration
- [ ] Edit `config/config_mysql.php`
  - Set DB_HOST
  - Set DB_NAME
  - Set DB_USER
  - Set DB_PASS
- [ ] Test MySQL connection
  ```bash
  php migration/test_mysql_connection.php
  ```

### 4. Schema Setup
- [ ] Review `migration/mysql_schema.sql`
- [ ] Import schema to MySQL
  ```bash
  mysql -u root -p mpc1_db < migration/mysql_schema.sql
  ```
- [ ] Verify tables created
  ```sql
  SHOW TABLES;
  ```

---

## 🚀 Migration Checklist

### 1. Pre-Migration Verification
- [ ] All tests pass: `php migration/test_mysql_connection.php`
- [ ] Schema imported successfully
- [ ] MySQL has sufficient disk space (check: `df -h`)
- [ ] Application is in maintenance mode (optional)

### 2. Run Migration
- [ ] Execute migration script
  ```bash
  php migration/migrate_to_mysql.php > migration_log.txt 2>&1
  ```
- [ ] Monitor progress (should show percentage)
- [ ] Check for errors in output
- [ ] Migration completed without critical errors

### 3. Post-Migration Verification
- [ ] Run verification script
  ```bash
  php migration/verify_migration.php
  ```
- [ ] Check row counts match
  ```sql
  SELECT 
    'articles' as tbl, COUNT(*) FROM articles UNION ALL
    SELECT 'users', COUNT(*) FROM users UNION ALL
    SELECT 'owners', COUNT(*) FROM owners;
  ```
- [ ] Spot check critical data (ids, titles, content)
- [ ] Verify foreign keys intact
- [ ] Check timestamps converted properly

---

## 🔧 Code Update Checklist

### 1. Core API Files
- [ ] `public/api/articles.php` - Update PDO connection
- [ ] `public/api/users.php` - Update PDO connection
- [ ] `public/api/upload-image.php` - Update if uses DB

### 2. Service Classes
- [ ] `app/services/ArticleService.php`
  - Update PDO initialization
  - Update AUTOINCREMENT → AUTO_INCREMENT
  - Update datetime functions
- [ ] `app/services/UserService.php`
  - Same updates as ArticleService
- [ ] `app/services/OwnerService.php`
  - Update PDO connection in constructor
- [ ] `app/services/EmailService.php` - Check if uses DB

### 3. Model Classes
- [ ] `app/models/ArticleModel.php` - Update PDO
- [ ] `app/models/UserModel.php` - Update PDO
- [ ] `app/models/LoginTokenModel.php` - Update SQLite3 → PDO

### 4. Controllers
- [ ] `app/controllers/PublicArticleController.php` - Update PDO
- [ ] `app/controllers/ArticleController.php` - Update PDO
- [ ] `app/controllers/LoginController.php` - Update if uses DB

### 5. Utility & Test Files
- [ ] `test-searchByTitle.php`
- [ ] `test-direct.php`
- [ ] `cleanup_empty_titles.php`
- [ ] `public/sitemap.xml.php`
- [ ] `public/debug_*.php` files

### 6. Config & Helpers
- [ ] `config/config.php` - Add DB_TYPE selector
  ```php
  define('DB_TYPE', 'mysql'); // 'mysql' or 'sqlite'
  if (DB_TYPE === 'mysql') {
      require_once __DIR__ . '/config_mysql.php';
  }
  ```
- [ ] `app/helpers.php` - Check DB-specific functions

---

## 🧪 Testing Checklist

### 1. Basic Operations
- [ ] Create new article
- [ ] Read article by ID
- [ ] Update article
- [ ] Delete article
- [ ] Search articles
- [ ] Search by title

### 2. User Management
- [ ] Create user
- [ ] List users
- [ ] Update user
- [ ] Login with token
- [ ] User permissions

### 3. Ownership
- [ ] Set article owner
- [ ] Get user's articles
- [ ] Remove owner
- [ ] Transfer ownership

### 4. Advanced Features
- [ ] Wiki links [[*Title]]
- [ ] Wiki links [[Name::ID]]
- [ ] Hashtag tracking
- [ ] Comments system
- [ ] Article replication
- [ ] Empty titles cleanup
- [ ] Auto-convert links

### 5. Performance
- [ ] Load time for article list (< 200ms)
- [ ] Search response time (< 100ms)
- [ ] Create article (< 50ms)
- [ ] Concurrent requests (test with ab/siege)

### 6. Edge Cases
- [ ] Unicode characters in title/content
- [ ] Special characters in search
- [ ] Large content (> 1MB)
- [ ] Many hashtags (> 20)
- [ ] SQL injection attempts (should be blocked)

---

## 📊 Monitoring Checklist

### First 24 Hours
- [ ] Monitor error logs every 2 hours
- [ ] Check MySQL slow query log
- [ ] Monitor MySQL connection count
- [ ] Check disk space usage
- [ ] Verify backup schedule working

### First Week
- [ ] Daily error log review
- [ ] Performance metrics comparison (SQLite vs MySQL)
- [ ] User feedback collection
- [ ] Identify any regression issues

### First Month
- [ ] Weekly performance review
- [ ] Optimize slow queries (if any)
- [ ] Review index usage
- [ ] Plan for SQLite file deletion

---

## 🔄 Rollback Checklist (If Needed)

### Immediate Rollback
- [ ] Set DB_TYPE back to 'sqlite' in config.php
- [ ] Restart application server
- [ ] Clear application cache
- [ ] Verify application works with SQLite
- [ ] Notify users of temporary issues

### Full Rollback
- [ ] Restore SQLite files from backup
- [ ] Verify backup integrity
- [ ] Test restored database
- [ ] Document issues encountered
- [ ] Plan for retry with fixes

---

## 📝 Documentation Checklist

### During Migration
- [ ] Record start time
- [ ] Screenshot migration progress
- [ ] Note any errors/warnings
- [ ] Document workarounds used
- [ ] Record completion time

### Post Migration
- [ ] Update system documentation
- [ ] Document configuration changes
- [ ] Update deployment guide
- [ ] Create runbook for operations team
- [ ] Share lessons learned

---

## ✅ Final Sign-Off

### Technical Lead
- [ ] All tests passing
- [ ] Performance acceptable
- [ ] No critical errors
- [ ] Rollback plan tested
- [ ] Documentation complete

**Signature:** ___________________  **Date:** ___________

### Operations Team
- [ ] Monitoring configured
- [ ] Backup verified
- [ ] Alert thresholds set
- [ ] Runbook reviewed

**Signature:** ___________________  **Date:** ___________

### Product Owner
- [ ] Functionality verified
- [ ] User acceptance testing passed
- [ ] No regression in features
- [ ] Go-live approved

**Signature:** ___________________  **Date:** ___________

---

## 🎯 Success Criteria

Migration is considered successful when:

1. ✅ All data migrated with 100% accuracy
2. ✅ All functional tests passing
3. ✅ Performance equal or better than SQLite
4. ✅ No critical bugs in 48 hours
5. ✅ Zero data loss
6. ✅ User experience unchanged

---

**Last Updated:** 2026-02-28  
**Version:** 1.0
