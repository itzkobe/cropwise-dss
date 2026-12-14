{{-- Click the map (or use your location) to pin where this plot is. Expects $lat and $lng (may be null). --}}
@php
  $lat = old('latitude', $lat ?? null);
  $lng = old('longitude', $lng ?? null);
@endphp
<div x-data class="space-y-2">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <label class="label !mb-0">Plot location <span class="font-normal text-gray-500">(optional, tap the map to drop a pin)</span></label>
    <div class="flex gap-2 text-xs">
      <button type="button" id="pp-locate" class="rounded-md border border-brand px-3 py-1.5 font-medium text-brand hover:bg-brand-soft">Use my current location</button>
      <button type="button" id="pp-clear" class="rounded-md border border-gray-300 px-3 py-1.5 font-medium text-gray-600 hover:bg-gray-50">Clear pin</button>
    </div>
  </div>
  <div id="pp-map" class="h-64 rounded-xl bg-brand-bg"></div>
  <p id="pp-note" class="text-xs text-gray-500"></p>
  <input type="hidden" name="latitude" id="pp-lat" value="{{ $lat }}">
  <input type="hidden" name="longitude" id="pp-lng" value="{{ $lng }}">
  @error('latitude')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
  @error('longitude')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
</div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  (function () {
    const box = document.getElementById('pp-map'), note = document.getElementById('pp-note');
    const latIn = document.getElementById('pp-lat'), lngIn = document.getElementById('pp-lng');
    if (!window.L) { box.innerHTML = '<p class="p-4 text-sm text-gray-500">The map could not load. Check your internet connection and refresh. You can still save the plot without a location.</p>'; return; }
    const start = (latIn.value && lngIn.value) ? [parseFloat(latIn.value), parseFloat(lngIn.value)] : null;
    const map = L.map(box, { scrollWheelZoom: false }).setView(start || @js(\App\Models\Plot::DEFAULT_CENTER), start ? 17 : 10);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, attribution: 'Tiles © Esri' }).addTo(map);
    let pin = null;
    const show = () => { note.textContent = pin ? 'Pinned at ' + pin.getLatLng().lat.toFixed(5) + ', ' + pin.getLatLng().lng.toFixed(5) + '. Drag the pin to adjust.' : 'No pin yet. Tap the map where your plot is.'; };
    const save = () => { const p = pin.getLatLng(); latIn.value = p.lat.toFixed(7); lngIn.value = p.lng.toFixed(7); show(); };
    const place = (ll, zoom) => {
      if (!pin) { pin = L.marker(ll, { draggable: true }).addTo(map); pin.on('dragend', save); } else { pin.setLatLng(ll); }
      if (zoom) map.setView(ll, zoom);
      save();
    };
    if (start) { pin = L.marker(start, { draggable: true }).addTo(map); pin.on('dragend', save); }
    show();
    map.on('click', e => place(e.latlng));
    document.getElementById('pp-clear').addEventListener('click', () => { if (pin) { map.removeLayer(pin); pin = null; } latIn.value = ''; lngIn.value = ''; show(); });
    document.getElementById('pp-locate').addEventListener('click', () => {
      if (!navigator.geolocation) { note.textContent = 'Your browser cannot share its location. Tap the map instead.'; return; }
      note.textContent = 'Finding your location…';
      navigator.geolocation.getCurrentPosition(
        pos => place([pos.coords.latitude, pos.coords.longitude], 17),
        () => { note.textContent = 'Could not get your location. Allow location access, or tap the map instead.'; },
        { enableHighAccuracy: true, timeout: 10000 });
    });
  })();
</script>
