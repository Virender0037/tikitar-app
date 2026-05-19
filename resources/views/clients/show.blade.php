@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-3xl mx-auto">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-semibold text-gray-900">Client Details</h1>
            <div class="flex space-x-3">
                <a href="{{ route('clients.edit', $client) }}" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">Edit</a>
                <a href="{{ route('clients.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600">Back to List</a>
            </div>
        </div>

        <div class="bg-white shadow-md rounded-lg p-6">
            <div class="grid grid-cols-1 gap-6">
                <!-- Client Information -->
                <div>
                    <h2 class="text-lg font-medium text-gray-900 mb-4">Client Information</h2>
                    <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                        <div class="sm:col-span-1">
                            <dt class="text-sm font-medium text-gray-500">Client Name</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $client->name }}</dd>
                        </div>
                        <div class="sm:col-span-1">
                            <dt class="text-sm font-medium text-gray-500">Category</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $client->category->name }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Location Information -->
                <div class="border-t pt-6">
                    <h2 class="text-lg font-medium text-gray-900 mb-4">Location Information</h2>
                    @foreach($client->locations as $location)
                        <div class="mb-6 last:mb-0">
                            <dl class="grid grid-cols-1 gap-x-4 gap-y-6 sm:grid-cols-2">
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Branch/Location Name</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $location->branch_name }}</dd>
                                </div>
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Contact Person</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $location->contact_person }}</dd>
                                </div>
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Contact Email</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $location->contact_email }}</dd>
                                </div>
                                <div class="sm:col-span-1">
                                    <dt class="text-sm font-medium text-gray-500">Contact Phone</dt>
                                    <dd class="mt-1 text-sm text-gray-900">{{ $location->contact_phone }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-sm font-medium text-gray-500">Address</dt>
                                    <dd class="mt-1 text-sm text-gray-900">
                                        {{ $location->address_line1 }}<br>
                                        @if($location->address_line2)
                                            {{ $location->address_line2 }}<br>
                                        @endif
                                        {{ $location->city }}, {{ $location->state }}<br>
                                        {{ $location->country }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 