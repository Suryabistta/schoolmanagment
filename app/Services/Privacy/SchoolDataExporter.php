<?php

namespace App\Services\Privacy;

use App\Jobs\BuildSchoolDataExport;
use App\Mail\DataExportReady;
use App\Models\DataExport;
use App\Models\School;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Backup\BackupEncryptor;
use App\Services\Fees\FeeSettings;
use App\Services\MediaService;
use App\Services\Sms\SmsSettings;
use App\Support\Csv;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use ZipArchive;

/**
 * "Export all our data": one ZIP per request with a CSV for every school-owned table (SchoolTables),
 * the school's uploaded files from both disks, a manifest.json and a README.txt. Built by a queued job,
 * streamed table by table (lazyById) so a big school is never loaded into memory, stored on the private
 * disk under exports/{school_id}/, encrypted with BACKUP_ENCRYPTION_KEY when it is set, downloadable only
 * by the person who asked for it and deleted after privacy.export_keep_days (data:prune-exports).
 * Secrets never go in: password and PIN hashes, two-factor secrets, tokens, gateway and SMS credentials,
 * sessions (SchoolTables::SECRET_COLUMN_PATTERN, secret settings rows, NOT_EXPORTED tables).
 */
class SchoolDataExporter
{
    public const FORMAT_VERSION = 1;

    /** Media that is already compressed: stored in the ZIP as is instead of compressed again. */
    private const STORED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'mp4', 'mov', 'zip', 'gz'];

    /** What each CSV holds, for the README. Tables added later get a generic line. */
    public const TABLE_DESCRIPTIONS = [
        'academic_programs' => 'Academic programmes shown on the website',
        'academic_years' => 'Academic years (BS name, start and end dates, which one is current)',
        'achievements' => 'Achievements shown on the website',
        'admission_inquiries' => 'Admission inquiries sent through the website form',
        'audit_logs' => 'The activity log: who did what and when (field names only, never personal values)',
        'bed_allocations' => 'Hostel beds given to students',
        'book_issues' => 'Library books issued and returned, with fines',
        'books' => 'The library catalogue',
        'certificates' => 'Character, transfer and other certificates issued to students',
        'contact_inquiries' => 'Messages sent through the website contact form',
        'conversation_messages' => 'Parent-teacher chat messages (photos are under files/private)',
        'conversations' => 'Parent-teacher chats (one per parent, teacher and child)',
        'elective_choices' => 'Optional subjects chosen by students for a year',
        'enrollments' => 'Each student\'s class, section and roll number per academic year',
        'event_replies' => 'Parents\' replies to school events (going, maybe, not going)',
        'events' => 'Events and the school calendar',
        'exam_schedules' => 'Exam routines',
        'exam_terms' => 'Exam terms (first terminal, final, …)',
        'expense_categories' => 'Expense categories',
        'expenses' => 'Expense vouchers',
        'facilities' => 'Facilities shown on the website',
        'facility_images' => 'Photos of facilities',
        'faqs' => 'Frequently asked questions on the website',
        'fee_credit_entries' => 'Advance payments, refunds and other credit on students\' fee accounts',
        'fee_day_closings' => 'Cash handed over at the end of each day',
        'fee_discounts' => 'Fee discounts and scholarships per student',
        'fee_heads' => 'Fee heads (tuition, transport, …)',
        'fee_invoice_items' => 'Lines of each fee invoice',
        'fee_invoice_runs' => 'Monthly invoice generation runs',
        'fee_invoices' => 'Fee invoices (bills) per student',
        'fee_online_payments' => 'eSewa and Khalti payment attempts',
        'fee_payment_allocations' => 'Which invoices each receipt paid',
        'fee_payments' => 'Fee receipts',
        'fee_receipt_counters' => 'The last receipt number used in each fiscal year',
        'fee_structures' => 'Fee amounts per class and year',
        'gallery_albums' => 'Photo gallery albums',
        'gallery_categories' => 'Photo gallery categories',
        'gallery_images' => 'Photos and videos in the gallery (files under files/public)',
        'guardian_student' => 'Which guardian belongs to which student, with the relation',
        'guardians' => 'Parents and guardians (app PINs are not included)',
        'hero_slides' => 'Homepage slideshow',
        'holidays' => 'Holidays',
        'homepage_sections' => 'Homepage sections and their text',
        'homework' => 'Homework set by teachers (attachments under files/private)',
        'homework_submissions' => 'Photos of finished homework sent from the app, and the teacher\'s comment (photos under files/private)',
        'hostel_buildings' => 'Hostel buildings',
        'hostel_rooms' => 'Hostel rooms',
        'leave_requests' => 'Leave requests from parents and staff',
        'marks' => 'Exam marks per student, subject and term',
        'news_articles' => 'News articles',
        'news_categories' => 'News categories',
        'notice_categories' => 'Notice categories',
        'notices' => 'Notices',
        'pages' => 'Website pages',
        'parent_meeting_bookings' => 'Parent–teacher meeting slots booked by parents',
        'parent_meeting_section' => 'Which sections a parent–teacher meeting is for',
        'parent_meetings' => 'Parent–teacher meetings and their time slots',
        'payrolls' => 'Monthly payroll per staff member',
        'permission_slip_responses' => 'Parents\' answers to permission slips, per child',
        'permission_slips' => 'Permission slips (consent forms) sent to parents',
        'pickup_points' => 'Bus stops on each transport route',
        'push_messages' => 'App notifications sent',
        'salary_structures' => 'Salary structure per staff member',
        'school_classes' => 'Classes (Nursery … Grade 12)',
        'school_domains' => 'The school\'s custom web addresses',
        'school_invoices' => 'Invoices from the platform for the school\'s plan',
        'school_modules' => 'Modules switched on or off for the school by the platform',
        'sections' => 'Sections of each class',
        'settings' => 'Website and school settings (passwords, tokens and gateway secrets are not included)',
        'sms_logs' => 'SMS messages sent',
        'social_links' => 'Social media links',
        'staff' => 'Staff records',
        'staff_attendances' => 'Staff attendance',
        'statistics' => 'Numbers shown on the homepage',
        'student_attendances' => 'Daily student attendance',
        'student_outpasses' => 'Gate passes',
        'student_transports' => 'Students assigned to bus routes and stops',
        'students' => 'Students (app PINs are not included)',
        'subject_teachers' => 'Which teacher teaches which subject in each section',
        'subjects' => 'Subjects per class with full and pass marks',
        'teacher_profiles' => 'The "Our team" profiles on the website',
        'testimonials' => 'Testimonials on the website',
        'timetable_slots' => 'Class timetables',
        'transport_routes' => 'Bus routes',
        'users' => 'Sign-in accounts of the school\'s staff (passwords and two-factor secrets are not included)',
        'vehicles' => 'Buses and vans',
    ];

    public function __construct(private BackupEncryptor $encryptor, private AuditLogger $audit, private CurrentSchool $current) {}

    /**
     * Records the request, queues the job and audit-logs it. Callers check first that no export of this
     * school is still being made (DataExport::inProgress()).
     */
    public function request(School $school, User $requester, string $reason = DataExport::REASON_REQUEST): DataExport
    {
        $export = $school->dataExports()->create(['requested_by' => $requester->id, 'reason' => $reason]);
        $this->audit->log('school.data_export.requested', $this->current->check() ? $export : $school, [
            'export_id' => $export->id, 'reason' => $reason, 'by' => $requester->isPlatformUser() ? 'platform' : 'school',
        ]);

        BuildSchoolDataExport::dispatch($school->id, $export->id)
            ->onConnection(config('privacy.export_queue_connection'))
            ->onQueue(config('privacy.export_queue'));

        return $export->refresh();
    }

    /** Builds the archive. Runs inside the job, with the export's school as the current school. */
    public function build(DataExport $export): void
    {
        $school = $this->current->getOrFail();
        $disk = Storage::disk(MediaService::PRIVATE_DISK);
        $export->forceFill(['status' => DataExport::RUNNING, 'started_at' => now(), 'error' => null])->save();

        $work = 'exports/tmp/'.$export->id.'-'.Str::lower(Str::random(12));
        $disk->makeDirectory($work.'/tables');
        $workPath = $disk->path($work);

        try {
            $zipFile = $workPath.'/export.zip';
            $zip = new ZipArchive;
            if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('Could not create the export archive.');
            }

            $rows = [];
            foreach (SchoolTables::exported() as $table) {
                $csv = "{$workPath}/tables/{$table}.csv";
                $rows[$table] = $this->writeTable($table, $school->id, $csv);
                $zip->addFile($csv, "tables/{$table}.csv");
            }

            $files = [];
            foreach (['public' => MediaService::DISK, 'private' => MediaService::PRIVATE_DISK] as $folder => $diskName) {
                $files[$folder] = $this->addSchoolFiles($zip, $diskName, $school->id, "files/{$folder}");
            }

            $manifest = $this->manifest($school, $export, $rows, $files);
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $zip->addFromString('README.txt', $this->readme($manifest));
            // Files are read here, not when they were added.
            if (! $zip->close()) {
                throw new RuntimeException('Could not write the export archive: '.$zip->getStatusString());
            }

            $folder = 'exports/'.$school->id;
            $disk->makeDirectory($folder);
            $final = $folder.'/'.$export->id.'-'.Str::lower(Str::random(24)).'.zip';
            if ($this->encryptor->hasKey()) {
                $final .= BackupEncryptor::EXTENSION;
                $this->encryptor->encrypt($zipFile, $disk->path($final));
            } elseif (! rename($zipFile, $disk->path($final))) {
                throw new RuntimeException('Could not store the export archive.');
            }
            @chmod($disk->path($final), 0600);

            $export->forceFill([
                'status' => DataExport::READY,
                'path' => $final,
                'encrypted' => $this->encryptor->hasKey(),
                'size' => filesize($disk->path($final)) ?: null,
                'summary' => ['tables' => count($rows), 'rows' => array_sum($rows), 'files' => array_sum(array_column($files, 'count'))],
                'finished_at' => now(),
                'expires_at' => now()->addDays(max(1, (int) config('privacy.export_keep_days', 7))),
            ])->save();
        } catch (Throwable $e) {
            // Stays "running" for the job's retry; BuildSchoolDataExport::failed() marks it failed after the last attempt.
            $export->forceFill(['error' => mb_substr($e->getMessage(), 0, 255)])->save();

            throw $e;
        } finally {
            $disk->deleteDirectory($work);
        }
    }

    /** Emails the requester that the export is ready (if they have an email address). Never fails the export. */
    public function notifyReady(DataExport $export): void
    {
        $requester = $export->requester;
        if (! $export->isReady() || ! $requester?->email) {
            return;
        }
        $school = School::findOrFail($export->school_id);
        $link = $requester->isPlatformUser()
            ? route('console.schools.show', $school).'#data-export'
            : $school->url(route('admin.data-export.index', absolute: false));

        try {
            Mail::to($requester)->locale($requester->preferredLocale())->send(new DataExportReady($school->name, $requester->name, $link, $export->expires_at));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * A short-lived signed link to download an export. Relative, so it works on whichever host the
     * school's admin is using; the console link is checked the same way.
     */
    public function downloadUrl(DataExport $export, bool $console): string
    {
        $expires = now()->addMinutes((int) config('privacy.export_link_minutes', 15));

        return $console
            ? URL::temporarySignedRoute('console.schools.exports.download', $expires, ['school' => $export->school_id, 'export' => $export->id], absolute: false)
            : URL::temporarySignedRoute('admin.data-export.download', $expires, ['export' => $export->id], absolute: false);
    }

    /** Sends the archive (decrypted on the fly when it is stored encrypted) and audit-logs the download. */
    public function download(DataExport $export, School $school): Response
    {
        $disk = Storage::disk(MediaService::PRIVATE_DISK);
        abort_unless($export->isReady() && $disk->exists($export->path), 404);

        $filename = $school->subdomain.'-data-'.$export->finished_at->format('Ymd-His').'.zip';
        $export->forceFill(['downloaded_at' => now(), 'download_count' => $export->download_count + 1])->save();
        $this->audit->log('school.data_export.downloaded', $this->current->check() ? $export : $school, ['export_id' => $export->id]);

        if (! $export->encrypted) {
            return $disk->download($export->path, $filename, ['Cache-Control' => 'private, no-store']);
        }

        $disk->makeDirectory('exports/tmp');
        $plain = $disk->path('exports/tmp/download-'.Str::lower(Str::random(24)).'.zip');
        $this->encryptor->decrypt($disk->path($export->path), $plain);

        return (new BinaryFileResponse($plain, 200, ['Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store'], false))
            ->setContentDisposition('attachment', $filename)
            ->deleteFileAfterSend();
    }

    /** Deletes an export's archive and marks it expired. */
    public function expire(DataExport $export): void
    {
        if ($export->path) {
            Storage::disk(MediaService::PRIVATE_DISK)->delete($export->path);
        }
        $export->forceFill(['status' => DataExport::EXPIRED, 'path' => null])->save();
    }

    /** Writes one table's rows for the school to a CSV and returns how many rows it wrote. */
    private function writeTable(string $table, int $schoolId, string $path): int
    {
        $columns = array_values(array_filter(Schema::getColumnListing($table), fn (string $c) => ! SchoolTables::isSecretColumn($c)));
        $query = DB::table($table)->where('school_id', $schoolId)->select($columns);
        if ($table === 'settings') {
            $query->whereNotIn('key', [...SmsSettings::SECRET_KEYS, ...FeeSettings::SECRET_KEYS]);
        }
        $rows = in_array('id', $columns, true) ? $query->lazyById(1000) : $query->orderBy($columns[0])->lazy(1000);

        return Csv::writeFile($path, $columns, function (callable $write) use ($rows, $table, $columns) {
            foreach ($rows as $row) {
                if ($table === 'settings' && SchoolTables::isSecretSetting((string) $row->key)) {
                    continue;
                }
                $write(array_map(fn (string $c) => $row->{$c}, $columns));
            }
        });
    }

    /**
     * Adds every file under schools/{id}/ on a disk to the archive, under $prefix.
     *
     * @return array{count: int, bytes: int}
     */
    private function addSchoolFiles(ZipArchive $zip, string $diskName, int $schoolId, string $prefix): array
    {
        $disk = Storage::disk($diskName);
        $root = 'schools/'.$schoolId;
        $count = 0;
        $bytes = 0;

        foreach ($disk->getDriver()->listContents($root, true) as $item) {
            if (! $item->isFile()) {
                continue;
            }
            $path = $item->path();
            $entry = $prefix.'/'.ltrim(Str::after($path, $root.'/'), '/');
            $zip->addFile($disk->path($path), $entry);
            if (in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::STORED_EXTENSIONS, true)) {
                $zip->setCompressionName($entry, ZipArchive::CM_STORE);
            }
            $count++;
            $bytes += (int) $item->fileSize();
        }

        return ['count' => $count, 'bytes' => $bytes];
    }

    /**
     * @param  array<string, int>  $rows
     * @param  array<string, array{count: int, bytes: int}>  $files
     * @return array<string, mixed>
     */
    private function manifest(School $school, DataExport $export, array $rows, array $files): array
    {
        $requester = $export->requester;
        $readme = [
            'manifest.json' => 'This file: when the export was made, for which school, and how many rows and files it holds.',
            'README.txt' => 'The same information in plain text.',
        ];
        foreach (array_keys($rows) as $table) {
            $readme["tables/{$table}.csv"] = self::TABLE_DESCRIPTIONS[$table] ?? 'Rows of the '.$table.' table';
        }
        $readme['files/public/'] = 'Website media: logos, news and gallery photos, staff photos, notice PDFs.';
        $readme['files/private/'] = 'Private files: student photos, parent-teacher chat photos, homework attachments.';

        return [
            'format' => 'school-data-export',
            'format_version' => self::FORMAT_VERSION,
            'generated_at' => now()->toIso8601String(),
            'school' => [
                'id' => $school->id,
                'name' => $school->name,
                'subdomain' => $school->subdomain,
                'status' => $school->status->value,
                'plan' => $school->plan?->name,
                'created_at' => $school->created_at?->toIso8601String(),
            ],
            'requested_by' => ['name' => $requester?->name, 'role' => $requester?->role?->value, 'reason' => $export->reason],
            'app' => [
                'name' => config('app.name'),
                'version' => config('privacy.app_version'),
                'schema_version' => DB::table('migrations')->orderByDesc('id')->value('migration'),
            ],
            'csv' => 'UTF-8 with a byte-order mark. Values are as stored: dates and times in the app\'s time zone ('.config('app.timezone').'), money in paisa unless the column says otherwise, an empty cell is an empty value. A cell that starts with = + - or @ has a \' in front so spreadsheets do not run it as a formula.',
            'not_included' => [
                'Passwords, app PINs, two-factor secrets and recovery codes, remember-me and app sign-in tokens',
                'SMS gateway, eSewa, Khalti and other credentials in settings',
                'Browser sessions and platform support session records',
                'Earlier data exports',
            ],
            'tables' => $rows,
            'files' => $files,
            'readme' => $readme,
        ];
    }

    /** @param  array<string, mixed>  $manifest */
    private function readme(array $manifest): string
    {
        $lines = [
            'Data export for '.$manifest['school']['name'].' ('.$manifest['school']['subdomain'].')',
            'Made on '.$manifest['generated_at'].' by '.($manifest['requested_by']['name'] ?? 'the platform').'.',
            '',
            'Every table is a CSV file you can open in Excel, LibreOffice or Google Sheets.',
            $manifest['csv'],
            '',
            'Files in this archive:',
        ];
        foreach ($manifest['readme'] as $path => $description) {
            $count = str_starts_with($path, 'tables/') ? ' ('.($manifest['tables'][Str::between($path, 'tables/', '.csv')] ?? 0).' rows)' : '';
            $lines[] = '  '.$path.$count.': '.$description;
        }
        $lines[] = '';
        $lines[] = 'Not included, on purpose:';
        foreach ($manifest['not_included'] as $item) {
            $lines[] = '  - '.$item;
        }
        $lines[] = '';
        $lines[] = 'This archive holds children\'s personal data (Individual Privacy Act 2075). Keep it somewhere safe and delete copies you no longer need.';

        return implode("\n", $lines)."\n";
    }
}
