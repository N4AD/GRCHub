# GRC Hub — start on Windows

This package is for **Windows 10/11 x64**. It includes the Laravel app, dependencies, SQLite database, and sample attachments. **No Docker, global PHP installation, Composer, or Node.js is needed.**

**The first launch needs internet:** the launcher downloads PHP once (about 9.8 MB) directly from its publisher, verifies both the archive and executable, and installs it inside `runtime/php/`. Later launches reuse that copy and can run offline. The app, runtime, database, and attachments stay in the project folder.

## First run

1. Extract the entire ZIP into a **new folder**, such as `GRCHub-Windows`. Keep any older project folder until you have copied or backed up data you want to retain.
2. Open the extracted folder containing **`start-windows.bat`**, **`setup.php`**, and **`artisan`**. Its name can be `GRCHub` or any other name; a nested `grc-hub-laravel` folder is not required.
3. Double-click **`start-windows.bat`**. On the first run, wait for the PHP download and verification to finish.
4. Keep the terminal window open. When the server is ready, open **http://127.0.0.1:8000**.

The launcher uses the PHP executable inside `runtime/php/`, prepares the application configuration and database, and starts the local web server. It does not add PHP to your system PATH.

## Run from PowerShell instead

In File Explorer, open the folder that contains `start-windows.bat`. Type `powershell` in the address bar and press Enter. Then run:

```powershell
.\start-windows.bat
```

The `.\` prefix tells PowerShell to run the launcher from the current folder. You do not need to run `cd grc-hub-laravel` first.

To check whether you are in the right folder:

```powershell
Test-Path .\start-windows.bat
Test-Path .\setup.php
Test-Path .\vendor\autoload.php
```

All three should return `True`. If one is `False`, open the folder containing those files or extract the complete package again into a new folder. `runtime/php/php.exe` appears only after the first download succeeds.

## Demo accounts

| Workspace | Email | Password |
| --- | --- | --- |
| Employee | `andi@grchub.test` | `GrcDemo!2026` |
| GRC Officer | `nadia@grchub.test` | `GrcDemo!2026` |

Use a normal browser window for Employee and an incognito window for GRC Officer to try both roles at the same time.

## Stop, restart, or change the port

Press **Ctrl+C** in the server window to stop. Run the same launcher again to restart; existing reports and attachments are preserved.

If port 8000 is already in use:

```powershell
.\start-windows.bat --port=8080
```

Then open **http://127.0.0.1:8080**.

## Where your work is saved

| Location | Contents |
| --- | --- |
| `database/database.sqlite` | Accounts, reports, comments, policies, and audit history |
| `storage/app/private/` | Report attachments |
| `.env` | This installation's configuration and application key |

For a backup, stop the server and copy those three items together. Extracting a new package over an existing database can replace your work, so use a new folder for a new download.

See `README.md` for the application workflow, code structure, and other launch options.

## Verification and runtime source

The application and its HTTP workflow have been tested with PHP on Linux. The Windows executable and launcher have not been run on an actual Windows machine in this development environment. The downloaded PHP executable is a third-party StaticPHP build. It is fetched directly from the publisher and checked against pinned SHA-256 values. Its source links and checksum information are recorded in `README.md` and `runtime/php/runtime-manifest.json`.
