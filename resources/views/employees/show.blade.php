@extends('layouts.app')

@section('content')
<div class="px-4 py-8">
    <div class="w-full">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Employee Details</h1>
            <div class="flex space-x-4">
                <a href="{{ route('employees.edit', $employee->id) }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                    Edit Employee
                </a>
                <a href="{{ route('employees.index') }}" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    Back to List
                </a>
            </div>
        </div>

        <div class="bg-white shadow-md rounded-lg overflow-hidden">
            <!-- Profile Header -->
            <div class="bg-gray-100 px-6 py-4 border-b">
                <div class="flex items-center">
                    <div class="w-24 h-24 rounded-full overflow-hidden bg-gray-300">
                        @if($employee->profile_image)
                            <img src="{{ Storage::disk('public')->url($employee->profile_image) }}" alt="{{ $employee->full_name }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <svg class="w-12 h-12 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        @endif
                    </div>
                    <div class="ml-6">
                        <h2 class="text-2xl font-bold text-gray-800">{{ $employee->full_name }}</h2>
                        <p class="text-gray-600">{{ $employee->designation }}</p>
                        <p class="text-gray-600">{{ $employee->department->name }}</p>
                    </div>
                </div>
            </div>

            <!-- Employee Details -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Basic Information -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Basic Information</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Employee ID</p>
                                <p class="font-medium">{{ $employee->employee_id }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Email</p>
                                <p class="font-medium">{{ $employee->email }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Mobile</p>
                                <p class="font-medium">{{ $employee->mobile }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Role</p>
                                <p class="font-medium capitalize">{{ $employee->role }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Web Access</p>
                                <p class="font-medium">{{ $employee->web_access == 'yes' ? 'Yes' : 'No' }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Reporting To</p>
                                <p class="font-medium">{{ $employee->reportingTo ? $employee->reportingTo->full_name : 'N/A' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Performance Information -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Performance Information</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500">Meeting Target</p>
                                <p class="font-medium">{{ $employee->meeting_target }} per day</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Calling Target</p>
                                <p class="font-medium">{{ $employee->calling_target }} per day</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Target Completion</p>
                                <p class="font-medium">{{ $employee->target_completion }}%</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Location Interval</p>
                                <p class="font-medium">{{ $employee->location_interval }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Web Meeting Form</p>
                                <p class="font-medium">{{ $employee->web_meeting_form == 'yes' ? 'Yes' : 'No' }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Assigned Forms</p>
                                <p class="font-medium">
                                    @if($employee->assign_forms)
                                        {{ implode(', ', $employee->assign_forms) }}
                                    @else
                                        None
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Address Information -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Address Information</h3>
                        <div class="space-y-2">
                            <p class="font-medium">{{ $employee->address_line1 }}</p>
                            @if($employee->address_line2)
                                <p class="font-medium">{{ $employee->address_line2 }}</p>
                            @endif
                            <p class="font-medium">{{ $employee->city }}, {{ $employee->state }}</p>
                            <p class="font-medium">{{ $employee->country }} - {{ $employee->zip }}</p>
                        </div>
                    </div>

                    <!-- Email Reports -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Email Reports</h3>
                        <div class="space-y-2">
                            @if($employee->email_reports)
                                @foreach($employee->email_reports as $report)
                                    <p class="font-medium capitalize">{{ $report }} Report</p>
                                @endforeach
                            @else
                                <p class="font-medium">No reports selected</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 