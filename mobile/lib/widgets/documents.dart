import 'dart:io';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:share_plus/share_plus.dart';

import '../config.dart';
import '../l10n/app_localizations.dart';
import '../services/shared_files.dart';
import 'common.dart';

/// Downloads a PDF (signed link, no token needed) and opens the share sheet.
/// Swappable in tests.
typedef DocumentSharer =
    Future<void> Function(String url, String fileName, String text);

Future<void> _shareViaSystem(String url, String fileName, String text) async {
  if (!AppConfig.isAllowedUrl(url)) {
    throw const HttpException('Refusing a non-https document link');
  }
  final res = await http.get(Uri.parse(url));
  if (res.statusCode != 200 || res.bodyBytes.isEmpty) {
    throw HttpException('Download failed (${res.statusCode})');
  }
  // The PDF names the child (receipt, report card): it lives on the phone only until the
  // share sheet has it. Android's share_plus shares its own copy, cleared on sign-out.
  final file = await sharedDocuments.create('$fileName.pdf', res.bodyBytes);
  try {
    await SharePlus.instance.share(
      ShareParams(
        files: [XFile(file.path, mimeType: 'application/pdf')],
        text: text,
      ),
    );
  } finally {
    await sharedDocuments.delete(file);
  }
}

DocumentSharer documentSharer = _shareViaSystem;

/// Bottom sheet: open the PDF, or share it to WhatsApp / Viber / email.
Future<void> showDocumentActions(
  BuildContext context, {
  required String url,
  required String title,
  required String fileName,
}) {
  final l = AppLocalizations.of(context);
  return showModalBottomSheet<void>(
    context: context,
    showDragHandle: true,
    builder: (sheet) => SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(24, 0, 24, 8),
            child: Text(title, style: Theme.of(sheet).textTheme.titleMedium),
          ),
          ListTile(
            key: const Key('doc-open'),
            leading: const Icon(Icons.picture_as_pdf_outlined),
            title: Text(l.openPdf),
            onTap: () {
              Navigator.pop(sheet);
              openExternal(context, url);
            },
          ),
          ListTile(
            key: const Key('doc-share'),
            leading: const Icon(Icons.share_outlined),
            title: Text(l.sharePdf),
            subtitle: Text(l.sharePdfHint),
            onTap: () async {
              Navigator.pop(sheet);
              final messenger = ScaffoldMessenger.of(context);
              messenger.showSnackBar(SnackBar(content: Text(l.preparingPdf)));
              try {
                await documentSharer(url, _safe(fileName), title);
                messenger.hideCurrentSnackBar();
              } catch (_) {
                messenger
                  ..hideCurrentSnackBar()
                  ..showSnackBar(SnackBar(content: Text(l.pdfShareFailed)));
              }
            },
          ),
          const SizedBox(height: 8),
        ],
      ),
    ),
  );
}

String _safe(String name) => name
    .replaceAll(RegExp(r'[^A-Za-z0-9._-]+'), '-')
    .replaceAll(RegExp(r'-+'), '-');
