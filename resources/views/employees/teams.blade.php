
@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                Teams for {{$teamleadname}}
            </h2>
            <!-- <x-button href="{{ route('employees.create') }}" variant="primary">
                <x-icon name="plus" size="4" class="mr-2" />
                Add Employee
            </x-button> -->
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
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Employee ID
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Name
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Department
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Designation
                    </th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Role
                    </th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                        Actions
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($employees as $employee)
                    <tr>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            {{ $employee->employee_id }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            <a href="{{ route('employees.show', $employee) }}" title="View Employee"
                            class="flex items-center gap-1 text-black-600 hover:underline">
                                
                                @if($employee->has_team_members)   
                                    <img src="{{ asset('images/employees.jpg') }}" alt="Team Lead"
                                        class="w-5 h-5 inline-block" />
                                @endif

                                {{ $employee->name }}
                            </a>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $employee->department->name ?? 'N/A' }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            {{ $employee->designation }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <span class="px-2 py-1 text-xs rounded-full bg-blue-200 text-blue-800">
                                {{ ucfirst(str_replace('_', ' ', $employee->role)) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <x-table-actions :actions="[
                                /*
                                [
                                    'route' => route('employees.show', $employee),
                                    'title' => 'View Employee',
                                    'icon' => 'view'
                                ],*/
                                [
                                    'route' => route('employees.edit', $employee),
                                    'title' => 'Edit Employee',
                                    'icon' => 'edit'
                                ],
                                [
                                    'route' => route('employees.client-meetings', $employee),
                                    'title' => 'View Clients',
                                    'icon' => 'users'
                                ],
                                [
                                    'route' => route('employees.meetings', $employee),
                                    'title' => 'View Meetings',
                                    'icon' => 'meetings'
                                ],
                                [
                                    'route' => route('employees.teams', $employee),
                                    'title' => 'View Teams',
                                    'icon' => 'team',
                                    'visible' => $employee->teamMembers->isNotEmpty(),
                                ],
                                [
                                    'route' => route('employees.destroy', $employee),
                                    'title' => 'Delete Employee',
                                    'icon' => 'delete',
                                    'method' => 'DELETE',
                                    'form' => true,
                                    'confirm' => 'Are you sure you want to delete this employee?',
                                    'visible' => auth()->user()->teamMembers->isEmpty(),
                                ]
                            ]" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                            No employees found. Click "Add Employee" to create one.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $employees->links() }}
    </div>
</div>
@endsection 