<?php

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

it('accepts any password of at least 6 characters', function (string $password, bool $passes) {
    $validator = Validator::make(['password' => $password], ['password' => [Password::defaults()]]);

    expect($validator->passes())->toBe($passes);
})->with([
    'six letters' => ['school', true],
    'six digits' => ['246810', true],
    'long' => ['Kanchanjunga2083', true],
    'five characters' => ['abc12', false],
]);
