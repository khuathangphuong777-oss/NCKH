const COLORS = { 1: '#f2c200', 2: '#f07c00', 3: '#d7261e' };
const LEVELS = { 1: 'Nhẹ', 2: 'Trung bình', 3: 'Nghiêm trọng' };
const HN = [[20.56, 105.28], [21.39, 106.03]];
const $ = (s, el = document) => el.querySelector(s);
// Luôn escape dữ liệu người dùng trước khi đưa vào HTML (chống XSS)
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const statusText = s => s === 'verified' ? '✔ Đã xác minh' : '… Chờ xác minh';

function makeMap(id) {
  const map = L.map(id, { maxBounds: HN, minZoom: 10 }).setView([21.03, 105.81], 13);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map);
  return map;
}

function notify(text, isError) {
  const m = $('#msg');
  m.textContent = text;
  m.className = 'msg' + (isError ? ' error' : '');
  m.hidden = false;
  clearTimeout(m.timer);
  m.timer = setTimeout(() => m.hidden = true, 6000);
}

async function api(url, formData) {
  const opt = formData ? { method: 'POST', body: formData, headers: { 'X-CSRF-Token': $('meta[name=csrf]').content } } : {};
  const res = await fetch(url, opt);
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || 'Lỗi máy chủ (' + res.status + ')');
  return data;
}

// Tìm địa chỉ bằng Nominatim: chỉ gọi khi người dùng bấm tìm (theo chính sách sử dụng)
async function geocode(text) {
  const url = 'https://nominatim.openstreetmap.org/search?' + new URLSearchParams({
    q: text, format: 'jsonv2', limit: 5, countrycodes: 'vn', viewbox: '105.28,21.39,106.03,20.56', bounded: 1, 'accept-language': 'vi'
  });
  const res = await fetch(url);
  if (!res.ok) throw new Error('Dịch vụ tìm địa chỉ đang bận, thử lại sau.');
  return (await res.json()).map(x => ({ lat: +x.lat, lng: +x.lon, name: x.display_name }));
}

function zoneLayer(z, onClick) {
  const layer = L.polygon(z.points, {
    color: COLORS[z.level], weight: 2, fillOpacity: .45, dashArray: z.verified ? null : '6 5'
  }).bindTooltip(`${LEVELS[z.level]} · ${z.verified ? 'Đã xác minh' : 'Chờ xác minh'}${z.sample ? ' · Dữ liệu mẫu' : ''}`);
  if (onClick) layer.on('click', onClick);
  return layer;
}
function reportMarker(r, onClick) {
  const m = L.circleMarker([r.lat, r.lng], {
    radius: 9, color: r.status === 'verified' ? '#222' : '#fff', weight: 2, fillColor: COLORS[r.level], fillOpacity: 1
  }).bindTooltip(`${LEVELS[r.level]}: ${esc(r.description)}`);
  if (onClick) m.on('click', onClick);
  return m;
}
