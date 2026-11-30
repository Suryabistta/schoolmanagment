package np.edu.schoolapp

import android.app.ActivityManager
import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build
import android.os.Bundle
import android.view.WindowManager
import io.flutter.embedding.android.FlutterFragmentActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel

// FragmentActivity: required by local_auth for the fingerprint / face prompt.
class MainActivity : FlutterFragmentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // FCM messages from the platform target this channel.
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel("school_updates", "School updates", NotificationManager.IMPORTANCE_HIGH)
            channel.description = "Notices, news, events and announcements from your school"
            // Absence alerts name the child: on a secure lock screen show only that a
            // notification arrived, not its text. (Applies when the channel is first created;
            // after that the user's own setting for the channel wins.)
            channel.lockscreenVisibility = Notification.VISIBILITY_PRIVATE
            getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
        }
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        // While the app lock is on and someone is signed in, the app asks for FLAG_SECURE:
        // no screenshots or screen recording, and a blank preview in recent apps.
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "np.edu.schoolapp/screen_privacy")
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "setSecure" -> {
                        val secure = call.argument<Boolean>("secure") == true
                        runOnUiThread {
                            if (secure) {
                                window.addFlags(WindowManager.LayoutParams.FLAG_SECURE)
                            } else {
                                window.clearFlags(WindowManager.LayoutParams.FLAG_SECURE)
                            }
                            result.success(null)
                        }
                    }
                    else -> result.notImplemented()
                }
            }
        // How much memory the phone has, so "Reduce visual effects" can start on for
        // low-RAM phones (lib/services/device_profile.dart decides).
        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "np.edu.schoolapp/device")
            .setMethodCallHandler { call, result ->
                when (call.method) {
                    "memory" -> {
                        val manager = getSystemService(ActivityManager::class.java)
                        val info = ActivityManager.MemoryInfo()
                        manager.getMemoryInfo(info)
                        result.success(
                            mapOf("lowRam" to manager.isLowRamDevice, "totalBytes" to info.totalMem)
                        )
                    }
                    else -> result.notImplemented()
                }
            }
    }
}
