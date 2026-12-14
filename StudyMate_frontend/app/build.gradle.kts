plugins {
    alias(libs.plugins.android.application)
    alias(libs.plugins.kotlin.android)
    alias(libs.plugins.kotlin.compose)
}

android {
    namespace = "com.example.studymate"
    compileSdk = 36

    val sharedApiBaseUrl = providers.gradleProperty("STUDYMATE_API_BASE_URL")
    val emulatorApiBaseUrl = providers.gradleProperty("STUDYMATE_EMULATOR_API_BASE_URL")
        .orElse(sharedApiBaseUrl)
        .orElse("http://10.0.2.2:8000/api/")
        .get()
        .let { if (it.endsWith("/")) it else "$it/" }
    val physicalApiBaseUrl = providers.gradleProperty("STUDYMATE_PHYSICAL_API_BASE_URL")
        .orElse(sharedApiBaseUrl)
        .orElse("http://127.0.0.1:8000/api/")
        .get()
        .let { if (it.endsWith("/")) it else "$it/" }
    val releaseApiBaseUrl = sharedApiBaseUrl
        .orElse("http://10.0.2.2:8000/api/")
        .get()
        .let { if (it.endsWith("/")) it else "$it/" }

    defaultConfig {
        applicationId = "com.example.studymate"
        minSdk = 24
        targetSdk = 36
        versionCode = 1
        versionName = "1.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
        buildConfigField("String", "API_BASE_URL", "\"$emulatorApiBaseUrl\"")
        val googleServerClientId = providers.gradleProperty("GOOGLE_SERVER_CLIENT_ID").orElse("").get()
            .replace("\\", "\\\\").replace("\"", "\\\"")
        val facebookAppId = providers.gradleProperty("FACEBOOK_APP_ID").orElse("").get()
            .replace("\\", "\\\\").replace("\"", "\\\"")
        buildConfigField("String", "GOOGLE_SERVER_CLIENT_ID", "\"$googleServerClientId\"")
        buildConfigField("String", "FACEBOOK_APP_ID", "\"$facebookAppId\"")
        manifestPlaceholders["facebookAppId"] = facebookAppId.ifBlank { "0" }
    }

    buildTypes {
        debug {
            buildConfigField("String", "API_BASE_URL", "\"$emulatorApiBaseUrl\"")
        }
        create("physical") {
            initWith(getByName("debug"))
            matchingFallbacks += listOf("debug")
            buildConfigField("String", "API_BASE_URL", "\"$physicalApiBaseUrl\"")
        }
        release {
            buildConfigField("String", "API_BASE_URL", "\"$releaseApiBaseUrl\"")
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
        }
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }
    kotlinOptions {
        jvmTarget = "11"
    }
    buildFeatures {
        compose = true
        buildConfig = true
    }
}

dependencies {

    implementation(libs.androidx.core.ktx)
    implementation(libs.androidx.core.splashscreen)
    implementation(libs.androidx.lifecycle.runtime.ktx)
    implementation(libs.androidx.activity.compose)
    implementation(platform(libs.androidx.compose.bom))
    implementation(libs.androidx.ui)
    implementation(libs.androidx.ui.graphics)
    implementation(libs.androidx.ui.tooling.preview)
    implementation(libs.androidx.material3)
    implementation(libs.androidx.navigation.compose)
    implementation(libs.androidx.lifecycle.viewmodel.compose)
    implementation(libs.androidx.material.icons.extended)
    implementation("io.coil-kt:coil-compose:2.7.0")
    testImplementation(libs.junit)
    testImplementation(libs.kotlinx.coroutines.test)
    androidTestImplementation(libs.androidx.junit)
    androidTestImplementation(libs.androidx.espresso.core)
    androidTestImplementation(platform(libs.androidx.compose.bom))
    androidTestImplementation(libs.androidx.ui.test.junit4)
    debugImplementation(libs.androidx.ui.tooling)
    debugImplementation(libs.androidx.ui.test.manifest)

    // Additional dependencies required by the non-Compose Android components and networking
    implementation("androidx.appcompat:appcompat:1.6.1")
    implementation("androidx.security:security-crypto:1.0.0")
    implementation("androidx.credentials:credentials:1.3.0")
    implementation("androidx.credentials:credentials-play-services-auth:1.3.0")
    implementation("com.google.android.libraries.identity.googleid:googleid:1.1.1")
    implementation("com.facebook.android:facebook-login:17.0.2")
    implementation("androidx.recyclerview:recyclerview:1.3.0")
    implementation("com.squareup.retrofit2:retrofit:2.9.0")
    implementation("com.squareup.retrofit2:converter-gson:2.9.0")
    implementation("com.squareup.okhttp3:logging-interceptor:4.9.3")
    implementation("androidx.lifecycle:lifecycle-livedata-ktx:2.10.0")
}