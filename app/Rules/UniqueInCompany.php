<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\DB;

class uniqueFieldCompany implements Rule
{
    protected $table;
    protected $column;
    protected $uniqueField;
    protected $uniqueId;
    protected $ignoreValue;
    protected $ignoreColumn;

    /**
     * Create a new rule instance.
     *
     * @param  string  $table
     * @param  string  $column
     * @param  int  $uniqueField
     * @param  int  $uniqueId
     * @param  mixed  $ignoreValue
     * @param  string  $ignoreColumn
     * @return void
     */
    public function __construct($table, $column, $uniqueField, $uniqueId, $ignoreValue = null, $ignoreColumn = null)
    {
        $this->table = $table;
        $this->column = $column;
        $this->uniqueField = $uniqueField;
        $this->uniqueId = $uniqueId;
        $this->ignoreValue = $ignoreValue;
        $this->ignoreColumn = $ignoreColumn;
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
        $query = DB::table($this->table)
            ->where($this->column, $value)
            ->where($this->uniqueField, $this->uniqueId);

        if ($this->ignoreValue && $this->ignoreColumn) {
            $query->where($this->ignoreColumn, '!=', $this->ignoreValue);
        }

        return !$query->exists();
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'The :attribute has already been taken within this company.';
    }
}
