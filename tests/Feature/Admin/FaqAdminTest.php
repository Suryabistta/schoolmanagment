<?php

use App\Models\Faq;
use App\Services\ModuleManager;
use App\Tenancy\CurrentSchool;

beforeEach(fn () => $this->actingAs(editor()));

it('adds a question that appears on the admissions page', function () {
    $this->post('/admin/faqs', ['question' => 'Is there an entrance test?', 'answer' => 'Yes, from Grade 1.', 'is_active' => 1])
        ->assertRedirect('/admin/faqs');

    $this->get('/admin/faqs')->assertSee('Is there an entrance test?');
    $this->get('/admissions')->assertSee('Is there an entrance test?')->assertSee('Yes, from Grade 1.');
});

it('hides inactive questions from the public', function () {
    Faq::create(['question' => 'Hidden question', 'answer' => 'x', 'is_active' => false]);

    $this->get('/admin/faqs')->assertSee('Hidden question')->assertSee('Hidden');
    $this->get('/admissions')->assertDontSee('Hidden question');
});

it('validates questions', function () {
    $this->post('/admin/faqs', ['question' => '', 'answer' => ''])->assertSessionHasErrors(['question', 'answer']);
});

it('edits, reorders and deletes questions', function () {
    $a = Faq::create(['question' => 'First?', 'answer' => 'a', 'sort_order' => 0]);
    $b = Faq::create(['question' => 'Second?', 'answer' => 'b', 'sort_order' => 1]);

    $this->put("/admin/faqs/{$a->id}", ['question' => 'First, edited?', 'answer' => 'a2', 'is_active' => 0])->assertRedirect('/admin/faqs');
    expect($a->fresh()->question)->toBe('First, edited?')->and($a->fresh()->is_active)->toBeFalse();

    $this->patch("/admin/faqs/{$b->id}/move", ['direction' => 'up']);
    expect(Faq::orderBy('sort_order')->pluck('id')->all())->toBe([$b->id, $a->id]);

    $this->delete("/admin/faqs/{$a->id}")->assertRedirect('/admin/faqs');
    expect(Faq::count())->toBe(1);
});

it('is unavailable when admissions is turned off', function () {
    app(ModuleManager::class)->override($this->school, 'admissions', false);

    $this->get('/admin/faqs')->assertNotFound();
    $this->post('/admin/faqs', ['question' => 'x?', 'answer' => 'y'])->assertNotFound();
    $this->get('/admin/pages')->assertOk()->assertDontSee('Admission FAQs');
});

it('cannot reach another school\'s question', function () {
    $other = $this->makeSchool('other');
    $faq = app(CurrentSchool::class)->run($other, fn () => Faq::create(['question' => 'Theirs?', 'answer' => 'x']));
    app(CurrentSchool::class)->set($this->school);

    $this->get("/admin/faqs/{$faq->id}/edit")->assertNotFound();
    $this->delete("/admin/faqs/{$faq->id}")->assertNotFound();
    expect(app(CurrentSchool::class)->run($other, fn () => Faq::count()))->toBe(1);
});
