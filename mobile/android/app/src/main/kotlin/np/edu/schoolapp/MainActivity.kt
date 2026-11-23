package np.edu.schoolapp

import android.app.NotificationChannel
import android.app.NotificationManager
import android.os.Build
import android.os.Bundle
import io.flutter.embedding.android.FlutterFragmentActivity

// FragmentActivity: required by local_auth for the fingerprint / face prompt.
class MainActivity : FlutterFragmentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // FCM messages from the platform target this channel.
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = NotificationChannel("school_updates", "School updates", NotificationManager.IMPORTANCE_HIGH)
            channel.description = "Notices, news, events and announcements from your school"
            getSystemService(NotificationManager::class.java).createNotificationChannel(channel)
        }
    }
}
