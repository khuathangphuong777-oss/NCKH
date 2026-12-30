const map = makeMap('map');
const zones = L.layerGroup().addTo(map), markers = L.layerGroup().addTo(map);
api('../api/map.php').then(d => {
  d.zones.forEach(z => zoneLayer(z).addTo(zones));
  d.reports.forEach(r => reportMarker(r).addTo(markers));
});
$('#showReports').onchange = e => e.target.checked ? markers.addTo(map) : markers.remove();
