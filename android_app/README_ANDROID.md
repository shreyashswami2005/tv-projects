# NEO STAR Shop Android App

This Android app wraps the NEO STAR Shop web application in a native Android container, allowing customers to access the shop management system directly from their Android devices.

## Prerequisites

1. **Android Studio** - Download from https://developer.android.com/studio
2. **Java JDK 8 or higher** - Download from https://adoptium.net/
3. **Android SDK** with API level 21+ (Android 5.0+)

## Setup Instructions

### Method 1: Using Android Studio (Recommended)

1. **Install Android Studio**
   - Download and install Android Studio from the official website
   - During installation, make sure to install Android SDK and emulator

2. **Import the Project**
   - Open Android Studio
   - Select "Open an existing Android Studio project"
   - Navigate to this `android_app` folder and select it

3. **Configure the App**
   - The app is configured to load `http://localhost/tv_project/login.php`
   - For production, you'll need to host your PHP app on a web server and update the URL in `MainActivity.java`

4. **Build and Run**
   - Click the "Run" button (green play icon) in Android Studio
   - Select your connected device or create a virtual device

### Method 2: Using Command Line

1. **Set Environment Variables**
   ```bash
   # Set ANDROID_HOME to your Android SDK location
   export ANDROID_HOME=/path/to/Android/sdk

   # Add Android tools to PATH
   export PATH=$PATH:$ANDROID_HOME/tools:$ANDROID_HOME/platform-tools
   ```

2. **Build APK**
   ```bash
   cd android_app
   ./gradlew assembleDebug
   ```

3. **Install APK**
   ```bash
   adb install -r app/build/outputs/apk/debug/app-debug.apk
   ```

## App Features

- **WebView Integration**: Full web app functionality in native Android app
- **Offline Capability**: App works offline once loaded (limited functionality)
- **Responsive Design**: Adapts to different screen sizes
- **Back Navigation**: Hardware back button works within the web app

## Configuration

### For Local Development
- The app loads `http://localhost/tv_project/login.php`
- Make sure your XAMPP server is running on port 80

### For Production Deployment
1. Host your PHP application on a web server
2. Update the URL in `MainActivity.java`:
   ```java
   webView.loadUrl("https://your-domain.com/tv_project/login.php");
   ```
3. Rebuild the APK

## Important Notes

- **Security**: This is a WebView app, so all web security considerations apply
- **Network**: App requires internet connection to function properly
- **Database**: The app accesses your existing MySQL database via the web interface
- **Updates**: To update the app, modify the web app and the Android app will reflect changes

## Troubleshooting

### Common Issues

1. **White Screen**: Check if your web server is running and accessible
2. **Connection Timeout**: Ensure the URL in MainActivity.java is correct
3. **Build Errors**: Make sure Android SDK and JDK are properly installed

### Testing

1. **Local Testing**: Use Android emulator or connected device
2. **Web Testing**: Test the web app separately first
3. **Network Testing**: Test on different network conditions

## Distribution

### Debug APK (for testing)
- Located at: `app/build/outputs/apk/debug/app-debug.apk`
- Can be installed on any Android device with USB debugging enabled

### Release APK (for distribution)
1. Create a signing key:
   ```bash
   keytool -genkey -v -keystore release.keystore -alias alias_name -keyalg RSA -keysize 2048 -validity 10000
   ```

2. Build release APK:
   ```bash
   ./gradlew assembleRelease
   ```

3. The signed APK will be at: `app/build/outputs/apk/release/app-release.apk`

## Support

For issues with the Android app wrapper, check:
- Android Studio documentation
- Android Developer website
- WebView documentation

For issues with the web application functionality, refer to the main project documentation.
