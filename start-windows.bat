@echo off
setlocal DisableDelayedExpansion

rem The project variable below is this file's absolute folder, with a trailing backslash.
rem It stays valid when the project folder is renamed or contains spaces.
set "GRC_PROJECT_DIR=%~dp0"
cd /d "%GRC_PROJECT_DIR%"
if not "%ERRORLEVEL%"=="0" goto project_folder_failed

if not exist "%GRC_PROJECT_DIR%setup.php" goto incomplete_project
if not exist "%GRC_PROJECT_DIR%artisan" goto incomplete_project
if not exist "%GRC_PROJECT_DIR%composer.json" goto incomplete_project
if not exist "%GRC_PROJECT_DIR%composer.lock" goto incomplete_project

set "GRC_PHP_DIR=%GRC_PROJECT_DIR%runtime\php"
if not exist "%GRC_PHP_DIR%\php.ini" goto missing_config
if exist "%GRC_PHP_DIR%\php.exe" goto runtime_ready

:download_runtime
if not exist "%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" goto missing_powershell
echo.
echo First start: downloading portable PHP 8.4.28, about 10 MB.
echo It will be verified and saved inside this project's runtime folder.
echo The next start will reuse it and will not need this download.
echo.
"%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" -NoProfile -NonInteractive -Command "$ErrorActionPreference='Stop'; $ProgressPreference='SilentlyContinue'; $runtime=Join-Path $env:GRC_PROJECT_DIR 'runtime'; $token=[Guid]::NewGuid().ToString('N'); $zip=Join-Path $runtime ('php-download-'+$token+'.zip'); $stage=Join-Path $runtime ('php-stage-'+$token); $target=Join-Path $env:GRC_PHP_DIR 'php.exe'; $result=0; try { [Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; New-Item -ItemType Directory -Path $stage | Out-Null; Invoke-WebRequest -UseBasicParsing -Uri 'https://dl.static-php.dev/v3/php-bin/spc-max/php-8.4.28-cli-win.zip' -OutFile $zip -TimeoutSec 180; if ((Get-FileHash -LiteralPath $zip -Algorithm SHA256).Hash -ne '5c081e7fc45c5f882c975687dc6ff6a9c3040b479d412d82db7cf91e2047c090') { throw 'PHP archive checksum mismatch. The download was rejected.' }; Add-Type -AssemblyName System.IO.Compression.FileSystem; $archive=[IO.Compression.ZipFile]::OpenRead($zip); $exe=Join-Path $stage 'php.exe'; try { $entry=$archive.GetEntry('php.exe'); if ($null -eq $entry) { throw 'The verified archive does not contain php.exe.' }; [IO.Compression.ZipFileExtensions]::ExtractToFile($entry,$exe) } finally { $archive.Dispose() }; if ((Get-FileHash -LiteralPath $exe -Algorithm SHA256).Hash -ne 'c79074bd5f6fdd4ba071bf7c356b1353fe19f1613c8e3941ee39c49d528ab740') { throw 'PHP executable checksum mismatch. The extracted file was rejected.' }; Move-Item -LiteralPath $exe -Destination $target; Write-Host 'PHP 8.4.28 verified and saved in runtime/php.' } catch { [Console]::Error.WriteLine($_.Exception.Message); $result=1 } finally { if (Test-Path -LiteralPath $zip) { Remove-Item -LiteralPath $zip -Force -ErrorAction SilentlyContinue }; if (Test-Path -LiteralPath $stage) { Remove-Item -LiteralPath $stage -Recurse -Force -ErrorAction SilentlyContinue } }; exit $result"
set "GRC_EXIT_CODE=%ERRORLEVEL%"
if not "%GRC_EXIT_CODE%"=="0" goto download_failed
if not exist "%GRC_PHP_DIR%\php.exe" goto missing_runtime

:runtime_ready
rem Keep PHP temporary files and logs inside the project.
if not exist "%GRC_PROJECT_DIR%runtime\tmp\" mkdir "%GRC_PROJECT_DIR%runtime\tmp"
if not exist "%GRC_PROJECT_DIR%runtime\tmp\" goto runtime_folder_failed
if not exist "%GRC_PROJECT_DIR%storage\logs\" mkdir "%GRC_PROJECT_DIR%storage\logs"
if not exist "%GRC_PROJECT_DIR%storage\logs\" goto runtime_folder_failed

rem These variables affect this launcher and its children only.
rem Child Artisan/server processes must load the same portable configuration.
set "PHPRC=%GRC_PHP_DIR%"
set "PHP_INI_SCAN_DIR=%GRC_PHP_DIR%\conf.d"
if not exist "%PHP_INI_SCAN_DIR%\" mkdir "%PHP_INI_SCAN_DIR%"
if not exist "%PHP_INI_SCAN_DIR%\" goto runtime_folder_failed

rem -n checks the executable without loading extensions/configuration.
rem Compare with zero: Windows loader errors can have negative exit codes.
"%GRC_PHP_DIR%\php.exe" -n -v >"%GRC_PROJECT_DIR%runtime\php-check.log" 2>&1
set "GRC_EXIT_CODE=%ERRORLEVEL%"
if not "%GRC_EXIT_CODE%"=="0" goto runtime_failed

rem A GitHub source download has no vendor directory. Bootstrap Composer locally.
if exist "%GRC_PROJECT_DIR%vendor\autoload.php" goto start_app
set "COMPOSER_HOME=%GRC_PROJECT_DIR%runtime\composer-home"
set "COMPOSER_CACHE_DIR=%GRC_PROJECT_DIR%runtime\composer-cache"
if exist "%GRC_PROJECT_DIR%composer.phar" goto start_app
if not exist "%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" goto missing_powershell
echo.
echo First start from source: downloading verified Composer 2.11.4.
echo Setup will install the dependencies from composer.lock into vendor/.
"%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" -NoProfile -NonInteractive -Command "$ErrorActionPreference='Stop'; $ProgressPreference='SilentlyContinue'; $target=Join-Path $env:GRC_PROJECT_DIR 'composer.phar'; $temp=Join-Path $env:GRC_PROJECT_DIR ('runtime\composer-'+[Guid]::NewGuid().ToString('N')+'.tmp'); $result=0; try { [Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; Invoke-WebRequest -UseBasicParsing -Uri 'https://getcomposer.org/download/2.11.4/composer.phar' -OutFile $temp -TimeoutSec 180; if ((Get-FileHash -LiteralPath $temp -Algorithm SHA256).Hash -ne '564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de') { throw 'Composer checksum mismatch. The download was rejected.' }; Move-Item -LiteralPath $temp -Destination $target; Write-Host 'Composer verified and saved in the project folder.' } catch { [Console]::Error.WriteLine($_.Exception.Message); $result=1 } finally { if (Test-Path -LiteralPath $temp) { Remove-Item -LiteralPath $temp -Force -ErrorAction SilentlyContinue } }; exit $result"
set "GRC_EXIT_CODE=%ERRORLEVEL%"
if not "%GRC_EXIT_CODE%"=="0" goto composer_failed
if not exist "%GRC_PROJECT_DIR%composer.phar" goto composer_failed

:start_app
echo.
echo Starting GRC Hub with the PHP runtime in this folder...
echo Leave this window open while using the app. Press Ctrl+C to stop.
echo.
"%GRC_PHP_DIR%\php.exe" -c "%GRC_PHP_DIR%\php.ini" "%GRC_PROJECT_DIR%setup.php" --serve %*
set "GRC_EXIT_CODE=%ERRORLEVEL%"
if "%GRC_EXIT_CODE%"=="0" exit /b 0

echo.
echo GRC Hub stopped with exit code %GRC_EXIT_CODE%.
echo Check the error above. To use a different port, run:
echo   .\start-windows.bat --port=8080
goto pause_and_exit

:project_folder_failed
echo Unable to open the project folder.
echo Extract the complete ZIP to a writable local folder, then try again.
set "GRC_EXIT_CODE=1"
goto pause_and_exit

:incomplete_project
echo The project files are incomplete in this folder.
echo Extract the whole GitHub source ZIP or portable package first.
echo This launcher requires setup.php, artisan, composer.json, and composer.lock.
echo Do not run this launcher directly from inside the ZIP.
set "GRC_EXIT_CODE=1"
goto pause_and_exit

:composer_failed
echo.
echo Composer download failed. Check the message above and your internet connection.
echo Alternatively use the original complete Windows ZIP, which includes vendor/.
set "GRC_EXIT_CODE=1"
goto pause_and_exit

:missing_runtime
echo The portable PHP runtime is missing: runtime\php\php.exe
echo The first-run download did not finish creating the runtime.
echo Keep all project files together and run this launcher again with internet.
set "GRC_EXIT_CODE=1"
goto pause_and_exit

:missing_powershell
echo Windows PowerShell is unavailable, so the PHP download cannot start.
echo This launcher uses the built-in Windows PowerShell for the first download.
echo No execution policy changes are needed or performed.
set "GRC_EXIT_CODE=1"
goto pause_and_exit

:download_failed
echo.
echo The PHP download or integrity check failed. PHP was not started.
echo First startup needs internet access to https://dl.static-php.dev
echo Check the error above, then run this launcher again.
goto pause_and_exit

:missing_config
echo The portable PHP configuration is missing: runtime\php\php.ini
echo Restore runtime/php/php.ini from the source repository or original Windows ZIP.
set "GRC_EXIT_CODE=1"
goto pause_and_exit

:runtime_failed
echo.
echo The local PHP executable could not start. Exit code: %GRC_EXIT_CODE%.
if exist "%GRC_PROJECT_DIR%runtime\php-check.log" type "%GRC_PROJECT_DIR%runtime\php-check.log"
echo.
echo Check any Windows error dialog and the runtime\php-check.log file.
echo Use the complete Windows portable package on 64-bit Windows.
echo Include the exact error and log contents when reporting a startup issue.
goto pause_and_exit

:runtime_folder_failed
echo Unable to create the project runtime folders.
echo Extract the complete ZIP to a writable local folder, then try again.
set "GRC_EXIT_CODE=1"
goto pause_and_exit

:pause_and_exit
if not defined GRC_NO_PAUSE pause
exit /b %GRC_EXIT_CODE%
