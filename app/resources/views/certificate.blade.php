@php
    // Shriftda yo'q harf (masalan, kirillcha қ, ғ, ҳ) bo'lsa, matn to'liq DejaVu bilan yoziladi.
    $clean = fn (string $text) => strtr($text, ['ʻ' => '‘', 'ʼ' => '’']);
    $font = fn (string $text, string $family) => preg_match('/[^\x{20}-\x{17F}\x{400}-\x{45F}\x{490}\x{491}\x{2010}-\x{2026}]/u', $text) ? 'DejaVu Sans' : $family;
    $size = fn (string $text, array $steps) => collect($steps)->first(fn ($pt, $max) => mb_strlen($text) <= $max) ?? last($steps);
    $name = $clean(Str::limit($certificate->name, 90));
    $title = $clean(Str::limit($course, 140));
    $teacher = $clean(Str::limit($teacher, 60));
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @font-face { font-family: Golos; src: url('{{ $assets }}/golos.ttf'); }
        @font-face { font-family: GolosBold; src: url('{{ $assets }}/golos-bold.ttf'); }
        @font-face { font-family: Tektur; src: url('{{ $assets }}/tektur.ttf'); }
        @page { margin: 0; }
        body { margin: 0; font-family: Golos; color: #0d1a3a; }
        div, img { position: absolute; }
        .label { font-size: 10pt; color: #4b5a7d; }
        .value { font-size: 12pt; margin-top: 1mm; }
    </style>
</head>
<body>
    <img src="{{ $assets }}/background.jpg" style="left: 0; top: 0; width: 297mm; height: 209.8mm">
    <div style="left: 128mm; top: 18mm; font: 17pt Tektur; color: #2450e6">{{ __('site.brand') }}</div>
    <div style="left: 108mm; top: 44mm; font: 40pt Tektur; color: #2450e6">{{ __('site.certificate.title') }}</div>
    <div style="left: 108mm; top: 75mm; width: 172mm">
        <p style="margin: 0; line-height: 1.1; font-family: '{{ $font($name, 'GolosBold') }}'; font-size: {{ $size($name, [24 => 30, 34 => 23, 90 => 17]) }}pt">{{ $name }}</p>
        <p style="margin: 9mm 0 0; font-size: 13pt; color: #4b5a7d">{{ __('site.certificate.text') }}</p>
        <p style="margin: 3mm 0 0; line-height: 1.2; font-family: '{{ $font($title, 'GolosBold') }}'; font-size: {{ $size($title, [40 => 20, 70 => 17, 140 => 14]) }}pt">{{ $title }}</p>
        @if ($certificate->score !== null)
            <p style="margin: 5mm 0 0; font-size: 13pt; color: #4b5a7d">{{ __('site.certificate.score', ['n' => $certificate->score]) }}</p>
        @endif
    </div>
    <div style="left: 108mm; top: 174mm; width: 40mm"><span class="label">{{ __('site.certificate.date') }}</span><br><span class="value">{{ $certificate->issued_at->format('d.m.Y') }}</span></div>
    <div style="left: 150mm; top: 174mm; width: 60mm"><span class="label">{{ __('site.certificate.number') }}</span><br><span class="value">{{ $certificate->number }}</span></div>
    <div style="left: 214mm; top: 174mm; width: 68mm"><span class="label">{{ __('site.certificate.teacher') }}</span><br><span class="value" style="font-family: '{{ $font($teacher, 'Golos') }}'">{{ $teacher }}</span></div>
</body>
</html>
