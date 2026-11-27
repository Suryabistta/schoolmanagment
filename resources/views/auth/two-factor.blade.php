@extends($area === 'console' ? 'layouts.console' : 'layouts.admin')

@section('title', __('Two-factor sign-in'))
@section('breadcrumbs')
    @if ($area === 'console')
        <x-admin.crumbs :items="[['label' => __('Account security')]]" />
    @else
        <x-admin.crumbs :items="[['label' => __('My account'), 'url' => route('admin.profile.edit')], ['label' => __('Two-factor sign-in')]]" />
    @endif
@endsection

@section('content')
    <x-admin.page-header :title="__('Two-factor sign-in')"
        :description="$area === 'console'
            ? __('Required for platform staff: after your password, you also type a code from an authenticator app on your phone.')
            : __('After your password, you also type a code from an authenticator app on your phone, so a leaked password alone cannot open this account.')" />

    <div class="max-w-2xl space-y-6">
        @isset($recoveryCodes)
            <section class="panel space-y-4 border-emerald-200 p-5 sm:p-6" aria-labelledby="codes-heading">
                <h2 id="codes-heading" class="font-semibold text-ink">{{ __('Two-factor sign-in is on. Save your recovery codes') }}</h2>
                <p class="text-sm text-muted">{{ __('If you lose your phone, each of these codes signs you in once instead of an app code. Write them down or keep them in a password manager now:') }} <strong class="text-ink">{{ __('they will not be shown again.') }}</strong></p>
                <ul class="grid grid-cols-2 gap-2 rounded-(--radius-control) bg-surface p-4 font-mono text-sm text-ink">
                    @foreach ($recoveryCodes as $code)
                        <li>{{ $code }}</li>
                    @endforeach
                </ul>
                <a href="{{ route($area.'.dashboard') }}" class="btn btn-primary">{{ __('I have saved them') }}</a>
            </section>
        @elseif ($user->hasTwoFactorEnabled())
            <section class="panel space-y-2 p-5 sm:p-6">
                <h2 class="font-semibold text-ink">{{ __('On since :date', ['date' => \App\Support\NepaliDate::format($user->two_factor_confirmed_at)]) }}</h2>
                <p class="text-sm text-muted">{{ __(':left of :total recovery codes left.', ['left' => $recoveryCodesLeft, 'total' => \App\Services\TwoFactorService::RECOVERY_CODES]) }}@if ($recoveryCodesLeft < 3) {{ __('Turn two-factor off and on again to get a new set.') }}@endif</p>
            </section>

            <form method="POST" action="{{ route($area.'.two-factor.destroy') }}" class="panel space-y-5 p-5 sm:p-6">
                @csrf @method('DELETE')
                <h2 class="font-semibold text-ink">{{ __('Turn off') }}</h2>
                @if ($area === 'console')
                    <p class="text-sm text-muted">{{ __('Platform staff must use two-factor sign-in: after turning it off you will set it up again straight away (for example on a new phone).') }}</p>
                @endif
                <x-admin.field name="current_password" :label="__('Current password')" type="password" required autocomplete="current-password" />
                <x-admin.field name="code" :label="__('Code from your app, or a recovery code')" inputmode="numeric" autocomplete="one-time-code" maxlength="30" required />
                <button type="submit" class="btn btn-danger">{{ __('Turn off two-factor sign-in') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route($area.'.two-factor.store') }}" class="panel space-y-5 p-5 sm:p-6">
                @csrf
                <ol class="list-decimal space-y-4 pl-5 text-sm text-ink">
                    <li>{{ __('Install an authenticator app on your phone, for example Google Authenticator or Microsoft Authenticator.') }}</li>
                    <li>
                        {{ __('In the app, add an account and scan this code:') }}
                        <div class="mt-3 inline-block rounded-(--radius-control) border border-line bg-white p-2">{{ $qrCode }}</div>
                        <p class="mt-2 text-muted">{!! __('Can\'t scan? Choose "enter a setup key" in the app and type :key (time-based).', ['key' => '<code class="rounded bg-surface px-1 font-mono text-ink">'.e($secret).'</code>']) !!}</p>
                    </li>
                    <li>{{ __('Type the 6-digit code the app now shows, to confirm it works.') }}</li>
                </ol>
                <x-admin.field name="code" :label="__('Code from the app')" inputmode="numeric" autocomplete="one-time-code" maxlength="10" required />
                <button type="submit" class="btn btn-primary">{{ __('Turn on two-factor sign-in') }}</button>
            </form>
        @endisset
    </div>
@endsection
