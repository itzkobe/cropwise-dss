/* Shared helpers for the plot maps. Area uses the same formula as Plot::mappedArea(). */
window.FarmMap = {
  create(box, center, zoom) {
    const map = L.map(box, { scrollWheelZoom: false }).setView(center, zoom);
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
      { maxZoom: 19, maxNativeZoom: 17, attribution: 'Tiles © Esri' }).addTo(map);
    return map;
  },
  hectares(points) {
    if (points.length < 3) return 0;
    const rad = Math.PI / 180;
    let sum = 0;
    points.forEach((a, i) => {
      const b = points[(i + 1) % points.length];
      sum += (b[1] - a[1]) * rad * (2 + Math.sin(a[0] * rad) + Math.sin(b[0] * rad));
    });
    return Math.abs(sum * 6378137 * 6378137 / 2) / 10000;
  },
  crosses(points) {
    const n = points.length;
    const side = (a, b, c) => Math.sign((b[1] - a[1]) * (c[0] - a[0]) - (b[0] - a[0]) * (c[1] - a[1]));
    for (let i = 0; i < n; i++) {
      for (let j = i + 2; j < n; j++) {
        if (i === 0 && j === n - 1) continue;
        const a = points[i], b = points[i + 1], c = points[j], d = points[(j + 1) % n];
        if (side(a, b, c) * side(a, b, d) < 0 && side(c, d, a) * side(c, d, b) < 0) return true;
      }
    }
    return false;
  },
};
