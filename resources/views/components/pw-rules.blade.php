{{-- Live password rules: at least 8 characters, has a number, both match --}}
@props(['new', 'confirm'])
<ul class="rt-rules" data-rules-new="{{ $new }}" data-rules-confirm="{{ $confirm }}">
    <li data-rule="len"><span class="mark" aria-hidden="true"></span>At least 8 characters</li>
    <li data-rule="num"><span class="mark" aria-hidden="true"></span>Has a number</li>
    <li data-rule="match"><span class="mark" aria-hidden="true"></span>Both passwords match</li>
</ul>
