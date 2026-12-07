# Reset Password MySQL WAMP64

## Cara 1: Via WAMP Menu (Paling Mudah)
1. Klik icon WAMP di system tray
2. Pilih **MySQL** → **MySQL Console**
3. Tekan **Enter** (tanpa password)
4. Jika masuk, jalankan:
   ```sql
   ALTER USER 'root'@'localhost' IDENTIFIED BY '';
   FLUSH PRIVILEGES;
   EXIT;
   ```

## Cara 2: Via phpMyAdmin
1. Buka browser: http://localhost/phpmyadmin
2. Login dengan user yang ada
3. Tab **User accounts** → Edit root@localhost
4. Change password → No password or set new password

## Cara 3: Via Command Line (Safe)
1. Stop MySQL service:
   ```powershell
   net stop wampmysqld64
   ```

2. Buat file `reset.sql`:
   ```sql
   ALTER USER 'root'@'localhost' IDENTIFIED BY '';
   FLUSH PRIVILEGES;
   ```

3. Jalankan MySQL dengan skip grant tables:
   ```powershell
   cd "D:\_titip_pa_kaji\wamp64-2\bin\mysql\mysql8.4.7\bin"
   .\mysqld.exe --init-file="D:\_titip_pa_kaji\UwAmp\www\MPC1\migration\reset.sql" --console
   ```

4. Setelah selesai, Ctrl+C dan start service normal:
   ```powershell
   net start wampmysqld64
   ```

5. Test:
   ```powershell
   .\mysql.exe -u root -p
   # (tekan Enter tanpa password)
   ```

## Cara 4: Set Password Baru Langsung
Jika ingin set password (misalnya 'mpc1pass'):

```powershell
# Stop service
net stop wampmysqld64

# Create reset.sql dengan password baru
@"
ALTER USER 'root'@'localhost' IDENTIFIED BY 'mpc1pass';
FLUSH PRIVILEGES;
"@ | Out-File -Encoding utf8 "D:\_titip_pa_kaji\UwAmp\www\MPC1\migration\reset.sql"

# Run dengan init-file
cd "D:\_titip_pa_kaji\wamp64-2\bin\mysql\mysql8.4.7\bin"
.\mysqld.exe --init-file="D:\_titip_pa_kaji\UwAmp\www\MPC1\migration\reset.sql" --console

# (Ctrl+C setelah selesai)
net start wampmysqld64

# Update config_mysql.php:
# define('DB_PASS', 'mpc1pass');
```

Setelah password direset, lanjutkan dengan:
```powershell
php migration/test_mysql_connection.php
```
