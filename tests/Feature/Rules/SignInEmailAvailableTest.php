<?php

use App\Rules\SignInEmailAvailable;
use App\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\Validator;

it('names a clash only when the email is one of this school\'s accounts', function (string $email, string $message) {
    $validator = Validator::make(['email' => $email], ['email' => [new SignInEmailAvailable]]);

    expect($validator->errors()->get('email'))->toBe([$message]);
})->with([
    'an account of this school' => [fn () => editor()->email, 'Another account in this school already signs in with this email.'],
    'an account of another school' => [
        fn () => app(CurrentSchool::class)->run($this->makeSchool('other'), fn () => editor()->email),
        'This email can\'t be used. Use another address or ask platform support.',
    ],
    'platform staff' => [fn () => platformOwner()->email, 'This email can\'t be used. Use another address or ask platform support.'],
]);

it('lets an account keep its own email', function () {
    $editor = editor();

    $validator = Validator::make(['email' => $editor->email], ['email' => [new SignInEmailAvailable($editor->id)]]);

    expect($validator->passes())->toBeTrue();
});
