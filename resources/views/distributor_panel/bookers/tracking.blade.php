@extends('distributor_panel.layout.app')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-1 text-dark">
                <i class="fas fa-location-dot text-primary me-2"></i>
                Live Order Booker GPS Tracking
            </h4>
            <span class="text-muted small">Real-time field location, assigned area shops, and daily route history (auto-refreshes every 10s)</span>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <input type="date" id="trackingDate" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
            <a href="{{ route('distributor.bookers.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="fas fa-arrow-left me-1"></i> Back to Bookers
            </a>
        </div>
    </div>

    <div class="row g-3">
        {{-- Left Sidebar: Bookers List --}}
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white border-bottom py-2.5 d-flex justify-content-between align-items-center">
                    <strong class="small text-uppercase text-secondary">Order Bookers</strong>
                    <button class="btn btn-sm btn-light border rounded-pill px-2.5" onclick="fetchTrackingData()">
                        <i class="fas fa-sync-alt"></i> Refresh
                    </button>
                </div>
                <div class="list-group list-group-flush" id="bookerList" style="max-height: 540px; overflow-y: auto;">
                    <div class="p-4 text-center text-muted small">Loading bookers...</div>
                </div>
            </div>
        </div>

        {{-- Right Map --}}
        <div class="col-12 col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div id="liveMap" style="height: 580px; width: 100%;"></div>
            </div>
        </div>
    </div>
</div>

<script>
const map = L.map('liveMap').setView([24.8607, 67.0011], 12); // Default Karachi
L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
    subdomains: 'abcd',
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap &copy; CARTO'
}).addTo(map);

let selectedBookerId = null;
let bookerMarkers = {};
let routeLayer = null;
let shopMarkersLayer = L.layerGroup().addTo(map);
let fittedOnce = false;

function selectBooker(id) {
    selectedBookerId = (selectedBookerId === id) ? null : id;
    fetchTrackingData();
}

function fetchTrackingData() {
    const date = document.getElementById('trackingDate').value;
    let url = "{{ route('distributor.bookers.tracking.live') }}?date=" + encodeURIComponent(date);
    if (selectedBookerId) {
        url += "&booker_id=" + selectedBookerId;
    }

    fetch(url)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            renderBookerList(data.bookers);
            renderBookerMarkers(data.bookers);
            renderRouteAndShops(data.route || [], data.shops || []);
        })
        .catch(err => console.error('Tracking fetch error:', err));
}

function renderBookerList(bookers) {
    const list = document.getElementById('bookerList');
    if (!bookers.length) {
        list.innerHTML = '<div class="p-4 text-center text-muted small">No order bookers registered yet.</div>';
        return;
    }

    list.innerHTML = bookers.map(b => {
        const activeClass = (selectedBookerId === b.id) ? 'bg-primary-subtle border-start border-4 border-primary' : '';
        const statusBadge = b.is_online
            ? '<span class="badge bg-success rounded-pill">Online</span>'
            : '<span class="badge bg-secondary rounded-pill">Offline</span>';
        const areas = (b.assigned_areas && b.assigned_areas.length) ? b.assigned_areas.join(', ') : 'No area assigned';
        const coords = (b.last_lat && b.last_lng) ? `${b.last_lat.toFixed(5)}, ${b.last_lng.toFixed(5)}` : 'No GPS yet';

        return `
            <button type="button" class="list-group-item list-group-item-action p-3 text-start ${activeClass}" onclick="selectBooker(${b.id})">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong class="text-dark">${b.name}</strong>
                    ${statusBadge}
                </div>
                <div class="small text-muted mb-1"><i class="fas fa-map-pin me-1"></i>Areas: ${areas}</div>
                <div class="small text-secondary"><i class="fas fa-clock me-1"></i>Last seen: ${b.last_seen_at}</div>
                <div class="small text-muted font-monospace mt-1">${coords}</div>
            </button>
        `;
    }).join('');
}

function renderBookerMarkers(bookers) {
    const bounds = [];
    bookers.forEach(b => {
        if (!b.last_lat || !b.last_lng) return;
        const pos = [b.last_lat, b.last_lng];
        bounds.push(pos);

        const popupHtml = `
            <strong>${b.name}</strong><br>
            Status: ${b.is_online ? 'Online' : 'Offline'}<br>
            Last seen: ${b.last_seen_at}<br>
            Areas: ${(b.assigned_areas || []).join(', ') || 'N/A'}
        `;

        if (bookerMarkers[b.id]) {
            bookerMarkers[b.id].setLatLng(pos).setPopupContent(popupHtml);
        } else {
            bookerMarkers[b.id] = L.marker(pos).addTo(map).bindPopup(popupHtml);
        }
    });

    if (!fittedOnce && bounds.length) {
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
        fittedOnce = true;
    }
}

function renderRouteAndShops(route, shops) {
    if (routeLayer) {
        map.removeLayer(routeLayer);
        routeLayer = null;
    }
    shopMarkersLayer.clearLayers();

    if (route.length > 1) {
        const latlngs = route.map(pt => [pt.latitude, pt.longitude]);
        routeLayer = L.polyline(latlngs, { color: '#2563eb', weight: 4, opacity: 0.8 }).addTo(map);
    }

    shops.forEach(s => {
        if (!s.latitude || !s.longitude) return;
        L.circleMarker([s.latitude, s.longitude], {
            radius: 7,
            color: '#0f766e',
            fillColor: '#14b8a6',
            fillOpacity: 0.9
        })
        .bindPopup(`<strong>${s.shop_name}</strong><br>Area: ${s.area || '-'}`)
        .addTo(shopMarkersLayer);
    });
}

document.getElementById('trackingDate').addEventListener('change', fetchTrackingData);
fetchTrackingData();
setInterval(fetchTrackingData, 10000);
</script>
@endsection
