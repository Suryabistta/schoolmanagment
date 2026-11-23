import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../widgets/ui.dart';
import '../l10n/app_localizations.dart';
import '../app_state.dart';
import '../widgets/common.dart';
import 'home_screen.dart';

class AboutScreen extends StatelessWidget {
  const AboutScreen({super.key});

  static String _tel(String phone) =>
      'tel:${phone.replaceAll(RegExp(r'[^\d+]'), '')}';

  static IconData _socialIcon(String platform) =>
      switch (platform.toLowerCase()) {
        'facebook' => Icons.facebook,
        'youtube' => Icons.ondemand_video,
        'instagram' => Icons.camera_alt_outlined,
        'tiktok' => Icons.music_note,
        'whatsapp' || 'viber' => Icons.chat,
        _ => Icons.link,
      };

  @override
  Widget build(BuildContext context) {
    final app = context.watch<AppState>();
    final s = app.school!;
    final c = s.contact;
    final l = AppLocalizations.of(context);
    return AppScaffold(
      title: Text(l.aboutContact),
      body: RefreshIndicator(
        onRefresh: app.loadSchool,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: listPadding(context),
          children: [
            if (app.schoolFromCache) const OfflineBanner(),
            AppCard(
              padding: EdgeInsets.zero,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  SchoolHeader(school: s),
                  if (s.description != null)
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                      child: Text(s.description!),
                    ),
                  if (s.establishedYear != null)
                    Padding(
                      padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                      child: Align(
                        alignment: Alignment.centerLeft,
                        child: StatusPill(
                          l.established('${s.establishedYear}'),
                          icon: Icons.history_edu,
                        ),
                      ),
                    ),
                ],
              ),
            ),
            AppGroup(
              title: l.aboutContact,
              children: [
                if (c.address != null)
                  ListTile(
                    leading: const Icon(Icons.place_outlined),
                    title: Text(c.address!),
                    subtitle: Text(l.openInMaps),
                    onTap: () => openExternal(
                      context,
                      'https://www.google.com/maps/search/?api=1&query=${Uri.encodeComponent('${s.name}, ${c.address}')}',
                    ),
                  ),
                for (final p in [c.phone, c.phoneSecondary].whereType<String>())
                  ListTile(
                    leading: const Icon(Icons.call_outlined),
                    title: Text(p),
                    subtitle: Text(l.call),
                    onTap: () => openExternal(context, _tel(p)),
                  ),
                if (c.admissionPhone != null && c.admissionPhone != c.phone)
                  ListTile(
                    leading: const Icon(Icons.call_outlined),
                    title: Text(c.admissionPhone!),
                    subtitle: Text(l.admissions),
                    onTap: () => openExternal(context, _tel(c.admissionPhone!)),
                  ),
                if (c.email != null)
                  ListTile(
                    leading: const Icon(Icons.email_outlined),
                    title: Text(c.email!),
                    onTap: () => openExternal(context, 'mailto:${c.email}'),
                  ),
                if (c.admissionEmail != null && c.admissionEmail != c.email)
                  ListTile(
                    leading: const Icon(Icons.email_outlined),
                    title: Text(c.admissionEmail!),
                    subtitle: Text(l.admissions),
                    onTap: () =>
                        openExternal(context, 'mailto:${c.admissionEmail}'),
                  ),
                if (c.officeHours != null)
                  ListTile(
                    leading: const Icon(Icons.access_time),
                    title: Text(c.officeHours!),
                    subtitle: Text(l.officeHours),
                  ),
                if (s.websiteUrl != null)
                  ListTile(
                    leading: const Icon(Icons.language),
                    title: Text(s.websiteUrl!),
                    onTap: () => openExternal(context, s.websiteUrl),
                  ),
              ],
            ),
            if (s.social.isNotEmpty)
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                child: Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    for (final l in s.social)
                      ActionChip(
                        avatar: Icon(_socialIcon(l.platform), size: 18),
                        label: Text(
                          l.platform[0].toUpperCase() + l.platform.substring(1),
                        ),
                        onPressed: () => openExternal(context, l.url),
                      ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}
