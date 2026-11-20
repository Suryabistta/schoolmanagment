import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../api/models.dart';
import '../app_state.dart';
import '../theme/glass_theme.dart';
import '../widgets/common.dart';
import '../widgets/glass.dart';

class PortalScreen extends StatefulWidget {
  const PortalScreen({super.key});

  @override
  State<PortalScreen> createState() => _PortalScreenState();
}

class _PortalScreenState extends State<PortalScreen> {
  final _loginController = TextEditingController();
  final _pinController = TextEditingController();

  bool _rememberMe = true;
  bool _submitting = false;
  String? _errorMessage;
  PortalUser? _currentUser;
  bool _checkingSavedSession = true;

  int _tabIndex = 0;
  String _selectedDay = 'Sunday';
  final Map<int, String> _rollCallStatus = {
    1: 'P', 2: 'P', 3: 'A', 4: 'P', 5: 'P', 6: 'L', 7: 'P', 8: 'P',
  };

  @override
  void initState() {
    super.initState();
    _restoreSavedSession();
  }

  @override
  void dispose() {
    _loginController.dispose();
    _pinController.dispose();
    super.dispose();
  }

  Future<void> _restoreSavedSession() async {
    try {
      final p = await SharedPreferences.getInstance();
      final remember = p.getBool('portal_remember_me') ?? false;
      if (remember) {
        final name = p.getString('portal_user_name');
        final id = p.getString('portal_user_id');
        final role = p.getString('portal_user_role');
        final sub = p.getString('portal_user_sub');
        final token = p.getString('portal_user_token');
        if (name != null && role != null) {
          setState(() {
            _currentUser = PortalUser(
              name: name,
              identifier: id ?? '',
              role: role,
              subtitle: sub ?? '',
              token: token ?? '',
            );
          });
        }
      }
    } catch (_) {
      // Ignore preference errors
    } finally {
      if (mounted) setState(() => _checkingSavedSession = false);
    }
  }

  Future<void> _handleLogin(AppState app) async {
    final login = _loginController.text.trim();
    final pin = _pinController.text.trim();

    if (login.isEmpty) {
      setState(() => _errorMessage = 'Please enter your phone or student ID.');
      return;
    }
    if (pin.length != 4 || int.tryParse(pin) == null) {
      setState(() => _errorMessage = 'Please enter a valid 4-digit PIN.');
      return;
    }

    setState(() {
      _submitting = true;
      _errorMessage = null;
    });

    try {
      final user = await app.client!.portalLogin(login: login, pin: pin);
      if (_rememberMe) {
        final p = await SharedPreferences.getInstance();
        await p.setBool('portal_remember_me', true);
        await p.setString('portal_user_name', user.name);
        await p.setString('portal_user_id', user.identifier);
        await p.setString('portal_user_role', user.role);
        await p.setString('portal_user_sub', user.subtitle);
        await p.setString('portal_user_token', user.token);
      }
      if (mounted) {
        setState(() {
          _currentUser = user;
          _tabIndex = 0;
          _submitting = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMessage = 'Invalid credentials or PIN. Default PIN is 1234.';
          _submitting = false;
        });
      }
    }
  }

  Future<void> _handleLogout() async {
    try {
      final p = await SharedPreferences.getInstance();
      await p.remove('portal_remember_me');
      await p.remove('portal_user_name');
      await p.remove('portal_user_id');
      await p.remove('portal_user_role');
      await p.remove('portal_user_sub');
      await p.remove('portal_user_token');
    } catch (_) {}

    if (mounted) {
      setState(() {
        _currentUser = null;
        _tabIndex = 0;
        _pinController.clear();
        _errorMessage = null;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final school = app.school!;

    if (_checkingSavedSession) {
      return const GlassScaffold(
        title: Text('School Portal'),
        body: Center(child: CircularProgressIndicator(color: Colors.white)),
      );
    }

    // 1. Dedicated Login Screen if not authenticated
    if (_currentUser == null) {
      return _buildLoginScreen(app, school);
    }

    // 2. Full-featured App Shell with Bottom Navigation Bar once authenticated
    final isTeacher = _currentUser!.role == 'teacher';
    final isAdmin = _currentUser!.role == 'admin';

    final destinations = isTeacher
        ? const [
            NavigationDestination(icon: Icon(Icons.dashboard_outlined), selectedIcon: Icon(Icons.dashboard), label: 'Dashboard'),
            NavigationDestination(icon: Icon(Icons.checklist_rtl_outlined), selectedIcon: Icon(Icons.checklist_rtl), label: 'Roll Call'),
            NavigationDestination(icon: Icon(Icons.calendar_month_outlined), selectedIcon: Icon(Icons.calendar_month), label: 'Schedule'),
            NavigationDestination(icon: Icon(Icons.edit_note_outlined), selectedIcon: Icon(Icons.edit_note), label: 'Homework'),
            NavigationDestination(icon: Icon(Icons.badge_outlined), selectedIcon: Icon(Icons.badge), label: 'Desk'),
          ]
        : isAdmin
            ? const [
                NavigationDestination(icon: Icon(Icons.insights_outlined), selectedIcon: Icon(Icons.insights), label: 'Radar'),
                NavigationDestination(icon: Icon(Icons.qr_code_scanner_outlined), selectedIcon: Icon(Icons.qr_code_scanner), label: 'Gate'),
                NavigationDestination(icon: Icon(Icons.domain_outlined), selectedIcon: Icon(Icons.domain), label: 'Campus'),
                NavigationDestination(icon: Icon(Icons.admin_panel_settings_outlined), selectedIcon: Icon(Icons.admin_panel_settings), label: 'Admin'),
              ]
            : const [
                NavigationDestination(icon: Icon(Icons.dashboard_outlined), selectedIcon: Icon(Icons.dashboard), label: 'Home'),
                NavigationDestination(icon: Icon(Icons.calendar_month_outlined), selectedIcon: Icon(Icons.calendar_month), label: 'Routine'),
                NavigationDestination(icon: Icon(Icons.menu_book_outlined), selectedIcon: Icon(Icons.menu_book), label: 'Homework'),
                NavigationDestination(icon: Icon(Icons.directions_bus_outlined), selectedIcon: Icon(Icons.directions_bus), label: 'Services'),
                NavigationDestination(icon: Icon(Icons.person_outline), selectedIcon: Icon(Icons.person), label: 'Profile'),
              ];

    final safeTabIndex = _tabIndex.clamp(0, destinations.length - 1);

    return GlassScaffold(
      leading: Navigator.of(context).canPop()
          ? IconButton(
              tooltip: 'Back to School Website',
              icon: const Icon(Icons.arrow_back, color: Colors.white),
              onPressed: () => Navigator.of(context).pop(),
            )
          : null,
      title: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Flexible(
            child: Text(
              _currentUser!.name,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
            ),
          ),
          const SizedBox(width: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
            decoration: BoxDecoration(
              color: GlassTheme.accent.withValues(alpha: 0.2),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: GlassTheme.accent.withValues(alpha: 0.5)),
            ),
            child: Text(
              _currentUser!.role.toUpperCase(),
              style: const TextStyle(fontSize: 9, fontWeight: FontWeight.bold, color: GlassTheme.accent),
            ),
          ),
        ],
      ),
      actions: [
        if (Navigator.of(context).canPop())
          IconButton(
            tooltip: 'School Public Site',
            icon: const Icon(Icons.public, color: Colors.white70),
            onPressed: () => Navigator.of(context).pop(),
          ),
        IconButton(
          tooltip: 'Sign Out',
          icon: const Icon(Icons.logout_rounded, color: Colors.white70),
          onPressed: _handleLogout,
        ),
      ],
      body: LoadView<PortalData>(
        load: () => app.client!.portalOverview(),
        builder: (context, portal) {
          if (isTeacher) {
            return switch (safeTabIndex) {
              1 => _buildTeacherRollCallTab(portal, school),
              2 => _buildTeacherScheduleTab(portal, school),
              3 => _buildTeacherHomeworkTab(portal, school),
              4 => _buildTeacherDeskTab(portal, school),
              _ => _buildTeacherDashboardTab(portal, school),
            };
          } else if (isAdmin) {
            return switch (safeTabIndex) {
              1 => _buildAdminGateTab(portal, school),
              2 => _buildAdminCampusTab(portal, school),
              3 => _buildAdminProfileTab(portal, school),
              _ => _buildAdminRadarTab(portal, school),
            };
          } else {
            return switch (safeTabIndex) {
              1 => _buildStudentRoutineTab(portal, school),
              2 => _buildStudentHomeworkTab(portal, school),
              3 => _buildStudentServicesTab(portal, school),
              4 => _buildStudentProfileTab(portal, school),
              _ => _buildStudentDashboardTab(portal, school),
            };
          }
        },
      ),
      bottomNavigationBar: GlassBottomNav(
        selectedIndex: safeTabIndex,
        onSelected: (i) => setState(() => _tabIndex = i),
        destinations: destinations,
      ),
    );
  }

  // -------------------------------------------------------------
  // LOGIN SCREEN
  // -------------------------------------------------------------
  Widget _buildLoginScreen(AppState app, School school) {
    return GlassScaffold(
      leading: Navigator.of(context).canPop()
          ? IconButton(
              tooltip: 'Back to School Website',
              icon: const Icon(Icons.arrow_back, color: Colors.white),
              onPressed: () => Navigator.of(context).pop(),
            )
          : null,
      title: const Text('School Portal'),
      body: Center(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 24),
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 400),
            child: GlassCard(
              blur: true,
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Center(
                    child: Container(
                      width: 56,
                      height: 56,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.15),
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white.withValues(alpha: 0.3)),
                      ),
                      child: const Icon(Icons.school_outlined, size: 28, color: GlassTheme.accent),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Text(
                    school.name,
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Colors.white),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Parent & Student Portal Sign In',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: Colors.white70),
                  ),
                  const SizedBox(height: 24),

                  if (_errorMessage != null)
                    Container(
                      margin: const EdgeInsets.only(bottom: 16),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      decoration: BoxDecoration(
                        color: Colors.red.withValues(alpha: 0.25),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(color: Colors.red.withValues(alpha: 0.5)),
                      ),
                      child: Text(
                        _errorMessage!,
                        style: const TextStyle(color: Colors.white, fontSize: 11),
                        textAlign: TextAlign.center,
                      ),
                    ),

                  const Text('Phone or Student ID', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.white)),
                  const SizedBox(height: 6),
                  TextField(
                    controller: _loginController,
                    style: const TextStyle(color: Colors.white, fontSize: 14),
                    decoration: InputDecoration(
                      hintText: 'e.g. 9801234567 or Roll #',
                      hintStyle: const TextStyle(color: Colors.white38, fontSize: 13),
                      prefixIcon: const Icon(Icons.person_outline, color: Colors.white70, size: 20),
                      filled: true,
                      fillColor: Colors.white.withValues(alpha: 0.1),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.25)),
                      ),
                      focusedBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: const BorderSide(color: GlassTheme.accent),
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),

                  const Text('4-Digit PIN', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.white)),
                  const SizedBox(height: 6),
                  TextField(
                    controller: _pinController,
                    obscureText: true,
                    maxLength: 4,
                    keyboardType: TextInputType.number,
                    style: const TextStyle(color: Colors.white, fontSize: 16, letterSpacing: 8),
                    decoration: InputDecoration(
                      hintText: '••••',
                      hintStyle: const TextStyle(color: Colors.white38, fontSize: 16, letterSpacing: 8),
                      counterText: '',
                      prefixIcon: const Icon(Icons.lock_outline, color: Colors.white70, size: 20),
                      filled: true,
                      fillColor: Colors.white.withValues(alpha: 0.1),
                      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
                      enabledBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.25)),
                      ),
                      focusedBorder: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                        borderSide: const BorderSide(color: GlassTheme.accent),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),

                  GestureDetector(
                    onTap: () => setState(() => _rememberMe = !_rememberMe),
                    child: Row(
                      children: [
                        SizedBox(
                          width: 22,
                          height: 22,
                          child: Checkbox(
                            value: _rememberMe,
                            activeColor: GlassTheme.crimson,
                            checkColor: Colors.white,
                            side: const BorderSide(color: Colors.white60),
                            onChanged: (val) => setState(() => _rememberMe = val ?? true),
                          ),
                        ),
                        const SizedBox(width: 8),
                        const Expanded(
                          child: Text('Remember me on this phone', style: TextStyle(color: Colors.white, fontSize: 12)),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 20),

                  ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: GlassTheme.crimson,
                      foregroundColor: Colors.white,
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    onPressed: _submitting ? null : () => _handleLogin(app),
                    child: _submitting
                        ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2))
                        : const Text('Sign In to Portal', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold)),
                  ),

                  const SizedBox(height: 16),
                  const Center(
                    child: Text(
                      'Default PIN: 1234',
                      style: TextStyle(color: Colors.white54, fontSize: 11),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  // -------------------------------------------------------------
  // STUDENT TABS
  // -------------------------------------------------------------

  Widget _buildStudentDashboardTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        // Greeting Hero Card
        GlassCard(
          blur: true,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  CircleAvatar(
                    radius: 22,
                    backgroundColor: GlassTheme.accent.withValues(alpha: 0.25),
                    child: Text(
                      _currentUser!.name.isNotEmpty ? _currentUser!.name[0].toUpperCase() : 'S',
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.white),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Namaste, ${_currentUser!.name}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Colors.white)),
                        Text(_currentUser!.subtitle, style: const TextStyle(fontSize: 12, color: Colors.white70)),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              // Status Ribbon
              Row(
                children: [
                  _ribbonBadge(Icons.check_circle_outline, 'Present Today', const Color(0xFF10B981)),
                  const SizedBox(width: 8),
                  _ribbonBadge(Icons.receipt_long_outlined, 'Fees: Cleared', Colors.lightBlue),
                  const SizedBox(width: 8),
                  _ribbonBadge(Icons.event_note, '${portal.dateBs} BS', Colors.amber),
                ],
              ),
            ],
          ),
        ),

        // Quick Navigation Pills
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          child: Row(
            children: [
              _quickPill('Routine', Icons.calendar_month_outlined, () => setState(() => _tabIndex = 1)),
              _quickPill('Homework', Icons.menu_book_outlined, () => setState(() => _tabIndex = 2)),
              _quickPill('Bus Route', Icons.directions_bus_outlined, () => setState(() => _tabIndex = 3)),
              _quickPill('ID Card', Icons.badge_outlined, () => setState(() => _tabIndex = 4)),
            ],
          ),
        ),

        // Today's Routine Preview
        _sectionHeader('Today\'s Routine', onSeeAll: () => setState(() => _tabIndex = 1)),
        if (portal.todayRoutine.isEmpty)
          _emptyNotice('No classes scheduled for today.')
        else
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 8),
            child: Row(
              children: portal.todayRoutine.take(4).map((slot) => _routineCard(slot)).toList(),
            ),
          ),

        // Homework Diary Preview
        _sectionHeader('Homework Diary', onSeeAll: () => setState(() => _tabIndex = 2)),
        if (portal.recentHomework.isEmpty)
          _emptyNotice('No pending homework recorded.')
        else
          ...portal.recentHomework.take(2).map((h) => _homeworkTile(h)),

        // Bus & Transport Snapshot
        _sectionHeader('Bus Transport', onSeeAll: () => setState(() => _tabIndex = 3)),
        GlassCard(
          onTap: () => setState(() => _tabIndex = 3),
          child: Row(
            children: [
              const Icon(Icons.directions_bus_outlined, color: Colors.white, size: 26),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Route #3: Kalanki - Koteshwor', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Colors.white)),
                    SizedBox(height: 2),
                    Text('Pickup: Chabahil Chowk (8:15 AM) • Bus BA 1 KHA 4020', style: TextStyle(fontSize: 11, color: Colors.white70)),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, color: Colors.white54, size: 20),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildStudentRoutineTab(PortalData portal, School school) {
    final days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        // Day Selector Pills
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: 8),
          child: Row(
            children: days.map((day) {
              final active = _selectedDay == day;
              return GestureDetector(
                onTap: () => setState(() => _selectedDay = day),
                child: Container(
                  margin: const EdgeInsets.symmetric(horizontal: 4, vertical: 6),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                  decoration: BoxDecoration(
                    color: active ? Colors.white.withValues(alpha: 0.25) : Colors.white.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: active ? GlassTheme.accent : Colors.white.withValues(alpha: 0.15)),
                  ),
                  child: Text(
                    day,
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: active ? FontWeight.bold : FontWeight.normal,
                      color: active ? Colors.white : Colors.white70,
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
        ),

        Padding(
          padding: const EdgeInsets.fromLTRB(16, 10, 16, 6),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text('Schedule for $_selectedDay', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
              Text('Academic Year ${portal.academicYear}', style: const TextStyle(fontSize: 11, color: GlassTheme.accent)),
            ],
          ),
        ),

        if (portal.todayRoutine.isEmpty)
          _emptyNotice('No periods scheduled.')
        else
          ...portal.todayRoutine.map((slot) => GlassCard(
                child: Row(
                  children: [
                    Container(
                      width: 44,
                      height: 44,
                      alignment: Alignment.center,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.15),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text('P${slot.period}', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(slot.subject, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
                          const SizedBox(height: 2),
                          Text('${slot.teacher}${slot.roomNo != null ? ' • Room ${slot.roomNo}' : ''}', style: const TextStyle(fontSize: 12, color: Colors.white70)),
                        ],
                      ),
                    ),
                    Text('${slot.startsAt}\n${slot.endsAt}', textAlign: TextAlign.right, style: const TextStyle(fontSize: 10, fontFamily: 'monospace', color: Colors.white60)),
                  ],
                ),
              )),
      ],
    );
  }

  Widget _buildStudentHomeworkTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Daily Homework Diary'),
        if (portal.recentHomework.isEmpty)
          _emptyNotice('No pending homework.')
        else
          ...portal.recentHomework.map((h) => _homeworkTile(h, full: true)),
      ],
    );
  }

  Widget _buildStudentServicesTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Campus Services & Boarding'),

        // Bus Route Card
        GlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: const [
                  Icon(Icons.directions_bus_outlined, color: Colors.amber, size: 22),
                  SizedBox(width: 8),
                  Text('School Bus Transport', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
                ],
              ),
              const SizedBox(height: 10),
              _detailRow('Route Name', 'Route #3: Kalanki - Koteshwor'),
              _detailRow('Assigned Bus', 'BA 1 KHA 4020 (32 Seater)'),
              _detailRow('Pickup Stop', 'Chabahil Chowk (8:15 AM)'),
              _detailRow('Return Drop', 'Chabahil Chowk (4:45 PM)'),
              _detailRow('Driver Contact', 'Hari Bahadur (9841000000)'),
            ],
          ),
        ),

        // Library Card
        GlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: const [
                  Icon(Icons.auto_stories_outlined, color: Colors.lightBlue, size: 22),
                  SizedBox(width: 8),
                  Text('Library Circulation', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
                ],
              ),
              const SizedBox(height: 10),
              _detailRow('Borrowed Book', 'Compulsory Mathematics - Grade 10'),
              _detailRow('Issued Date', '2083-07-28 BS'),
              _detailRow('Return Due Date', '2083-08-12 BS'),
              _detailRow('Overdue Fine', 'Rs. 0 (Good Standing)'),
            ],
          ),
        ),

        // Hostel Card
        GlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: const [
                  Icon(Icons.home_work_outlined, color: Colors.purpleAccent, size: 22),
                  SizedBox(width: 8),
                  Text('Hostel & Boarding', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
                ],
              ),
              const SizedBox(height: 10),
              _detailRow('Building', 'Sagarmatha Boys Hostel'),
              _detailRow('Room / Bed', 'Room 204 • Bed B'),
              _detailRow('Warden In-charge', 'Mr. Ramesh Adhikari (9802000000)'),
            ],
          ),
        ),

        // Gate Outpass Card
        GlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.qr_code_scanner_outlined, color: Color(0xFF10B981), size: 22),
                  const SizedBox(width: 8),
                  const Text('Digital Gate Outpasses', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
                ],
              ),
              const SizedBox(height: 10),
              _detailRow('Current Status', 'No active exit pass'),
              _detailRow('Last Departure', '2083-07-15 BS (Medical Visit)'),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildStudentProfileTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Digital Student Identity Card'),

        // Frosted Glass ID Card
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: GlassSurface(
            blur: true,
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: [
                Text(school.name, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Colors.white)),
                const SizedBox(height: 2),
                const Text('STUDENT IDENTITY CARD', style: TextStyle(fontSize: 10, letterSpacing: 1.5, color: GlassTheme.accent, fontWeight: FontWeight.bold)),
                const SizedBox(height: 14),
                CircleAvatar(
                  radius: 36,
                  backgroundColor: Colors.white.withValues(alpha: 0.2),
                  child: const Icon(Icons.person, size: 44, color: Colors.white),
                ),
                const SizedBox(height: 12),
                Text(_currentUser!.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.white)),
                Text(_currentUser!.subtitle, style: const TextStyle(fontSize: 12, color: Colors.white70)),
                const SizedBox(height: 14),
                const Divider(color: Colors.white24),
                const SizedBox(height: 8),
                _idCardRow('Student ID', 'STU-2083-0142'),
                _idCardRow('Blood Group', 'O+ Positive'),
                _idCardRow('Guardian Mobile', _currentUser!.identifier),
                _idCardRow('Valid Session', portal.academicYear),
                const SizedBox(height: 8),
                const Icon(Icons.qr_code_2_outlined, size: 48, color: Colors.white70),
              ],
            ),
          ),
        ),

        const SizedBox(height: 16),
        _sectionTitle('Account & Security'),
        GlassCard(
          child: ListTile(
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.logout, color: Color(0xFFFB7185)),
            title: const Text('Sign Out of Portal', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
            subtitle: const Text('Disconnect this phone from the student portal', style: TextStyle(color: Colors.white70, fontSize: 11)),
            onTap: _handleLogout,
          ),
        ),
      ],
    );
  }

  // -------------------------------------------------------------
  // TEACHER TABS
  // -------------------------------------------------------------

  Widget _buildTeacherDashboardTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        // Greeting Hero Card
        GlassCard(
          blur: true,
          child: Row(
            children: [
              CircleAvatar(
                radius: 24,
                backgroundColor: GlassTheme.crimson.withValues(alpha: 0.4),
                child: const Icon(Icons.school, color: Colors.white, size: 26),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Welcome, ${_currentUser!.name}', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Colors.white)),
                    Text(_currentUser!.subtitle, style: const TextStyle(fontSize: 12, color: Colors.white70)),
                  ],
                ),
              ),
            ],
          ),
        ),

        // Quick Attendance Action Card
        GlassCard(
          child: Row(
            children: [
              Container(
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.15), shape: BoxShape.circle),
                child: const Icon(Icons.checklist_rtl_outlined, color: Colors.white, size: 24),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('Morning Roll Call', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Colors.white)),
                    SizedBox(height: 2),
                    Text('Grade 10 - Section A (32 Students)', style: TextStyle(fontSize: 11, color: Colors.white70)),
                  ],
                ),
              ),
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: GlassTheme.crimson,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                onPressed: () => setState(() => _tabIndex = 1),
                child: const Text('Mark', style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
              ),
            ],
          ),
        ),

        _sectionTitle('Today\'s Teaching Schedule'),
        if (portal.todayRoutine.isEmpty)
          _emptyNotice('No teaching periods today.')
        else
          ...portal.todayRoutine.map((slot) => _routineCard(slot, full: true)),
      ],
    );
  }

  Widget _buildTeacherRollCallTab(PortalData portal, School school) {
    final students = [
      {'roll': 1, 'name': 'Aarav Sharma'},
      {'roll': 2, 'name': 'Bibek Shrestha'},
      {'roll': 3, 'name': 'Diya Thapa'},
      {'roll': 4, 'name': 'Kritika Karki'},
      {'roll': 5, 'name': 'Prabin Adhikari'},
      {'roll': 6, 'name': 'Rohan Pokharel'},
      {'roll': 7, 'name': 'Suman Gurung'},
      {'roll': 8, 'name': 'Yashoda Bista'},
    ];

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 4),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Class: Grade 10 - Section A', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
              Text('${portal.dateBs} BS', style: const TextStyle(fontSize: 11, color: GlassTheme.accent)),
            ],
          ),
        ),

        ...students.map((s) {
          final roll = s['roll'] as int;
          final status = _rollCallStatus[roll] ?? 'P';
          return GlassCard(
            margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 14,
                  backgroundColor: Colors.white12,
                  child: Text('$roll', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(s['name'] as String, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Colors.white)),
                ),
                _statusToggle(roll, 'P', 'Present', const Color(0xFF10B981), status == 'P'),
                const SizedBox(width: 4),
                _statusToggle(roll, 'A', 'Absent', const Color(0xFFF43F5E), status == 'A'),
                const SizedBox(width: 4),
                _statusToggle(roll, 'L', 'Late', Colors.amber, status == 'L'),
              ],
            ),
          );
        }),

        Padding(
          padding: const EdgeInsets.all(14),
          child: ElevatedButton.icon(
            style: ElevatedButton.styleFrom(
              backgroundColor: GlassTheme.crimson,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 14),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            icon: const Icon(Icons.send_outlined, size: 18),
            label: const Text('Save Roll Call & Notify Absent Guardians', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            onPressed: () {
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('Attendance recorded. Absence SMS alerts dispatched.')),
              );
            },
          ),
        ),
      ],
    );
  }

  Widget _buildTeacherScheduleTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Today\'s Teaching Schedule'),
        if (portal.todayRoutine.isEmpty)
          _emptyNotice('No classes scheduled for today.')
        else
          ...portal.todayRoutine.map((slot) => _routineCard(slot, full: true)),
      ],
    );
  }

  Widget _buildTeacherHomeworkTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          child: ElevatedButton.icon(
            style: ElevatedButton.styleFrom(
              backgroundColor: GlassTheme.crimson,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 12),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            icon: const Icon(Icons.add, size: 18),
            label: const Text('Assign New Homework to Class', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
            onPressed: () {},
          ),
        ),
        _sectionTitle('Active Homework Assignments'),
        if (portal.recentHomework.isEmpty)
          _emptyNotice('No homework assignments posted.')
        else
          ...portal.recentHomework.map((h) => _homeworkTile(h, full: true)),
      ],
    );
  }

  Widget _buildTeacherDeskTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Faculty Desk & Salary Slip'),
        GlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Monthly Salary Summary', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
              const SizedBox(height: 10),
              _detailRow('Basic Salary', 'Rs. 38,000'),
              _detailRow('Dearness Allowance', 'Rs. 4,500'),
              _detailRow('Provident Fund (10%)', '- Rs. 3,800'),
              _detailRow('Citizens Investment Trust', '- Rs. 2,000'),
              const Divider(color: Colors.white24),
              _detailRow('Net Pay (Bank)', 'Rs. 36,700'),
            ],
          ),
        ),
        const SizedBox(height: 12),
        GlassCard(
          child: ListTile(
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.logout, color: Color(0xFFFB7185)),
            title: const Text('Sign Out of Teacher Desk', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
            onTap: _handleLogout,
          ),
        ),
      ],
    );
  }

  // -------------------------------------------------------------
  // ADMIN TABS
  // -------------------------------------------------------------

  Widget _buildAdminRadarTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Campus Health & Operational Radar'),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: GridView.count(
            crossAxisCount: 2,
            crossAxisSpacing: 8,
            mainAxisSpacing: 8,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            childAspectRatio: 1.6,
            children: [
              _metricTile('Total Students', '${portal.stats['total_students'] ?? 0}', Icons.people_outline, Colors.blue),
              _metricTile('Faculty & Staff', '${portal.stats['total_teachers'] ?? 0}', Icons.badge_outlined, const Color(0xFF10B981)),
              _metricTile('Bus Routes', '${portal.stats['total_bus_routes'] ?? 0}', Icons.directions_bus_outlined, Colors.amber),
              _metricTile('Hostel Rooms', '${portal.stats['total_hostel_rooms'] ?? 0}', Icons.home_work_outlined, Colors.purple),
            ],
          ),
        ),
        _sectionTitle('Gate Security & Outpasses'),
        GlassCard(
          child: Row(
            children: [
              const Icon(Icons.qr_code_scanner_outlined, color: Colors.white, size: 24),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Student Gate Outpasses', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Colors.white)),
                    Text('${portal.stats['pending_outpasses'] ?? 0} active today', style: const TextStyle(fontSize: 11, color: Colors.white70)),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, color: Colors.white54, size: 20),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildAdminGateTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Gate Exit Permissions & Outpasses'),
        GlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Active Gate Passes', style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
              const SizedBox(height: 8),
              Text('${portal.stats['pending_outpasses'] ?? 0} approved outpasses awaiting return verification at gate.', style: const TextStyle(fontSize: 12, color: Colors.white70)),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildAdminCampusTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Academic & Campus Overview'),
        GlassCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _detailRow('Academic Year', portal.academicYear),
              _detailRow('Active Classes', '${portal.stats['total_classes'] ?? 0}'),
              _detailRow('Bus Routes', '${portal.stats['total_bus_routes'] ?? 0}'),
              _detailRow('Hostel Capacity', '${portal.stats['total_hostel_rooms'] ?? 0} Rooms'),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildAdminProfileTab(PortalData portal, School school) {
    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(top: 8, bottom: 96),
      children: [
        _sectionTitle('Administrator Account'),
        GlassCard(
          child: ListTile(
            contentPadding: EdgeInsets.zero,
            leading: const Icon(Icons.logout, color: Color(0xFFFB7185)),
            title: const Text('Sign Out', style: TextStyle(color: Colors.white, fontWeight: FontWeight.bold)),
            onTap: _handleLogout,
          ),
        ),
      ],
    );
  }

  // -------------------------------------------------------------
  // REUSABLE HELPER WIDGETS
  // -------------------------------------------------------------

  Widget _quickPill(String label, IconData icon, VoidCallback onTap) {
    return Expanded(
      child: GestureDetector(
        onTap: onTap,
        child: Container(
          margin: const EdgeInsets.symmetric(horizontal: 4),
          padding: const EdgeInsets.symmetric(vertical: 10),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
          ),
          child: Column(
            children: [
              Icon(icon, size: 20, color: GlassTheme.accent),
              const SizedBox(height: 4),
              Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Colors.white)),
            ],
          ),
        ),
      ),
    );
  }

  Widget _ribbonBadge(IconData icon, String label, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.1),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, size: 12, color: color),
            const SizedBox(width: 4),
            Flexible(child: Text(label, style: TextStyle(fontSize: 10, color: color, fontWeight: FontWeight.bold), overflow: TextOverflow.ellipsis)),
          ],
        ),
      ),
    );
  }

  Widget _sectionHeader(String title, {required VoidCallback onSeeAll}) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 8, 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(title, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Colors.white)),
          TextButton(
            onPressed: onSeeAll,
            child: const Text('See All', style: TextStyle(fontSize: 11, color: GlassTheme.accent)),
          ),
        ],
      ),
    );
  }

  Widget _routineCard(PortalRoutineSlot slot, {bool full = false}) {
    return Container(
      width: full ? double.infinity : 140,
      margin: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
      child: GlassSurface(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Period ${slot.period}', style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: GlassTheme.accent)),
            const SizedBox(height: 4),
            Text(slot.subject, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold, color: Colors.white)),
            Text(slot.teacher, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11, color: Colors.white70)),
            const SizedBox(height: 6),
            Text('${slot.startsAt} - ${slot.endsAt}', style: const TextStyle(fontSize: 10, fontFamily: 'monospace', color: Colors.white60)),
          ],
        ),
      ),
    );
  }

  Widget _homeworkTile(PortalHomework h, {bool full = false}) {
    return GlassCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(color: Colors.blue.withValues(alpha: 0.3), borderRadius: BorderRadius.circular(6)),
                child: Text(h.subject, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Colors.white)),
              ),
              Text('Due ${h.dueOnBs} BS', style: const TextStyle(fontSize: 11, color: Colors.amberAccent)),
            ],
          ),
          const SizedBox(height: 6),
          Text(h.title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.white)),
          if (h.description != null && h.description!.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(h.description!, style: const TextStyle(fontSize: 12, color: Colors.white70), maxLines: full ? 4 : 1, overflow: TextOverflow.ellipsis),
            ),
          const SizedBox(height: 4),
          Text('${h.teacher} • ${h.className}', style: const TextStyle(fontSize: 10, color: Colors.white54)),
        ],
      ),
    );
  }

  Widget _statusToggle(int roll, String code, String label, Color color, bool selected) {
    return GestureDetector(
      onTap: () => setState(() => _rollCallStatus[roll] = code),
      child: Container(
        width: 28,
        height: 28,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: selected ? color : Colors.white10,
          borderRadius: BorderRadius.circular(6),
        ),
        child: Text(code, style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: selected ? Colors.white : Colors.white60)),
      ),
    );
  }

  Widget _detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 12, color: Colors.white70)),
          Text(value, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Colors.white)),
        ],
      ),
    );
  }

  Widget _idCardRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(fontSize: 11, color: Colors.white60)),
          Text(value, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.white)),
        ],
      ),
    );
  }

  Widget _metricTile(String label, String value, IconData icon, Color color) {
    return GlassSurface(
      padding: const EdgeInsets.all(12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Icon(icon, size: 18, color: color),
              Text(value, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.white)),
            ],
          ),
          Text(label, style: const TextStyle(fontSize: 11, color: Colors.white70)),
        ],
      ),
    );
  }

  Widget _sectionTitle(String title) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 6),
      child: Text(
        title,
        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Colors.white, letterSpacing: 0.3),
      ),
    );
  }

  Widget _emptyNotice(String message) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      child: Text(message, style: const TextStyle(color: Colors.white70, fontSize: 13)),
    );
  }
}
