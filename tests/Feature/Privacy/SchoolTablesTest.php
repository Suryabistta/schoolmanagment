<?php

use App\Services\Privacy\SchoolTables;
use Illuminate\Support\Facades\Schema;

it('exports every table with a school_id column, except the ones excluded on purpose', function () {
    $covered = [...SchoolTables::exported(), ...array_keys(SchoolTables::NOT_EXPORTED)];
    sort($covered);

    expect($covered)->toBe(SchoolTables::withSchoolColumn());
});

it('finds a school_id column on the table of every model that uses BelongsToSchool', function () {
    $tables = array_map(fn (string $model) => (new $model)->getTable(), SchoolTables::models());

    expect($tables)->not->toBeEmpty()
        ->each(fn ($table) => $table->toBeIn(SchoolTables::withSchoolColumn()));
});

it('orders deletion so rows go before the rows they point at', function () {
    $order = array_flip(SchoolTables::deletionOrder());

    expect($order['enrollments'])->toBeLessThan($order['sections'])
        ->and($order['sections'])->toBeLessThan($order['school_classes'])
        ->and($order['student_attendances'])->toBeLessThan($order['enrollments'])
        ->and($order['fee_payment_allocations'])->toBeLessThan($order['fee_payments'])
        ->and($order['guardian_student'])->toBeLessThan($order['students'])
        ->and($order['staff'])->toBeLessThan($order['users'])
        ->and(count($order))->toBe(count(SchoolTables::withSchoolColumn()));
});

it('treats password, PIN, token, two-factor and session columns as secret', function (string $column, bool $secret) {
    expect(SchoolTables::isSecretColumn($column))->toBe($secret);
})->with([
    ['password', true], ['remember_token', true], ['two_factor_secret', true], ['two_factor_recovery_codes', true],
    ['two_factor_last_used_step', true], ['app_pin', true], ['session_id', true],
    ['app_pin_set_at', false], ['two_factor_confirmed_at', false], ['push_topic_version', false], ['transaction_uuid', false], ['name', false],
]);

it('only uses real columns in the secret pattern for the users table', function () {
    $kept = array_filter(Schema::getColumnListing('users'), fn ($c) => ! SchoolTables::isSecretColumn($c));

    expect($kept)->toContain('email', 'name', 'role')
        ->not->toContain('password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes');
});
