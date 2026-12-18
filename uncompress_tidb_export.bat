@echo off
REM ============================================================
REM UNCOMPRESS TIDB EXPORT — run after downloading from TiDB Cloud console
REM ============================================================
REM 1. Download the export from TiDB Cloud web console:
REM    Project > Data Export > SNAPSHOT_2026-12-18T03:04:26Z > Download
REM    Save as: yourcpaexpert.sql.gz  (in this folder)

REM 2. Run this script to uncompress:
if not exist "yourcpaexpert.sql.gz" (
    echo ERROR: yourcpaexpert.sql.gz not found in current folder.
    echo Download it from TiDB Cloud console first.
    pause
    exit /b 1
)

echo Uncompressing yourcpaexpert.sql.gz ...
gzip -d -f yourcpaexpert.sql.gz

if exist "yourcpaexpert.sql" (
    echo SUCCESS: yourcpaexpert.sql ready (%~zyourcpaexpert.sql bytes)
    echo.
    echo Next: upload to Hostinger and run the import commands from HOSTINGER_IMPORT_COMMANDS.txt
) else (
    echo ERROR: Uncompression failed.
)
pause
