@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <div>
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Locations for {{ $client->name }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Category: {{ $client->category->name }}
                </p>
            </div>
            <div class="flex space-x-4">
                <x-button href="{{ route('clients.index') }}" variant="primary">
                    <x-icon name="back" size="4" class="mr-2" />
                    Back to Clients
                </x-button>
                <x-button href="{{ route('clients.locations.create', $client) }}" variant="primary">
                    <x-icon name="plus" size="4" class="mr-2" />
                    Add Location
                </x-button>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-md bg-green-50 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <x-icon name="success" class="text-green-400" />
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-green-800">
                        {{ session('success') }}
                    </p>
                </div>
            </div>
        </div>
    @endif

    <div class="bg-white shadow rounded-lg overflow-hidden">
        @if($locations->count() > 0)
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Branch Name
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Contact Person
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Contact Details
                        </th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Address
                        </th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($locations as $location)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ $location->branch_name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $location->contact_person }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <div>{{ $location->contact_email }}</div>
                                <div>{{ $location->contact_phone }}</div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500">
                                <div>{{ $location->address_line1 }}</div>
                                @if($location->address_line2)
                                    <div>{{ $location->address_line2 }}</div>
                                @endif
                                <div>{{ $location->city }}, {{ $location->state }}</div>
                                <div>{{ $location->country }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <x-table-actions :actions="[
                                    [
                                        'route' => route('clients.locations.edit', [$client, $location]),
                                        'title' => 'Edit Location',
                                        'icon' => 'edit'
                                    ],
                                    [
                                        'route' => route('clients.locations.destroy', [$client, $location]),
                                        'title' => 'Delete Location',
                                        'icon' => 'delete',
                                        'visible' => auth()->user()->teamMembers->isNotEmpty(),
                                        'method' => 'DELETE',
                                        'form' => true,
                                        'confirm' => 'Are you sure you want to delete this location?'
                                    ]
                                ]" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="p-6 text-center text-gray-500">
                No locations found for this client. Click "Add Location" to create one.
            </div>
        @endif
    </div>
</div>
@endsection 