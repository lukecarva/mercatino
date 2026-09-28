{{--
  Emoji picker colapsável — usado no CategoryResource.
  Toggle pelo botão; ao clicar num emoji dispara 'select-emoji' que o
  TextInput[icon] captura via x-on:select-emoji.window.
--}}
@php
$groups = [
    'Moda'            => ['👗','👕','👖','🧥','🥻','👔','👘','🧤','🧣','🎩','🧢','👒'],
    'Calçados'        => ['👠','👡','👢','👟','👞','🥾','🥿','🩴'],
    'Bolsas'          => ['👜','👛','👝','💼','🎒','🧳'],
    'Joias & Relógio' => ['💍','💎','📿','⌚','🏅','🥇','🪙'],
    'Beleza'          => ['💄','💋','🧴','💅','🪞','💈'],
    'Óculos'          => ['🕶️','👓','🥽'],
    'Casa & Deco'     => ['🏠','🛋️','🪴','🖼️','🕯️','🪑','🧹'],
    'Esporte'         => ['⚽','🏀','🎾','🏋️','🚴','🧘','🏊','⛷️'],
    'Crianças'        => ['🧸','🪀','🎠','👶','🍼','🎒'],
    'Eletrônicos'     => ['📱','💻','🎧','🎮','📷','⌨️','🖥️'],
    'Livros & Arte'   => ['📚','🎨','🖌️','✏️','📖','🎭'],
    'Natureza'        => ['🌸','🌺','🌿','🍃','🌲','🌊','🦋','🐱'],
    'Símbolos'        => ['⭐','🔥','❤️','✨','💫','🎯','🏷️','🎁','🎀','💝','🛍️','💰'],
    'Popular'         => ['😍','🤩','😎','🥳','💪','👍','✌️','🙌','🤝','😊'],
];
@endphp

<div x-data="{ open: false }">

    {{-- Botão toggle --}}
    <button
        type="button"
        x-on:click="open = !open"
        style="
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 600;
            font-family: system-ui, sans-serif;
            color: #6b7280;
            background: transparent;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            cursor: pointer;
            transition: color 100ms, border-color 100ms, background 100ms;
            user-select: none;
        "
        x-on:mouseenter="$el.style.color='#111827'; $el.style.borderColor='#9ca3af'; $el.style.background='#f9fafb'"
        x-on:mouseleave="$el.style.color='#6b7280'; $el.style.borderColor='#e5e7eb'; $el.style.background='transparent'"
    >
        <span style="font-size: 16px; line-height: 1">😀</span>
        <span x-text="open ? 'Fechar seletor' : 'Escolher emoji'">Escolher emoji</span>
        {{-- chevron --}}
        <svg
            x-bind:style="open ? 'transform: rotate(180deg)' : ''"
            style="width:12px; height:12px; transition: transform 200ms; flex-shrink:0"
            viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.8"
            stroke-linecap="round" stroke-linejoin="round"
        >
            <polyline points="2 4 6 8 10 4"/>
        </svg>
    </button>

    {{-- Grade de emojis (colapsável) --}}
    <div
        x-show="open"
        x-transition:enter="transition-all duration-200 ease-out"
        x-transition:enter-start="opacity-0 -translate-y-1"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition-all duration-150 ease-in"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-1"
        style="
            margin-top: 10px;
            max-height: 320px;
            overflow-y: auto;
            padding: 8px 10px 10px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fafafa;
            scrollbar-width: thin;
        "
    >
        @foreach($groups as $label => $emojis)
            <p style="
                font-size: 10px;
                font-weight: 700;
                letter-spacing: 0.12em;
                text-transform: uppercase;
                color: #9ca3af;
                margin: 12px 0 5px 1px;
                font-family: system-ui, sans-serif;
            ">{{ $label }}</p>

            <div style="display: flex; flex-wrap: wrap; gap: 2px">
                @foreach($emojis as $emoji)
                    <button
                        type="button"
                        title="{{ $emoji }}"
                        x-on:click="$dispatch('select-emoji', { emoji: '{{ $emoji }}' }); open = false"
                        style="
                            width: 38px;
                            height: 38px;
                            font-size: 21px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            background: transparent;
                            border: 1px solid transparent;
                            border-radius: 6px;
                            cursor: pointer;
                            transition: background 80ms, border-color 80ms;
                            line-height: 1;
                        "
                        x-on:mouseenter="$el.style.background='#f3f4f6'; $el.style.borderColor='#e5e7eb'"
                        x-on:mouseleave="$el.style.background='transparent'; $el.style.borderColor='transparent'"
                    >{{ $emoji }}</button>
                @endforeach
            </div>
        @endforeach
    </div>

</div>
