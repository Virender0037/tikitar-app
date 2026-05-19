@extends('layouts.app')

@section('title', 'Meetings')

@section('content')
<div class="py-12">
  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
      <div class="p-6 bg-white border-b border-gray-200">

        <div class="flex justify-between items-center mb-6">
          <h2 class="text-2xl font-semibold text-gray-800">{{ $employeeName ?? auth('sanctum')->user()->name }}</h2>

          <div class="flex items-center gap-3">
            <select id="rangePreset" class="border border-gray-300 rounded px-3 py-2 text-sm">
              <option value="all">All time</option>
              <option value="last7" selected>Last 7 days</option>
              <option value="yesterday">Yesterday</option>
              <option value="last7">Last 7 days</option>
              <option value="last30">Last 30 days</option>
              <option value="thisMonth">This month</option>
              <option value="custom">Custom range</option>
            </select>

            <input type="date" id="startDate" class="border border-gray-300 rounded px-2 py-2 text-sm hidden">
            <input type="date" id="endDate" class="border border-gray-300 rounded px-2 py-2 text-sm hidden">

            <button id="applyFilters" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded text-sm">
              Apply
            </button>

            <button id="togglePeriodic" type="button"
              class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded text-sm">
              Hide Periodic
            </button>

            <a id="exportCsv" href="#" class="bg-white border border-gray-300 px-3 py-2 rounded text-sm hover:bg-gray-50">
              Export CSV
            </a>

            <a href="{{ route('employees.index') }}" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded text-sm">
              Back
            </a>
          </div>
        </div>

        {{-- MAP: All meeting + periodic locations --}}
        <div class="mb-6">
          <h3 class="text-lg font-semibold mb-2">All Meeting Locations</h3>
          <div id="meetings-map" style="height: 420px; width: 100%; border-radius: 8px; border: 1px solid #eee;"></div>
          <div id="map-empty" class="text-sm text-gray-500 mt-2 hidden">No locations found in this range.</div>
        </div>

        @if(session('success'))
          <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline">{{ session('success') }}</span>
          </div>
        @endif

        <div class="overflow-x-auto">
          <table id="meetings-table" class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Client</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Contact Person Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Comments</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attachment</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>

        <!-- Comments Modal -->
        <div id="commentOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden"></div>
        <div id="commentModal" class="fixed z-50 top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-white p-6 w-full max-w-md rounded-lg shadow-lg hidden">
          <h2 class="text-lg font-semibold mb-4">Comment</h2>
          <p id="commentText" class="text-gray-700 whitespace-pre-wrap"></p>
          <div class="mt-4 text-right">
            <button id="closeComment" class="px-4 py-2 bg-gray-700 text-white rounded hover:bg-gray-800">Close</button>
          </div>
        </div>

        <!-- Attachment Modal -->
        <div id="attachOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden"></div>
        <div id="attachModal" class="fixed z-50 top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-white p-6 w-full max-w-xl rounded-lg shadow-lg hidden">
          <h2 class="text-lg font-semibold mb-4">Visiting Card Attachment</h2>
          <img id="attachImg" class="w-full rounded border hidden" alt="Visiting Card" />
          <a id="attachLink" href="#" target="_blank" class="text-blue-500 underline hidden">Download File</a>
          <div class="mt-4 text-right">
            <button id="closeAttach" class="px-4 py-2 bg-gray-700 text-white rounded hover:bg-gray-800">Close</button>
          </div>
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
  const dataUrl   = @json(route('meetings.data'));
  const exportUrl = @json(route('meetings.export'));
  const EMPLOYEE_ID = @json($employeeId ?? null);

  const fmt = (d) => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
  const todayRange     = () => { const n=new Date(); return [fmt(n), fmt(n)]; };
  const yesterdayRange = () => { const d=new Date(); d.setDate(d.getDate()-1); return [fmt(d), fmt(d)]; };
  const lastNDays      = (n) => { const e=new Date(); const s=new Date(); s.setDate(s.getDate()-(n-1)); return [fmt(s), fmt(e)]; };
  const thisMonthRange = () => { const n=new Date(); const s=new Date(n.getFullYear(), n.getMonth(), 1); return [fmt(s), fmt(n)]; };

  const presetEl  = document.getElementById('rangePreset');
  const startEl   = document.getElementById('startDate');
  const endEl     = document.getElementById('endDate');
  const applyBtn  = document.getElementById('applyFilters');
  const exportBtn = document.getElementById('exportCsv');

  let currentStart = '';
  let currentEnd   = '';

  function setPreset(preset) {
    switch (preset) {
      case 'today':     [currentStart, currentEnd] = todayRange(); break;
      case 'yesterday': [currentStart, currentEnd] = yesterdayRange(); break;
      case 'last7':     [currentStart, currentEnd] = lastNDays(7); break;
      case 'last30':    [currentStart, currentEnd] = lastNDays(30); break;
      case 'thisMonth': [currentStart, currentEnd] = thisMonthRange(); break;
      case 'custom':
        startEl.classList.remove('hidden');
        endEl.classList.remove('hidden');
        return;
      default:
        currentStart = '';
        currentEnd = '';
    }

    startEl.classList.add('hidden');
    endEl.classList.add('hidden');
    startEl.value = currentStart;
    endEl.value   = currentEnd;
  }

  presetEl.addEventListener('change', () => setPreset(presetEl.value));
  setPreset('last7');
  applyBtn.addEventListener('click', () => {
    if (presetEl.value === 'custom') {
      currentStart = startEl.value || '';
      currentEnd   = endEl.value || '';
    }

    table.ajax.reload();
    updateExportLink();
    setTimeout(window.__refreshMeetingsMapMarkers, 50);
  });

  function updateExportLink() {
    const params = new URLSearchParams({
      start_date: currentStart || '',
      end_date: currentEnd || '',
      employee_id: EMPLOYEE_ID || ''
    });
    exportBtn.href = `${exportUrl}?${params.toString()}`;
  }

  const table = $('#meetings-table').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
      url: dataUrl,
      data: function (d) {
        d.start_date = currentStart;
        d.end_date   = currentEnd;
        if (EMPLOYEE_ID) d.employee_id = EMPLOYEE_ID;
      },
      error: function (xhr) {
        console.error('Meetings AJAX error', xhr.status, xhr.responseText);
        alert('Meetings AJAX failed: ' + xhr.status);
      }
    },
    columns: [
      { data: 'client', render: (d) => `<div class="px-6 py-4 text-sm font-medium text-gray-900">${d || 'Unknown'}</div>` },
      { data: 'contact_name', render: (d) => `<div class="px-6 py-4 text-sm text-gray-900">${d || 'Unknown'}</div>` },
      { data: 'email', render: (d) => `<div class="px-6 py-4 text-sm text-gray-900">${d || ''}</div>` },
      { data: 'date', render: (d) => `<div class="px-6 py-4 text-sm text-gray-900">${d || ''}</div>` },
      {
        data: null,
        orderable: false,
        searchable: false,
        render: (row) => {
          if (row.has_comments) {
            const esc = (s) => $('<div/>').text(s).html();
            return `<button type="button" class="px-6 py-4 text-sm text-blue-600 underline"
                    data-comment="${esc(row.comments)}"
                    onclick="window.showMeetingComment(this)">View Comment</button>`;
          }
          return `<span class="px-6 py-4 text-sm text-gray-400 italic">No comment</span>`;
        }
      },
      {
        data: 'attachment',
        orderable: false,
        searchable: false,
        render: (url) => {
          if (url) {
            const esc = (s) => $('<div/>').text(s).html();
            const isImage = /\.(png|jpe?g|gif|webp|bmp|svg)$/i.test(url);

            if (isImage) {
              return `
                <div class="px-6 py-4">
                  <img
                    src="${esc(url)}"
                    data-attachment="${esc(url)}"
                    onclick="window.showMeetingAttachment(this)"
                    class="w-10 h-10 object-cover rounded cursor-pointer border"
                    alt="Attachment"
                  />
                </div>
              `;
            }

            return `
              <button type="button" class="px-6 py-4 text-sm text-blue-600 underline"
                data-attachment="${esc(url)}"
                onclick="window.showMeetingAttachment(this)">
                View Attachment
              </button>
            `;
          }

          return `<span class="px-6 py-4 text-sm text-gray-400 italic">No attachment</span>`;
        }
      },
      { data: 'created_at', visible: false, searchable: false }
    ],
    order: [[6, 'desc']],
    pageLength: 10,
  });

  table.on('xhr', updateExportLink);
  updateExportLink();

  window.showMeetingComment = function(btn) {
    const text = btn.getAttribute('data-comment') || '';
    const overlay = document.getElementById('commentOverlay');
    const modal   = document.getElementById('commentModal');
    const body    = document.getElementById('commentText');

    body.textContent = text;
    overlay.classList.remove('hidden');
    modal.classList.remove('hidden');

    document.getElementById('closeComment').onclick = () => {
      overlay.classList.add('hidden');
      modal.classList.add('hidden');
    };
  };

  window.showMeetingAttachment = function(btn) {
    const url = btn.getAttribute('data-attachment') || '';
    const overlay = document.getElementById('attachOverlay');
    const modal   = document.getElementById('attachModal');
    const img     = document.getElementById('attachImg');
    const link    = document.getElementById('attachLink');

    if (!url) return;

    const isImage = /\.(png|jpe?g|gif|webp)$/i.test(url);
    if (isImage) {
      img.src = url;
      img.classList.remove('hidden');
      link.classList.add('hidden');
    } else {
      link.href = url;
      link.classList.remove('hidden');
      img.classList.add('hidden');
    }

    overlay.classList.remove('hidden');
    modal.classList.remove('hidden');

    document.getElementById('closeAttach').onclick = () => {
      overlay.classList.add('hidden');
      modal.classList.add('hidden');
    };
  };
});
</script>

<script>
(function () {
  const mapEl   = document.getElementById('meetings-map');
  const emptyEl = document.getElementById('map-empty');
  const startEl = document.getElementById('startDate');
  const endEl   = document.getElementById('endDate');
  const togglePeriodicBtn = document.getElementById('togglePeriodic');

  const EMPLOYEE_ID = @json($employeeId ?? null);

  let map, info;
  let markers = [];
  let showPeriodic = true;

  function buildLocationsUrl() {
    const base = @json(route('meetings.locations'));
    const p = new URLSearchParams();

    if (startEl?.value) p.set('start_date', startEl.value);
    if (endEl?.value) p.set('end_date', endEl.value);
    if (EMPLOYEE_ID) p.set('employee_id', EMPLOYEE_ID);

    return `${base}?${p.toString()}`;
  }

  function clearMarkers() {
    markers.forEach(item => item.marker.setMap(null));
    markers = [];
  }

  function getMarkerIcon(type) {
    if (type === 'periodic') {
      return { url: '/images/grey.png' };
    }

    return { url: '/images/red.png' };
  }

  function esc(s) {
    return String(s ?? '').replace(/[&<>"]/g, ch => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;'
    }[ch]));
  }

  function applyPeriodicVisibility() {
    markers.forEach(item => {
      if (item.type === 'periodic') {
        item.marker.setMap(showPeriodic ? map : null);
      }
    });

    if (togglePeriodicBtn) {
      togglePeriodicBtn.textContent = showPeriodic ? 'Hide Periodic' : 'Show Periodic';
    }
  }

  async function refreshMarkers() {
    if (!map) return;

    clearMarkers();
    emptyEl.classList.add('hidden');

    try {
      const res = await fetch(buildLocationsUrl(), { credentials: 'same-origin' });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);

      const data = await res.json();

      if (!Array.isArray(data) || data.length === 0) {
        emptyEl.classList.remove('hidden');
        return;
      }

      const bounds = new google.maps.LatLngBounds();
      info = info || new google.maps.InfoWindow();

      data.forEach(d => {
        if (!Number.isFinite(d.lat) || !Number.isFinite(d.lng)) return;

        const marker = new google.maps.Marker({
          position: { lat: d.lat, lng: d.lng },
          map: d.type === 'periodic' && !showPeriodic ? null : map,
          title: d.title || (d.type === 'periodic' ? 'Periodic Location' : `Meeting #${d.id}`),
          icon: getMarkerIcon(d.type)
        });

        marker.addListener('click', () => {
          info.setContent(`
            <div style="min-width:220px">
              <strong>${d.type === 'periodic' ? 'Periodic Location' : esc(d.title)}</strong><br>
              <div>Type: ${esc(d.type || 'meeting')}</div>
              ${d.datetime ? `<div>📅 ${esc(d.datetime)}</div>` : ''}
              ${d.battery !== null && d.battery !== undefined && d.battery !== '' ? `<div>🔋 ${esc(d.battery)}%</div>` : ''}
              ${d.url ? `
                <div style="margin-top:6px">
                  <a href="${esc(d.url)}">Open meeting</a>
                </div>
              ` : ''}
            </div>
          `);

          info.open(map, marker);
        });

        markers.push({
          marker,
          type: d.type || 'meeting'
        });

        if (d.type !== 'periodic' || showPeriodic) {
          bounds.extend(marker.getPosition());
        }
      });

      applyPeriodicVisibility();

      const visibleMarkers = markers.filter(item => item.marker.getMap());

      if (visibleMarkers.length > 1) {
        const visibleBounds = new google.maps.LatLngBounds();
        visibleMarkers.forEach(item => visibleBounds.extend(item.marker.getPosition()));
        map.fitBounds(visibleBounds);
      } else if (visibleMarkers.length === 1) {
        map.setCenter(visibleMarkers[0].marker.getPosition());
        map.setZoom(14);
      } else {
        emptyEl.classList.remove('hidden');
      }
    } catch (e) {
      console.error('Map markers fetch failed:', e);
      emptyEl.classList.remove('hidden');
      emptyEl.textContent = 'Unable to load locations.';
    }
  }

  togglePeriodicBtn?.addEventListener('click', () => {
    showPeriodic = !showPeriodic;
    applyPeriodicVisibility();

    const visibleMarkers = markers.filter(item => item.marker.getMap());

    if (visibleMarkers.length > 1) {
      const visibleBounds = new google.maps.LatLngBounds();
      visibleMarkers.forEach(item => visibleBounds.extend(item.marker.getPosition()));
      map.fitBounds(visibleBounds);
    }
  });

  window.initMeetingsMapTop = function () {
    if (!mapEl) return;

    map = new google.maps.Map(mapEl, {
      center: { lat: 22.9734, lng: 78.6569 },
      zoom: 5,
      mapTypeControl: true,
      streetViewControl: false,
      fullscreenControl: true,
    });

    refreshMarkers();
  };

  window.__refreshMeetingsMapMarkers = refreshMarkers;
})();
</script>

<script
  src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps.key') }}&v=weekly&loading=async&callback=initMeetingsMapTop"
  async defer></script>
@endpush