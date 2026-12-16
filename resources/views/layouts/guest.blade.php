<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Log in') · RashTech Gadget Repair</title>
    <link rel="icon" href="{{ asset('images/rashtech-logo.jpg') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/rashtech.css') }}" rel="stylesheet">
    <link href="{{ asset('css/rashtech-ui.css') }}" rel="stylesheet">
</head>
<body>
<div class="rt-auth">
    <section class="rt-auth-side">
        <div class="rt-auth-brand">
            <img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo">
            <b>RashTech</b>
            <small>Gadget Repair</small>
        </div>
        <div class="rt-auth-body">
            <h1>@yield('headline', 'Repairs, parts and sales in one place.')</h1>
            @hasSection('side')
                @yield('side')
            @else
                <ul class="rt-auth-list">
                    <li>Track every gadget from received to completed</li>
                    <li>See low-stock parts before a repair is delayed</li>
                    <li>Record cash and GCash payments with printable receipts</li>
                </ul>
            @endif
        </div>
        <div class="rt-auth-foot">
            <hr class="rt-auth-rule">
            @foreach (\App\Models\Branch::where('is_active', true)->orderBy('name')->get() as $b)
                <div class="rt-auth-branch"><i class="bi bi-geo-alt"></i><span><b>{{ $b->name }} branch</b><span>{{ $b->city }}</span></span></div>
            @endforeach
        </div>
    </section>
    <section class="rt-auth-form flex-column">
        <div class="d-md-none text-center mb-3">
            <img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo" style="width:96px;height:96px;border-radius:50%;box-shadow:0 0 0 3px #1D4ED8,0 0 32px rgba(37,99,235,.6)">
            <div class="fw-bold mt-2" style="font-size:22px;color:#fff">RashTech</div>
            <div class="text-muted" style="font-size:14px;color:#fff">Gadget Repair</div>
        </div>
        <div class="rt-card">
            @yield('content')
        </div>
        <p class="text-muted small mt-3 mb-0">© 2024 RashTech Gadget Repair.<br>All rights reserved.</p>
    </section>
</div>
@if ($errors->any())<script type="application/json" id="rtErrors">@json($errors->getBag('default')->getMessages())</script>@endif
<div id="rtLoading" class="rt-loading" hidden aria-hidden="true"><div class="rt-spinner" role="status" aria-label="Loading"></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/rashtech.js') }}"></script>
@stack('scripts')
</body>
</html>
