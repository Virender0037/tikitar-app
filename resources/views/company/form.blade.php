@extends('layouts.app')

@section('content')
<div class="px-4 py-8">
    <div class="w-full">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">{{ isset($company) ? 'Edits Company' : 'Create New Company' }}</h1>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ isset($company) ? route('admin.companies.update', $company->id) : route('admin.companies.store') }}" method="POST" class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4 w-full">
            @csrf
            @if(isset($company))
                @method('PUT')
            @endif

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                    Company Name
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="name" 
                    type="text" 
                    name="name" 
                    value="{{ old('name', $company->name ?? '') }}" 
                    placeholder="Enter company name"
                    required>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="description">
                    Description
                </label>
                <textarea class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="description" 
                    name="description" 
                    rows="4" 
                    placeholder="Enter company description">{{ old('description', $company->description ?? '') }}</textarea>
            </div>

            <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="first_name">
                First Name
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                id="first_name" 
                type="text" 
                name="first_name" 
                value="{{ old('first_name', $user->first_name ?? '') }}" 
                required>
            </div>

        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="last_name">
                Last Name
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                id="last_name" 
                type="text" 
                name="last_name" 
                value="{{ old('last_name', $user->last_name ?? '') }}" 
                required>
        </div>

        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="email">
                Email Address
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                id="email" 
                type="email" 
                name="email" 
                value="{{ old('email', $user->email ?? '') }}" 
                required>
        </div>

        <div class="mb-4">
        <label class="block text-gray-700 text-sm font-bold mb-2" for="mobile">
            Mobile Number
        </label>
        <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
            id="mobile" 
            type="text" 
            name="mobile" 
            value="{{ old('mobile', $user->mobile ?? '') }}" 
            required>
        </div>
        <div>
        <label class="block text-gray-700 text-sm font-bold mb-2" for="password">
            Password
            @if(isset($user))
                <span class="text-sm font-normal text-gray-500">(Leave empty to keep current password)</span>
            @endif
        </label>
        <div class="flex">
            <div class="relative flex-1">
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline pr-10" 
                    id="password" 
                    type="{{ isset($user) ? 'password' : 'text' }}" 
                    name="password" 
                    value="{{ old('password', '') }}"
                    {{ isset($employee) ? '' : 'required' }}>
                @if(isset($user))
                    <button type="button" 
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

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                    City
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="city" 
                    type="text" 
                    name="city" 
                    value="{{ old('city', $company->city ?? '') }}" 
                    placeholder="Enter city name"
                    required>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                    State
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="state" 
                    type="text" 
                    name="state" 
                    value="{{ old('state', $company->state ?? '') }}" 
                    placeholder="Enter state name"
                    required>
            </div>

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                    Zip
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="zip" 
                    type="text" 
                    name="zip" 
                    value="{{ old('zip', $company->zip ?? '') }}" 
                    placeholder="Enter zip name"
                    required>
            </div>

            <div class="mb-6">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="address_line1">
                Address Line 1
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                id="address_line1" 
                type="text" 
                name="address_line1" 
                value="{{ old('address_line1', $user->address_line1 ?? '') }}">
        </div>

        <div class="mb-6">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="address_line2">
                Address Line 2
            </label>
            <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                id="address_line2" 
                type="text" 
                name="address_line2" 
                value="{{ old('address_line2', $user->address_line2 ?? '') }}">
        </div>

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="status">
                    Status
                </label>
                <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="status" 
                    name="status" 
                    required>
                    <option value="active" {{ (old('status', $company->status ?? '') == 'active') ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ (old('status', $company->status ?? '') == 'inactive') ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="flex items-center justify-between">
                <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                    {{ isset($company) ? 'Update Company' : 'Create Company' }}
                </button>
                <a href="{{ route('admin.companies.index') }}" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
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
            currentPassword.textContent = '{{ isset($user) ? base64_decode($user->password_plain) : "" }}';
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.remove('hidden');
            eyeOffIcon.classList.add('hidden');
            currentPassword.textContent = '••••••';
        }
    }
</script>
@endsection 