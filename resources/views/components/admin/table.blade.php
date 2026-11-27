@props(['stack' => true])
{{-- Responsive table. Phones: rows become labelled cards (stack), or scroll sideways with :stack="false" (wide grids). Slots: head (tr), default (rows). --}}
<div {{ $attributes->class(['panel relative overflow-x-auto', 'table-stack' => $stack]) }}>
    <table class="w-full min-w-[42rem] text-left text-sm">
        <thead class="border-b border-line bg-surface text-xs text-muted">{{ $head }}</thead>
        <tbody class="divide-y divide-line">{{ $slot }}</tbody>
    </table>
</div>
