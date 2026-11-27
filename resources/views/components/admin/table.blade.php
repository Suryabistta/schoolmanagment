@props(['stack' => true, 'fit' => false])
{{--
    Responsive table in a card. Phones: rows become labelled cards (stack), or scroll sideways with :stack="false"
    (wide grids). Slots: head (tr), default (rows), foot (optional totals rows). :fit="true" drops the 42rem
    minimum width, for tables that are narrow by nature.
--}}
<div {{ $attributes->class(['panel relative overflow-x-auto', 'table-stack' => $stack]) }}>
    <table @class(['w-full text-left text-sm', 'min-w-[42rem]' => ! $fit])>
        <thead class="border-b border-line-soft bg-slate-50/80 text-xs text-muted">{{ $head }}</thead>
        <tbody class="divide-y divide-line-soft [&>tr]:transition-colors [&>tr]:duration-150 [&>tr:hover]:bg-slate-50/70">{{ $slot }}</tbody>
        @isset($foot)
            <tfoot class="border-t border-line bg-slate-50/80 font-medium">{{ $foot }}</tfoot>
        @endisset
    </table>
</div>
