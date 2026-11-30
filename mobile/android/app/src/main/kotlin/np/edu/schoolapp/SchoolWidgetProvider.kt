package np.edu.schoolapp

import android.app.AlarmManager
import android.app.PendingIntent
import android.appwidget.AppWidgetManager
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.content.SharedPreferences
import android.content.res.Configuration
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.util.SizeF
import android.view.View
import android.widget.RemoteViews
import androidx.annotation.ColorRes
import androidx.annotation.DrawableRes
import androidx.annotation.LayoutRes
import es.antonborri.home_widget.HomeWidgetLaunchIntent
import es.antonborri.home_widget.HomeWidgetPlugin
import es.antonborri.home_widget.HomeWidgetProvider
import org.json.JSONException
import org.json.JSONObject
import java.util.Calendar
import java.util.Locale

/**
 * The school's home-screen widgets: a header (the child, or the school for staff, with the
 * school's colour and when it was updated) over up to three status rows.
 *
 * The app writes everything already translated, as JSON (lib/services/home_screen_widget.dart),
 * plus a second version for while the app lock is on that names only the school; this only
 * draws it. A row opens its screen in the app (a `schoolapp://widget/...` link the app
 * handles); anywhere else opens the app.
 *
 * Compact (2×2): rows of icon and text. Wide (4×2 and up): tiles with a small label. Android
 * 12+ picks the layout by size itself; older launchers pass the size in the options.
 */
abstract class SchoolWidgetProvider : HomeWidgetProvider() {
    /** This widget's key in the home_widget store. */
    protected abstract val dataKey: String

    override fun onUpdate(
        context: Context,
        appWidgetManager: AppWidgetManager,
        appWidgetIds: IntArray,
        widgetData: SharedPreferences,
    ) {
        val content = WidgetContent.read(widgetData, dataKey, Calendar.getInstance())
        for (id in appWidgetIds) {
            appWidgetManager.updateAppWidget(
                id,
                views(context, content, appWidgetManager.getAppWidgetOptions(id)),
            )
        }
        scheduleRedraw(context, content?.nextChange)
    }

    override fun onAppWidgetOptionsChanged(
        context: Context,
        appWidgetManager: AppWidgetManager,
        appWidgetId: Int,
        newOptions: Bundle,
    ) {
        super.onAppWidgetOptionsChanged(context, appWidgetManager, appWidgetId, newOptions)
        // Android 12+ switches layouts on resize by itself (see views).
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.S) {
            val content = WidgetContent.read(
                HomeWidgetPlugin.getData(context),
                dataKey,
                Calendar.getInstance(),
            )
            appWidgetManager.updateAppWidget(appWidgetId, views(context, content, newOptions))
        }
    }

    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action == ACTION_REDRAW) {
            val manager = AppWidgetManager.getInstance(context)
            val ids = manager.getAppWidgetIds(ComponentName(context, javaClass))
            if (ids.isNotEmpty()) onUpdate(context, manager, ids)
            return
        }
        super.onReceive(context, intent)
    }

    override fun onDisabled(context: Context) {
        super.onDisabled(context)
        scheduleRedraw(context, null)
    }

    /**
     * Draws again when a row changes by itself (a class starts or ends) and when the day ends
     * (today's rows then say to open the app). Not a wake-up alarm: it waits until the phone
     * is in use anyway.
     */
    private fun scheduleRedraw(context: Context, at: Long?) {
        val alarms = context.getSystemService(AlarmManager::class.java) ?: return
        val redraw = PendingIntent.getBroadcast(
            context,
            dataKey.hashCode(),
            Intent(context, javaClass).setAction(ACTION_REDRAW),
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE,
        )
        if (at == null) alarms.cancel(redraw) else alarms.set(AlarmManager.RTC, at, redraw)
    }

    private fun views(context: Context, content: WidgetContent?, options: Bundle?): RemoteViews {
        val palette = Palette(context)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            // The launcher picks the largest one that fits.
            return RemoteViews(
                mapOf(
                    SizeF(110f, 110f) to draw(context, palette, content, Size.Compact),
                    SizeF(110f, TALL_DP) to draw(context, palette, content, Size.CompactTall),
                    SizeF(WIDE_DP, 110f) to draw(context, palette, content, Size.Wide),
                    SizeF(WIDE_DP, TALL_TILES_DP) to draw(context, palette, content, Size.WideTall),
                ),
            )
        }
        val width = options?.getInt(AppWidgetManager.OPTION_APPWIDGET_MIN_WIDTH) ?: 0
        val height = options?.getInt(AppWidgetManager.OPTION_APPWIDGET_MAX_HEIGHT) ?: 0
        val size = when {
            width == 0 || width >= WIDE_DP -> if (height >= TALL_TILES_DP) Size.WideTall else Size.Wide
            height >= TALL_DP -> Size.CompactTall
            else -> Size.Compact
        }
        return draw(context, palette, content, size)
    }

    private fun draw(
        context: Context,
        palette: Palette,
        content: WidgetContent?,
        size: Size,
    ): RemoteViews {
        val wide = size == Size.Wide || size == Size.WideTall
        val views = RemoteViews(
            context.packageName,
            if (wide) R.layout.school_widget_wide else R.layout.school_widget_compact,
        )
        views.setOnClickPendingIntent(
            android.R.id.background,
            HomeWidgetLaunchIntent.getActivity(context, MainActivity::class.java),
        )
        views.removeAllViews(R.id.widget_rows)
        if (content == null) {
            // Signed out, or the app has not run yet: nothing it wrote to show.
            header(
                views,
                wide,
                title = context.applicationInfo.loadLabel(context.packageManager).toString(),
                subtitle = "",
                initials = "",
                brand = null,
                updated = "",
            )
            views.addView(
                R.id.widget_rows,
                message(
                    context,
                    palette,
                    R.drawable.widget_ic_school,
                    context.getString(R.string.today_widget_signed_out),
                ),
            )
            return views
        }
        header(
            views,
            wide,
            title = content.title,
            subtitle = content.subtitle,
            initials = content.initials,
            brand = content.brand,
            updated = when (size) {
                Size.Wide, Size.WideTall -> content.updated
                Size.CompactTall -> content.updatedShort
                Size.Compact -> ""
            },
        )
        if (content.prompt != null) {
            views.addView(
                R.id.widget_rows,
                message(context, palette, R.drawable.widget_ic_locked, content.prompt),
            )
            return views
        }
        val layout = when (size) {
            Size.Wide -> R.layout.school_widget_tile
            Size.WideTall -> R.layout.school_widget_tile_tall
            else -> R.layout.school_widget_row
        }
        for (row in content.rows) {
            views.addView(R.id.widget_rows, row(context, palette, row, layout, labelled = wide))
        }
        return views
    }

    private fun header(
        views: RemoteViews,
        wide: Boolean,
        title: String,
        subtitle: String,
        initials: String,
        brand: Int?,
        updated: String,
    ) {
        views.setTextViewText(R.id.widget_title, title)
        if (wide) {
            views.setTextViewText(R.id.widget_subtitle, subtitle)
            views.setViewVisibility(R.id.widget_subtitle, visibleIf(subtitle.isNotEmpty()))
        }
        views.setTextViewText(R.id.widget_updated, updated)
        views.setViewVisibility(R.id.widget_updated, visibleIf(updated.isNotEmpty()))
        views.setTextViewText(R.id.widget_initials, initials)
        views.setViewVisibility(R.id.widget_avatar, visibleIf(initials.isNotEmpty()))
        // Dark enough for white initials in light and dark mode (the app makes sure).
        views.setInt(R.id.widget_avatar_bg, "setColorFilter", brand ?: FALLBACK_BRAND)
    }

    private fun row(
        context: Context,
        palette: Palette,
        row: WidgetRow,
        @LayoutRes layout: Int,
        labelled: Boolean,
    ): RemoteViews {
        val line = row.line
        val views = RemoteViews(context.packageName, layout)
        icon(views, palette, glyph(line.icon), line.tone)
        views.setTextViewText(R.id.row_value, line.value)
        if (labelled) views.setTextViewText(R.id.row_label, line.label)
        // The compact row has no label on screen: TalkBack still says what the value is.
        views.setContentDescription(
            R.id.row_root,
            listOf(line.label, line.value).filter { it.isNotEmpty() }.joinToString(": "),
        )
        if (row.link != null) {
            views.setOnClickPendingIntent(
                R.id.row_root,
                HomeWidgetLaunchIntent.getActivity(
                    context,
                    MainActivity::class.java,
                    Uri.parse(row.link),
                ),
            )
        }
        return views
    }

    private fun message(context: Context, palette: Palette, @DrawableRes glyph: Int, text: String): RemoteViews {
        val views = RemoteViews(context.packageName, R.layout.school_widget_message)
        icon(views, palette, glyph, "neutral")
        views.setTextViewText(R.id.row_value, text)
        return views
    }

    private fun icon(views: RemoteViews, palette: Palette, @DrawableRes glyph: Int, tone: String) {
        views.setImageViewResource(R.id.row_icon, glyph)
        val (color, soft) = when (tone) {
            "good" -> R.color.widget_good to R.drawable.widget_tone_good
            "warning" -> R.color.widget_warning to R.drawable.widget_tone_warning
            "bad" -> R.color.widget_bad to R.drawable.widget_tone_bad
            "info" -> R.color.widget_info to R.drawable.widget_tone_info
            else -> R.color.widget_neutral to R.drawable.widget_tone_neutral
        }
        views.setInt(R.id.row_icon, "setBackgroundResource", soft)
        palette.tint(views, R.id.row_icon, color)
    }

    @DrawableRes
    private fun glyph(icon: String): Int = when (icon) {
        "present" -> R.drawable.widget_ic_present
        "absent" -> R.drawable.widget_ic_absent
        "late" -> R.drawable.widget_ic_late
        "leave" -> R.drawable.widget_ic_leave
        "dayOff" -> R.drawable.widget_ic_day_off
        "fees" -> R.drawable.widget_ic_fees
        "exam" -> R.drawable.widget_ic_exam
        "classes" -> R.drawable.widget_ic_school
        "registers" -> R.drawable.widget_ic_registers
        "messages" -> R.drawable.widget_ic_messages
        "inbox" -> R.drawable.widget_ic_inbox
        "collected" -> R.drawable.widget_ic_collected
        else -> R.drawable.widget_ic_unmarked
    }

    private fun visibleIf(shown: Boolean) = if (shown) View.VISIBLE else View.GONE

    private enum class Size { Compact, CompactTall, Wide, WideTall }

    private companion object {
        const val ACTION_REDRAW = "np.edu.schoolapp.widget.REDRAW"

        /**
         * From this width the tiles fit; from [TALL_DP] high the compact one shows the time, and
         * from [TALL_TILES_DP] the tiles get a larger value.
         */
        const val WIDE_DP = 250f
        const val TALL_DP = 150f
        const val TALL_TILES_DP = 180f

        /** The app's default brand, Nepal flag blue, for a header without a school colour. */
        const val FALLBACK_BRAND = 0xFF003893.toInt()
    }
}

/**
 * Icon colours, light and dark. Layout colours follow dark mode by themselves (values-night);
 * a colour set from code needs both, so Android 12+ can switch when the phone does.
 */
private class Palette(private val context: Context) {
    private val light by lazy { inMode(Configuration.UI_MODE_NIGHT_NO) }
    private val dark by lazy { inMode(Configuration.UI_MODE_NIGHT_YES) }

    private fun inMode(night: Int): Context {
        val config = Configuration(context.resources.configuration)
        config.uiMode = (config.uiMode and Configuration.UI_MODE_NIGHT_MASK.inv()) or night
        return context.createConfigurationContext(config)
    }

    fun tint(views: RemoteViews, viewId: Int, @ColorRes color: Int) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            views.setColorInt(viewId, "setColorFilter", light.getColor(color), dark.getColor(color))
        } else {
            views.setInt(viewId, "setColorFilter", context.getColor(color))
        }
    }
}

private class WidgetLine(val icon: String, val tone: String, val label: String, val value: String) {
    companion object {
        fun of(json: JSONObject?): WidgetLine? = json?.let {
            WidgetLine(
                it.optString("icon"),
                it.optString("tone"),
                it.optString("label"),
                it.optString("value"),
            )
        }
    }
}

private class WidgetRow(val line: WidgetLine, val link: String?)

/** What the app saved for one widget, as it applies right now. */
private class WidgetContent(
    val title: String,
    val subtitle: String,
    val initials: String,
    val brand: Int?,
    val updated: String,
    val updatedShort: String,
    /** Set while the app lock is on: shown instead of the rows. */
    val prompt: String?,
    val rows: List<WidgetRow>,
    /** When a row will change by itself (epoch ms), if today. */
    val nextChange: Long?,
) {
    companion object {
        fun read(data: SharedPreferences, key: String, now: Calendar): WidgetContent? {
            val saved = try {
                JSONObject(data.getString(key, null) ?: return null)
            } catch (e: JSONException) {
                return null
            }
            val locked = data.getBoolean("locked", false)
            val json = saved.optJSONObject(if (locked) "hidden" else "shown") ?: return null
            val brand = if (json.has("brand")) json.optLong("brand").toInt() else null
            if (locked) {
                return WidgetContent(
                    title = json.optString("title"),
                    subtitle = "",
                    initials = json.optString("initials"),
                    brand = brand,
                    updated = "",
                    updatedShort = "",
                    prompt = json.optString("prompt"),
                    rows = emptyList(),
                    nextChange = null,
                )
            }

            val today = String.format(
                Locale.US,
                "%04d-%02d-%02d",
                now.get(Calendar.YEAR),
                now.get(Calendar.MONTH) + 1,
                now.get(Calendar.DAY_OF_MONTH),
            )
            // Written on an earlier day: today's rows say to open the app instead.
            val sameDay = json.optString("day") == today
            val minutes = now.get(Calendar.HOUR_OF_DAY) * 60 + now.get(Calendar.MINUTE)
            var nextStep: Int? = null
            val rows = mutableListOf<WidgetRow>()
            val list = json.optJSONArray("rows")
            for (i in 0 until (list?.length() ?: 0)) {
                val row = list!!.optJSONObject(i) ?: continue
                val base = WidgetLine.of(row) ?: continue
                val steps = row.optJSONArray("steps")
                val line = when {
                    !sameDay -> WidgetLine.of(row.optJSONObject("stale")) ?: base
                    steps == null || steps.length() == 0 -> base
                    else -> {
                        var current: WidgetLine? = null
                        for (s in 0 until steps.length()) {
                            val step = steps.optJSONObject(s) ?: continue
                            val until = step.optInt("until", -1)
                            if (until > minutes) {
                                current = WidgetLine.of(step)
                                nextStep = minOf(nextStep ?: until, until)
                                break
                            }
                        }
                        current ?: WidgetLine.of(row.optJSONObject("done")) ?: base
                    }
                }
                rows += WidgetRow(line, row.optString("link").ifEmpty { null })
            }

            var nextChange: Long? = null
            if (sameDay) {
                val midnight = (now.clone() as Calendar).apply {
                    add(Calendar.DAY_OF_YEAR, 1)
                    set(Calendar.HOUR_OF_DAY, 0)
                    set(Calendar.MINUTE, 0)
                    set(Calendar.SECOND, 5)
                    set(Calendar.MILLISECOND, 0)
                }
                nextChange = midnight.timeInMillis
                nextStep?.let { m ->
                    val step = (now.clone() as Calendar).apply {
                        set(Calendar.HOUR_OF_DAY, m / 60)
                        set(Calendar.MINUTE, m % 60)
                        set(Calendar.SECOND, 0)
                        set(Calendar.MILLISECOND, 0)
                    }
                    nextChange = minOf(nextChange!!, step.timeInMillis)
                }
            }

            return WidgetContent(
                title = json.optString("title"),
                subtitle = json.optString("subtitle"),
                initials = json.optString("initials"),
                brand = brand,
                updated = if (sameDay) json.optString("updated") else json.optString("staleUpdated"),
                updatedShort = if (sameDay) json.optString("updatedShort") else json.optString("staleShort"),
                prompt = null,
                rows = rows,
                nextChange = nextChange,
            )
        }
    }
}
