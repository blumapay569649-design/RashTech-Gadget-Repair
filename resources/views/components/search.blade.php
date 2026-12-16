{{-- Search box: icon on the left, "Search" placeholder, x button clears it. --}}
@props(['name' => 'q', 'value' => request('q'), 'label' => 'Search', 'submit' => true])
<label class="rt-search">
    <i class="bi bi-search"></i>
    <input type="text" name="{{ $name }}" value="{{ $value }}" class="form-control" placeholder="Search" aria-label="{{ $label }}" data-autosubmit="{{ $submit ? 'true' : 'false' }}" {{ $attributes }}>
    <button type="button" class="rt-clear" aria-label="Clear search"><i class="bi bi-x-lg"></i></button>
</label>
