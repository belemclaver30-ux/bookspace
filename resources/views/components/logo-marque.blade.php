@props(['taille' => 42])
{{-- Pictogramme BookSpace (carré orange). --}}
<div {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center rounded-xl bg-brand shadow-[0_8px_22px_rgba(252,78,0,0.35)]']) }}
     style="width: {{ $taille }}px; height: {{ $taille }}px">
    <svg width="{{ round($taille * 0.56) }}" height="{{ round($taille * 0.56) }}" fill="none" viewBox="0 0 42 42" aria-hidden="true">
        <path d="M14 28V16l14-4v12" stroke="white" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
        <circle cx="11" cy="28" r="3" fill="white" />
        <circle cx="25" cy="24" r="3" fill="white" />
        <rect x="26" y="18" width="10" height="8" rx="2" stroke="white" stroke-width="2.2" fill="none" />
    </svg>
</div>
