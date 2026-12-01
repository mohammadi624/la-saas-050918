@php
    $flashItems = [];
    foreach ([
        'ok'      => ['ok',   'موفق'],
        'success' => ['ok',   'موفق'],
        'status'  => ['ok',   'اعلان'],
        'info'    => ['info', 'اطلاعات'],
        'warning' => ['warn', 'هشدار'],
        'warn'    => ['warn', 'هشدار'],
        'error'   => ['no',   'خطا'],
        'no'      => ['no',   'خطا'],
    ] as $sKey => [$aType, $aLabel]) {
        if (session()->has($sKey) && filled(session($sKey))) {
            $flashItems[] = [
                'type'  => $aType,
                'label' => $aLabel,
                'text'  => (string) session($sKey),
            ];
        }
    }
    $validationErrors = (isset($errors) && $errors->any()) ? $errors->all() : [];
@endphp

@foreach($flashItems as $fi)
    <div class="alert {{ $fi['type'] }}" role="alert" data-sazeh-flash="{{ $fi['type'] }}">
        <span class="alert-ic" aria-hidden="true">
            @if($fi['type'] === 'ok')
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
            @elseif($fi['type'] === 'warn')
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            @elseif($fi['type'] === 'info')
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            @else
                <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
            @endif
        </span>
        <div class="alert-body">
            <div class="alert-msg">{{ $fi['text'] }}</div>
        </div>
        <button type="button" class="alert-close" aria-label="بستن پیام" onclick="this.closest('.alert').remove()">×</button>
    </div>
@endforeach

@if(!empty($validationErrors))
    <div class="alert no" role="alert" data-sazeh-flash="no">
        <span class="alert-ic" aria-hidden="true">
            <svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>
        </span>
        <div class="alert-body">
            @if(count($validationErrors) === 1)
                <div class="alert-msg">{{ $validationErrors[0] }}</div>
            @else
                <div class="alert-title">لطفاً موارد زیر را بررسی کنید:</div>
                <ul class="alert-list">
                    @foreach($validationErrors as $ve)
                        <li>{{ $ve }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <button type="button" class="alert-close" aria-label="بستن پیام" onclick="this.closest('.alert').remove()">×</button>
    </div>
@endif
