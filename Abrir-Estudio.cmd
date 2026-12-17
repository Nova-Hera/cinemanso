@echo off
setlocal
cd /d "%~dp0"
title Cinemanso - Estudio local
where.exe php.exe >nul 2>nul || goto :php
if not exist "public\build\manifest.json" goto :build
if not exist "vendor\autoload.php" goto :composer
php artisan studio:prepare
if errorlevel 1 goto :failed
php -r "$s=@fsockopen('127.0.0.1',8765,$errno,$msg,1); if(!$s)exit(0); fclose($s); $ctx=stream_context_create(['http'=>['timeout'=>5,'follow_location'=>0]]); $page=@file_get_contents('http://127.0.0.1:8765/studio',false,$ctx); exit($page && str_contains($page,'cinemanso-studio') ? 1 : 2);"
if errorlevel 2 goto :busy
if /i "%~1"=="--check" exit /b 0
if errorlevel 1 (set "alreadyRunning=1") else (set "alreadyRunning=")
rem Optional read-only comparison. Never hold up startup when offline.
if exist ".git" if exist "scripts\check-main.mjs" (
    where.exe node.exe >nul 2>nul && start "" /b node.exe scripts\check-main.mjs --report >nul 2>nul
)
if defined alreadyRunning goto :running
echo Estudio local em http://127.0.0.1:8765/studio
echo Mantenha esta janela aberta. Use Ctrl+C para encerrar.
cd /d "%~dp0public"
start "" /b powershell.exe -NoProfile -WindowStyle Hidden -Command "for($i=0;$i -lt 8;$i++){try{$r=Invoke-WebRequest -UseBasicParsing http://127.0.0.1:8765/studio -TimeoutSec 2; if($r.Content.Contains('cinemanso-studio')){Start-Process 'http://127.0.0.1:8765/studio'; break}}catch{}; Start-Sleep -Milliseconds 500}"
php -S 127.0.0.1:8765 "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
if errorlevel 1 goto :failed
exit /b 0
:running
start "" "http://127.0.0.1:8765/studio"
exit /b 0
:busy
echo Porta 8765 ocupada por outro servidor ou sem resposta.
goto :failed
:php
echo PHP 8.4 ausente no PATH.
goto :failed
:build
echo Compile os estilos e scripts com npm run build.
goto :failed
:composer
echo Dependencias PHP ausentes. Consulte README.md.
:failed
if /i "%~1"=="--check" exit /b 1
pause
exit /b 1
