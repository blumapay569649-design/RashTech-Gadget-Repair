{{-- Password box with a show / hide eye button --}}
@props(['name', 'placeholder' => '', 'autocomplete' => 'new-password', 'id' => null])
@php $id = $id ?? 'pw_'.$name; @endphp
<div class="rt-pw">
    <input id="{{ $id }}" type="password" name="{{ $name }}" placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" class="form-control @error($name) is-invalid @enderror" {{ $attributes }}>
    <button type="button" class="rt-eye" data-eye="{{ $id }}" aria-label="Show password" aria-pressed="false"><i class="bi bi-eye"></i></button>
</div>
