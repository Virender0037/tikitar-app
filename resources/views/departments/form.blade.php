@extends('layouts.app')

@section('content')
<div class="px-4 py-8">
    <div class="w-full">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">{{ isset($department) ? 'Edit Department' : 'Create New Department' }}</h1>

        @if($errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ isset($department) ? route('departments.update', $department->id) : route('departments.store') }}" method="POST" class="bg-white shadow-md rounded px-8 pt-6 pb-8 mb-4 w-full">
            @csrf
            @if(isset($department))
                @method('PUT')
            @endif

            <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="name">
                    Department Name
                </label>
                <input class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="name" 
                    type="text" 
                    name="name" 
                    value="{{ old('name', $department->name ?? '') }}" 
                    placeholder="Enter department name"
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
                    placeholder="Enter department description">{{ old('description', $department->description ?? '') }}</textarea>
            </div>

            <!-- <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="company_id">
                    Company
                </label>
                <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="company_id" 
                    name="company_id" 
                    required>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" 
                            {{ old('company_id', $department->company_id ?? '') == $company->id ? 'selected' : '' }}>
                            {{ $company->name }}
                        </option>
                    @endforeach
                </select>
            </div> -->

            <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="status">
                    Status
                </label>
                <select class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" 
                    id="status" 
                    name="status" 
                    required>
                    <option value="active" {{ (old('status', $department->status ?? '') == 'active') ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ (old('status', $department->status ?? '') == 'inactive') ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>

            <div class="flex items-center justify-between">
                <button class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline" type="submit">
                    {{ isset($department) ? 'Update Department' : 'Create Department' }}
                </button>
                <a href="{{ route('departments.index') }}" class="inline-block align-baseline font-bold text-sm text-blue-500 hover:text-blue-800">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection 