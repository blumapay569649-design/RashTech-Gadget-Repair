@extends('layouts.app')
@section('title', 'New repair')
@section('own-errors', '1')
@section('content')
    @php $owner = auth()->user()->isOwner(); @endphp
    <div class="rt-head">
        <div class="d-flex gap-3 align-items-center">
            <a href="{{ $preselected && ! $booking ? route('customers.index', ['c' => $preselected]) : route('repairs.index') }}" class="btn btn-light rt-back" id="backBtn" aria-label="Back"><i class="bi bi-arrow-left"></i></a>
            <div><h1>New repair record</h1><p id="stepText">Step 1 of 3 · Customer</p></div>
        </div>
    </div>

    <section class="rt-card rt-card-pad">
        <ol class="rt-flow" aria-label="Progress" id="stepBar">
            @foreach (['Customer', 'Gadgets & problems', 'Service & handling'] as $i => $label)
                <li><button type="button" class="d-flex align-items-center gap-2 border-0 bg-transparent p-0 text-start" data-go="{{ $i + 1 }}"><span class="rt-flow-dot">{{ $i + 1 }}</span><span class="rt-flow-text"><small>Step {{ $i + 1 }}</small><b>{{ $label }}</b></span></button></li>
            @endforeach
        </ol>
    </section>

    @if ($booking)<div class="rt-alert rt-alert-info">From booking <b>{{ $booking->booking_no }}</b> by {{ $booking->customer->full_name }}.</div>@endif

    <form method="POST" action="{{ route('repairs.store') }}" id="repairForm">
        @csrf
        <input type="hidden" name="booking_id" value="{{ $booking?->id }}">
        <input type="hidden" name="customer_mode" id="customerMode" value="{{ old('customer_mode', 'existing') }}">
        <input type="hidden" name="customer_id" id="customerId" value="{{ old('customer_id', $preselected) }}">
        <div class="row g-3 align-items-start">
            <div class="col-lg-8 d-flex flex-column gap-3">
                {{-- STEP 1 --}}
                <section class="rt-card rt-card-pad step" data-step="1">
                    <h2 class="rt-card-title mb-3">Who is the customer?</h2>
                    <div id="custCard" class="d-flex gap-3 align-items-center p-3 rounded-3 mb-2" style="background:#EFF6FF;border:1px solid #BFDBFE" hidden>
                        <span class="rt-avatar" id="ccIni"></span>
                        <div class="flex-grow-1"><b id="ccName"></b> <span class="pill pill-blue ms-1" id="ccTag"></span><div class="small text-muted" id="ccContact"></div><div class="small text-muted" id="ccSub"></div></div>
                        <button type="button" class="btn-icon" id="removeCustomer" aria-label="Cancel selected customer" title="Cancel selected customer"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <div id="picker">
                        <div class="d-flex gap-2 mb-3" aria-label="Customer type">
                            <button type="button" class="btn flex-fill rt-seg" data-mode="existing">Existing customer</button>
                            <button type="button" class="btn flex-fill rt-seg" data-mode="new">New customer</button>
                        </div>
                        <div id="existingBox">
                            <label class="form-label">Search customer:</label>
                            <label class="rt-search w-100"><i class="bi bi-search"></i><input type="text" id="custSearch" class="form-control" placeholder="Type a last name, first name or number" data-autosubmit="false"><button type="button" class="rt-clear" aria-label="Clear search"><i class="bi bi-x-lg"></i></button></label>
                            <div class="small text-muted my-2" id="matchText"></div>
                            <ul class="list-unstyled border rounded-3 m-0 rt-cust-list" id="custList" aria-label="Customers"></ul>
                        </div>
                        <div id="newBox" class="row g-3" hidden>
                            <div class="col-md-6"><label class="form-label">Last name:</label><input name="new_last_name" value="{{ old('new_last_name') }}" class="form-control" placeholder="e.g. Dela Cruz"></div>
                            <div class="col-md-6"><label class="form-label">First name:</label><input name="new_first_name" value="{{ old('new_first_name') }}" class="form-control" placeholder="e.g. Juan"></div>
                            <div class="col-md-6"><label class="form-label">Contact number:</label><input type="tel" name="new_contact_number" value="{{ old('new_contact_number') }}" class="form-control" placeholder="09XXXXXXXXX"></div>
                            <div class="col-md-6"><label class="form-label">Email:</label><input type="email" name="new_email" value="{{ old('new_email') }}" class="form-control" placeholder="e.g. juan.delacruz@gmail.com"></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end border-top mt-3 pt-3">
                        <button type="button" class="btn btn-primary" id="nextStep1">Next<i class="bi bi-arrow-right"></i></button>
                    </div>
                </section>

                {{-- STEP 2: all gadgets in one table --}}
                <section class="rt-card step" data-step="2" hidden>
                    <div class="rt-card-pad pb-2 d-flex justify-content-between align-items-start gap-2 flex-wrap border-bottom">
                        <div><h2 class="rt-card-title">Gadgets &amp; problems</h2><div class="small text-muted">Add every gadget the customer left for this repair.</div></div>
                        <button type="button" class="btn btn-light btn-sm" id="addGadget"><i class="bi bi-plus-lg"></i>Add another gadget to this repair</button>
                    </div>
                    <div class="rt-table-wrap">
                        <table class="rt-table rt-gadget-table">
                            <thead><tr><th scope="col" style="width:44px">#</th><th scope="col">Gadget type</th><th scope="col">Brand</th><th scope="col">Model</th><th scope="col">Reported problem</th><th scope="col" class="num" style="width:64px">Remove</th></tr></thead>
                            <tbody id="gadgets"></tbody>
                        </table>
                    </div>
                    <div class="rt-card-pad border-top d-flex justify-content-between gap-2">
                        <button type="button" class="btn btn-light" id="backStep2"><i class="bi bi-arrow-left"></i>Back</button>
                        <button type="button" class="btn btn-primary" id="nextStep2">Next<i class="bi bi-arrow-right"></i></button>
                    </div>
                </section>

                {{-- STEP 3: handling and service details in one box --}}
                <section class="rt-card step" data-step="3" hidden>
                    <div class="rt-card-pad border-bottom">
                        <h2 class="rt-card-title mb-3">Handling</h2>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Branch:</label>
                                <select name="branch_id" id="branchId" class="form-select" @disabled(! $owner)>@foreach ($branches as $b)<option value="{{ $b->id }}" @selected(old('branch_id', $defaultBranch) == $b->id)>{{ $b->name }}</option>@endforeach</select></div>
                            <div class="col-md-3"><label class="form-label">Date received:</label><input type="date" name="date_received" max="{{ now()->toDateString() }}" value="{{ old('date_received', now()->toDateString()) }}" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Estimated completion:</label><input type="date" name="estimated_completion" value="{{ old('estimated_completion', now()->addDays(2)->toDateString()) }}" class="form-control"></div>
                            <div class="col-md-3"><label class="form-label">Labor cost (₱):</label><input type="number" step="0.01" min="0" name="labor_cost" value="{{ old('labor_cost', 0) }}" class="form-control"></div>
                            @unless ($owner)
                                <div class="col-md-6"><label class="form-label">Handled by:</label><select name="user_id" id="techId" class="form-select"></select></div>
                            @endunless
                        </div>
                    </div>
                    <div class="rt-card-pad pb-2"><h2 class="rt-card-title">Service &amp; pricing</h2><div class="small text-muted">Choose the service, price and warranty for each gadget.</div></div>
                    <div class="rt-table-wrap">
                        <table class="rt-table rt-service-table">
                            <thead><tr><th scope="col" style="width:44px">#</th><th scope="col">Gadget</th><th scope="col">Repair service</th>@if ($owner)<th scope="col">Price for this model</th><th scope="col">Warranty</th>@else<th scope="col" colspan="2">Price &amp; warranty</th>@endif</tr></thead>
                            <tbody id="services"></tbody>
                        </table>
                    </div>
                    <div class="rt-card-pad border-top d-flex justify-content-between gap-2">
                        <button type="button" class="btn btn-light" id="backStep3"><i class="bi bi-arrow-left"></i>Back</button>
                        <button type="submit" class="btn btn-primary" id="saveBtn"><i class="bi bi-check-lg"></i>Save repair record</button>
                    </div>
                </section>
            </div>

            <aside class="col-lg-4">
                <div class="rt-card rt-card-pad d-flex flex-column gap-2" style="position:sticky;top:84px">
                    <h2 class="rt-card-title">Summary</h2>
                    <dl class="m-0">
                        <dt class="small text-muted fw-normal">Customer</dt><dd id="sumCustomer" class="fw-semibold">—</dd>
                        <dt class="small text-muted fw-normal">Gadgets</dt><dd id="sumGadgets" class="fw-semibold">—</dd>
                        <dt class="small text-muted fw-normal">Status</dt><dd class="fw-semibold">Received</dd>
                    </dl>
                    <ol class="list-unstyled m-0 small" id="sumList"></ol>
                    <div class="d-flex justify-content-between border-top pt-2 fs-5"><b>Total</b><b id="sumTotal">₱0</b></div>
                    <p class="small text-muted m-0" id="pending" hidden></p>
                </div>
            </aside>
        </div>
    </form>

    <div class="modal fade" id="leaveModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-body p-4"><h5 class="modal-title" id="leaveTitle">Discard this repair record?</h5><p class="text-muted m-0 mt-2">You're on step <span id="leaveStep">1</span> of 3. If you leave now, the details you entered won't be saved.</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Continue</button><a href="#" id="leaveGo" class="btn btn-danger">Discard</a></div>
        </div></div>
    </div>

    <template id="gadgetTpl">
        <tr class="gadget">
            <td class="fw-semibold align-middle"><span class="g-num">1</span></td>
            <td><label class="visually-hidden">Gadget type</label><input class="form-control g-type" placeholder="e.g. Phone, Laptop, Tablet"></td>
            <td><label class="visually-hidden">Brand</label><input class="form-control g-brand" placeholder="e.g. Samsung"></td>
            <td><label class="visually-hidden">Model</label><input class="form-control g-model" placeholder="e.g. Galaxy Tab S8"></td>
            <td><label class="visually-hidden">Reported problem</label><textarea rows="2" class="form-control g-problem" placeholder="What does the customer say is wrong?"></textarea></td>
            <td class="text-end align-middle"><button type="button" class="btn btn-light btn-sm g-remove" aria-label="Remove gadget" title="Remove gadget"><i class="bi bi-trash"></i></button></td>
        </tr>
    </template>
@endsection

@push('scripts')
<script>
{
    const OWNER = @json($owner);
    const customers = {{ \Illuminate\Support\Js::from($customers->map(fn ($c) => ['id' => $c->id, 'name' => $c->full_name, 'last' => $c->last_name, 'first' => $c->first_name, 'phone' => $c->contact_number, 'email' => $c->email, 'avatar' => $c->user?->avatar_url, 'count' => $c->repairs_count])) }};
    const staff = {{ \Illuminate\Support\Js::from($technicians->map(fn ($t) => ['id' => $t->id, 'name' => $t->last_name.', '.$t->first_name, 'branch' => $t->branch_id])) }};
    const services = {{ \Illuminate\Support\Js::from($services->map(fn ($s) => ['id' => $s->id, 'name' => $s->service_name, 'diagnosis' => $s->isDiagnosis(), 'description' => (string) ($s->description ?? ''), 'base' => (float) $s->base_price, 'days' => (int) $s->warranty_days, 'prices' => $s->prices->map(fn ($p) => ['brand' => mb_strtolower($p->brand), 'model' => mb_strtolower($p->model), 'price' => (float) $p->price, 'days' => $p->warranty_days ?? $s->warranty_days])])) }};
    const WARR = {{ \Illuminate\Support\Js::from(\App\Models\RepairService::WARRANTIES) }};
    const old = {{ \Illuminate\Support\Js::from(old('items', $booking ? [['type' => $booking->gadget_type, 'brand' => $booking->brand, 'model' => $booking->model, 'reported_problem' => $booking->problem.($booking->description ? '. '.$booking->description : '')]] : [])) }};
    const oldTech = {{ \Illuminate\Support\Js::from(old('user_id')) }};
    const hadErrors = {{ $errors->any() ? 'true' : 'false' }};
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const ini = (l, f) => ((l || '').trim()[0] || '') + ((f || '').trim()[0] || '');
    const NAMES = ['Customer', 'Gadgets & problems', 'Service & handling'];
    let step = 1, dirty = false;
    let gadgets = (old.length ? old : [{}]).map(g => ({ type: g.type || '', brand: g.brand || '', model: g.model || '', problem: g.reported_problem || '', svc: g.repair_service_id || '', price: g.price || '', warranty: g.warranty || '' }));

    // ---- Step 1: customer
    const mode = $('#customerMode'), cid = $('#customerId');
    const setMode = m => { mode.value = m; $$('[data-mode]').forEach(b => { const on = b.dataset.mode === m; b.className = 'btn flex-fill ' + (on ? 'rt-seg-on' : 'rt-seg'); b.setAttribute('aria-checked', on); }); $('#existingBox').hidden = m !== 'existing'; $('#newBox').hidden = m !== 'new'; renderAll(); };
    $$('[data-mode]').forEach(b => b.onclick = () => setMode(b.dataset.mode));
    const list = () => {
        const q = $('#custSearch').value.trim().toLowerCase();
        const m = customers.filter(c => !q || (c.name + ' ' + c.phone + ' ' + (c.email || '')).toLowerCase().includes(q));
        $('#matchText').textContent = m.length + ' of ' + customers.length + ' customers · sorted by last name';
        $('#custList').innerHTML = m.slice(0, 60).map(c => `<li aria-selected="${String(c.id) === cid.value}"><button type="button" class="w-100 text-start border-0 bg-transparent d-flex gap-2 align-items-center p-2 ${String(c.id) === cid.value ? 'bg-primary-subtle' : ''}" data-pick="${c.id}">${c.avatar ? `<span class="rt-avatar"><img src="${esc(c.avatar)}" alt=""></span>` : `<span class="rt-avatar">${esc(ini(c.last, c.first))}</span>`}<span class="flex-grow-1 lh-sm"><b>${esc(c.name)}</b><div class="small text-muted">${esc(c.phone)} · ${esc(c.email || '—')}</div></span><span class="small text-muted">${c.count} past repair${c.count === 1 ? '' : 's'}</span></button></li>`).join('') || '<li class="p-3 text-muted">No customer found. Switch to "New customer" to add them.</li>';
    };
    $('#custSearch').addEventListener('input', list);
    $('#custList').addEventListener('click', e => { const b = e.target.closest('[data-pick]'); if (b) { cid.value = b.dataset.pick; dirty = true; renderAll(); } });
    $('#removeCustomer').onclick = () => { if (mode.value === 'existing') cid.value = ''; else $$('#newBox input').forEach(i => i.value = ''); renderAll(); };
    $$('#newBox input').forEach(i => i.addEventListener('input', () => { dirty = true; renderSummary(); }));
    const newCust = () => ({ last: $('[name=new_last_name]').value.trim(), first: $('[name=new_first_name]').value.trim(), phone: $('[name=new_contact_number]').value.trim(), email: $('[name=new_email]').value.trim() });
    const picked = () => customers.find(c => String(c.id) === cid.value);
    function renderCustomer() {
        const p = picked(), n = newCust();
        const card = mode.value === 'existing' && p ? { i: ini(p.last, p.first), avatar: p.avatar, name: p.name, tag: 'From Customers', contact: p.phone + ' · ' + (p.email || '—'), sub: p.count + ' past repairs' } : null;
        $('#custCard').hidden = !card; $('#picker').hidden = !!card;
        if (card) { $('#ccIni').innerHTML = card.avatar ? `<img src="${esc(card.avatar)}" alt="">` : esc(card.i); $('#ccName').textContent = card.name; $('#ccTag').textContent = card.tag; $('#ccContact').textContent = card.contact; $('#ccSub').textContent = card.sub; }
        list();
    }

    // ---- Step 2: gadgets (one table row per gadget)
    function renderGadgets() {
        const box = $('#gadgets'); box.innerHTML = '';
        gadgets.forEach((g, i) => {
            const el = $('#gadgetTpl').content.firstElementChild.cloneNode(true);
            el.querySelector('.g-num').textContent = i + 1;
            el.querySelector('.g-remove').hidden = gadgets.length < 2;
            el.querySelector('.g-remove').onclick = () => { gadgets.splice(i, 1); renderAll(); };
            [['type', '.g-type'], ['brand', '.g-brand'], ['model', '.g-model'], ['problem', '.g-problem']].forEach(([k, sel]) => {
                const inp = el.querySelector(sel); inp.value = g[k];
                inp.addEventListener('input', () => { g[k] = inp.value; dirty = true; if (k === 'brand' || k === 'model') autoPrice(g); renderSummary(); });
            });
            box.appendChild(el);
        });
    }
    $('#addGadget').onclick = () => { gadgets.push({ type: '', brand: '', model: '', problem: '', svc: '', price: '', warranty: '' }); renderAll(); };

    // ---- Step 3: service, price and warranty per gadget (one table)
    const warName = d => Object.keys(WARR).find(k => WARR[k] === d) || (d + ' days');
    const lookup = g => {
        const s = services.find(x => String(x.id) === String(g.svc)); if (!s) return null;
        if (s.diagnosis) return { price: s.base, warranty: 'None' };
        const hit = s.prices.find(p => p.brand === g.brand.trim().toLowerCase() && p.model === g.model.trim().toLowerCase());
        if (hit) return { price: hit.price, warranty: warName(hit.days) };
        return s.base > 0 ? { price: s.base, warranty: warName(s.days) } : null;
    };
    const autoPrice = g => { const h = lookup(g); if (h) { g.price = String(h.price); g.warranty = h.warranty; } };
    const priceNum = g => { if (!OWNER) { const h = lookup(g); return h ? h.price : 0; } return Number(String(g.price).replace(/[^0-9.]/g, '')) || 0; };
    function renderServices() {
        const box = $('#services'); box.innerHTML = '';
        gadgets.forEach((g, i) => {
            const h = lookup(g), title = [g.brand, g.model].filter(Boolean).join(' ') || 'Gadget';
            const picked = services.find(x => String(x.id) === String(g.svc));
            const el = document.createElement('tr'); el.className = 'svc-row';
            const priceCells = OWNER
                ? `<td><label class="visually-hidden">Price for this model</label><input class="form-control s-price" inputmode="numeric" name="items[${i}][price]" value="${esc(g.price)}" placeholder="${!g.svc ? 'Choose a service first' : (h ? 'Set the price' : 'No saved price, enter one')}"></td>
                   <td><label class="visually-hidden">Warranty for this model</label><select class="form-select s-war" name="items[${i}][warranty]"><option value="">Choose warranty</option>${Object.keys(WARR).map(w => `<option ${w === g.warranty ? 'selected' : ''}>${w}</option>`).join('')}</select></td>`
                : `<td colspan="2"><div class="d-flex gap-4 align-items-center"><span>Price: <b>${priceNum(g) > 0 ? peso(priceNum(g)) : 'To be priced'}</b></span><span>Warranty: <b>${h ? esc(h.warranty) : 'Set by the owner'}</b></span></div></td>`;
            el.innerHTML = `<td class="fw-semibold align-middle">${i + 1}</td>
              <th scope="row"><b>${esc(title)}</b><div class="sub">${esc(g.problem.slice(0, 90))}</div>
                ${['type', 'brand', 'model'].map(k => `<input type="hidden" name="items[${i}][${k}]" value="${esc(g[k])}">`).join('')}<input type="hidden" name="items[${i}][reported_problem]" value="${esc(g.problem)}"></th>
              <td><label class="visually-hidden">Repair service</label><select class="form-select s-svc" name="items[${i}][repair_service_id]"><option value="">Choose a service</option>${services.map(s => `<option value="${s.id}" ${String(s.id) === String(g.svc) ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}</select>${picked && picked.description ? `<div class="small text-muted mt-1"><i class="bi bi-info-circle"></i> ${esc(picked.description)}</div>` : ''}</td>
              ${priceCells}`;
            el.querySelector('.s-svc').onchange = e => { g.svc = e.target.value; const x = lookup(g); g.price = x ? String(x.price) : ''; g.warranty = x ? x.warranty : ''; dirty = true; renderServices(); renderSummary(); };
            if (OWNER) { const pi = el.querySelector('.s-price'), ws = el.querySelector('.s-war'); if (pi) pi.oninput = e => { g.price = e.target.value; renderSummary(); }; if (ws) ws.onchange = e => { g.warranty = e.target.value; }; }
            box.appendChild(el);
        });
    }
    const branch = $('#branchId'), tech = $('#techId');
    const fillTech = () => { if (!tech) return; tech.innerHTML = ''; const list = staff.filter(t => String(t.branch) === String(branch.value)); list.forEach(t => tech.add(new Option(t.name, t.id, false, String(t.id) === String(oldTech)))); if (!list.length) tech.add(new Option('No employee at this branch yet', '')); };
    branch.addEventListener('change', fillTech);
    if (branch.disabled) { const h = document.createElement('input'); h.type = 'hidden'; h.name = 'branch_id'; h.value = branch.value; $('#repairForm').appendChild(h); }

    // ---- Summary
    function renderSummary() {
        const p = picked(), n = newCust();
        $('#sumCustomer').textContent = mode.value === 'existing' ? (p ? p.name : 'Not chosen') : ([n.last, n.first].filter(Boolean).join(', ') || 'Not chosen');
        const named = gadgets.filter(g => g.brand || g.model);
        $('#sumGadgets').textContent = named.length ? named.length + (named.length === 1 ? ' gadget' : ' gadgets') : '1 gadget';
        let total = 0, pending = 0;
        $('#sumList').innerHTML = gadgets.map((g, i) => { const v = priceNum(g); total += v; if (!(v > 0)) pending++; return `<li class="d-flex justify-content-between py-1"><span>${i + 1}. ${esc([g.brand, g.model].filter(Boolean).join(' ') || 'Gadget')}</span><b>${v > 0 ? peso(v) : 'To be priced'}</b></li>`; }).join('');
        $('#sumTotal').textContent = peso(total);
        $('#pending').hidden = !(pending && step === 3);
        $('#pending').textContent = OWNER ? pending + ' gadget(s) still need a price.' : pending + ' gadget(s) have no price for this model yet. The owner will set it before payment.';
    }

    // ---- Steps and checks (errors show under their own field)
    function clearErr() {
        $$('.invalid-feedback').forEach(fb => fb.remove());
        $$('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }
    function errors(upTo) {
        const bad = [];
        const add = (field, msg) => { if (field && !bad.some(x => x[0] === field)) bad.push([field, msg]); };
        if (upTo >= 1) {
            if (mode.value === 'existing') {
                if (!picked()) add($('#custSearch'), 'Pick a customer from the list.');
            } else {
                const n = newCust();
                if (!n.last) add($('[name=new_last_name]'), 'Enter the customer last name.');
                if (!n.first) add($('[name=new_first_name]'), 'Enter the customer first name.');
                if (!/^09\d{9}$/.test(n.phone.replace(/\D/g, ''))) add($('[name=new_contact_number]'), 'Enter an 11-digit contact number.');
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(n.email)) add($('[name=new_email]'), 'Enter a valid email address.');
            }
        }
        if (upTo >= 2) {
            const cards = $$('#gadgets .gadget');
            gadgets.forEach((g, i) => {
                const c = cards[i]; if (!c) return;
                if (!g.type.trim()) add(c.querySelector('.g-type'), 'Enter the gadget type.');
                if (!g.brand.trim()) add(c.querySelector('.g-brand'), 'Enter the brand.');
                if (!g.model.trim()) add(c.querySelector('.g-model'), 'Enter the model.');
                if (!g.problem.trim()) add(c.querySelector('.g-problem'), 'Describe the reported problem.');
            });
        }
        if (upTo >= 3) {
            const cards = $$('#services tr.svc-row');
            gadgets.forEach((g, i) => {
                const c = cards[i]; if (!c) return;
                if (!g.svc) add(c.querySelector('.s-svc'), 'Choose a repair service.');
                else if (OWNER) {
                    if (!(priceNum(g) > 0)) add(c.querySelector('.s-price'), 'Enter a price for this model.');
                    if (!g.warranty) add(c.querySelector('.s-war'), 'Choose the warranty.');
                }
            });
            if (tech && !tech.value) add(tech, 'Choose who handles the repair.');
        }
        return bad;
    }
    function showErr(list) {
        clearErr();
        (list || []).forEach(([field, msg]) => { if (window.rtFieldError) rtFieldError(field, msg); });
        const first = list && list[0] && list[0][0];
        if (first && first.scrollIntoView) first.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
    function go(n) {
        if (n > step) { const e = errors(step); if (e.length) { showErr(e); return; } }
        clearErr(); step = n; renderAll(); window.scrollTo(0, 0);
    }
    $$('[data-go]').forEach(b => b.onclick = () => go(Number(b.dataset.go)));
    $('#nextStep1').onclick = () => go(2);
    $('#backStep2').onclick = () => go(1);
    $('#nextStep2').onclick = () => go(3);
    $('#backStep3').onclick = () => go(2);
    $('#repairForm').addEventListener('submit', e => { const er = errors(3); if (er.length) { e.preventDefault(); showErr(er); } else dirty = false; });

    // Leaving with entered details asks first
    $('#backBtn').addEventListener('click', e => {
        const anything = dirty || gadgets.some(g => Object.values(g).some(v => String(v).trim())) || Object.values(newCust()).some(Boolean);
        if (!anything) return;
        e.preventDefault(); $('#leaveStep').textContent = step; $('#leaveGo').href = $('#backBtn').href;
        new bootstrap.Modal($('#leaveModal')).show();
    });

    function renderAll() {
        $$('.step').forEach(s => s.hidden = Number(s.dataset.step) !== step);
        $('#stepText').textContent = 'Step ' + step + ' of 3 · ' + NAMES[step - 1];
        $$('#stepBar li').forEach((li, i) => { li.className = i + 1 < step ? 'done' : (i + 1 === step ? 'now' : 'todo'); li.querySelector('.rt-flow-dot').textContent = i + 1 < step ? '✓' : i + 1; li.querySelector('button').disabled = i + 1 > step && errors(i).length > 0; });
        renderCustomer(); if (step === 2) renderGadgets(); if (step === 3) renderServices();
        renderSummary();
    }

    setMode(@json(old('customer_mode', 'existing')));
    fillTech();
    if (hadErrors) step = {{ $errors->hasAny(['items.*.repair_service_id', 'items.*.price', 'items.*.warranty', 'user_id', 'estimated_completion', 'date_received', 'branch_id', 'labor_cost']) ? 3 : ($errors->hasAny(['items.*.type', 'items.*.brand', 'items.*.model', 'items.*.reported_problem']) ? 2 : 1) }};
    renderAll();

    // Server errors: show each message under its own field.
    const srv = {{ \Illuminate\Support\Js::from($errors->getBag('default')->getMessages()) }};
    const fieldFor = key => {
        const own = { new_last_name: '[name=new_last_name]', new_first_name: '[name=new_first_name]', new_contact_number: '[name=new_contact_number]', new_email: '[name=new_email]', date_received: '[name=date_received]', estimated_completion: '[name=estimated_completion]', user_id: '#techId', branch_id: '#branchId' };
        if (own[key]) return $(own[key]);
        const m = key.match(/^items\.(\d+)\.(\w+)$/);
        if (!m) return null;
        const i = Number(m[1]), k = m[2];
        if (['type', 'brand', 'model', 'reported_problem'].includes(k)) return $$('#gadgets .gadget')[i]?.querySelector('.g-' + (k === 'reported_problem' ? 'problem' : k));
        if (k === 'repair_service_id') return $$('#services tr.svc-row')[i]?.querySelector('.s-svc');
        if (k === 'price') return $$('#services tr.svc-row')[i]?.querySelector('.s-price');
        if (k === 'warranty') return $$('#services tr.svc-row')[i]?.querySelector('.s-war');
        return null;
    };
    if (srv && window.rtFieldError) {
        Object.keys(srv).forEach(key => { const f = fieldFor(key); if (f) rtFieldError(f, srv[key][0]); });
    }
}
</script>
@endpush
