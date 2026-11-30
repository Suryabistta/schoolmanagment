<?php

/** An Alpine expression that breaks out of a quoted string literal. */
const ALPINE_BREAKOUT = "',x:alert(document.domain),y:'";

/** The x-data attribute value exactly as Alpine reads it (after the browser decodes entities). */
function alpineState(string $html, string $key): string
{
    $document = new DOMDocument;
    @$document->loadHTML($html);
    $node = (new DOMXPath($document))->query("//*[starts-with(@x-data, '{ {$key}:')]")->item(0);

    expect($node)->not->toBeNull();

    return $node->getAttribute('x-data');
}

it('falls back to the character certificate when the type query is not a known type', function () {
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year']);

    $response = $this->actingAs(schoolAdmin())
        ->get(route('admin.students.certificates.create', $student).'?type='.urlencode(ALPINE_BREAKOUT));

    $response->assertOk();
    expect(alpineState($response->getContent(), 'certType'))->toBe("{ certType: 'character' }");
});

it('keeps a known certificate type from the query', function () {
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year']);

    $response = $this->actingAs(schoolAdmin())
        ->get(route('admin.students.certificates.create', $student).'?type=transfer');

    expect(alpineState($response->getContent(), 'certType'))->toBe("{ certType: 'transfer' }");
});

it('encodes old form input as a JavaScript string in Alpine state', function (string $page, string $field, string $key) {
    $s = schoolStructure();
    $student = makeStudent('Asha', $s['g5a'], $s['year']);
    $url = $page === 'certificate' ? route('admin.students.certificates.create', $student) : $page;

    $response = $this->actingAs(schoolAdmin())
        ->withSession(['_old_input' => [$field => ALPINE_BREAKOUT]])
        ->get($url);

    $response->assertOk();
    expect(alpineState($response->getContent(), $key))
        ->toBe("{ {$key}: '\\u0027,x:alert(document.domain),y:\\u0027' }")
        ->not->toContain(ALPINE_BREAKOUT);
})->with([
    'certificate type' => ['certificate', 'type', 'certType'],
    'library borrower type' => ['/admin/library/issues/create', 'borrower_type', 'borrowerType'],
    'fee discount type' => ['/admin/fees/discounts', 'type', 'type'],
]);
