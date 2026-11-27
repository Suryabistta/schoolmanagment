@extends('layouts.admin')

@section('title', __('Admission FAQs'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Pages'), 'url' => route('admin.pages.index')], ['label' => __('Admission FAQs')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Admission FAQs')" :description="__('Questions and answers shown on the Admissions page, in this order.')">
        <a href="{{ route('admin.faqs.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a question') }}</a>
    </x-admin.page-header>

    @if ($faqs->isEmpty())
        <x-admin.empty :title="__('No questions yet')" :action="route('admin.faqs.create')" :action-label="__('Add a question')" icon="question-mark-circle">
            {{ __('Answer the questions families ask most, such as when admission opens or whether there is an entrance test.') }}
        </x-admin.empty>
    @else
        <ul class="panel divide-y divide-line">
            @foreach ($faqs as $faq)
                <li class="flex flex-wrap items-start gap-4 px-5 py-4">
                    <x-admin.move-buttons :action="route('admin.faqs.move', $faq)" :first="$loop->first" :last="$loop->last" :label="__('question')" />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-ink">{{ $faq->question }}</p>
                        <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $faq->answer }}</p>
                        @unless ($faq->is_active)<span class="badge mt-1 bg-slate-100 text-slate-700">{{ __('Hidden') }}</span>@endunless
                    </div>
                    <div class="flex items-center gap-3 whitespace-nowrap">
                        <a href="{{ route('admin.faqs.edit', $faq) }}" class="link-action">{{ __('Edit') }}</a>
                        <x-admin.delete-button :action="route('admin.faqs.destroy', $faq)" :what="__('this question')" />
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
