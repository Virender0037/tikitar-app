@extends('layouts.app')
@section('title', 'Meeting Location')

@section('content')
<style>
    body {
      font-family: Arial, sans-serif;
    }
    .tabs {
      display: flex;
      border-bottom: 1px solid #ccc;
    }
    .tab {
      padding: 10px 20px;
      cursor: pointer;
      background: #f4f4f4;
      border: 1px solid #ccc;
      border-bottom: none;
      margin-right: 5px;
    }
    .tab.active {
      background: white;
      /* border-top: 2px solid #007bff; */
      font-weight: bold;
    }
    .tab-content {
      border: 1px solid #ccc;
      padding: 20px;
      min-height: 150px;
    }
    .tab-pane {
      display: none;
    }
    .tab-pane.active {
      display: block;
    }
</style>
<div class="tabs">
  <div class="tab active" onclick="switchTab('meeting')">Meeting Location</div>
  <!-- <div class="tab" onclick="switchTab('periodic')">Periodic Location</div>
  <div class="tab" onclick="switchTab('active')">Active Location</div> -->
</div>

<div class="tab-content">
  <div id="meeting" class="tab-pane active">
    @if($hasLocation)
      <div id="map" style="height: 500px; width: 100%;"></div>
    @else
      <div class="p-6 text-center text-gray-500 text-lg font-semibold">
        No location available for this meeting
      </div>
    @endif
  </div>
  <div id="periodic" class="tab-pane">No periodic location available</div>
  <div id="active" class="tab-pane">No active location available</div>
</div>
@endsection

@push('scripts')
<script>
function switchTab(tabId) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
  document.querySelector(`.tab[onclick*="${tabId}"]`).classList.add('active');
  document.getElementById(tabId).classList.add('active');
}
</script>
@if($hasLocation)
  <script>
    window.initMap = function () {
      const lat = parseFloat("{{ $meetings->latitude }}");
      const lng = parseFloat("{{ $meetings->longitude }}");
      if (Number.isNaN(lat) || Number.isNaN(lng)) {
        console.error("Invalid coordinates:", { lat, lng });
        document.getElementById('map').innerHTML =
          '<div style="padding:1rem;color:#6b7280;">Invalid coordinates for this meeting.</div>';
        return;
      }

      const mapOptions = {
        center: { lat, lng },
        zoom: 13,
        mapTypeControl: false,
        streetViewControl: false,
        fullscreenControl: true,
      };

      const mapId = "{{ config('services.google.maps.map_id') }}";
      if (mapId) mapOptions.mapId = mapId;

      const map = new google.maps.Map(document.getElementById('map'), mapOptions);

      // Prefer AdvancedMarkerElement if mapId exists; else fallback to classic Marker
      if (mapId && google.maps.marker?.AdvancedMarkerElement) {
        new google.maps.marker.AdvancedMarkerElement({
          map,
          position: { lat, lng },
          title: "{{ $meetings->client->name ?? 'Meeting Location' }}",
        });
      } else {
        new google.maps.Marker({
          map,
          position: { lat, lng },
          title: "{{ $meetings->client->name ?? 'Meeting Location' }}",
        });
      }
    };
  </script>

  <script
    src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps.key') }}&v=weekly&libraries=marker&loading=async&callback=initMap"
    async defer></script>
@endif
@endpush
