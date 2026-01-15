@echo off
echo Building NEO STAR Shop Android APK...
echo.

REM Check if Android SDK is available
if "%ANDROID_HOME%"=="" (
    echo ERROR: ANDROID_HOME environment variable is not set.
    echo Please install Android Studio and set ANDROID_HOME to your Android SDK location.
    echo Example: set ANDROID_HOME=C:\Users\YourName\AppData\Local\Android\Sdk
    pause
    exit /b 1
)

REM Check if Java is available
java -version >nul 2>&1
if errorlevel 1 (
    echo ERROR: Java JDK is not installed or not in PATH.
    echo Please install Java JDK 8 or higher from https://adoptium.net/
    pause
    exit /b 1
)

echo Android SDK found at: %ANDROID_HOME%
echo Java version:
java -version
echo.

REM Build the APK
echo Building debug APK...
call gradlew.bat assembleDebug

if errorlevel 1 (
    echo ERROR: Build failed. Please check the error messages above.
    pause
    exit /b 1
)

echo.
echo SUCCESS: APK built successfully!
echo.
echo APK location: android_app\app\build\outputs\apk\debug\app-debug.apk
echo.
echo To install on your Android device:
echo 1. Connect your Android device via USB
echo 2. Enable USB debugging in Developer Options
echo 3. Run: adb install -r "android_app\app\build\outputs\apk\debug\app-debug.apk"
echo.
echo For distribution, you should build a release APK with proper signing.
echo.
pause
