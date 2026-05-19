@extends('layouts.app')

@section('title', 'Meeting Details')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 bg-white border-b border-gray-200">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-semibold text-gray-800">Meeting Details</h2>
                    <div class="flex space-x-2">
                        <a href="{{ route('meetings.edit', $meeting) }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                            Edit
                        </a>
                        <form action="{{ route('meetings.destroy', $meeting) }}" method="POST" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded" onclick="return confirm('Are you sure you want to delete this meeting?')">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Client Information -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Client Information</h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Client Name</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $meeting->client->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Category</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $meeting->client->category->name }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Meeting Details -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Meeting Details</h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Contact Person Email</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $meeting->contact_person_email }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Contact Person Mobile</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $meeting->contact_person_mobile }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Date</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $meeting->created_at->format('M d, Y H:i') }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Location Information -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Location Information</h3>
                        <dl class="grid grid-cols-1 gap-2">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Latitude</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $meeting->latitude }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Longitude</dt>
                                <dd class="mt-1 text-sm text-gray-900">{{ $meeting->longitude }}</dd>
                            </div>
                        </dl>
                    </div>

                    <!-- Comments -->
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Comments</h3>
                        <p class="text-sm text-gray-900">{{ $meeting->comments ?? 'No comments provided.' }}</p>
                    </div>
                </div>

                <div class="mt-6">
                    <a href="{{ route('meetings.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                        Back to Meetings
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 