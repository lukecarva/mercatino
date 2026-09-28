<x-filament-panels::page>

    {{-- KPI cards --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:1rem; margin-bottom:1.5rem;">
        @foreach ($this->stats as $stat)
        <div style="background:#fff; border-radius:10px; padding:1.25rem 1rem; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid rgba(0,0,0,.06); display:flex; flex-direction:column; gap:.35rem;">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:.68rem; font-weight:600; text-transform:uppercase; letter-spacing:.05em; color:#6b7280;">
                    {{ $stat['label'] }}
                </span>
                <span style="font-size:1.1rem; line-height:1;">{{ $stat['icon'] }}</span>
            </div>
            <div style="font-size:1.4rem; font-weight:700; color:#111827; line-height:1.2;">
                {{ $stat['value'] }}
            </div>
            <div style="font-size:.72rem; color:#9ca3af;">
                {{ $stat['desc'] }}
            </div>
        </div>
        @endforeach
    </div>

    {{-- Links rápidos --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:1rem;">
        <a href="{{ route('filament.admin.resources.withdrawals.index') }}"
           style="background:#fff; border-radius:10px; padding:1.25rem; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid rgba(0,0,0,.06); display:flex; align-items:center; gap:.75rem; text-decoration:none; transition:box-shadow .15s;">
            <span style="font-size:1.5rem;">⬆</span>
            <div>
                <div style="font-weight:600; color:#111827; font-size:.875rem;">Gerenciar saques</div>
                <div style="font-size:.75rem; color:#6b7280;">Processar solicitações pendentes</div>
            </div>
        </a>

        <a href="{{ route('filament.admin.resources.orders.index') }}"
           style="background:#fff; border-radius:10px; padding:1.25rem; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid rgba(0,0,0,.06); display:flex; align-items:center; gap:.75rem; text-decoration:none;">
            <span style="font-size:1.5rem;">📦</span>
            <div>
                <div style="font-weight:600; color:#111827; font-size:.875rem;">Ver pedidos</div>
                <div style="font-size:.75rem; color:#6b7280;">Lista completa de pedidos</div>
            </div>
        </a>

        <a href="{{ route('filament.admin.resources.users.index') }}"
           style="background:#fff; border-radius:10px; padding:1.25rem; box-shadow:0 1px 3px rgba(0,0,0,.08); border:1px solid rgba(0,0,0,.06); display:flex; align-items:center; gap:.75rem; text-decoration:none;">
            <span style="font-size:1.5rem;">🏪</span>
            <div>
                <div style="font-weight:600; color:#111827; font-size:.875rem;">Vendedores</div>
                <div style="font-size:.75rem; color:#6b7280;">Ver ledger por vendedor</div>
            </div>
        </a>
    </div>

</x-filament-panels::page>
