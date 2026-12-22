{{-- Tap the corners of the plot to outline it. Expects $lat, $lng and $boundary (may be null). --}}
@php
  $lat = old('latitude', $lat ?? null);
  $lng = old('longitude', $lng ?? null);
  $boundary = old('boundary', $boundary ?? null);
  $boundary = is_string($boundary) ? json_decode($boundary, true) : $boundary;
@endphp
<div class="space-y-2">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <label class="label !mb-0">Plot outline <span class="font-normal text-gray-500">(optional, tap each corner of your plot)</span></label>
    <div class="flex flex-wrap gap-2 text-xs">
      <button type="button" id="pp-locate" class="rounded-md border border-brand px-3 py-1.5 font-medium text-brand hover:bg-brand-soft">Go to my location</button>
      <button type="button" id="pp-corner" class="rounded-md border border-brand px-3 py-1.5 font-medium text-brand hover:bg-brand-soft">Add corner where I stand</button>
      <button type="button" id="pp-undo" class="rounded-md border border-gray-300 px-3 py-1.5 font-medium text-gray-600 hover:bg-gray-50">Undo corner</button>
      <button type="button" id="pp-clear" class="rounded-md border border-gray-300 px-3 py-1.5 font-medium text-gray-600 hover:bg-gray-50">Clear</button>
    </div>
  </div>
  <div id="pp-map" class="h-64 rounded-xl bg-brand-bg" style="height: 22rem"></div>
  <p id="pp-note" class="text-xs text-gray-500" aria-live="polite"></p>
  <input type="hidden" name="latitude" id="pp-lat" value="{{ $lat }}">
  <input type="hidden" name="longitude" id="pp-lng" value="{{ $lng }}">
  <input type="hidden" name="boundary" id="pp-boundary" value="{{ $boundary ? json_encode($boundary) : '' }}">
  @foreach(['latitude', 'longitude', 'boundary', 'boundary.*'] as $field)
    @error($field)<p class="text-xs text-red-600">{{ $message }}</p>@enderror
  @endforeach
</div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/farm-map.js') }}"></script>
<script>
  (function () {
    const $ = id => document.getElementById(id);
    const box = $('pp-map'), note = $('pp-note'), latIn = $('pp-lat'), lngIn = $('pp-lng'), shapeIn = $('pp-boundary');
    if (!window.L || !window.FarmMap) { box.innerHTML = '<p class="p-4 text-sm text-gray-500">The map could not load. Check your internet connection and refresh. You can still save the plot without an outline.</p>'; return; }
    const areaIn = box.closest('form').querySelector('[name="area"]');
    let points = @js($boundary ?: []);
    let pin = (latIn.value && lngIn.value) ? [parseFloat(latIn.value), parseFloat(lngIn.value)] : null;
    const map = FarmMap.create(box, pin || @js(\App\Models\Plot::DEFAULT_CENTER), pin ? 17 : 10);
    const layer = L.layerGroup().addTo(map);

    const show = () => {
      const ha = FarmMap.hectares(points);
      if (points.length >= 3) {
        note.textContent = FarmMap.crosses(points)
          ? 'The lines cross each other. Undo, or drag the corners, so the outline goes around the plot once.'
          : ha > 1000
            ? 'That outline is ' + Math.round(ha).toLocaleString() + ' hectares, over the 1,000 limit. Clear it, zoom in on your plot, and try again.'
            : 'Outlined area: ' + ha.toFixed(2) + ' hectares. Drag a corner to adjust.';
      } else if (points.length) {
        note.textContent = points.length + ' of at least 3 corners. Keep tapping around the edge of your plot.';
      } else {
        note.textContent = pin ? 'Location pinned. Tap each corner to outline the plot.' : 'Zoom in on your plot, then tap its first corner.';
      }
    };

    const draw = () => {
      layer.clearLayers();
      const shape = points.length >= 3
        ? L.polygon(points, { color: '#ffffff', weight: 3, fillOpacity: 0.3 })
        : L.polyline(points, { color: '#ffffff', weight: 3 });
      shape.addTo(layer);
      points.forEach((p, i) => {
        const dot = L.marker(p, { draggable: true, icon: L.divIcon({ className: '', iconSize: [18, 18],
          html: '<span style="display:block;width:18px;height:18px;border-radius:50%;background:#fff;border:4px solid #1f6347;box-sizing:border-box"></span>' }) }).addTo(layer);
        dot.on('drag', e => { const at = e.target.getLatLng(); points[i] = [at.lat, at.lng]; shape.setLatLngs(points); });
        dot.on('dragend', changed);
      });
      if (!points.length && pin) L.marker(pin).addTo(layer);
    };

    // Runs only after the farmer edits, so a typed area is not replaced just by opening the page.
    function changed() {
      const complete = points.length >= 3;
      shapeIn.value = complete ? JSON.stringify(points.map(p => [+p[0].toFixed(7), +p[1].toFixed(7)])) : '';
      if (complete) {
        const c = L.latLngBounds(points).getCenter();
        pin = [c.lat, c.lng];
        const ha = FarmMap.hectares(points);
        if (areaIn && ha >= 0.01 && ha <= 1000 && !FarmMap.crosses(points)) areaIn.value = ha.toFixed(2);
      }
      latIn.value = pin ? pin[0].toFixed(7) : '';
      lngIn.value = pin ? pin[1].toFixed(7) : '';
      draw();
      show();
    }

    const add = ll => { if (points.length < 200) { points.push([ll.lat, ll.lng]); changed(); } };
    const locate = done => {
      if (!navigator.geolocation) { note.textContent = 'Your browser cannot share its location. Tap the map instead.'; return; }
      note.textContent = 'Finding your location…';
      navigator.geolocation.getCurrentPosition(
        pos => done(L.latLng(pos.coords.latitude, pos.coords.longitude), pos.coords.accuracy),
        () => { note.textContent = 'Could not get your location. Allow location access, or tap the map instead.'; },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 });
    };

    map.on('click', e => add(e.latlng));
    $('pp-undo').addEventListener('click', () => { points.pop(); changed(); });
    $('pp-clear').addEventListener('click', () => { points = []; pin = null; changed(); });
    $('pp-locate').addEventListener('click', () => locate(ll => {
      map.setView(ll, 17);
      if (!points.length) { pin = [ll.lat, ll.lng]; changed(); } else { show(); }
    }));
    $('pp-corner').addEventListener('click', () => locate((ll, accuracy) => {
      map.setView(ll, 17);
      add(ll);
      note.textContent += ' GPS accuracy: about ' + Math.round(accuracy) + ' m.';
    }));

    draw();
    show();
    if (points.length >= 3) map.fitBounds(points, { padding: [30, 30], maxZoom: 18 });
  })();
</script>
