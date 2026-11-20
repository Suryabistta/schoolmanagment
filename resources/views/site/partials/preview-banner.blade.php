@if (! empty($preview))
    <div class="sticky top-0 z-50 bg-gold px-4 py-2 text-center text-sm font-medium text-brand-900" role="status">
        Preview. {{ $live ? 'This is how the published page looks.' : 'Visitors cannot see this page yet.' }}
    </div>
@endif
