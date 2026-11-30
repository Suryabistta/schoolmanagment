package np.edu.schoolapp

/**
 * "School today" widget for parents and students: the child's attendance, fees and next exam.
 * (The class keeps its first name so widgets already on home screens keep working.)
 */
class TodayWidgetProvider : SchoolWidgetProvider() {
    override val dataKey = "family"
}
