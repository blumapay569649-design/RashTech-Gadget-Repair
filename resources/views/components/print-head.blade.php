{{-- Letterhead used on print previews --}}
@props(['title' => null])
<div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
    <div class="d-flex gap-2 align-items-center">
        <img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo" style="width:44px;height:44px;border-radius:50%;object-fit:cover">
        <div class="lh-sm"><b>RashTech Gadget Repair</b><div class="small text-muted">{{ \App\Models\Branch::orderBy('name')->pluck('name')->join(' · ') }}, Davao City</div></div>
    </div>
    <div class="text-end small text-muted">Printed<br><b class="text-dark">{{ now()->format('M j, Y') }}</b></div>
</div>
