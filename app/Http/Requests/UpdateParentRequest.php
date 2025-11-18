<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateParentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize()
    {
        return auth()->check() && auth()->user()->Super_Admin; // Ensure only super admin can update
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules()
    {
        $parentId = $this->route('id'); // Assuming UUID is passed in route

        return [
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'middle_name' => 'nullable|string|max:50',
            'suffix' => 'nullable|string|max:10',
            'username' => 'required|string|max:50|unique:users,username,' . $this->getUserIdFromUuid($parentId),
            'email' => 'required|email|max:255|unique:users,email,' . $this->getUserIdFromUuid($parentId),
            'gender' => 'required|in:Male,Female,Other',
            'civil_status' => 'required|in:Single,Married,Widowed,Divorced',
            'house_no' => 'nullable|string|max:255',
            'street_name' => 'nullable|string|max:255',
            'barangay' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'province' => 'required|string|max:255',
            'tel_no' => 'nullable|string|max:20',
            'cp_no' => 'nullable|string|max:20',
            'occupation' => 'nullable|string|max:255',
        ];
    }

    /**
     * Get custom error messages for validator errors.
     */
    public function messages()
    {
        return [
            'first_name.required' => 'First name is required.',
            'last_name.required' => 'Last name is required.',
            'username.required' => 'Username is required.',
            'username.unique' => 'This username is already taken.',
            'email.required' => 'Email is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.unique' => 'This email is already registered.',
            'gender.required' => 'Gender is required.',
            'civil_status.required' => 'Civil status is required.',
            'city.required' => 'City is required.',
            'province.required' => 'Province is required.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Sanitize inputs if needed
        $this->merge([
            'email' => strtolower(trim($this->email)),
        ]);
    }

    /**
     * Get user ID from parent UUID for unique validation.
     */
    private function getUserIdFromUuid($uuid)
    {
        $parent = \App\Models\Parents::where('uuid', $uuid)->first();
        return $parent ? $parent->user_id : null;
    }
}
