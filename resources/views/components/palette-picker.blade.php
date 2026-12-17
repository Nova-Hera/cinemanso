@php($imperial = \App\Support\Frontend::emperor())
<form method="POST" action="{{ route('interface.switch') }}" class="palette-picker" aria-label="Cores da GPC"
      onsubmit="this.elements.return_to.value = location.pathname + location.search + location.hash">
    @csrf
    <input type="hidden" name="mode" value="gpc">
    <input type="hidden" name="return_to" value="{{ request()->getRequestUri() }}">
    <span class="palette-label">Tema da GPC</span>
    <div class="palette-options">
        <button type="submit" name="palette" value="cinema" aria-pressed="{{ $imperial ? 'false' : 'true' }}" @disabled(!$imperial)>
            <span class="palette-swatches" aria-hidden="true"><i></i><i></i><i></i></span>
            Cinema
        </button>
        <button type="submit" name="palette" value="emperor" aria-pressed="{{ $imperial ? 'true' : 'false' }}" @disabled($imperial)>
            <svg viewBox="0 0 32 26" width="25" height="23" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round">
                <path d="M4 8l7 5 5-10 5 10 7-5-3.5 12h-17z" fill="#103c2d"/>
                <path d="M8 23h16M13.5 14.5 16 11l2.5 3.5L16 18z"/>
                <g fill="currentColor"><circle cx="4" cy="7" r="1.2"/><circle cx="28" cy="7" r="1.2"/><circle cx="16" cy="3" r="1.2"/></g>
            </svg>
            Imperador
        </button>
    </div>
</form>
