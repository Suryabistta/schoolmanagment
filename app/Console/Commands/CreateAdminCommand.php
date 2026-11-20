<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('platform:create-owner')]
#[Description('Create a platform owner account for the console (first deploy, or account recovery)')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $name = text('Full name', required: true);
        $email = text('Email address', required: true, validate: fn (string $v) => match (true) {
            ! filter_var($v, FILTER_VALIDATE_EMAIL) => 'Enter a valid email address.',
            User::withoutGlobalScopes()->where('email', $v)->exists() => 'An account with this email already exists.',
            default => null,
        });
        $plain = password('Password (min 10 chars, upper & lower case, a number)', required: true);

        $validator = Validator::make(['password' => $plain], ['password' => [Password::defaults()]]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        User::create(['name' => $name, 'email' => $email, 'password' => $plain, 'role' => Role::PlatformOwner, 'is_active' => true]);
        $this->components->info("Platform owner {$email} created. Sign in at the console host.");

        return self::SUCCESS;
    }
}
