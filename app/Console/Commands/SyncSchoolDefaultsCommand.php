<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\SchoolProvisioner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('schools:sync-defaults')]
#[Description('Add any missing default settings, categories and core pages to every school (safe to run on each deploy)')]
class SyncSchoolDefaultsCommand extends Command
{
    public function handle(SchoolProvisioner $provisioner): int
    {
        School::query()->each(function (School $school) use ($provisioner) {
            $provisioner->seedDefaults($school);
            $this->line("  {$school->subdomain}: ok");
        });

        return self::SUCCESS;
    }
}
