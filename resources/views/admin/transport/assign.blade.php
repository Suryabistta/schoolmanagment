@extends('layouts.admin')

@section('title', 'Student Bus Subscriptions')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Transport', 'url' => route('admin.transport.index')],
        ['label' => 'Student Subscriptions']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Student Bus Subscriptions" description="Assign students to transport routes and pickup stops for daily bus transit.">
        <a href="{{ route('admin.transport.index') }}" class="btn btn-secondary">Back to Fleet</a>
    </x-admin.page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 p-4 border border-emerald-200 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="card p-6 h-fit">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Assign Student to Bus</h3>

            <form method="POST" action="{{ route('admin.transport.assign.store') }}" class="space-y-4" x-data="{
                routes: {{ Js::from($routes) }},
                selectedRouteId: '',
                get stops() {
                    let r = this.routes.find(x => x.id == this.selectedRouteId);
                    return r ? r.pickup_points : [];
                }
            }">
                @csrf

                <div>
                    <label for="student_id" class="form-label required">Select Student</label>
                    <select name="student_id" id="student_id" class="form-select w-full" required>
                        <option value="">-- Choose Student --</option>
                        @foreach ($students as $st)
                            <option value="{{ $st->id }}">{{ $st->fullName() }} ({{ $st->admission_no }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="transport_route_id" class="form-label required">Select Route</label>
                    <select name="transport_route_id" id="transport_route_id" x-model="selectedRouteId" class="form-select w-full" required>
                        <option value="">-- Choose Route --</option>
                        <template x-for="r in routes" :key="r.id">
                            <option :value="r.id" x-text="r.name"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="pickup_point_id" class="form-label required">Pickup Stop</label>
                    <select name="pickup_point_id" id="pickup_point_id" class="form-select w-full" required :disabled="!selectedRouteId">
                        <option value="">-- Choose Stop --</option>
                        <template x-for="s in stops" :key="s.id">
                            <option :value="s.id" x-text="s.stop_name + ' (Rs. ' + s.monthly_fare + '/mo)'"></option>
                        </template>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary w-full mt-2">
                    Confirm Bus Subscription
                </button>
            </form>
        </div>

        <div class="lg:col-span-2 card p-6">
            <h3 class="text-sm font-semibold text-slate-800 mb-4">Active Bus Subscriptions</h3>

            @if ($assignments->isEmpty())
                <div class="text-center py-12 text-muted">
                    <x-heroicon-o-user-group class="size-12 mx-auto text-slate-300 mb-3" />
                    <p class="font-medium text-slate-700">No students currently assigned to school bus routes.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs font-semibold text-muted uppercase border-b border-border">
                                <th class="py-3 px-4">Student</th>
                                <th class="py-3 px-4">Route</th>
                                <th class="py-3 px-4">Pickup Stop</th>
                                <th class="py-3 px-4 text-right">Monthly Bus Fee</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach ($assignments as $a)
                                <tr class="hover:bg-slate-50/50">
                                    <td class="py-3 px-4">
                                        <div class="font-medium text-slate-800">{{ $a->student?->fullName() }}</div>
                                        <div class="text-xs text-muted">{{ $a->student?->admission_no }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-xs font-medium text-slate-700">
                                        {{ $a->route?->name ?? '—' }}
                                    </td>
                                    <td class="py-3 px-4 text-xs text-slate-600">
                                        {{ $a->pickupPoint?->stop_name ?? '—' }}
                                        <div class="text-2xs text-muted">Time: {{ $a->pickupPoint?->pickup_time ?? 'N/A' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono font-semibold text-slate-800">
                                        Rs. {{ number_format($a->pickupPoint?->monthly_fare ?? 0, 2) }}
                                        <div><form method="POST" action="{{ route('admin.transport.assign.destroy', $a) }}" class="inline" onsubmit="return confirm('Take this student off the bus?')">@csrf @method('DELETE')<button class="text-xs font-medium text-red-700 hover:underline">Remove</button></form></div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-4">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
