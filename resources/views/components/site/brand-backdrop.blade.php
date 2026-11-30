{{-- Decorative background in the school's colours: deep brand gradient, slowly drifting light, a Dhaka-weave
     lattice and (optionally) layered Himalayan ridges. Sits behind content in a `relative isolate` parent.
     Styles in resources/css/app.css (.brand-backdrop). Motion stops under prefers-reduced-motion. --}}
@props(['ridges' => false, 'animated' => true])
<div {{ $attributes->class(['brand-backdrop', 'is-animated' => $animated]) }} aria-hidden="true">
    <span class="brand-backdrop-glow brand-backdrop-glow-a"></span>
    <span class="brand-backdrop-glow brand-backdrop-glow-b"></span>
    <span class="brand-backdrop-glow brand-backdrop-glow-c"></span>
    <span class="brand-backdrop-pattern"></span>
    @if ($ridges)
        <svg class="brand-backdrop-ridges" viewBox="0 0 1440 320" preserveAspectRatio="xMidYMax slice" focusable="false">
            <path class="ridge-far" d="M0 320V190l70-25 60 15 80-60 40 20 80-70 40 25 50-35 50 45 70 25 70-45 40 15 70-60 50 40 50-10 60 45 80-20 50 25 70-60 40 20 50-30 60 50 70 20 70-30 70 20v210z"/>
            <path class="ridge-snow" d="M700 57l20-17 22 18-12-2-8 8-10-10zM404 71l16-11 16 14-8-3-8 7-8-7zM1152 61l18-11 18 15-10-4-8 8-8-9zM318 80l12-10 13 8-8 1-6 6-6-6zM1066 72l14-12 12 6-8 2-5 6-6-6z"/>
            <path class="ridge-mid" d="M0 320v-90c120-30 200-15 300-40s170 15 280 5 180-45 300-30 180 40 290 20 180-5 270-15v150z"/>
        </svg>
    @endif
</div>
