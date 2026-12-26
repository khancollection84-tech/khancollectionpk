@props(['name', 'bag' => 'default'])
@if ($errors->getBag($bag)->has($name))
  <p id="{{ \App\Support\FormErrors::id($name, $bag) }}" role="alert" {{ $attributes->class('field-error') }}>{{ $errors->getBag($bag)->first($name) }}</p>
@endif
