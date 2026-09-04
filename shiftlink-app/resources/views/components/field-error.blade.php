@props(['name'])
@error($name)
    <span class="err-msg"><x-ic name="alert" />{{ $message }}</span>
@enderror
