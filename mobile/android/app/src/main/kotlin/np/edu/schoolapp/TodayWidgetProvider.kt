package np.edu.schoolapp

import android.appwidget.AppWidgetManager
import android.content.Context
import android.content.SharedPreferences
import android.view.View
import android.widget.RemoteViews
import es.antonborri.home_widget.HomeWidgetLaunchIntent
import es.antonborri.home_widget.HomeWidgetProvider

/**
 * "Today" home-screen widget: the child's attendance, fees and next exam.
 * The app writes already-translated lines (and hides them when the app lock is on);
 * this only draws them. Tapping opens the app.
 */
class TodayWidgetProvider : HomeWidgetProvider() {
    override fun onUpdate(
        context: Context,
        appWidgetManager: AppWidgetManager,
        appWidgetIds: IntArray,
        widgetData: SharedPreferences,
    ) {
        for (id in appWidgetIds) {
            val views = RemoteViews(context.packageName, R.layout.today_widget).apply {
                val title = widgetData.getString("title", "") ?: ""
                setTextViewText(
                    R.id.widget_title,
                    title.ifEmpty { context.getString(R.string.today_widget_signed_out) },
                )
                for ((key, view) in listOf("line1" to R.id.widget_line1, "line2" to R.id.widget_line2, "line3" to R.id.widget_line3)) {
                    val text = widgetData.getString(key, "") ?: ""
                    setTextViewText(view, text)
                    setViewVisibility(view, if (text.isEmpty()) View.GONE else View.VISIBLE)
                }
                setOnClickPendingIntent(
                    R.id.widget_root,
                    HomeWidgetLaunchIntent.getActivity(context, MainActivity::class.java),
                )
            }
            appWidgetManager.updateAppWidget(id, views)
        }
    }
}
