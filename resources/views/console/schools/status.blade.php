<span @class([
    'badge',
    'badge-success' => $status === \App\Enums\SchoolStatus::Active,
    'badge-warning' => $status === \App\Enums\SchoolStatus::Trial,
    'badge-danger' => $status === \App\Enums\SchoolStatus::Suspended,
    'badge-neutral' => $status === \App\Enums\SchoolStatus::Closed,
])>{{ $status->label() }}</span>
