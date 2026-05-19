@extends('layouts.app')

@section('content')
@php
    $isSuperAdmin = auth('superadmin')->check();

    $formAction = isset($employee)
        ? ($isSuperAdmin ? route('admin.employees.update', $employee->id) : route('employees.update', $employee->id))
        : ($isSuperAdmin ? route('admin.employees.store') : route('employees.store'));

    $cancelUrl = $isSuperAdmin
        ? route('admin.employees.index')
        : route('employees.index');
@endphp
<div class="px-4 py-8">
    <div class="w-full">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">{{ isset($employee) ? 'Edit Employee' : 'Create New Employee' }}</h1>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{$formAction}}" method="POST" enctype="multipart/form-data" class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4">
            @csrf
            @if(isset($employee))
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Basic Information -->
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-gray-700">Basic Information</h2>
                    @if(auth()->user()->role === 'admin')
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="employee_id">
                            Employee ID
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="employee_id" 
                            type="text" 
                            name="employee_id" 
                            value="{{ old('employee_id', $employee->employee_id ?? '') }}" 
                            required>
                    </div>
                    @endif
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="first_name">
                            First Name
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="first_name" 
                            type="text" 
                            name="first_name" 
                            value="{{ old('first_name', $employee->first_name ?? '') }}" 
                            required>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="last_name">
                            Last Name
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="last_name" 
                            type="text" 
                            name="last_name" 
                            value="{{ old('last_name', $employee->last_name ?? '') }}" 
                            required>
                    </div>
					 @if(auth()->user()->role === 'admin')
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                            Email Address
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="email" 
                            type="email" 
                            name="email" 
                            value="{{ old('email', $employee->email ?? '') }}" 
                            required>
                    </div>
					@endif
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
                            Password
                            @if(isset($employee))
                                <span class="text-sm font-normal text-gray-500">(Leave empty to keep current password)</span>
                            @endif
                        </label>
                        <div class="flex">
                            <div class="relative flex-1">
                                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline pr-10" 
                                    id="password" 
                                    type="{{ isset($employee) ? 'password' : 'text' }}" 
                                    name="password" 
                                    value="{{ old('password', '') }}"
                                    {{ isset($employee) ? '' : 'required' }}>
                                @if(isset($employee))
                                    <button type="button" style="height: 37px;" 
                                            onclick="togglePassword()" 
                                            class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-700 cursor-pointer">
                                        <svg id="eye-icon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <svg id="eye-off-icon" class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                        </svg>
                                    </button>
                                    <div class="mt-1 text-sm text-gray-500">
                                        Current password: <span id="current-password" class="font-mono">••••••</span>
                                    </div>
                                @endif
                            </div>
                            @if(!isset($employee))
                                <button type="button" onclick="generatePassword()" class="ml-2 bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                                    Generate
                                </button>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="mobile">
                            Mobile Number
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="mobile" 
                            type="text" 
                            name="mobile" 
                            value="{{ old('mobile', $employee->mobile ?? '') }}" 
                            required>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="designation">
                            Designation
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="designation" 
                            type="text" 
                            name="designation" 
                            value="{{ old('designation', $employee->designation ?? '') }}" 
                            required>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="department_id">
                            Department
                        </label>
                        <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="department_id" 
                            name="department_id" 
                            required>
                            <option value="">Select Department</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ old('department_id', $employee->department_id ?? '') == $department->id ? 'selected' : '' }}>
                                    {{ $department->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if(auth()->user()->role === 'admin')
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="reporting_to">
                            Reporting To
                        </label>
                        <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="reporting_to" 
                            name="reporting_to">
                            <option value="">Self</option>
                            @foreach($employees as $manager)
                                <option value="{{ $manager->id }}" {{ old('reporting_to', $employee->reporting_to ?? '') == $manager->id ? 'selected' : '' }}>
                                    {{ $manager->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                </div>

                <!-- Additional Information -->
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-gray-700">Additional Information</h2>
                    @if(auth()->user()->role === 'admin')
                    <div class="flex justify-between gap-4 ">
                        <div class="w-1/2">
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="role">
                                Role
                            </label>
                            <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="role" 
                                name="role" 
                                required>
                                <option value="sales" {{ old('role', $employee->role ?? '') == 'sales' ? 'selected' : '' }}>Sales</option>
                                <option value="sales_manager" {{ old('role', $employee->role ?? '') == 'sales_manager' ? 'selected' : '' }}>Sales Manager</option>
                                <option value="account" {{ old('role', $employee->role ?? '') == 'account' ? 'selected' : '' }}>Account</option>
                                <option value="admin" {{ old('role', $employee->role ?? '') == 'admin' ? 'selected' : '' }}>Admin</option>
                            </select>
                        </div>
						@if(auth()->user()->role === 'admin' && auth()->user()->designation === 'System Administrator')
                        <div class="w-1/2">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="company_id">
                            Company
                        </label>
                        <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="company_id" 
                            name="company_id" 
                            required>
                            
                            <option value="">-- Select Company --</option>

                            @foreach($company as $companies)
                                <option value="{{ $companies->id }}" {{ old('company_id', $employee->company_id ?? '') == $companies->id ? 'selected' : '' }}>
                                    {{ $companies->name }}
                                </option>
                            @endforeach

                        </select>
                        </div>
						@endif
                    </div>

                    <div class="flex justify-between gap-4"> 
                        <div class="w-1/2">
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="web_meeting_form">
                                Web Meeting Form
                            </label>
                            <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="web_meeting_form" 
                                name="web_meeting_form" 
                                required>
                                <option value="yes" {{ old('web_meeting_form', $employee->web_meeting_form ?? '') == 'yes' ? 'selected' : '' }}>Yes</option>
                                <option value="no" {{ old('web_meeting_form', $employee->web_meeting_form ?? '') == 'no' ? 'selected' : '' }}>No</option>
                            </select>
                        </div>

                        <div class="w-1/2">
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="location_interval">
                                Location Interval
                            </label>
                            <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="location_interval" 
                                name="location_interval" 
                                required>
                                <option value="15min" {{ old('location_interval', $employee->location_interval ?? '') == '15min' ? 'selected' : '' }}>15 Minutes</option>
                                <option value="30min" {{ old('location_interval', $employee->location_interval ?? '') == '30min' ? 'selected' : '' }}>30 Minutes</option>
                                <option value="60min" {{ old('location_interval', $employee->location_interval ?? '') == '60min' ? 'selected' : '' }}>60 Minutes</option>
                                <option value="120min" {{ old('location_interval', $employee->location_interval ?? '') == '120min' ? 'selected' : '' }}>120 Minutes</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="assign_forms">
                            Assign Forms
                        </label>
                        <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="assign_forms" 
                            name="assign_forms[]" 
                            multiple>
                            <option value="sales_visit" {{ in_array('sales_visit', old('assign_forms', $employee->assign_forms ?? [])) ? 'selected' : '' }}>Sales Visit</option>
                            <!-- <option value="complaint_form" {{ in_array('complaint_form', old('assign_forms', $employee->assign_forms ?? [])) ? 'selected' : '' }}>Complaint Form</option> -->
                        </select>
                    </div>
                    @endif
                    <div class="flex justify-between gap-4">
                        <div class="w-1/2">
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="meeting_target">
                                Meeting Target (Per Day)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="meeting_target" 
                                type="number" 
                                name="meeting_target" 
                                value="{{ old('meeting_target', $employee->meeting_target ?? 0) }}" 
                                required>
                        </div>

                        <div class="w-1/2">
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="calling_target">
                                Calling Target (Per Day)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="calling_target" 
                                type="number" 
                                name="calling_target" 
                                value="{{ old('calling_target', $employee->calling_target ?? 0) }}" 
                                required>
                        </div>
                    </div>

                    <div class="flex justify-between gap-4">
                        <div class="w-1/2">
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="target_completion">
                               Sales Target Completion (%)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="target_completion" 
                                type="number" 
                                name="target_completion" 
                                value="{{ old('target_completion', $employee->target_completion ?? 0) }}" 
                                min="0" 
                                max="100" 
                                required>
                        </div>

                        <div class="w-1/2">
                            <label class="block text-gray-700 text-sm font-bold mb-2" for="target_completion">
                                Bonus Metric (%)
                            </label>
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="bonus_metric" 
                                type="number" 
                                name="bonus_metric" 
                                value="{{ old('bonus_metric', $employee->bonus_metric ?? 0) }}" 
                                min="0" 
                                max="100" 
                                required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="profile_image">
                            Profile Image
                        </label>
                        <div class="space-y-2">
                            @if(isset($employee) && $employee->profile_image)
                                <div class="w-32 h-32 rounded-lg overflow-hidden bg-gray-100">
                                    <img src="{{ asset('storage/' . $employee->profile_image) }}" 
                                         alt="Profile Image" 
                                         class="w-full h-full object-cover">
                                </div>
                            @endif
                            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                                id="profile_image" 
                                type="file" 
                                name="profile_image" 
                                accept="image/*"
                                onchange="previewImage(this)">
                            <div id="image-preview" class="w-32 h-32 rounded-lg overflow-hidden bg-gray-100 {{ isset($employee) && $employee->profile_image ? 'hidden' : '' }}">
                                <img src="#" alt="Preview" class="w-full h-full object-cover">
                            </div>
                        </div>
                    </div>
                    @if(auth()->user()->role === 'admin')  
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">
                            Web Access
                        </label>
                        <div class="flex space-x-4">
                            <label class="inline-flex items-center">
                                <input type="radio" name="web_access" value="yes" class="form-radio" {{ old('web_access', $employee->web_access ?? '') == 'yes' ? 'checked' : '' }}>
                                <span class="ml-2">Yes</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="radio" name="web_access" value="no" class="form-radio" {{ old('web_access', $employee->web_access ?? '') == 'no' ? 'checked' : '' }}>
                                <span class="ml-2">No</span>
                            </label>
                        </div>
                    </div>
                    @endif

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">
                            Email Reports
                        </label>
                        <div class="space-y-2">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="email_reports[]" value="daily" class="form-checkbox" {{ in_array('daily', old('email_reports', $employee->email_reports ?? [])) ? 'checked' : '' }}>
                                <span class="ml-2">Daily Report</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="email_reports[]" value="weekly" class="form-checkbox" {{ in_array('weekly', old('email_reports', $employee->email_reports ?? [])) ? 'checked' : '' }}>
                                <span class="ml-2">Weekly Report</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="email_reports[]" value="monthly" class="form-checkbox" {{ in_array('monthly', old('email_reports', $employee->email_reports ?? [])) ? 'checked' : '' }}>
                                <span class="ml-2">Monthly Report</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-gray-700">Address Information</h2>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="address_line1">
                            Address Line 1
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="address_line1" 
                            type="text" 
                            name="address_line1" 
                            value="{{ old('address_line1', $employee->address_line1 ?? '') }}">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="address_line2">
                            Address Line 2
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="address_line2" 
                            type="text" 
                            name="address_line2" 
                            value="{{ old('address_line2', $employee->address_line2 ?? '') }}">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="city">
                            City
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="city" 
                            type="text" 
                            name="city" 
                            value="{{ old('city', $employee->city ?? '') }}">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="state">
                            State
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="state" 
                            type="text" 
                            name="state" 
                            value="{{ old('state', $employee->state ?? '') }}">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="country">
                            Country
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="country" 
                            type="text" 
                            name="country" 
                            value="{{ old('country', $employee->country ?? '') }}">
                    </div>

                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="zip">
                            ZIP Code
                        </label>
                        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                            id="zip" 
                            type="text" 
                            name="zip" 
                            value="{{ old('zip', $employee->zip ?? '') }}">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between mt-6">
                <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                    {{ isset($employee) ? 'Update Employee' : 'Create Employee' }}
                </button>
                <a href="{{ $cancelUrl }}" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    // Generate random password
    function generatePassword() {
        const length = 6;
        const charset = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
        let password = "";
        
        for (let i = 0; i < length; i++) {
            const randomIndex = Math.floor(Math.random() * charset.length);
            password += charset[randomIndex];
        }
        
        document.getElementById('password').value = password;
    }

    // Toggle password visibility
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const currentPassword = document.getElementById('current-password');
        const eyeIcon = document.getElementById('eye-icon');
        const eyeOffIcon = document.getElementById('eye-off-icon');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.add('hidden');
            eyeOffIcon.classList.remove('hidden');
            currentPassword.textContent = '{{ isset($employee) ? base64_decode($employee->password_plain) : "" }}';
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.remove('hidden');
            eyeOffIcon.classList.add('hidden');
            currentPassword.textContent = '••••••';
        }
    }

    // Image preview function
    function previewImage(input) {
        const preview = document.getElementById('image-preview');
        const previewImg = preview.querySelector('img');
        const currentImage = document.querySelector('.w-32.h-32:not(#image-preview)');

        if (input.files && input.files[0]) {
            const reader = new FileReader();
            
            reader.onload = function(e) {
                previewImg.src = e.target.result;
                preview.classList.remove('hidden');
                if (currentImage) {
                    currentImage.classList.add('hidden');
                }
            }
            
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>
@endsection 