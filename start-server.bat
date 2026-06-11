@echo off
REM Document Processing API - Local Development Server Starter

cd /d "d:\work\upwork\document-processing-api\public"

echo.
echo ========================================
echo Document Processing API
echo ========================================
echo.
echo Starting PHP built-in server...
echo.
echo Access the application at:
echo   Dashboard:  http://localhost:8000/documents
echo   API:        http://localhost:8000/api/documents
echo.
echo Press Ctrl+C to stop the server
echo.
echo ========================================
echo.

php -S localhost:8000

pause
