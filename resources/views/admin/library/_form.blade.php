{{-- The book fields, shared by Add book and Edit book. $book is null when adding. --}}
<div class="card grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6">
    <div class="sm:col-span-2">
        <x-admin.field name="title" id="title" :label="__('Title')" :value="$book?->title" maxlength="255" required :placeholder="__('e.g. Clean Code')" />
    </div>
    <x-admin.field name="author" id="author" :label="__('Author')" :value="$book?->author" maxlength="255" required :placeholder="__('e.g. Robert C. Martin')" />
    <x-admin.field name="publisher" id="publisher" :label="__('Publisher')" :value="$book?->publisher" maxlength="255" :placeholder="__('e.g. Prentice Hall')" />
    <x-admin.field name="accession_no" id="accession_no" :label="__('Accession number')" :value="$book?->accession_no" maxlength="50" required :placeholder="__('e.g. LIB-00124')" class="tabular-nums" />
    <x-admin.field name="isbn" id="isbn" :label="__('ISBN')" :value="$book?->isbn" maxlength="50" :placeholder="__('e.g. 978-0132350884')" class="tabular-nums" />
    <x-admin.field name="category" id="category" :label="__('Category')" :value="$book?->category ?? 'Textbook'" maxlength="100" required :placeholder="__('e.g. Science, Fiction, Textbook')" />
    <x-admin.field name="rack_no" id="rack_no" :label="__('Rack / shelf')" :value="$book?->rack_no" maxlength="50" :placeholder="__('e.g. R-3, S-2')" />
    <x-admin.field name="total_copies" id="total_copies" type="number" :label="__('Copies')" :value="$book?->total_copies ?? 1" min="1" required
        :help="$book ? __('The copies on the shelf change by the same number.') : null" />
    <x-admin.field name="price" id="price" type="number" step="0.01" min="0" :label="__('Price (NPR)')" :value="$book?->price" :placeholder="__('e.g. 750.00')" />
</div>
