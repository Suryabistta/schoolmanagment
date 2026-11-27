/// Links that arrive with a notification (the push `url`, the inbox's `link_url`) are
/// written by whoever can send to the school's topics, so the app opens only:
/// - https links to a school saved on this phone ([schoolHosts], `www.` ignored);
/// - `tel:` and `mailto:` links.
/// Anything else (http, another site, intent:, javascript:, a file) returns null.
Uri? safeNotificationLink(String? url, Iterable<String> schoolHosts) {
  if (url == null) return null;
  final u = Uri.tryParse(url.trim());
  if (u == null) return null;
  switch (u.scheme.toLowerCase()) {
    case 'tel':
    case 'mailto':
      return u.path.trim().isEmpty ? null : u;
    case 'https':
      if (u.host.isEmpty || u.userInfo.isNotEmpty) return null;
      final allowed = {
        for (final h in schoolHosts)
          if (h.isNotEmpty) _bare(h),
      };
      return allowed.contains(_bare(u.host)) ? u : null;
  }
  return null;
}

/// What the "open this link?" question names: the site for https, else the number or
/// address.
String linkDestination(Uri u) =>
    u.scheme == 'https' ? u.host.toLowerCase() : Uri.decodeComponent(u.path);

String _bare(String host) {
  final h = host.toLowerCase();
  return h.startsWith('www.') ? h.substring(4) : h;
}
