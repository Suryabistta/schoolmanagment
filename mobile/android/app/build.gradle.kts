import java.io.FileInputStream
import java.util.Properties

plugins {
    id("com.android.application")
    id("kotlin-android")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

// Release signing: the upload key is described by android/key.properties (never committed,
// see key.properties.example and the README). Without it a release build fails, unless
// -PallowDebugSigning=true is passed to sign a local test build with the debug key.
val keystorePropertiesFile = rootProject.file("key.properties")
val keystoreProperties = Properties().apply {
    if (keystorePropertiesFile.exists()) {
        FileInputStream(keystorePropertiesFile).use { load(it) }
    }
}
val hasReleaseKey = keystorePropertiesFile.exists()
val allowDebugSigning = (findProperty("allowDebugSigning") as String?)?.toBoolean() == true

fun releaseKey(name: String): String =
    keystoreProperties.getProperty(name)?.takeIf { it.isNotBlank() }
        ?: throw GradleException("android/key.properties has no '$name'. See android/key.properties.example.")

// White-label builds: ORG_GRADLE_PROJECT_appName="KESS" ORG_GRADLE_PROJECT_appId=np.edu.kess give one
// school its own launcher name and package, so its app installs next to the shared app.
// Unset keeps the shared app ("School", np.edu.schoolapp).
val appName = (findProperty("appName") as String?)?.takeIf { it.isNotBlank() } ?: "School"
val appId = (findProperty("appId") as String?)?.takeIf { it.isNotBlank() } ?: "np.edu.schoolapp"

android {
    namespace = "np.edu.schoolapp"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = JavaVersion.VERSION_17.toString()
    }

    defaultConfig {
        applicationId = appId
        manifestPlaceholders["appLabel"] = appName
        // You can update the following values to match your application needs.
        // For more information, see: https://flutter.dev/to/review-gradle-config.
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    signingConfigs {
        if (hasReleaseKey) {
            create("release") {
                storeFile = rootProject.file(releaseKey("storeFile"))
                storePassword = releaseKey("storePassword")
                keyAlias = releaseKey("keyAlias")
                keyPassword = releaseKey("keyPassword")
            }
        }
    }

    buildTypes {
        release {
            signingConfig = when {
                hasReleaseKey -> signingConfigs.getByName("release")
                allowDebugSigning -> signingConfigs.getByName("debug")
                else -> null
            }
        }
    }
}

// Fail a release build early and clearly instead of producing an unsigned (or debug-signed)
// APK/AAB that Play would reject or, worse, that gets shared around.
val checkReleaseSigning by tasks.registering {
    val keyMissing = !hasReleaseKey
    val debugAllowed = allowDebugSigning
    doLast {
        if (keyMissing && !debugAllowed) {
            throw GradleException(
                "Release signing is not set up: android/key.properties is missing.\n" +
                    "Create the upload key and key.properties as described in mobile/README.md " +
                    "(\"Release signing\"), or, for a local test build only, pass " +
                    "-PallowDebugSigning=true (e.g. ORG_GRADLE_PROJECT_allowDebugSigning=true flutter build apk).",
            )
        }
        if (keyMissing) {
            logger.warn("WARNING: release build signed with the DEBUG key (-PallowDebugSigning=true). Never publish it.")
        }
    }
}
tasks.matching { it.name == "preReleaseBuild" }.configureEach {
    dependsOn(checkReleaseSigning)
}

flutter {
    source = "../.."
}

// Push is optional: builds work without Firebase config (push is then disabled at runtime).
if (file("google-services.json").exists()) {
    apply(plugin = "com.google.gms.google-services")
}
