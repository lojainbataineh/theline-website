import java.util.Properties

plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

// Release signing: the upload key and its passwords live outside the project, in Baianati's secrets folder
// (~/baianati-secrets/theline/key.properties), and are never committed. THELINE_KEY_PROPERTIES may point elsewhere,
// for example on a build server. A release build without it stops, so it is never signed with the debug key.
val keyPropertiesFile = file(
    System.getenv("THELINE_KEY_PROPERTIES")
        ?: "${System.getProperty("user.home")}/baianati-secrets/theline/key.properties",
)
val keyProperties = Properties().apply {
    if (keyPropertiesFile.exists()) keyPropertiesFile.inputStream().use { load(it) }
}
val wantsRelease = gradle.startParameter.taskNames.any { it.contains("Release", ignoreCase = true) }
if (wantsRelease && keyProperties.isEmpty) {
    throw GradleException("Release signing: ${keyPropertiesFile.path} was not found. See app/README.md.")
}

android {
    namespace = "com.baianati.theline.dashboard"
    // flutter_local_notifications and androidx.core need API 37 to compile against
    compileSdk = 37
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
        // flutter_local_notifications needs java.time on older Android versions
        isCoreLibraryDesugaringEnabled = true
    }

    defaultConfig {
        applicationId = "com.baianati.theline.dashboard"
        // You can update the following values to match your application needs.
        // For more information, see: https://flutter.dev/to/review-gradle-config.
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        // Uses the version code from pubspec.yaml. When using split APKs, 1000 * ABI_VERSION
        // is added automatically by Flutter. (https://developer.android.com/studio/build/configure-apk-splits#configure-APK-versions)
        // You can force using the value of versionCode by specifying the `-P force-version-code-ignoring-abi=true`
        // flag during build.
        versionCode = flutter.versionCode
        versionName = flutter.versionName
        // Plain http is allowed only in debug builds, for the local test site (10.0.2.2:8000)
        manifestPlaceholders["usesCleartextTraffic"] = "false"
    }

    signingConfigs {
        if (!keyProperties.isEmpty) {
            create("release") {
                storeFile = file(keyProperties.getProperty("storeFile"))
                storePassword = keyProperties.getProperty("storePassword")
                keyAlias = keyProperties.getProperty("keyAlias")
                keyPassword = keyProperties.getProperty("keyPassword")
            }
        }
    }

    buildTypes {
        debug {
            manifestPlaceholders["usesCleartextTraffic"] = "true"
        }
        release {
            signingConfig = signingConfigs.findByName("release")
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}

dependencies {
    coreLibraryDesugaring("com.android.tools:desugar_jdk_libs:2.1.5")
}

// Firebase is configured only when Baianati's google-services.json is in this folder (it is never committed).
// Without it the app still builds and works by polling, without pushes.
if (file("google-services.json").exists()) {
    apply(plugin = "com.google.gms.google-services")
}
