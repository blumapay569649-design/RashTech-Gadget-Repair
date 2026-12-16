{{-- Customer receipt in a pop-up: "Keep it for warranty claims." --}}
@props(['txn', 'id' => 'rcModal', 'open' => false])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content" aria-label="Receipt {{ $txn->receipt_no }}">
        <div class="modal-header no-print"><div><h5 class="modal-title">Receipt</h5><div class="small text-muted">Keep it for warranty claims.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><x-receipt :txn="$txn" /></div>
        <div class="modal-footer no-print"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-dark" data-print-modal title="Choose &quot;Save as PDF&quot; in the print window">Download PDF</button></div>
    </div></div>
</div>
@if ($open)<span data-open-modal="{{ $id }}" hidden></span>@endif
