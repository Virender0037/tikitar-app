<!doctype html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Meetings: {{ $user->name }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background:#f5f5f5;
            margin:0;
            padding:20px;
        }
        .card {
            max-width:900px;
            margin:0 auto;
            background:#fff;
            border-radius:8px;
            box-shadow:0 2px 6px rgba(0,0,0,0.08);
            padding:24px;
        }
        h1 {
            margin:0 0 4px;
            font-size:22px;
        }
        .meta {
            font-size:13px;
            color:#777;
        }
        .top-bar{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:16px;
            gap: 12px;
        }
        .live-link{
            font-size:12px;
            color:#1976d2;
            text-decoration:none;
            display:inline-flex;
            align-items:center;
            gap:4px;
            white-space: nowrap;
        }
        .live-link span.icon{
            width:16px;
            height:16px;
            border-radius:3px;
            border:1px solid #1976d2;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            font-size:10px;
        }
        #map {
            width:100%;
            height:260px;
            border-radius:6px;
            overflow:hidden;
            margin-bottom:20px;
            background:#e0e0e0;
        }
        .summary {
            text-align:center;
            font-weight:bold;
            margin:10px 0 20px;
        }
        table {
            width:100%;
            border-collapse:collapse;
            background:#fff;
        }
        th, td {
            border:1px solid #e0e0e0;
            padding:8px;
            font-size:13px;
            text-align:left;
            vertical-align:top;
        }
        th {
            background:#f7f7f7;
        }
        .muted { color:#777; font-size:12px; }
        .no-data { text-align:center; padding:20px; color:#999; }
    </style>
</head>
<body>

@php
    use App\Models\Meeting;

    // Ensure $meetings is always a Collection
    if ($meetings instanceof Meeting) {
        $meetings = collect([$meetings]);
    }

    // Safe defaults
    $tz = $tz ?? 'Asia/Kolkata';

    // If $dateLabel is not passed from controller, derive from first meeting
    if (empty($dateLabel)) {
        $firstMeeting = $meetings->first();
        $dateLabel = $firstMeeting
            ? \Carbon\Carbon::parse($firstMeeting->meeting_date, 'UTC')
                ->setTimezone($tz)
                ->toFormattedDateString()
            : now($tz)->toFormattedDateString();
    }

    // Total meetings fallback
    $totalMeetings = $totalMeetings ?? $meetings->count();

    // Build markers if controller didn't already provide them
    if (!isset($markers)) {
        $markers = $meetings->map(function ($m) use ($tz) {
            return [
                'lat'      => $m->latitude,
                'lng'      => $m->longitude,
                'client'   => $m->client?->name ?? 'N/A',
                // time only (no date)
                'time'     => \Carbon\Carbon::parse($m->meeting_date, 'UTC')
                                ->setTimezone($tz)
                                ->format('h:i A'),
                'battery'  => $m->battery_percentage,
                'with'     => optional($m->clientcontactify)->contact_person
                                ?? optional($m->clientcontact)->contact_person
                                ?? '—',
            ];
        })->values();
    }

    // First meeting with coordinates for the "Live Location" shortcut
    $firstWithLocation = $meetings->first(function($m){
        return !empty($m->latitude) && !empty($m->longitude);
    });

    // Time formatter for table (time only)
    $fmtDateTime = function($m) use ($tz) {
        return \Carbon\Carbon::parse($m->meeting_date, 'UTC')
            ->setTimezone($tz)
            ->format('h:i A'); // time only
    };

    $meetingWith = function($m) {
        // Try to resolve a contact person
        return optional($m->clientcontactify)->contact_person
            ?? optional($m->clientcontact)->contact_person
            ?? '—';
    };
@endphp


<div class="card">
    <div class="top-bar">
        <div>
            <h1>Meetings : {{ $user->name }}</h1>
            <div class="meta">Date: {{ $dateLabel }}</div>
        </div>

        @if($firstWithLocation)
            @php
                $lat = $firstWithLocation->latitude;
                $lng = $firstWithLocation->longitude;
                $liveUrl = "https://www.google.com/maps?q={$lat},{$lng}";
            @endphp
            <a href="{{ $liveUrl }}" target="_blank" class="live-link">
                <span class="icon">📍</span>
                <span>Live Location</span>
            </a>
        @endif
    </div>

    {{-- GOOGLE MAP --}}
    <div id="map"></div>

    <div class="summary">
        Total Meetings: {{ $totalMeetings }}
    </div>

    @if($meetings->isEmpty())
        <div class="no-data">No meetings for this date.</div>
    @else
        <table>
            <thead>
            <tr>
                <th>Client Name</th>
                <th style="width:130px;">Time</th>
                <th style="width:150px;">Meeting with</th>
                <th>Comments</th>
                <th style="width:120px;">Attachments</th>
            </tr>
            </thead>
            <tbody>
            @foreach($meetings as $m)
                <tr>
                    <td>{{ $m->client?->name ?? 'N/A' }}</td>
                    <td>{{ $fmtDateTime($m) }}</td>
                    <td>{{ $meetingWith($m) }}</td>
                    <td>{{ $m->comments ?? '—' }}</td>
                    <td>
                        @if($m->visiting_card)
                            <a href="{{ asset('storage/'.$m->visiting_card) }}" target="_blank">
                                <img src="{{ asset('storage/'.$m->visiting_card) }}"
                                     alt="Attachment"
                                     style="width: 45px; height: 45px; object-fit: cover; border-radius: 4px; border: 1px solid #ccc;">
                            </a>
                        @else
                            <span class="muted">No attachments.</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

{{-- GOOGLE MAP SCRIPT --}}
<script>
    function initMeetingsMap() {
        const markers = @json($markers);
        const mapDiv  = document.getElementById('map');

        if (!markers.length || !mapDiv) {
            mapDiv.style.display = 'none';
            return;
        }

        const first = markers.find(m => m.lat && m.lng) || markers[0];
        const center = { lat: parseFloat(first.lat), lng: parseFloat(first.lng) };

        const map = new google.maps.Map(mapDiv, {
            center: center,
            zoom: 15, // closer zoom so cluster won't hide under 1 marker
        });

        // Auto-adjust map to show ALL markers
        const bounds = new google.maps.LatLngBounds();

        markers.forEach(m => {
            if (!m.lat || !m.lng) return;

            const pos = { lat: parseFloat(m.lat), lng: parseFloat(m.lng) };

            const marker = new google.maps.Marker({
                position: pos,
                map: map,
            });

            // InfoWindow content similar to your screenshot
            const content = `
                <div style="font-size:13px; min-width:160px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                        <span>🔋 ${m.battery ?? '-'}%</span>
                        <span>${m.time || ''}</span>
                    </div>
                    <div style="font-weight:bold; margin-bottom:2px;">
                        ${m.client || 'N/A'}
                    </div>
                    <div>
                        Meeting with: ${m.with || '—'}
                    </div>
                </div>
            `;

            const popup = new google.maps.OverlayView();

popup.onAdd = function () {
    const div = document.createElement("div");
    div.style.background = "#fff";
    div.style.borderRadius = "8px";
    div.style.boxShadow = "0 2px 6px rgba(0,0,0,0.2)";
    div.style.padding = "10px 12px";
    div.style.fontSize = "13px";
    div.style.position = "absolute";
    div.style.transform = "translate(-50%, -100%)";
    div.innerHTML = `
        <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
            <span>🔋 ${m.battery ?? '-'}%</span>
            <span>${m.time || ''}</span>
        </div>
        <div style="font-weight:bold; margin-bottom:2px;">
            ${m.client || 'N/A'}
        </div>
        <div>
            Meeting with: ${m.with || '—'}
        </div>
    `;

    this.div = div;

    const panes = this.getPanes();
    panes.floatPane.appendChild(div);
};

popup.draw = function () {
    const overlayProjection = this.getProjection();
    const posPixel = overlayProjection.fromLatLngToDivPixel(new google.maps.LatLng(pos.lat, pos.lng));

    if (this.div) {
        this.div.style.left = posPixel.x + "px";
        this.div.style.top = posPixel.y + "px";
    }
};

popup.onRemove = function () {
    if (this.div) {
        this.div.remove();
        this.div = null;
    }
};

// Show popup when marker is clicked
marker.addListener("click", () => {
    popup.setMap(map);
});

// Hide popup when clicking map (optional)
map.addListener("click", () => popup.setMap(null));


            bounds.extend(pos);
        });

        // Fit the map to show all markers properly
        if (!bounds.isEmpty()) {
            map.fitBounds(bounds);
        }
    }
</script>
<script async
    src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps.key') }}&callback=initMeetingsMap">
</script>
</body>
</html>
