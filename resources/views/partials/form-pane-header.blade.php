{{-- Header tiap langkah form pendataan bertahap. Membutuhkan $langkahForm, $nomorLangkah, dan $kunci. --}}
@php
    [$judulLangkah, $ikonLangkah, $deskripsiLangkah] = $langkahForm[$kunci];
@endphp
<div class="pane-header">
    <span class="pane-icon"><i class="bi {{ $ikonLangkah }}" aria-hidden="true"></i></span>
    <div>
        <p class="pane-step">Langkah {{ $nomorLangkah[$kunci] + 1 }} dari {{ count($langkahForm) }}</p>
        <h2>{{ $judulLangkah }}</h2>
        <p>{{ $deskripsiLangkah }}</p>
    </div>
</div>
