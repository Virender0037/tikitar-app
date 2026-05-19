@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-6">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                Departments
            </h2>
            <x-button href="{{ route('departments.create') }}" variant="primary">
                <x-icon name="plus" size="4" class="mr-2" />
                Add Department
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
                    <option value="last7" selected>Last 7 days</option>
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
        <table id="departments-table" class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Description</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
{{-- DataTables via CDN (no install) --}}
<link rel="stylesheet" href="https://cdn.datatables.net/2.0.8/css/dataTables.dataTables.min.css">
<script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const dataUrl   = @json(route('departments.data'));
  const exportUrl = @json(route('departments.export'));

  // ------- Date helpers -------
  const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
  const todayRange = () => { const n = new Date(); return [fmt(n), fmt(n)]; };
  const yesterdayRange = () => { const d = new Date(); d.setDate(d.getDate()-1); return [fmt(d), fmt(d)]; };
  const lastNDays = (n) => { const e=new Date(); const s=new Date(); s.setDate(s.getDate()-(n-1)); return [fmt(s), fmt(e)]; };
  const thisMonthRange = () => { const n=new Date(); const s=new Date(n.getFullYear(), n.getMonth(), 1); return [fmt(s), fmt(n)]; };

  // ------- Elements -------
  const presetEl  = document.getElementById('rangePreset');
  const startEl   = document.getElementById('startDate');
  const endEl     = document.getElementById('endDate');
  const startWrap = document.getElementById('customStartWrap');
  const endWrap   = document.getElementById('customEndWrap');
  const exportBtn = document.getElementById('exportCsv');

  // ------- Persist key -------
  const FILTER_KEY = 'departments_filters_v1';

  let currentStart, currentEnd;

  function updateExportLink() {
    const params = new URLSearchParams({ start_date: currentStart || '', end_date: currentEnd || '' });
    if (exportBtn) exportBtn.href = `${exportUrl}?${params.toString()}`;
  }

  function setCustomVisibility() {
    const isCustom = presetEl?.value === 'custom';
    startWrap?.classList.toggle('hidden', !isCustom);
    endWrap?.classList.toggle('hidden', !isCustom);
  }

  function applyPresetToDates() {
    if (!presetEl) return;

    if (presetEl.value !== 'custom') {
      switch (presetEl.value) {
        case 'today':     [currentStart, currentEnd] = todayRange(); break;
        case 'yesterday': [currentStart, currentEnd] = yesterdayRange(); break;
        case 'last7':     [currentStart, currentEnd] = lastNDays(7); break;
        case 'last30':    [currentStart, currentEnd] = lastNDays(30); break;
        case 'thisMonth': [currentStart, currentEnd] = thisMonthRange(); break;
        default:          [currentStart, currentEnd] = lastNDays(7); break;
      }
      if (startEl) startEl.value = currentStart;
      if (endEl)   endEl.value   = currentEnd;
    }
  }

  function saveFilters() {
    const payload = {
      preset: presetEl?.value || 'last7',
      start: currentStart || '',
      end: currentEnd || ''
    };
    localStorage.setItem(FILTER_KEY, JSON.stringify(payload));
  }

  function loadFilters() {
    try {
      const raw = localStorage.getItem(FILTER_KEY);
      if (!raw) return false;

      const saved = JSON.parse(raw);
      if (!saved || !saved.preset) return false;

      // set preset
      if (presetEl) presetEl.value = saved.preset;

      // set dates
      currentStart = saved.start || '';
      currentEnd   = saved.end || '';

      // for non-custom, recompute to keep it always correct (today/last7...)
      if (saved.preset !== 'custom') {
        switch (saved.preset) {
          case 'today':     [currentStart, currentEnd] = todayRange(); break;
          case 'yesterday': [currentStart, currentEnd] = yesterdayRange(); break;
          case 'last7':     [currentStart, currentEnd] = lastNDays(7); break;
          case 'last30':    [currentStart, currentEnd] = lastNDays(30); break;
          case 'thisMonth': [currentStart, currentEnd] = thisMonthRange(); break;
          default:          [currentStart, currentEnd] = lastNDays(7); break;
        }
      }

      if (startEl) startEl.value = currentStart;
      if (endEl)   endEl.value   = currentEnd;

      //setCustomVisibility();
      return true;
    } catch (e) {
      console.warn('Failed to load filters:', e);
      return false;
    }
  }

  // ------- Init defaults or restore -------
  const restored = loadFilters();
  if (!restored) {
    // Defaults to last 7 days
    if (presetEl) presetEl.value = 'last7';
    [currentStart, currentEnd] = lastNDays(7);
    if (startEl) startEl.value = currentStart;
    if (endEl)   endEl.value   = currentEnd;
    //setCustomVisibility();
  }

  if (presetEl) {
    presetEl.addEventListener('change', () => {
      //setCustomVisibility();
      //applyPresetToDates();
      updateExportLink();
    });
  }

  if (!window.DataTable) {
    console.error('❌ DataTables library not loaded');
    return;
  }

  // ------- DataTable -------
  const table = new DataTable('#departments-table', {
    processing: true,
    serverSide: true,
    ajax: {
      url: dataUrl,
      data: d => { d.start_date = currentStart; d.end_date = currentEnd; },
      error: (xhr) => {
        console.error('❌ AJAX error', xhr.status, xhr.responseText);
        alert('Departments AJAX failed: ' + xhr.status);
      }
    },
    columns: [
      { data: 'id', orderable: false, searchable: false,
        render: (data, type, row, meta) =>
          `<div class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${meta.row + 1 + meta.settings._iDisplayStart}</div>` },
      { data: 'name',
        render: (d) => `<div class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${d ?? ''}</div>` },
      { data: 'description',
        render: (d) => `<div class="px-6 py-4 text-sm text-gray-500">${d ?? ''}</div>` },
      { data: 'status_html',
        render: (d) => `<div class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${d}</div>` },
      { data: 'action_html', orderable: false, searchable: false,
        render: (d) => `<div class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">${d}</div>` },
      { data: 'created_at', visible: false, searchable: false }
    ],
    order: [[5, 'desc']],
    pageLength: 10,
  });

  // apply restored filter immediately
  table.ajax.reload();
  updateExportLink();

  const applyBtn = document.getElementById('applyFilters');
  if (applyBtn) {
    applyBtn.addEventListener('click', () => {
      if (presetEl?.value === 'custom' && startEl?.value && endEl?.value) {
        currentStart = startEl.value;
        currentEnd   = endEl.value;
      } else {
        //applyPresetToDates();
      }

      //saveFilters();       // ✅ save last applied filter
      table.ajax.reload();
      updateExportLink();
    });
  }
});
</script>
@endpush
