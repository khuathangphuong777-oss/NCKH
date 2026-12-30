const map = makeMap('map');
// Xác định vị trí hiện tại sau khi đăng nhập
let currentPositionMarker = null;

function getCurrentLocation() {
    if (!navigator.geolocation) {
        notify('Trình duyệt không hỗ trợ GPS.', true);
        return;
    }

    navigator.geolocation.getCurrentPosition(
        function(position) {
            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            // Di chuyển bản đồ đến vị trí hiện tại
            map.setView([lat, lng], 16);

            // Xóa dấu vị trí cũ
            if (currentPositionMarker) {
                currentPositionMarker.remove();
            }

            // Tạo dấu vị trí mới
            currentPositionMarker = L.marker([lat, lng])
                .addTo(map)
                .bindPopup('Vị trí hiện tại của bạn')
                .openPopup();
        },

        function(error) {
            notify(
                'Không thể lấy vị trí. Hãy kiểm tra quyền GPS.',
                true
            );
        },

        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
}

// Chỉ yêu cầu vị trí khi người dùng đã đăng nhập
if (window.LOGGED_IN) {
    getCurrentLocation();
}
const floodLayer = L.layerGroup().addTo(map);
const routeLayer = L.layerGroup().addTo(map);
const pinLayer = L.layerGroup().addTo(map);
let data = { reports: [], zones: [], broadcasts: [], cell_m: 150 };
let tab = 'zones', picking = null, reportPin = null;
const points = { from: null, to: null };

function filtered() {
  const level = +$('#fLevel').value, status = $('#fStatus').value, hours = +$('#fTime').value;
  return data.reports.filter(r => r.level >= level && (!status || r.status === status) &&
    (!hours || Date.now() - new Date(r.observed_at.replace(' ', 'T') + '+07:00') <= hours * 3600e3));
}

function draw() {
  floodLayer.clearLayers();
  const list = filtered(), ids = new Set(list.map(r => r.id));
  if ($('#fMode').value === 'zones') {
    data.zones.filter(z => z.report_ids.some(i => ids.has(i))).forEach(z => {
      // tính lại mức độ theo bộ lọc
      const rs = list.filter(r => z.report_ids.includes(r.id));
      const shown = { ...z, level: Math.max(...rs.map(r => r.level)), verified: rs.some(r => r.status === 'verified') };
      zoneLayer(shown, () => showDetail(rs)).addTo(floodLayer);
    });
  } else {
    list.forEach(r => reportMarker(r, () => showDetail([r])).addTo(floodLayer));
  }
  $('#reportList').innerHTML = list.length ? list.map(r =>
    `<li data-id="${r.id}"><span class="dot" style="background:${COLORS[r.level]}"></span>
     <b>${esc(r.address || 'Vị trí trên bản đồ')}</b><small>${LEVELS[r.level]} · ${statusText(r.status)} · ${esc(r.observed_at)}${r.is_sample ? ' · <em>Dữ liệu mẫu</em>' : ''}</small></li>`
  ).join('') : '<li>Chưa có dữ liệu phù hợp. Điều này không có nghĩa là chắc chắn không ngập.</li>';
}

function showDetail(reports) {
  openTab('zones');
  $('#detail').innerHTML = reports.map(r => `
    <article class="card">
      <h3 style="border-color:${COLORS[r.level]}">${esc(r.address || 'Báo cáo #' + r.id)}</h3>
      <p>Mức độ: <b>${LEVELS[r.level]}</b> · ${statusText(r.status)}${r.is_sample ? ' · <em>Dữ liệu mẫu</em>' : ''}</p>
      <p>${esc(r.description)}</p>
      ${r.image ? `<img src="uploads/${encodeURIComponent(r.image)}" alt="Ảnh hiện trường">` : ''}
      <small>Ghi nhận: ${esc(r.observed_at)}<br>Cập nhật: ${esc(r.updated_at)}<br>${r.flooded} người xác nhận còn ngập · ${r.cleared} người báo đã hết</small>
      ${LOGGED_IN ? `<div class="row"><button data-vote="flooded" data-id="${r.id}">Vẫn còn ngập</button><button class="ghost" data-vote="cleared" data-id="${r.id}">Đã hết ngập</button></div>` : ''}
    </article>`).join('');
  $('#detail').scrollIntoView({ block: 'nearest' });
}

async function load() {
  try {
    data = await api('api/map.php');
    draw();
    $('#broadcasts').innerHTML = data.broadcasts.map(b =>
      `<div class="banner" style="border-color:${COLORS[b.level]}"><b>Cảnh báo (${LEVELS[b.level]}) - ${esc(b.area)}:</b> ${esc(b.title)} <small>đến ${esc(b.expires_at)}</small></div>`).join('');
    map.invalidateSize();
  } catch (e) { notify(e.message, true); }
}

function openTab(name) {
  tab = name; picking = null;
  document.querySelectorAll('.tabs button').forEach(b => b.classList.toggle('active', b.dataset.tab === name));
  document.querySelectorAll('#panel section').forEach(s => s.hidden = s.id !== 'tab-' + name);
  if (name === 'near' && LOGGED_IN) loadNear();
}

async function loadNear() {
  try {
    const { locations } = await api('api/locations.php');
    pinLayer.clearLayers();
    locations.forEach(l => L.circle([l.lat, l.lng], { radius: +l.radius_m, weight: 1, fillOpacity: .06 }).bindTooltip(esc(l.label)).addTo(pinLayer));
    $('#nearList').innerHTML = locations.map(l => `
      <article class="card"><h3>${esc(l.label)}</h3>
        <small>Bán kính ${l.radius_m} m · ${+l.is_active ? 'đang theo dõi' : 'đã tắt'}</small>
        <ul class="list">${l.alerts.map(a => `<li><span class="dot" style="background:${COLORS[a.level]}"></span><b>${a.distance_m} m</b> - ${esc(a.address || a.description)}
          <small>${LEVELS[a.level]} · ${statusText(a.status)} · cập nhật ${esc(a.updated_at)}</small></li>`).join('') || '<li>Chưa ghi nhận báo cáo phù hợp.</li>'}</ul>
      </article>`).join('') || '<p>Bạn chưa lưu địa chỉ nào.</p>';
  } catch (e) { notify(e.message, true); }
}

// ----- Tìm đường -----
function setPoint(key, lat, lng, label) {
  points[key] = { lat, lng, label };
  $(`[data-point=${key}] input`).value = label;
  routeLayer.clearLayers(); $('#routes').innerHTML = '';
  Object.values(points).filter(Boolean).forEach(p => L.marker([p.lat, p.lng]).addTo(routeLayer));
}

// Khoảng cách (m) từ điểm p đến đoạn thẳng a-b
function distToSegment(p, a, b) {
  const kx = 111320 * Math.cos(p[0] * Math.PI / 180), ky = 110540;
  const ax = (a[1] - p[1]) * kx, ay = (a[0] - p[0]) * ky, bx = (b[1] - p[1]) * kx, by = (b[0] - p[0]) * ky;
  const dx = bx - ax, dy = by - ay, len = dx * dx + dy * dy;
  const t = len ? Math.max(0, Math.min(1, -(ax * dx + ay * dy) / len)) : 0;
  return Math.hypot(ax + t * dx, ay + t * dy);
}
function risksOf(line) {
  return data.zones.filter(z => line.some((pt, i) => i && distToSegment(z.center, line[i - 1], pt) <= data.cell_m + 50));
}

async function findRoutes() {
  const btn = $('#routeBtn'); btn.disabled = true;
  try {
    for (const key of ['from', 'to']) {
      const text = $(`[data-point=${key}] input`).value.trim();
      if (!text) throw new Error('Hãy nhập đủ điểm đi và điểm đến.');
      if (points[key]?.label !== text) {
        const found = await geocode(text);
        if (!found.length) throw new Error('Không tìm thấy: ' + text);
        setPoint(key, found[0].lat, found[0].lng, found[0].name);
        await new Promise(r => setTimeout(r, 1100)); // tối đa 1 yêu cầu/giây
      }
    }
    await load();
    const { from, to } = points;
    const res = await fetch(`https://router.project-osrm.org/route/v1/driving/${from.lng},${from.lat};${to.lng},${to.lat}?alternatives=3&overview=full&geometries=geojson`);
    const json = await res.json();
    if (json.code !== 'Ok') throw new Error('Không tìm được tuyến đường.');
    const routes = json.routes.map(r => {
      const line = r.geometry.coordinates.map(c => [c[1], c[0]]);
      const risks = risksOf(line);
      return { line, risks, score: risks.reduce((s, z) => s + 10 ** (z.level - 1), 0), km: r.distance / 1000, min: r.duration / 60 };
    }).sort((a, b) => a.score - b.score || a.min - b.min);
    showRoutes(routes, 0);
  } catch (e) { notify(e.message, true); }
  finally { btn.disabled = false; }
}

function showRoutes(routes, selected) {
  routeLayer.clearLayers();
  Object.values(points).forEach(p => L.marker([p.lat, p.lng]).addTo(routeLayer));
  routes.forEach((r, i) => {
    if (i !== selected) L.polyline(r.line, { color: '#7a8599', weight: 4, opacity: .7 }).on('click', () => showRoutes(routes, i)).addTo(routeLayer);
  });
  const main = L.polyline(routes[selected].line, { color: '#0b63ce', weight: 6 }).addTo(routeLayer);
  map.fitBounds(main.getBounds(), { padding: [30, 30] });
  $('#routes').innerHTML = routes.map((r, i) => {
    const when = r.risks.map(z => z.updated_at).sort().pop();
    return `<article class="card route ${i === selected ? 'selected' : ''}" data-i="${i}">
      <b>Phương án ${i + 1}: ${r.km.toFixed(1)} km · khoảng ${Math.round(r.min)} phút (ô tô)</b>
      <p>${r.risks.length ? `⚠ Đi qua/gần ${r.risks.length} vùng ngập (cao nhất: ${LEVELS[Math.max(...r.risks.map(z => z.level))]}). Dữ liệu cập nhật ${esc(when)}.`
        : 'Chưa ghi nhận vùng ngập dọc tuyến này (không đồng nghĩa với an toàn).'}</p></article>`;
  }).join('');
  $('#routes').onclick = e => { const c = e.target.closest('.route'); if (c) showRoutes(routes, +c.dataset.i); };
}

// ----- Báo ngập -----
function setReportPoint(lat, lng) {
  const f = $('#reportForm'); if (!f) return;
  f.lat.value = lat.toFixed(6); f.lng.value = lng.toFixed(6);
  $('#picked').textContent = `Đã chọn: ${f.lat.value}, ${f.lng.value}`;
  if (reportPin) reportPin.remove();
  reportPin = L.marker([lat, lng]).addTo(map);
}

// ----- Sự kiện -----
document.querySelectorAll('.tabs button').forEach(b => b.onclick = () => openTab(b.dataset.tab));
['#fLevel', '#fStatus', '#fTime', '#fMode'].forEach(s => $(s).onchange = draw);
map.on('click', e => {
  if (tab === 'report') setReportPoint(e.latlng.lat, e.latlng.lng);
  if (tab === 'route' && picking) {
    setPoint(picking, e.latlng.lat, e.latlng.lng, `${e.latlng.lat.toFixed(5)}, ${e.latlng.lng.toFixed(5)}`);
    picking = null;
  }
});
document.querySelectorAll('.pick').forEach(b => b.onclick = () => {
  picking = b.closest('.point').dataset.point; notify('Bấm lên bản đồ để chọn điểm.');
});
$('#routeBtn').onclick = findRoutes;
$('#searchForm').onsubmit = async e => {
  e.preventDefault();
  try {
    const found = await geocode($('#searchInput').value);
    $('#searchResults').innerHTML = found.map(f => `<li data-lat="${f.lat}" data-lng="${f.lng}">${esc(f.name)}</li>`).join('') || '<li>Không tìm thấy.</li>';
  } catch (err) { notify(err.message, true); }
};
$('#searchResults').onclick = e => {
  const li = e.target.closest('li[data-lat]'); if (li) map.setView([+li.dataset.lat, +li.dataset.lng], 16);
};
$('#reportList').onclick = e => {
  const li = e.target.closest('li[data-id]'); if (!li) return;
  const r = data.reports.find(x => x.id === +li.dataset.id);
  map.setView([r.lat, r.lng], 16); showDetail([r]);
};
$('#detail').onclick = async e => {
  const b = e.target.closest('button[data-vote]'); if (!b) return;
  const fd = new FormData(); fd.set('report_id', b.dataset.id); fd.set('vote', b.dataset.vote);
  try { notify((await api('api/vote.php', fd)).message); $('#detail').innerHTML = ''; load(); }
  catch (err) { notify(err.message, true); }
};
if ($('#reportForm')) {
  $('#gpsBtn').onclick = () => navigator.geolocation.getCurrentPosition(
    p => { setReportPoint(p.coords.latitude, p.coords.longitude); map.setView([p.coords.latitude, p.coords.longitude], 16); },
    () => notify('Không lấy được vị trí. Hãy bấm lên bản đồ.', true));
  $('#reportForm').onsubmit = async e => {
    e.preventDefault();
    const f = e.target;
    if (!f.lat.value) return notify('Hãy chọn vị trí trên bản đồ.', true);
    try {
      notify((await api('api/report.php', new FormData(f))).message);
      f.reset(); f.lat.value = f.lng.value = ''; $('#picked').textContent = 'Chưa chọn vị trí';
      reportPin?.remove(); load();
    } catch (err) { notify(err.message, true); }
  };
}
load();
setInterval(load, 60000);
