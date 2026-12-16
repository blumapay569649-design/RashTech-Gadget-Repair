{{-- Print one repair, and close (remove) a repair --}}
<div class="modal fade" id="printOne" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header no-print"><div><h5 class="modal-title">Print repair</h5><div class="small text-muted">Print preview. Check the details, then print.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <x-print-head />
            <div class="rt-receipt" style="max-width:none;border:0;padding:0">
                <div class="row-line"><span>Customer</span><span>{{ $customer->full_name }}</span></div>
                <div class="row-line"><span>Contact</span><span>{{ $customer->contact_number }} · {{ $customer->email }}</span></div>
                <div class="row-line"><span>Repair no.</span><span data-k="id"></span></div>
                <div class="row-line"><span>Status</span><span data-k="status"></span></div>
                <div class="row-line"><span>Gadget</span><span data-k="gadget"></span></div>
                <div class="row-line"><span>Service</span><span data-k="service"></span></div>
                <div class="row-line"><span>Reported problem</span><span data-k="problem"></span></div>
                <div class="row-line"><span>Branch · handled by</span><span data-k="branch"></span></div>
                <div class="row-line"><span>Received</span><span data-k="date"></span></div>
                <div class="row-line"><span>Warranty until</span><span data-k="warranty"></span></div>
                <div class="total"><span>Amount</span><span data-k="amount"></span></div>
            </div>
        </div>
        <div class="modal-footer no-print"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-dark" data-print-modal><i class="bi bi-printer"></i>Print</button></div>
    </div></div>
</div>
<div class="modal fade" id="closeRepair" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">@csrf <input type="hidden" name="_method" value="DELETE">
        <div class="modal-body text-center p-4">
            <i class="bi bi-exclamation-triangle text-danger fs-2"></i>
            <h5 class="modal-title mt-2">Close <span data-k="closeId"></span>?</h5>
            <p class="text-muted m-0"><span data-k="closeDesc"></span> will be removed permanently.</p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Yes, close it</button></div>
    </form></div>
</div>
