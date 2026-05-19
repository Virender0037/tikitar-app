@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                Categories
            </h2>
            <x-button href="{{ route('categories.create') }}" variant="primary">
                <x-icon name="plus" size="4" class="mr-2" />
                Add Category
            </x-button>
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
            <!-- <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date range</label>
                <select id="rangePreset" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="today">Today</option>
                    <option value="yesterday">Yesterday</option>
                    <option value="last7">Last 7 days</option>
                    <option value="last30">Last 30 days</option>
                    <option value="thisMonth">This month</option>
                    <option value="custom">Custom range</option>
                </select>
            </div> -->

            <div id="customStartWrap" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">Start</label>
                <input type="date" id="startDate" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div id="customEndWrap" class="hidden">
                <label class="block text-sm font-medium text-gray-700 mb-1">End</label>
                <input type="date" id="endDate" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <!-- <div>
                <button id="applyFilters" class="inline-flex justify-center w-full px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                    Apply
                </button>
            </div> -->

            <div>
                <a id="exportCsv" href="#" class="inline-flex justify-center w-full px-4 py-2 bg-white text-gray-700 border border-gray-300 text-sm font-medium rounded-md hover:bg-gray-50">
                    Export CSV
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table id="categories-table" class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script>
$(function () {

  const dataUrl   = @json(route('categories.data'));
  const exportUrl = @json(route('categories.export'));

  // ---- storage key (unique per page)
  const FILTER_KEY = 'categories_filters_v1';

  // ---- date helpers
  const fmt = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
  const todayRange     = () => { const n=new Date(); return [fmt(n), fmt(n)]; };
  const yesterdayRange = () => { const d=new Date(); d.setDate(d.getDate()-1); return [fmt(d), fmt(d)]; };
  const lastNDays      = n => { const e=new Date(); const s=new Date(); s.setDate(s.getDate()-(n-1)); return [fmt(s), fmt(e)]; };
  const thisMonthRange = () => { const n=new Date(); const s=new Date(n.getFullYear(), n.getMonth(), 1); return [fmt(s), fmt(n)]; };

  // ---- elements
  const presetEl  = document.getElementById('rangePreset');
  const startEl   = document.getElementById('startDate');
  const endEl     = document.getElementById('endDate');
  const startWrap = document.getElementById('customStartWrap');
  const endWrap   = document.getElementById('customEndWrap');
  const exportBtn = document.getElementById('exportCsv');

  let currentStart, currentEnd;

  // function toggleCustom() {
  //   const isCustom = presetEl.value === 'custom';
  //   startWrap.classList.toggle('hidden', !isCustom);
  //   endWrap.classList.toggle('hidden', !isCustom);
  // }

  // function applyPreset() {
  //   if (presetEl.value === 'custom') return;

  //   switch (presetEl.value) {
  //     case 'today':     [currentStart, currentEnd] = todayRange(); break;
  //     case 'yesterday': [currentStart, currentEnd] = yesterdayRange(); break;
  //     case 'last7':     [currentStart, currentEnd] = lastNDays(7); break;
  //     case 'last30':    [currentStart, currentEnd] = lastNDays(30); break;
  //     case 'thisMonth': [currentStart, currentEnd] = thisMonthRange(); break;
  //   }

  //   startEl.value = currentStart;
  //   endEl.value   = currentEnd;
  // }

  // function saveFilters() {
  //   localStorage.setItem(FILTER_KEY, JSON.stringify({
  //     preset: presetEl.value,
  //     start: currentStart,
  //     end: currentEnd
  //   }));
  // }

  // function loadFilters() {
  //   const raw = localStorage.getItem(FILTER_KEY);
  //   if (!raw) return false;

  //   const saved = JSON.parse(raw);
  //   presetEl.value = saved.preset;
  //   currentStart = saved.start;
  //   currentEnd   = saved.end;

  //   if (saved.preset !== 'custom') {
  //     applyPreset();
  //   }

  //   startEl.value = currentStart;
  //   endEl.value   = currentEnd;
  //   toggleCustom();
  //   return true;
  // }

  function updateExportLink() {
    exportBtn.href = `${exportUrl}?start_date=${currentStart}&end_date=${currentEnd}`;
  }

  // ---- init
  // if (!loadFilters()) {
  //   presetEl.value = 'last7';
  //   [currentStart, currentEnd] = lastNDays(7);
  //   startEl.value = currentStart;
  //   endEl.value   = currentEnd;
  //   toggleCustom();
  // }

  //presetEl.addEventListener('change', () => {
    //toggleCustom();
    //applyPreset();
    updateExportLink();
  //});

  // ---- DataTable
  const table = $('#categories-table').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
      url: dataUrl,
      data: d => {
        d.start_date = currentStart;
        d.end_date   = currentEnd;
      }
    },
    columns: [
      { data: 'id', orderable: false, searchable: false,
        render: (d,t,r,m) => m.row + 1 + m.settings._iDisplayStart
      },
      { data: 'name' },
      { data: 'description' },
      { data: 'status_html' },
      { data: 'action_html', orderable: false, searchable: false },
      { data: 'created_at', visible: false }
    ],
    order: [[5, 'desc']],
    pageLength: 10,
  });

  table.ajax.reload();
  updateExportLink();

  // ---- Apply button
  $('#applyFilters').on('click', function () {
    if (presetEl.value === 'custom') {
      currentStart = startEl.value;
      currentEnd   = endEl.value;
    } else {
      applyPreset();
    }

    //saveFilters();     // ✅ persist last filter
    table.ajax.reload();
    updateExportLink();
  });

});
</script>
@endpush
