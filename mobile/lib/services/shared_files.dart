import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:path_provider/path_provider.dart';

/// PDFs (fee receipts, report cards, admit cards) written to the phone only so they can be
/// handed to the share sheet. They hold a child's details, so they are deleted once shared,
/// and everything left over goes when someone signs out.
abstract class SharedFiles {
  /// Writes [bytes] to a temporary file named [fileName].
  Future<File> create(String fileName, List<int> bytes);

  /// Deletes one file made by [create].
  Future<void> delete(File file);

  /// Deletes every file made by [create], and the share sheet's own copies.
  Future<void> purge();
}

class TempSharedFiles implements SharedFiles {
  /// Our own folder inside the app's cache directory.
  static const folder = 'shared-documents';

  /// share_plus (Android) copies each shared file here and only clears it on the next share.
  static const sharePlusFolder = 'share_plus';

  Future<Directory> _dir() async {
    final tmp = await getTemporaryDirectory();
    return Directory('${tmp.path}/$folder').create(recursive: true);
  }

  @override
  Future<File> create(String fileName, List<int> bytes) async {
    final file = File('${(await _dir()).path}/$fileName');
    return file.writeAsBytes(bytes, flush: true);
  }

  @override
  Future<void> delete(File file) async {
    try {
      if (await file.exists()) await file.delete();
    } catch (e) {
      debugPrint('Shared file not deleted: $e');
    }
  }

  @override
  Future<void> purge() async {
    try {
      final tmp = await getTemporaryDirectory();
      for (final name in const [folder, sharePlusFolder]) {
        final dir = Directory('${tmp.path}/$name');
        if (await dir.exists()) await dir.delete(recursive: true);
      }
    } catch (e) {
      // No temp directory (tests, web): nothing was written either.
      debugPrint('Shared files not purged: $e');
    }
  }
}

/// Records what happened, writes nothing.
class FakeSharedFiles implements SharedFiles {
  int purges = 0;
  final deleted = <String>[];

  @override
  Future<File> create(String fileName, List<int> bytes) async => File(fileName);

  @override
  Future<void> delete(File file) async => deleted.add(file.path);

  @override
  Future<void> purge() async => purges++;
}

/// The app's shared-files store (swapped in tests).
SharedFiles sharedDocuments = TempSharedFiles();
