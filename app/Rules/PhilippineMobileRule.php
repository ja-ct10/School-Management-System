<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class PhilippineMobileRule implements Rule
{
    /**
     * Create a new rule instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Determine if the validation rule passes.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        // Philippine mobile number validation
        // Accepts formats like:
        // 09171234567, 0917-123-4567, 0917 123 4567, +639171234567, +63-917-123-4567, +63 917 123 4567
        // Also accepts: +63xxxxxxxxxx, 09xxxxxxxxx
        $pattern = '/^(?:\+?63|0)9\d{2}[- ]?\d{3}[- ]?\d{4}$/';

        return preg_match($pattern, $value);
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Please enter a valid Philippine mobile number (e.g., 0917-123-4567, +639171234567, or 09171234567).';
    }
}
