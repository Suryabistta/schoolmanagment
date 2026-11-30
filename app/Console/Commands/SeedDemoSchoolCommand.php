<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Tenancy\CurrentSchool;
use Database\Seeders\DemoSchoolSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Fills one existing school with fictional demo data for a sales demo (Database\Seeders\DemoSchoolSeeder):
 * staff with sign-ins, about 190 students and their parents, attendance, fees and receipts, exams and
 * results, homework, library, transport, hostel, payroll and website content. Safe to run again: nothing
 * is added twice. On production it needs --force, because the people it adds are made up. It uses the
 * school's existing admin and creates no other admin. At the end it prints the demo sign-ins.
 */
#[Signature('demo:seed-school {subdomain : The school\'s subdomain, e.g. kess} {--force : Run it on production too (a demo server)}')]
#[Description('Fill one school with fictional demo data (staff, students, fees, exams, website) and print the demo sign-ins')]
class SeedDemoSchoolCommand extends Command
{
    public function handle(CurrentSchool $current): int
    {
        $subdomain = mb_strtolower(trim((string) $this->argument('subdomain')));
        $school = School::where('subdomain', $subdomain)->first();
        if ($school === null) {
            $this->components->error("No school uses the subdomain \"{$subdomain}\". Nothing was changed.");

            return self::FAILURE;
        }

        $this->components->warn("This adds FICTIONAL people to {$school->name} ({$school->subdomain}): about 16 staff, 190 students and their parents, "
            .'with fees, marks, attendance and website content. Use it only on a demo school, never on one with real families. '
            .'Demo phone numbers are '.DemoSchoolSeeder::PHONE_PREFIX.'xxx and could belong to real people: keep SMS switched off for this school.');

        if ($this->laravel->isProduction() && ! $this->option('force')) {
            $this->components->error('This is a production server. Nothing was changed. Run it again with --force to add the demo data.');

            return self::FAILURE;
        }

        $started = microtime(true);
        try {
            $current->run($school, fn () => $this->laravel->make(DemoSchoolSeeder::class)->setContainer($this->laravel)->setCommand($this)->__invoke());
        } catch (Throwable $e) {
            if ($this->output->isVerbose()) {
                throw $e;
            }
            $this->components->error('Stopped: '.$e->getMessage().' The parts finished before this one were kept; fix the problem and run it again.');

            return self::FAILURE;
        }
        $seconds = microtime(true) - $started;

        $this->components->info("Demo sign-ins for {$school->name}");
        $this->components->twoColumnDetail('Admin panel', $school->url('admin/login'));
        $this->components->twoColumnDetail('Mobile app', 'Parents and staff sign in directly; students also pick the school code "'.$school->subdomain.'"');
        $this->table(['Who', 'Name', 'Sign in with', 'Password / PIN'], $current->run($school, fn () => DemoSchoolSeeder::signIns()));
        $withApp = $current->run($school, fn () => DemoSchoolSeeder::studentsWithApp()->count());
        $this->line("  Every Grade 9–10 student ({$withApp}) signs in to the app with their admission number, the school code and PIN ".DemoSchoolSeeder::PIN.'.');
        $this->newLine();
        $this->components->twoColumnDetail('Time', number_format($seconds, 1).' s');
        $this->components->twoColumnDetail('Peak memory', number_format(memory_get_peak_usage(true) / 1048576, 1).' MB');

        return self::SUCCESS;
    }
}
