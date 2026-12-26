@props(['name', 'bag' => 'default', 'prefix' => ''])
@if ($errors->getBag($bag)->has($name))
  <p id="{{ \App\Support\FormErrors::id($name, $bag) }}" role="alert" {{ $attributes->class('adm-error') }}>{{ $prefix }}{{ $errors->getBag($bag)->first($name) }}</p>
@endif
