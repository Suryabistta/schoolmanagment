package np.edu.schoolapp

/**
 * "School day" widget for staff. Teachers: the next class, roll calls still to take, unread
 * messages. School admins: today's attendance, what waits in the inbox, fees collected today.
 */
class StaffWidgetProvider : SchoolWidgetProvider() {
    override val dataKey = "staff"
}
