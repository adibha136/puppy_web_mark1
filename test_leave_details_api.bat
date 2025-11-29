@echo off
REM Leave Details API Testing Script for Windows
REM This script tests the GET /api/leaves/{id} endpoint

REM Configuration
setlocal enabledelayedexpansion
set BASE_URL=%1
set EMAIL=%2
set PASSWORD=%3
set LEAVE_ID=%4

if "!BASE_URL!"=="" set BASE_URL=http://localhost:8000
if "!EMAIL!"=="" set EMAIL=john@example.com
if "!PASSWORD!"=="" set PASSWORD=password123
if "!LEAVE_ID!"=="" set LEAVE_ID=1

echo.
echo ==========================================
echo Leave Details API Test Script
echo ==========================================
echo Base URL: !BASE_URL!
echo Testing Leave ID: !LEAVE_ID!
echo.

REM Step 1: Login and get token
echo Step 1: Logging in to get access token...
echo -------------------------------------------

curl -s -X POST "!BASE_URL!/api/auth/login" ^
  -H "Content-Type: application/json" ^
  -H "Accept: application/json" ^
  -d "{\"email\": \"!EMAIL!\", \"password\": \"!PASSWORD!\"}" > login_response.json

echo Login Response:
type login_response.json
echo.

REM Extract token using PowerShell
for /f "tokens=*" %%i in ('powershell -Command "(Get-Content login_response.json | ConvertFrom-Json).data.access_token"') do set TOKEN=%%i

if "!TOKEN!"=="" (
  echo Error: Failed to get access token. Check your credentials.
  echo Login details used:
  echo   Email: !EMAIL!
  echo   Password: !PASSWORD!
  del login_response.json
  exit /b 1
)

echo Access token obtained: !TOKEN:~0,20!...
echo.

REM Step 2: Get leave details
echo Step 2: Retrieving leave details for Leave ID: !LEAVE_ID!
echo -------------------------------------------

curl -s -X GET "!BASE_URL!/api/leaves/!LEAVE_ID!" ^
  -H "Authorization: Bearer !TOKEN!" ^
  -H "Accept: application/json" > leave_response.json

echo Leave Details Response:
type leave_response.json
echo.

REM Step 3: Extract and display key information
echo Step 3: Extracted Information
echo -------------------------------------------

for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).status"') do set STATUS=%%i
for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).message"') do set MESSAGE=%%i

if "!STATUS!"=="success" (
  echo Status: SUCCESS
  echo Message: !MESSAGE!
  echo.
  
  REM Extract leave details
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.id"') do set LEAVE_ID_RESULT=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.user.name"') do set USER_NAME=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.type.type_name"') do set LEAVE_TYPE=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.duration"') do set DURATION=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.leave_date"') do set LEAVE_DATE=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.reason"') do set REASON=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.status"') do set LEAVE_STATUS=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.paid"') do set PAID=%%i
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.count"') do set COUNT=%%i
  
  echo Leave Information:
  echo   Leave ID: !LEAVE_ID_RESULT!
  echo   User: !USER_NAME!
  echo   Leave Type: !LEAVE_TYPE!
  echo   Duration: !DURATION!
  echo   Date: !LEAVE_DATE!
  echo   Days: !COUNT!
  echo   Paid: !PAID!
  echo   Status: !LEAVE_STATUS!
  echo   Reason: !REASON!
  echo.
  
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.approved_at"') do set APPROVED_AT=%%i
  
  if not "!APPROVED_AT!"=="null" (
    for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.approvedBy.name"') do set APPROVED_BY_NAME=%%i
    for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.approve_reason"') do set APPROVE_REASON=%%i
    echo Approval Details:
    echo   Approved At: !APPROVED_AT!
    echo   Approved By: !APPROVED_BY_NAME!
    echo   Approval Reason: !APPROVE_REASON!
    echo.
  )
  
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.reject_reason"') do set REJECT_REASON=%%i
  
  if not "!REJECT_REASON!"=="null" (
    echo Rejection Details:
    echo   Rejection Reason: !REJECT_REASON!
    echo.
  )
  
  for /f "tokens=*" %%i in ('powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.files | length"') do set FILES=%%i
  
  if !FILES! GTR 0 (
    echo Attached Files (!FILES!):
    powershell -Command "(Get-Content leave_response.json | ConvertFrom-Json).data.files | ForEach-Object { Write-Host ('  - ' + $_.file_name + ' (' + $_.file_size + ' bytes)') }"
    echo.
  ) else (
    echo Attached Files: None
    echo.
  )
) else (
  echo Error: !MESSAGE!
  echo Please check if:
  echo   - The leave ID exists: !LEAVE_ID!
  echo   - You are authenticated with the correct token
  echo   - You have permission to view this leave
  del login_response.json leave_response.json
  exit /b 1
)

del login_response.json leave_response.json

echo ==========================================
echo Test completed successfully!
echo ==========================================
echo.
