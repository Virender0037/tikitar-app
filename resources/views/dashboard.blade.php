@extends('layouts.app')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <!-- Stats Cards -->
    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-indigo-600 bg-opacity-10">
                <svg class="w-8 h-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>
            @if(in_array(auth()->user()->role, ['account', 'sales_manager', 'sales']) && auth()->user()->reporting_to !== null)
                <div class="ml-4">
                    <h2 class="text-gray-600 text-sm">You are reporting to </h2>
                    <p class="text-xl font-medium text-gray-700">{{ auth()->user()->reportingTo ? auth()->user()->reportingTo->name : 'N/A' }}</p>
                </div>
            @else
                <div class="ml-4">
                    <h2 class="text-gray-600 text-sm">Total Team Meetings</h2>
                    <p class="text-2xl font-semibold text-gray-800">{{ $totalteammeetings }}</p>
                </div>
            @endif
        </div>
    </div>

    <!-- <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-600 bg-opacity-10">
                <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                </svg>
            </div>
            <div class="ml-4">
                <h2 class="text-gray-600 text-sm">Departments</h2>
                <p class="text-2xl font-semibold text-gray-800">{{ $totalDepartments }}</p>
            </div>
        </div>
    </div> -->

    <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-600 bg-opacity-10">
                <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
            </div>
            <div class="ml-4">
                <h2 class="text-gray-600 text-sm">Your meeting this month</h2>
                <p class="text-2xl font-semibold text-gray-800">{{ $mytotalmeetings }}</p>
            </div>
        </div>
    </div>
</div>
@endsection 