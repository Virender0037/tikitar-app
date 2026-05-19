@extends('layouts.app')

@section('title', 'Create Notification')

@section('content')
<div class="py-8">
  <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white shadow-sm sm:rounded-lg">
      <div class="p-6 border-b">
        <h2 class="text-2xl font-semibold text-gray-800 mb-4">Create Notification</h2>

        @if($errors->any())
          <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <ul class="list-disc ml-5">
              @foreach($errors->all() as $e)
                <li>{{ $e }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route('notifications.store') }}">
          @csrf

          <div class="grid grid-cols-1 gap-4">

            <div>
              <label class="block text-sm font-medium text-gray-700">Target Type</label>
              <select name="target_type" id="target_type" class="mt-1 w-full border rounded px-3 py-2" required>
                <option value="all" {{ old('target_type')==='all' ? 'selected' : '' }}>All Users</option>
                <option value="team" {{ old('target_type')==='team' ? 'selected' : '' }}>Team (members + manager)</option>
                <option value="individual" {{ old('target_type')==='individual' ? 'selected' : '' }}>Individual Users</option>
              </select>
            </div>

            <div id="team_box" class="hidden">
              <label class="block text-sm font-medium text-gray-700">Select Team Manager</label>
              <select name="team_manager_id" class="mt-1 w-full border rounded px-3 py-2">
                <option value="">-- Select Manager --</option>
                @foreach($managers as $m)
                  <option value="{{ $m->id }}" {{ (string)old('team_manager_id')===(string)$m->id ? 'selected' : '' }}>
                    {{ $m->name }}
                  </option>
                @endforeach
              </select>
              <p class="text-xs text-gray-500 mt-1">Team = users whose reporting_to = selected manager + manager included.</p>
            </div>

            <div id="users_box" class="hidden">
              <label class="block text-sm font-medium text-gray-700">Select Users</label>
              <select name="user_ids[]" multiple class="mt-1 w-full border rounded px-3 py-2" size="8">
                @foreach($users as $u)
                  <option value="{{ $u->id }}" @if(collect(old('user_ids',[]))->contains($u->id)) selected @endif>
                    {{ $u->name }}
                  </option>
                @endforeach
              </select>
              <p class="text-xs text-gray-500 mt-1">Hold Ctrl/Command to select multiple.</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Title</label>
              <input type="text" name="title" value="{{ old('title') }}" class="mt-1 w-full border rounded px-3 py-2" required>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700">Body Template</label>
              <textarea name="body_template" rows="6" class="mt-1 w-full border rounded px-3 py-2" required>{{ old('body_template') }}</textarea>
              <p class="text-xs text-gray-500 mt-2">
                Placeholders:
                {name}, {total_meetings}, {today_count}, {yesterday_count}, {previous_meeting},
                {last_week}, {last_month}, {avg_7_days}, {avg_30_days}
              </p>
            </div>

            <div class="border rounded p-4">
              <div class="flex items-center gap-2">
                <input type="checkbox" name="send_immediately" value="1" id="send_immediately" {{ old('send_immediately') ? 'checked' : '' }}>
                <label for="send_immediately" class="text-sm font-medium text-gray-700">Send Immediately</label>
              </div>

              <div class="mt-3">
                <label class="block text-sm font-medium text-gray-700">Scheduled At (one-time)</label>
                <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at') }}" class="mt-1 w-full border rounded px-3 py-2">
                <p class="text-xs text-gray-500 mt-1">If not immediate and scheduled_at is empty, it will save as Draft.</p>
              </div>

              <div class="mt-3 flex items-center gap-2">
                <input type="checkbox" name="send_once" value="1" id="send_once" {{ old('send_once', true) ? 'checked' : '' }}>
                <label for="send_once" class="text-sm font-medium text-gray-700">Send Once</label>
              </div>

              <div class="mt-3 flex items-center gap-2">
                <input type="checkbox" name="recurring_daily" value="1" id="recurring_daily" {{ old('recurring_daily') ? 'checked' : '' }}>
                <label for="recurring_daily" class="text-sm font-medium text-gray-700">Recurring Daily at Time (skips Sunday)</label>
              </div>

              <div class="mt-3" id="recurring_time_box" style="display:none;">
                <label class="block text-sm font-medium text-gray-700">Recurring Time (HH:MM)</label>
                <input type="time" name="recurring_time" value="{{ old('recurring_time') }}" class="mt-1 w-full border rounded px-3 py-2">
              </div>
            </div>

            <div class="flex gap-3">
              <button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded">
                Save
              </button>
              <a href="{{ route('notifications.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded">
                Cancel
              </a>
            </div>

          </div>
        </form>

      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function(){
  const target = document.getElementById('target_type');
  const teamBox = document.getElementById('team_box');
  const usersBox = document.getElementById('users_box');

  function syncTarget() {
    const v = target.value;
    teamBox.classList.toggle('hidden', v !== 'team');
    usersBox.classList.toggle('hidden', v !== 'individual');
  }
  target.addEventListener('change', syncTarget);
  syncTarget();

  const recurring = document.getElementById('recurring_daily');
  const recurringTimeBox = document.getElementById('recurring_time_box');
  const sendOnce = document.getElementById('send_once');

  function syncRecurring() {
    const on = recurring.checked;
    recurringTimeBox.style.display = on ? 'block' : 'none';
    // If recurring is enabled, send_once should be off
    if (on) sendOnce.checked = false;
  }
  recurring.addEventListener('change', syncRecurring);
  syncRecurring();
})();
</script>
@endpush
