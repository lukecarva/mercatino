<x-filament-panels::page>

@php $section = 'background:#fff;border-radius:10px;padding:1.5rem;box-shadow:0 1px 3px rgba(0,0,0,.08);border:1px solid rgba(0,0,0,.06);margin-bottom:1.25rem;'; @endphp
@php $label   = 'display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:.35rem;'; @endphp
@php $input   = 'width:100%;padding:.5rem .75rem;border:1px solid #d1d5db;border-radius:6px;font-size:.875rem;color:#111827;box-sizing:border-box;'; @endphp
@php $h3      = 'font-size:1rem;font-weight:700;color:#111827;margin:0 0 1rem;padding-bottom:.5rem;border-bottom:1px solid #f3f4f6;'; @endphp
@php $grid2   = 'display:grid;grid-template-columns:1fr 1fr;gap:1rem;'; @endphp

<form wire:submit.prevent="save">

    {{-- Identidade --}}
    <div style="{{ $section }}">
        <h3 style="{{ $h3 }}">🎨 Identidade</h3>
        <div style="{{ $grid2 }}">
            <div>
                <label style="{{ $label }}">Nome do marketplace</label>
                <input wire:model="app_name" type="text" style="{{ $input }}" placeholder="Marketplace">
            </div>
            <div>
                <label style="{{ $label }}">Tagline / slogan</label>
                <input wire:model="app_tagline" type="text" style="{{ $input }}" placeholder="Moda circular, estilo único">
            </div>
            <div style="grid-column:1/-1;">
                <label style="{{ $label }}">URL do logo</label>
                <input wire:model="app_logo" type="url" style="{{ $input }}" placeholder="https://...">
            </div>
        </div>
    </div>

    {{-- Plataforma --}}
    <div style="{{ $section }}">
        <h3 style="{{ $h3 }}">⚙️ Plataforma</h3>
        <div style="max-width:320px;">
            <label style="{{ $label }}">Prazo de liberação de saldo (dias após entrega confirmada)</label>
            <input wire:model="payout_release_days" type="number" min="1" style="{{ $input }}" placeholder="7">
        </div>
    </div>

    {{-- Save --}}
    <div style="display:flex;justify-content:flex-end;">
        <button type="submit"
                style="background:#E2402A;color:#fff;border:none;padding:.6rem 1.5rem;border-radius:6px;font-weight:600;font-size:.875rem;cursor:pointer;">
            <span wire:loading.remove>Salvar configurações</span>
            <span wire:loading>Salvando…</span>
        </button>
    </div>

</form>

</x-filament-panels::page>
