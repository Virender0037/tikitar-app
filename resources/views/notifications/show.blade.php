@extends('layouts.app')

@section('title', 'View Notification')

@section('content')
<div class="py-8">
  <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white shadow-sm sm:rounded-lg">
      <div class="p-6 border-b">
        <div class="flex justify-between items-center">
          <h2 class="text-2xl font-semibold text-gray-800">Notification #{{ $notification->id }}</h2>
          <div class="flex gap-2">
            <a href="{{ route('notifications.edit', $notification) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded text-sm">
              Edit
            </a>
            <a href="{{ route('notifications.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded text-sm">
              Back
            </a>
          </div>
        </div>

        <div class="mt-6 space-y-3 text-sm">
          <div><span class="font-semibold">Title:</span> {{ $notification->title }}</div>
          <div><span class="font-semibold">Target Type:</span> {{ $notification->target_type }}</div>
          <div><span class="font-semibold">Team Manager ID:</span> {{ $notification->team_manager_id ?? '-' }}</div>
          <div><span class="font-semibold">User IDs:</span> {{ $notification->user_ids ? implode(',', $notification->user_ids) : '-' }}</div>
          <div><span class="font-semibold">Send Immediately:</span> {{ $notification->send_immediately ? 'Yes' : 'No' }}</div>
          <div><span class="font-semibold">Scheduled At:</span> {{ $notification->scheduled_at?->format('Y-m-d H:i') ?? '-' }}</div>
          <div><span class="font-semibold">Send Once:</span> {{ $notification->send_once ? 'Yes' : 'No' }}</div>
          <div><span class="font-semibold">Recurring Daily:</span> {{ $notification->recurring_daily ? 'Yes' : 'No' }}</div>
          <div><span class="font-semibold">Recurring Time:</span> {{ $notification->recurring_time ?? '-' }}</div>
          <div><span class="font-semibold">Status:</span> {{ $notification->status }}</div>
          <div><span class="font-semibold">Last Sent At:</span> {{ $notification->last_sent_at?->format('Y-m-d H:i') ?? '-' }}</div>
          <div><span class="font-semibold">Body Template:</span></div>
          <pre class="bg-gray-50 border rounded p-3 whitespace-pre-wrap">{{ $notification->body_template }}</pre>

          <p class="text-xs text-gray-500">
            Recurring notifications skip Sundays only.
          </p>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection
