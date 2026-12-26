<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;

/** Ties an input to its validation message: `@invalid('phone')` in a tag, `<x-…field-error name="phone" />` below it. */
final class FormErrors
{
    /** Attributes for a failing field (the red border is styled from aria-invalid), or nothing. */
    public static function attributes(ViewErrorBag $errors, string $field, string $bag = 'default'): string
    {
        return $errors->getBag($bag)->has($field)
            ? 'aria-invalid="true" aria-describedby="'.self::id($field, $bag).'"'
            : '';
    }

    public static function id(string $field, string $bag = 'default'): string
    {
        return 'error-'.Str::slug(str_replace(['.', '_'], '-', $bag.'-'.$field));
    }
}
