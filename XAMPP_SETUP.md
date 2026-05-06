# XAMPP Setup

This project is now configured only for XAMPP Apache + MariaDB/MySQL.

## Files to use

- `database_schema.sql`: import this in phpMyAdmin
- `wsgi.py`: Apache WSGI entrypoint
- `apache/xampp-attendance.conf`: sample Apache config

## 1. Install required software

You need:

- XAMPP with `Apache` and `MySQL`
- Python 3.11 or 3.12
- A `mod_wsgi` build that matches your Apache and Python version

## 2. Put the project in XAMPP

Recommended path:

```text
C:\xampp\htdocs\attendance-app
```

Optional runtime storage:

```text
C:\xampp\attendance-runtime
```

## 3. Create virtual environment and install dependencies

```powershell
cd C:\xampp\htdocs\attendance-app
python -m venv venv
.\venv\Scripts\Activate.ps1
python -m pip install --upgrade pip
pip install -r requirements.txt
```

## 4. Check dependencies

```powershell
python -c "import flask, cv2, numpy, pandas, pymysql; print('core ok')"
python -c "import face_recognition; print('face ok')"
```

## 5. Import the database in phpMyAdmin

1. Start `Apache` and `MySQL` from XAMPP Control Panel.
2. Open `http://localhost/phpmyadmin`.
3. Click `Import`.
4. Select `database_schema.sql`.
5. Import it.

This creates:

- database: `attendance_system`
- teacher username: `admin`
- teacher password: `admin123`

## 6. Create runtime folder

```powershell
New-Item -ItemType Directory -Force C:\xampp\attendance-runtime
```

## 7. Configure Apache

Open `apache/xampp-attendance.conf` and replace:

- `C:/path/to/attendance-project`

Keep these database settings:

```apache
SetEnv ATTENDANCE_DB_HOST "127.0.0.1"
SetEnv ATTENDANCE_DB_PORT "3306"
SetEnv ATTENDANCE_DB_NAME "attendance_system"
SetEnv ATTENDANCE_DB_USER "root"
SetEnv ATTENDANCE_DB_PASSWORD ""
SetEnv ATTENDANCE_DATA_ROOT "C:/xampp/attendance-runtime"
SetEnv SECRET_KEY "change-this-before-production"
```

Then include this config from XAMPP Apache config such as `httpd.conf` or `httpd-vhosts.conf`.

## 8. Run the project on XAMPP

1. Start `Apache`.
2. Open:

```text
http://localhost/attendance
```

## 9. Run it directly without Apache for testing

```powershell
```

Then open:

```text
http://127.0.0.1:5000
```

## Webcam note

Camera access works on `localhost`. If you later serve it through another host or domain, browsers usually require HTTPS before allowing webcam access.
