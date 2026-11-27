<span @class([
    'badge',
    'bg-emerald-50 text-emerald-800' => $status === \App\Enums\SchoolStatus::Active,
    'bg-amber-50 text-amber-800' => $status === \App\Enums\SchoolStatus::Trial,
    'bg-red-50 text-red-800' => $status === \App\Enums\SchoolStatus::Suspended,
    'bg-slate-800 text-white' => $status === \App\Enums\SchoolStatus::Closed,
])>{{ $status->label() }}</span>
