package com.baianati.theline.dashboard

import android.content.ContentValues
import android.os.Build
import android.os.Environment
import android.provider.MediaStore
import android.view.View
import android.view.autofill.AutofillManager
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.File

/**
 * Turns autofill off while the web admin is open, and saves files the web admin hands to the app (CSV exports,
 * QR codes) in the phone's Downloads folder.
 * Android 10 and later: the shared Downloads collection, no permission needed. Older phones: the app's own
 * Downloads folder.
 */
class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        // The web admin's login inside the app: Android's autofill (password managers) is off while it is open,
        // so the password is neither offered nor saved. The rest of the app keeps autofill.
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "theline/autofill").setMethodCallHandler { call, result ->
            if (call.method != "set") {
                result.notImplemented()
                return@setMethodCallHandler
            }
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                val enabled = call.argument<Boolean>("enabled") ?: true
                window.decorView.importantForAutofill =
                    if (enabled) View.IMPORTANT_FOR_AUTOFILL_AUTO else View.IMPORTANT_FOR_AUTOFILL_NO_EXCLUDE_DESCENDANTS
                if (!enabled) getSystemService(AutofillManager::class.java)?.cancel()
            }
            result.success(null)
        }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "theline/downloads").setMethodCallHandler { call, result ->
            if (call.method != "save") {
                result.notImplemented()
                return@setMethodCallHandler
            }
            val name = (call.argument<String>("name") ?: "download").replace(Regex("[\\\\/:*?\"<>|]"), "_")
            val mime = call.argument<String>("mime") ?: "application/octet-stream"
            val bytes = call.argument<ByteArray>("bytes")
            if (bytes == null) {
                result.error("no_bytes", "Nothing to save", null)
                return@setMethodCallHandler
            }
            try {
                result.success(save(name, mime, bytes))
            } catch (e: Exception) {
                result.error("save_failed", e.message, null)
            }
        }
    }

    private fun save(name: String, mime: String, bytes: ByteArray): String {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            val values = ContentValues().apply {
                put(MediaStore.Downloads.DISPLAY_NAME, name)
                put(MediaStore.Downloads.MIME_TYPE, mime)
                put(MediaStore.Downloads.IS_PENDING, 1)
            }
            val resolver = contentResolver
            val uri = resolver.insert(MediaStore.Downloads.EXTERNAL_CONTENT_URI, values)
                ?: throw IllegalStateException("Downloads is not available")
            resolver.openOutputStream(uri)?.use { it.write(bytes) }
            values.clear()
            values.put(MediaStore.Downloads.IS_PENDING, 0)
            resolver.update(uri, values, null, null)
            return "${Environment.DIRECTORY_DOWNLOADS}/$name"
        }
        val dir = getExternalFilesDir(Environment.DIRECTORY_DOWNLOADS) ?: filesDir
        val file = File(dir, name)
        file.writeBytes(bytes)
        return file.absolutePath
    }
}
