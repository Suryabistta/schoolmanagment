{{-- Responsive table wrapper: scrolls horizontally on small screens. Slots: head (tr), default (rows). --}}
<div class="panel overflow-x-auto">
    <table class="w-full min-w-[42rem] text-left text-sm">
        <thead class="border-b border-line bg-surface text-xs text-muted">{{ $head }}</thead>
        <tbody class="divide-y divide-line">{{ $slot }}</tbody>
    </table>
</div>
