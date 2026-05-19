@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="py-8">
  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white shadow-sm sm:rounded-lg">
      <div class="p-6 border-b">

        <div class="flex justify-between items-center mb-4">
          <h2 class="text-2xl font-semibold text-gray-800">Notifications</h2>
          <a href="{{ route('notifications.create') }}"
             class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded text-sm">
            + Create Notification
          </a>
        </div>

        @if(session('success'))
          <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
          </div>
        @endif

        <div class="overflow-x-auto">
          <table id="notifications-table" class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Target</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Once?</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Scheduled At</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Recurring Time</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script>
$(function () {
  const dataUrl = @json(route('notifications.data'));
  const isAdmin = @json(auth()->user()->role === 'admin');

  $('#notifications-table').DataTable({
    processing: true,
    serverSide: true,
    ajax: { url: dataUrl },
    columns: [
      { data: 'title', render: d => `<div class="px-4 py-3 text-sm font-medium text-gray-900">${d||''}</div>` },
      { data: 'target_type', render: d => `<div class="px-4 py-3 text-sm text-gray-700">${d||''}</div>` },
      { data: 'send_once', render: d => `<div class="px-4 py-3 text-sm text-gray-700">${d||''}</div>` },
      { data: 'scheduled_at', render: d => `<div class="px-4 py-3 text-sm text-gray-700">${d||''}</div>` },
      { data: 'recurring_time', render: d => `<div class="px-4 py-3 text-sm text-gray-700">${d||''}</div>` },
      { data: 'status', render: d => `<div class="px-4 py-3 text-sm text-gray-700">${d||''}</div>` },
      { data: null, orderable:false, searchable:false, render: (row) => {
          const viewUrl = `{{ url('/notifications') }}/${row.id}`;
          const editUrl = `{{ url('/notifications') }}/${row.id}/edit`;

          let delForm = '';
          if (isAdmin) {
            delForm = `
              <form method="POST" action="{{ url('/notifications') }}/${row.id}"
                    onsubmit="return confirm('Delete this notification?')"
                    style="display:inline;">
                @csrf
                @method('DELETE')
                <button class="text-red-600 underline text-sm ml-2">Delete</button>
              </form>
            `;
          }

          return `
            <div class="px-4 py-3 text-sm">
              <a class="text-blue-600 underline" href="${viewUrl}">View</a>
              <a class="text-indigo-600 underline ml-2" href="${editUrl}">Edit</a>
              ${delForm}
            </div>
          `;
      }}
    ],
    pageLength: 10,
  });
});
</script>
@endpush
