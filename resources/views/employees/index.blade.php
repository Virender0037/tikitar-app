@extends('layouts.app')

@section('content')
@php
    // ✅ Auto detect route set based on login guard
    $isSuperAdmin = auth('superadmin')->check();

    $createRoute = $isSuperAdmin ? route('admin.employees.create') : route('employees.create');
    $dataRoute   = $isSuperAdmin ? route('admin.employees.data')   : route('employees.data');
    $exportRoute = $isSuperAdmin ? route('admin.employees.export') : route('employees.export');
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                Employees
            </h2>
            @if(!$isSuperAdmin)
            <x-button href="{{ $createRoute }}" variant="primary">
                <x-icon name="plus" size="4" class="mr-2" />
                Add Employee
            </x-button>
            @endif        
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

    {{-- Filters --}}
    <div class="bg-white shadow rounded-lg p-4 mb-4">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Meeting date range</label>
                <select id="rangePreset" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="today">Today</option>
                    <option value="yesterday">Yesterday</option>
                    <option value="last7">Last 7 days</option>
                    <option value="last30">Last 30 days</option>
                    <option value="thisMonth" selected>This month</option>
                    <option value="custom">Custom range</option>
                </select>
            </div>

            <div id="customStartWrap" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">Start</label>
                <input type="date" id="startDate" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div id="customEndWrap" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">End</label>
                <input type="date" id="endDate" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <button id="applyFilters" class="inline-flex justify-center w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                    Apply
                </button>
            </div>

            <div>
                <a id="exportCsv" href="#" class="inline-flex justify-center w-full px-4 py-2 bg-white text-gray-700 border border-gray-300 text-sm font-medium rounded-md hover:bg-gray-50">
                    Export CSV
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table id="employees-table" class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee ID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Designation</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                    @if(!$isSuperAdmin)
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Meeting Count</th>
                    @endif
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<!-- jQuery DataTables (CDN) -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script>
$(function () {
  // ------- URLs -------
  const dataUrl   = @json($dataRoute);
  const exportUrl = @json($exportRoute);

  // ------- Date helpers -------
  const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
  const todayRange     = () => { const n = new Date(); return [fmt(n), fmt(n)]; };
  const yesterdayRange = () => { const d = new Date(); d.setDate(d.getDate()-1); return [fmt(d), fmt(d)]; };
  const lastNDays      = (n) => { const e=new Date(); const s=new Date(); s.setDate(s.getDate()-(n-1)); return [fmt(s), fmt(e)]; };
  const thisMonthRange = () => { const n=new Date(); const s=new Date(n.getFullYear(), n.getMonth(), 1); return [fmt(s), fmt(n)]; };

  // ------- Elements -------
  const presetEl  = document.getElementById('rangePreset');
  const startEl   = document.getElementById('startDate');
  const endEl     = document.getElementById('endDate');
  const startWrap = document.getElementById('customStartWrap');
  const endWrap   = document.getElementById('customEndWrap');
  const exportBtn = document.getElementById('exportCsv');

  let currentStart, currentEnd;
  // default = this month (matches controller fallback)
  [currentStart, currentEnd] = thisMonthRange();
  startEl.value = currentStart;
  endEl.value   = currentEnd;

  function updateExportLink() {
    const params = new URLSearchParams({ start_date: currentStart || '', end_date: currentEnd || '' });
    exportBtn.href = `${exportUrl}?${params.toString()}`;
  }

  presetEl.addEventListener('change', () => {
    const isCustom = presetEl.value === 'custom';
    startWrap.classList.toggle('hidden', !isCustom);
    endWrap.classList.toggle('hidden', !isCustom);

    if (!isCustom) {
      switch (presetEl.value) {
        case 'today':     [currentStart, currentEnd] = todayRange(); break;
        case 'yesterday': [currentStart, currentEnd] = yesterdayRange(); break;
        case 'last7':     [currentStart, currentEnd] = lastNDays(7); break;
        case 'last30':    [currentStart, currentEnd] = lastNDays(30); break;
        case 'thisMonth': [currentStart, currentEnd] = thisMonthRange(); break;
      }
      startEl.value = currentStart; endEl.value = currentEnd;
    }
  });

  // ------- DataTable -------
  const table = $('#employees-table').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
      url: dataUrl,
      data: function (d) {
        d.start_date = currentStart;
        d.end_date   = currentEnd;
      },
      error: function (xhr) {
        console.error('❌ AJAX error', xhr.status, xhr.responseText);
        alert('Employees AJAX failed: ' + xhr.status);
      }
    },
    columns: [
      { data: 'employee_id',
        render: function (d) { return `<div class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${d ?? ''}</div>`; }
      },
      { data: 'name',
        render: function (d) { return `<div class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${d ?? ''}</div>`; }
      },
      { data: 'department',
        render: function (d) { return `<div class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${d ?? 'N/A'}</div>`; }
      },
      { data: 'designation',
        render: function (d) { return `<div class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${d ?? ''}</div>`; }
      },
      { data: 'role_badge', orderable: false, searchable: false,
        render: function (d) { return `<div class="px-6 py-4 whitespace-nowrap text-sm">${d}</div>`; }
      },
      @if(!$isSuperAdmin)
      { data: 'meeting_count',
        render: function (d) { return `<div class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${d ?? 0}</div>`; }
      },
      @endif
      { data: 'action_html', orderable: false, searchable: false,
        render: function (d) { return `<div class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">${d}</div>`; }
      },
      { data: 'created_at', visible: false, searchable: false } // default sort column
    ],
    order: [[{{ $isSuperAdmin ? 6 : 7 }}, 'desc']],
    pageLength: 10,
  });

  updateExportLink();

  document.getElementById('applyFilters')?.addEventListener('click', function () {
    if (presetEl.value === 'custom' && startEl.value && endEl.value) {
      currentStart = startEl.value;
      currentEnd   = endEl.value;
    }
    table.ajax.reload();
    updateExportLink();
  });
});
</script>
@endpush
