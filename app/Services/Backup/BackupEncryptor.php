<?php

namespace App\Services\Backup;

use RuntimeException;
use Throwable;

/**
 * Encrypts backups with BACKUP_ENCRYPTION_KEY (32 random bytes, base64) using libsodium's
 * secretstream (XChaCha20-Poly1305), streamed in 64 KB chunks so large archives never sit in memory.
 *
 * File layout: an 8-byte marker, the 24-byte stream header, then the encrypted chunks. The last
 * chunk carries the "final" tag, so a truncated, edited or wrongly-keyed file fails to decrypt.
 * Generate a key with: openssl rand -base64 32
 */
class BackupEncryptor
{
    public const EXTENSION = '.enc';

    private const MARKER = "SCHBAK\x01\n";

    private const CHUNK_BYTES = 65536;

    public function hasKey(): bool
    {
        return filled(config('backup.encryption_key'));
    }

    public function isEncrypted(string $file): bool
    {
        $handle = @fopen($file, 'rb');
        if (! $handle) {
            return false;
        }

        try {
            return $this->read($handle, strlen(self::MARKER)) === self::MARKER;
        } finally {
            fclose($handle);
        }
    }

    /** Writes an encrypted copy of $source to $target (which must not exist yet). */
    public function encrypt(string $source, string $target): void
    {
        [$in, $out] = $this->open($source, $target);

        try {
            [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($this->key());
            $this->write($out, self::MARKER.$header);

            $chunk = $this->read($in, self::CHUNK_BYTES);
            while (true) {
                $next = $chunk === '' ? '' : $this->read($in, self::CHUNK_BYTES);
                $isLast = $next === '';
                $tag = $isLast ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
                $this->write($out, sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $tag));
                if ($isLast) {
                    break;
                }
                $chunk = $next;
            }
        } catch (Throwable $e) {
            fclose($out);
            @unlink($target);

            throw $e;
        } finally {
            is_resource($in) && fclose($in);
        }

        fclose($out);
    }

    /** Writes the decrypted contents of $source to $target (which must not exist yet). */
    public function decrypt(string $source, string $target): void
    {
        [$in, $out] = $this->open($source, $target);

        try {
            if ($this->read($in, strlen(self::MARKER)) !== self::MARKER) {
                throw new RuntimeException('This is not an encrypted backup.');
            }
            $header = $this->read($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES) {
                throw new RuntimeException('The backup is truncated.');
            }
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $this->key());

            while (true) {
                $cipher = $this->read($in, self::CHUNK_BYTES + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES);
                if ($cipher === '') {
                    throw new RuntimeException('The backup is truncated.');
                }
                $result = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $cipher);
                if ($result === false) {
                    throw new RuntimeException('Could not decrypt the backup: wrong BACKUP_ENCRYPTION_KEY, or the file is damaged.');
                }
                [$plain, $tag] = $result;
                $this->write($out, $plain);

                if ($tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL) {
                    if ($this->read($in, 1) !== '') {
                        throw new RuntimeException('The backup has unexpected data after its end.');
                    }

                    break;
                }
            }
        } catch (Throwable $e) {
            fclose($out);
            @unlink($target);

            throw $e;
        } finally {
            is_resource($in) && fclose($in);
        }

        fclose($out);
    }

    private function key(): string
    {
        $configured = (string) config('backup.encryption_key');
        $key = base64_decode(str_starts_with($configured, 'base64:') ? substr($configured, 7) : $configured, true);

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) {
            throw new RuntimeException('BACKUP_ENCRYPTION_KEY must be 32 random bytes, base64-encoded. Generate one with: openssl rand -base64 32');
        }

        return $key;
    }

    /** @return array{resource, resource} */
    private function open(string $source, string $target): array
    {
        $in = @fopen($source, 'rb');
        if (! $in) {
            throw new RuntimeException("Cannot read {$source}");
        }
        $out = @fopen($target, 'xb');
        if (! $out) {
            fclose($in);

            throw new RuntimeException("Cannot create {$target} (does it already exist?)");
        }
        @chmod($target, 0640);

        return [$in, $out];
    }

    /** Reads exactly $length bytes, or fewer only at the end of the file. */
    private function read($handle, int $length): string
    {
        $data = '';
        while (strlen($data) < $length && ! feof($handle)) {
            $part = fread($handle, $length - strlen($data));
            if ($part === false) {
                throw new RuntimeException('Could not read the backup.');
            }
            $data .= $part;
        }

        return $data;
    }

    private function write($handle, string $data): void
    {
        if (fwrite($handle, $data) !== strlen($data)) {
            throw new RuntimeException('Could not write the backup (disk full?).');
        }
    }
}
