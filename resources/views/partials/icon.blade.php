{{--
    LIBRERÍA DE ICONOS SVG — Dungeons for Dummies
    Iconos PROPIOS en estilo grabado (viewBox 32): siluetas macizas (.f) con detalles en hueco (.d, .c) y trazos (.t).
    Los pocos que no se usan en ninguna vista (search, info, alert…) conservan el trazo de Lucide (ISC).
    Uso:  @include('partials.icon', ['name' => 'sword'])
          @include('partials.icon', ['name' => 'sword', 'class' => 'icon-lg'])

    Iconos disponibles:
    home, sword, swords, scroll, skull, user, feed, logout, eye, edit, trash,
    plus, heart, comment, shield, dice, dragon, coins, chevron-left,
    chevron-right, book, flame, star, helmet, potion, bow, settings, lock,
    arrow-left, x, check, image, map, more, login,
    timer, trophy, share, sparkles, wand, alert, info, copy, crown, hourglass, target,
    bolt, backpack, search, calendar, clock, arrow-right, refresh, check-circle,
    x-circle, lightbulb, download, camera, moon, chevron-down, filter, sort, users,
    tag, gem, speed, brain, mouth
--}}
@php $cls = $class ?? ''; @endphp

@switch($name)
    @case('home')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 3 2.5 14.5H6V28h20V14.5h3.5z"/><path class="f" d="M22 6V3.5h3.2v5.4z"/><path class="c" d="M12.5 28v-8a3.5 3.5 0 0 1 7 0v8z"/><path class="d" d="M6 14.5l10-8.5 10 8.5"/><path class="d" d="M8.8 18.5h2.4 M20.8 18.5h2.4"/></svg>
        @break
    @case('sword')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><g transform="rotate(45 16 16) translate(16 16) scale(.94) translate(-16 -16)"><path class="f" d="M16 1.5 19.2 6.5V20.5H12.8V6.5z"/><path class="d" d="M16 5v14.5"/><rect class="f" x="7" y="20.5" width="18" height="3" rx="1.5"/><rect class="f" x="14.4" y="23.5" width="3.2" height="5.2" rx="0.6"/><circle class="f" cx="16" cy="30" r="1.9"/><path class="d" d="M14.7 25.3h2.6 M14.7 27.2h2.6"/></g></svg>
        @break
    @case('swords')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><g transform="rotate(42 16 16) translate(16 16) scale(.9) translate(-16 -16)"><path class="f" d="M16 1.2 19.6 6.4V21H12.4V6.4z"/><rect class="f" x="6.5" y="21" width="19" height="3.4" rx="1.7"/><rect class="f" x="14.3" y="24" width="3.4" height="5" rx="0.6"/><circle class="f" cx="16" cy="30.4" r="1.8"/></g><g transform="rotate(-42 16 16) translate(16 16) scale(.9) translate(-16 -16)"><path class="f" d="M16 1.2 19.6 6.4V21H12.4V6.4z"/><rect class="f" x="6.5" y="21" width="19" height="3.4" rx="1.7"/><rect class="f" x="14.3" y="24" width="3.4" height="5" rx="0.6"/><circle class="f" cx="16" cy="30.4" r="1.8"/></g></svg>
        @break
    @case('scroll')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><rect class="f" x="8" y="6.5" width="16" height="19" rx="0"/><rect class="f" x="4.5" y="3" width="23" height="5" rx="2.5"/><rect class="f" x="4.5" y="24" width="23" height="5" rx="2.5"/><path class="d" d="M11.5 12h9 M11.5 15.5h9 M11.5 19h5.5"/><path class="d" d="M7.5 5.5h17 M7.5 26.5h17"/></svg>
        @break
    @case('skull')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 2.5C9.3 2.5 4.8 7 4.8 13c0 3.8 1.8 6.3 4.2 7.8V25a2.2 2.2 0 0 0 2.2 2.2h9.6A2.2 2.2 0 0 0 23 25v-4.2c2.4-1.5 4.2-4 4.2-7.8 0-6-4.5-10.5-11.2-10.5z"/><circle class="c" cx="11.4" cy="14" r="3.1"/><circle class="c" cx="20.6" cy="14" r="3.1"/><path class="c" d="M16 17.3l-1.9 3.7h3.8z"/><path class="d" d="M12.2 23.5v3.6 M16 23.5v3.6 M19.8 23.5v3.6"/></svg>
        @break
    @case('user')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 2.8c-5.2 0-8.2 3.6-8.2 8 0 2 .8 3.7 2 5.1L7.3 19.5C5.8 21.7 5 24 5 28.6h22c0-4.6-.8-6.9-2.3-9.1l-2.5-3.6c1.2-1.4 2-3.1 2-5.1 0-4.4-3-8-8.2-8z"/><path class="c" d="M16 8c-2.7 0-4.4 1.8-4.4 4.2 0 2.8 1.7 5.2 4.4 6.2 2.7-1 4.4-3.4 4.4-6.2C20.4 9.8 18.7 8 16 8z"/><path class="d" d="M9 24.5c2.2-1 4.4-1.5 7-1.5s4.8.5 7 1.5"/></svg>
        @break
    @case('feed')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M7.5 11h14.5v13.5a3.3 3.3 0 0 1-3.3 3.3H10.8a3.3 3.3 0 0 1-3.3-3.3z"/><path class="f" d="M6 11a3.4 3.4 0 0 1 3.5-3.6 3.8 3.8 0 0 1 6.3-1 3.4 3.4 0 0 1 5.4 1.2A3 3 0 0 1 23 11z"/><path class="t" d="M22 14.5h2.4a3.6 3.6 0 0 1 0 7.2H22" stroke-width="2.6"/><path class="d" d="M11.5 15v9.5 M14.7 15v9.5 M17.9 15v9.5"/></svg>
        @break
    @case('logout')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M13 5H7.5A2.5 2.5 0 0 0 5 7.5v17A2.5 2.5 0 0 0 7.5 27H13" stroke-width="2.6"/><path class="t" d="M12 16h16 M22.5 10.5 28 16l-5.5 5.5" stroke-width="2.6"/></svg>
        @break
    @case('eye')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M1.8 16C6 9.6 10.6 6.8 16 6.8S26 9.6 30.2 16C26 22.4 21.4 25.2 16 25.2S6 22.4 1.8 16z"/><circle class="c" cx="16" cy="16" r="6.2"/><circle class="f" cx="16" cy="16" r="3.3"/><circle class="c" cx="17.3" cy="14.7" r="1.1"/></svg>
        @break
    @case('edit')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><g transform="rotate(40 16 16) translate(16 16) scale(.98) translate(-16 -16)"><path class="f" d="M16 1.5c5.6 4.2 7.6 9.6 6 16-1 3.8-3.2 7-6 10-2.8-3-5-6.2-6-10-1.6-6.4.4-11.8 6-16z"/><path class="d" d="M16 4v25"/><path class="d" d="M16 9l3.6-2.4 M16 13.5l5-3 M16 18l4.8-2.8 M16 9l-3.6-2.4 M16 13.5l-5-3 M16 18l-4.8-2.8"/><path class="t" d="M16 27.5v3.2" stroke-width="2"/></g></svg>
        @break
    @case('trash')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M12.4 6.2V4.6A1.6 1.6 0 0 1 14 3h4a1.6 1.6 0 0 1 1.6 1.6v1.6" stroke-width="2.4"/><rect class="f" x="4.5" y="6" width="23" height="3.4" rx="1.7"/><path class="f" d="M7.5 11h17l-1.3 15.9a2.2 2.2 0 0 1-2.2 2H11a2.2 2.2 0 0 1-2.2-2z"/><path class="d" d="M13 14.5v11 M16 14.5v11 M19 14.5v11"/></svg>
        @break
    @case('plus')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M13.6 4h4.8v9.6H28v4.8h-9.6V28h-4.8v-9.6H4v-4.8h9.6z"/></svg>
        @break
    @case('heart')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 28.5C6.2 21.6 2.5 16.2 2.5 11.4a6.6 6.6 0 0 1 13.5-1.9 6.6 6.6 0 0 1 13.5 1.9c0 4.8-3.7 10.2-13.5 17.1z"/><path class="d" d="M7 10.4a3.7 3.7 0 0 1 3.1-2.5"/></svg>
        @break
    @case('comment')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M5 4.5h22a2.5 2.5 0 0 1 2.5 2.5v14a2.5 2.5 0 0 1-2.5 2.5H15.5L9 29.2v-5.7H5A2.5 2.5 0 0 1 2.5 21V7A2.5 2.5 0 0 1 5 4.5z"/><path class="d" d="M8 11h16 M8 15.5h10"/></svg>
        @break
    @case('shield')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 2.2 4.5 6.4v8.4c0 7.6 4.9 12.7 11.5 15 6.6-2.3 11.5-7.4 11.5-15V6.4z"/><path class="d" d="M8.2 8.4 16 5.6l7.8 2.8v6.4c0 5.3-3.3 9.2-7.8 11.2-4.5-2-7.8-5.9-7.8-11.2z"/><path class="d" d="M16 5.6v20.4 M8.2 13.5h15.6"/></svg>
        @break
    @case('dice')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 1.8 28.5 9v14.2L16 30.2 3.5 23.2V9z"/><path class="d" d="M16 8.5 9 21h14z M16 8.5V1.8 M9 21 3.5 23.2 M23 21l5.5 2.2 M16 30.2V21 M3.5 9 9 21 M28.5 9 23 21 M3.5 9 16 8.5 28.5 9"/></svg>
        @break
    @case('dragon')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24"><path d="M16 3l4 2-2 3 3 2-4 2 1 4-4-2-2 4-2-4-4 2 1-4-4-2 3-2-2-3 4-2 3 3z"/><circle cx="12" cy="11" r="1.5"/></svg>
        @break
    @case('coins')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M4.5 21.4v3.2c0 2.4 5 4.2 11.5 4.2s11.5-1.8 11.5-4.2v-3.2c0 2.4-5 4.2-11.5 4.2S4.5 23.8 4.5 21.4z"/><path class="f" d="M4.5 15.6v3.2c0 2.4 5 4.2 11.5 4.2s11.5-1.8 11.5-4.2v-3.2c0 2.4-5 4.2-11.5 4.2S4.5 18 4.5 15.6z"/><path class="f" d="M4.5 10.8v4.2c0 2.4 5 4.2 11.5 4.2s11.5-1.8 11.5-4.2v-4.2z"/><ellipse class="f" cx="16" cy="10.8" rx="11.5" ry="4.8"/><ellipse class="c" cx="16" cy="10.8" rx="7.6" ry="2.7"/><path class="d" d="M13.4 10.6h5.2 M16 8.4v4.4"/></svg>
        @break
    @case('chevron-left')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M20.5 5.5 10 16l10.5 10.5" stroke-width="3.4"/></svg>
        @break
    @case('chevron-right')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M11.5 5.5 22 16 11.5 26.5" stroke-width="3.4"/></svg>
        @break
    @case('book')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M15.2 7.2C12 5 8 4.4 3 5.4V25c5-1 9-.4 12.2 1.8z"/><path class="f" d="M16.8 7.2C20 5 24 4.4 29 5.4V25c-5-1-9-.4-12.2 1.8z"/><path class="d" d="M16 7.4V27 M6 10c2.5-.3 5 0 7 1 M6 14c2.5-.3 5 0 7 1 M6 18c2.5-.3 5 0 7 1 M19 11c2-1 4.5-1.3 7-1 M19 15c2-1 4.5-1.3 7-1 M19 19c2-1 4.5-1.3 7-1"/></svg>
        @break
    @case('flame')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 2.2c.8 5.2 8.2 8.2 8.2 16.2A8.2 8.2 0 0 1 16 27a8.2 8.2 0 0 1-8.2-8.6c0-3.4 1.6-5.2 3.2-6.8.2 2 1.2 3 2.4 3.6C12.8 11 13.4 6.4 16 2.2z"/><path class="c" d="M16 27a4 4 0 0 1-4-4.2c0-2.6 2.2-3.8 4-6.4 1.8 2.6 4 3.8 4 6.4a4 4 0 0 1-4 4.2z"/></svg>
        @break
    @case('star')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 2l4.1 8.6 9.4 1.2-6.9 6.5 1.8 9.3L16 22.9 7.6 27.6l1.8-9.3L2.5 11.8l9.4-1.2z"/><path class="d" d="M16 2v14.5 M2.5 11.8l13.5 4.7 13.5-4.7 M7.6 27.6l8.4-11.1 8.4 11.1"/></svg>
        @break
    @case('helmet')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 2.8C9.6 2.8 5.5 7.8 5.5 14.4V19l3.2 3.2V28h14.6v-5.8l3.2-3.2v-4.6c0-6.6-4.1-11.6-10.5-11.6z"/><rect class="c" x="7.6" y="12.2" width="16.8" height="3.4" rx="1.7"/><path class="d" d="M16 2.8V11.6 M16 17.6V28 M10.4 21.5h2.2 M19.4 21.5h2.2 M10.4 24.4h2.2 M19.4 24.4h2.2"/></svg>
        @break
    @case('potion')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2v6a2 2 0 0 0 .245.96l5.51 10.08A2 2 0 0 1 18 22H6a2 2 0 0 1-1.755-2.96l5.51-10.08A2 2 0 0 0 10 8V2" /><path d="M6.453 15h11.094" /><path d="M8.5 2h7" /></svg>
        @break
    @case('settings')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" /><circle cx="12" cy="12" r="3" /></svg>
        @break
    @case('lock')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M10.4 14V10a5.6 5.6 0 0 1 11.2 0v4" stroke-width="3.2"/><rect class="f" x="6" y="13.5" width="20" height="14.5" rx="3"/><circle class="c" cx="16" cy="19.8" r="2.7"/><path class="c" d="M14.6 21.6h2.8l.9 4.4h-4.6z"/></svg>
        @break
    @case('arrow-left')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M27 16H5 M13 7.5 4.5 16l8.5 8.5" stroke-width="2.8"/></svg>
        @break
    @case('x')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><g transform="rotate(45 16 16) translate(16 16) scale(.92) translate(-16 -16)"><path class="f" d="M13.6 4h4.8v9.6H28v4.8h-9.6V28h-4.8v-9.6H4v-4.8h9.6z"/></g></svg>
        @break
    @case('check')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M3.8 16.6l3.5-3.3 5.6 5.4L24.6 5.2l3.7 3L13 26.8z"/></svg>
        @break
    @case('image')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><rect class="f" x="3" y="5" width="26" height="22" rx="3"/><circle class="c" cx="22.2" cy="12" r="3"/><path class="c" d="M5 26l8-10 5.5 6.5 3.5-4 6.5 7.5z"/></svg>
        @break
    @case('map')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M2.5 7.5 11 4.5l10 3 8.5-3v20.5l-8.5 3-10-3-8.5 3z"/><path class="d" d="M11 4.5v20 M21 7.5v20"/><circle class="c" cx="16" cy="13" r="2.6"/></svg>
        @break
    @case('more')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><circle class="f" cx="5.5" cy="16" r="3"/><circle class="f" cx="16" cy="16" r="3"/><circle class="f" cx="26.5" cy="16" r="3"/></svg>
        @break
    @case('login')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M19 5h5.5A2.5 2.5 0 0 1 27 7.5v17a2.5 2.5 0 0 1-2.5 2.5H19" stroke-width="2.6"/><path class="t" d="M4 16h16 M14.5 10.5 20 16l-5.5 5.5" stroke-width="2.6"/></svg>
        @break
    @case('timer')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M16 9.5a10.5 10.5 0 1 0 .01 0z" stroke-width="2.6"/><path class="t" d="M16 18v-6.5" stroke-width="2.8"/><path class="t" d="M12 3.5h8 M16 3.5v3.5 M26 8l2-2" stroke-width="2.6"/><circle class="f" cx="16" cy="18" r="2.2"/></svg>
        @break
    @case('trophy')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M8.5 3.5h15v8.5a7.5 7.5 0 0 1-15 0z"/><path class="t" d="M8.5 6.5H4.5v2.5a5 5 0 0 0 5 5 M23.5 6.5h4v2.5a5 5 0 0 1-5 5" stroke-width="2.4"/><rect class="f" x="13.8" y="19" width="4.4" height="5.2" rx="0"/><rect class="f" x="9" y="24.2" width="14" height="4.2" rx="1.6"/><path class="c" d="M16 6.6l1.4 3 3.2.4-2.4 2.2.7 3.1-2.9-1.6-2.9 1.6.7-3.1-2.4-2.2 3.2-.4z"/></svg>
        @break
    @case('share')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M11.3 14.2 20.7 8.8 M11.3 17.8l9.4 5.4" stroke-width="2.2"/><circle class="f" cx="24.5" cy="7" r="3.7"/><circle class="f" cx="7.5" cy="16" r="3.7"/><circle class="f" cx="24.5" cy="25" r="3.7"/></svg>
        @break
    @case('sparkles')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M13 2.5c.9 6.6 3.4 9.1 10 10-6.6.9-9.1 3.4-10 10-.9-6.6-3.4-9.1-10-10 6.6-.9 9.1-3.4 10-10z"/><path class="f" d="M26 19.6c.5 3.6 1.9 5 5.4 5.4-3.5.4-4.9 1.8-5.4 5.4-.5-3.6-1.9-5-5.4-5.4 3.5-.4 4.9-1.8 5.4-5.4z"/><circle class="f" cx="6" cy="27" r="1.5"/></svg>
        @break
    @case('wand')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.64 3.64-1.28-1.28a1.21 1.21 0 0 0-1.72 0L2.36 18.64a1.21 1.21 0 0 0 0 1.72l1.28 1.28a1.2 1.2 0 0 0 1.72 0L21.64 5.36a1.2 1.2 0 0 0 0-1.72" /><path d="m14 7 3 3" /><path d="M5 6v4" /><path d="M19 14v4" /><path d="M10 2v2" /><path d="M7 8H3" /><path d="M21 16h-4" /><path d="M11 3H9" /></svg>
        @break
    @case('alert')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3" /><path d="M12 9v4" /><path d="M12 17h.01" /></svg>
        @break
    @case('info')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="M12 16v-4" /><path d="M12 8h.01" /></svg>
        @break
    @case('copy')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2" /><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" /></svg>
        @break
    @case('crown')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z" /><path d="M5 21h14" /></svg>
        @break
    @case('hourglass')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 22h14" /><path d="M5 2h14" /><path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22" /><path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2" /></svg>
        @break
    @case('target')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M15 7a10 10 0 1 0 10 10" stroke-width="2.4"/><path class="t" d="M15 11.8a5.2 5.2 0 1 0 5.2 5.2" stroke-width="2.4"/><circle class="f" cx="15" cy="17" r="2.1"/><path class="t" d="M16.5 15.5 27.5 4.5" stroke-width="2.4"/><path class="f" d="M23.6 3.6l4.7-1.2 1.2 4.7-2.3-1.7-2.1 2.1-1.5-1.5 2.1-2.1z"/></svg>
        @break
    @case('bolt')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M18.8 1.8 5.5 18.4h8.4l-2 11.8 14.6-18.2h-8.9z"/></svg>
        @break
    @case('backpack')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10a4 4 0 0 1 4-4h8a4 4 0 0 1 4 4v10a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z" /><path d="M8 10h8" /><path d="M8 18h8" /><path d="M8 22v-6a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v6" /><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2" /></svg>
        @break
    @case('search')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
        @break
    @case('calendar')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M5 6h22a2.5 2.5 0 0 1 2.5 2.5v17A2.5 2.5 0 0 1 27 28H5a2.5 2.5 0 0 1-2.5-2.5v-17A2.5 2.5 0 0 1 5 6z"/><rect class="f" x="9" y="2.5" width="3" height="6.5" rx="1.5"/><rect class="f" x="20" y="2.5" width="3" height="6.5" rx="1.5"/><rect class="c" x="2.5" y="11.5" width="27" height="1.4" rx="0"/><rect class="c" x="7.5" y="15.5" width="4.2" height="3.6" rx="0.6"/><rect class="c" x="13.9" y="15.5" width="4.2" height="3.6" rx="0.6"/><rect class="c" x="20.3" y="15.5" width="4.2" height="3.6" rx="0.6"/><rect class="c" x="7.5" y="21.4" width="4.2" height="3.6" rx="0.6"/><rect class="c" x="13.9" y="21.4" width="4.2" height="3.6" rx="0.6"/></svg>
        @break
    @case('clock')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" /></svg>
        @break
    @case('arrow-right')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="t" d="M5 16h22 M19 7.5l8.5 8.5-8.5 8.5" stroke-width="2.8"/></svg>
        @break
    @case('refresh')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8" /><path d="M21 3v5h-5" /><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16" /><path d="M8 16H3v5" /></svg>
        @break
    @case('check-circle')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="m9 12 2 2 4-4" /></svg>
        @break
    @case('x-circle')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" /></svg>
        @break
    @case('lightbulb')
        <svg class="icon {{ $cls }}" viewBox="0 0 32 32" aria-hidden="true"><path class="f" d="M16 2.5a9.5 9.5 0 0 0-5.7 17.1c.9.7 1.4 1.5 1.4 2.5V23h8.6v-.9c0-1 .5-1.8 1.4-2.5A9.5 9.5 0 0 0 16 2.5z"/><rect class="f" x="11.7" y="24.5" width="8.6" height="2.4" rx="1.2"/><rect class="f" x="13.2" y="28" width="5.6" height="2" rx="1"/><path class="d" d="M13.4 15l2.6 3 2.6-3 M16 18v4.5"/></svg>
        @break
    @case('download')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="7 10 12 15 17 10" /><line x1="12" x2="12" y1="15" y2="3" /></svg>
        @break
    @case('camera')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z" /><circle cx="12" cy="13" r="3" /></svg>
        @break
    @case('moon')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" /></svg>
        @break
    @case('chevron-down')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
        @break
    @case('filter')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" /></svg>
        @break
    @case('sort')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="m21 16-4 4-4-4" /><path d="M17 20V4" /><path d="m3 8 4-4 4 4" /><path d="M7 4v16" /></svg>
        @break
    @case('users')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" /></svg>
        @break
    @case('tag')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z" /><circle cx="7.5" cy="7.5" r=".5" fill="currentColor" /></svg>
        @break
    @case('gem')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12l4 6-10 13L2 9Z" /><path d="M11 3 8 9l4 13 4-13-3-6" /><path d="M2 9h20" /></svg>
        @break
    @case('speed')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 14 4-4" /><path d="M3.34 19a10 10 0 1 1 17.32 0" /></svg>
        @break
    @case('brain')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5a3 3 0 1 0-5.997.125 4 4 0 0 0-2.526 5.77 4 4 0 0 0 .556 6.588A4 4 0 1 0 12 18Z" /><path d="M12 5a3 3 0 1 1 5.997.125 4 4 0 0 1 2.526 5.77 4 4 0 0 1-.556 6.588A4 4 0 1 1 12 18Z" /><path d="M15 13a4.5 4.5 0 0 1-3-4 4.5 4.5 0 0 1-3 4" /><path d="M17.599 6.5a3 3 0 0 0 .399-1.375" /><path d="M6.003 5.125A3 3 0 0 0 6.401 6.5" /><path d="M3.477 10.896a4 4 0 0 1 .585-.396" /><path d="M19.938 10.5a4 4 0 0 1 .585.396" /><path d="M6 18a4 4 0 0 1-1.967-.516" /><path d="M19.967 17.484A4 4 0 0 1 18 18" /></svg>
        @break
    @case('mouth')
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12c3 6 15 6 18 0z"/><path d="M7 14l1 2M11 15l.5 2M15 15l.5 2"/></svg>
        @break
    @default
        <svg class="icon {{ $cls }}" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/></svg>
@endswitch