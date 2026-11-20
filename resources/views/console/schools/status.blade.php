<span @class([
    'inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
    'bg-emerald-50 text-emerald-800' => $status === \App\Enums\SchoolStatus::Active,
    'bg-amber-50 text-amber-800' => $status === \App\Enums\SchoolStatus::Trial,
    'bg-red-50 text-red-800' => $status === \App\Enums\SchoolStatus::Suspended,
])>{{ $status->label() }}</span>
