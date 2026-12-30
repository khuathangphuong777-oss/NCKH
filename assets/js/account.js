const map = makeMap("map");
const form = $("#locForm");
let pin = null,
  locations = [];

function setPoint(lat, lng) {
  form.elements.lat.value = lat.toFixed(6);
  form.elements.lng.value = lng.toFixed(6);
  if (pin) pin.remove();
  pin = L.marker([lat, lng]).addTo(map);
}
map.on("click", (e) => setPoint(e.latlng.lat, e.latlng.lng));

$("#findBtn").onclick = async () => {
  try {
    const [f] = await geocode(
      form.elements.address.value || form.elements.label.value,
    );
    if (!f)
      return notify("Không tìm thấy, hãy bấm trực tiếp lên bản đồ.", true);
    setPoint(f.lat, f.lng);
    map.setView([f.lat, f.lng], 16);
  } catch (e) {
    notify(e.message, true);
  }
};

function resetExtras() {
  form.elements.id.value =
    form.elements.lat.value =
    form.elements.lng.value =
      "";
  pin?.remove();
  $("#formTitle").textContent = "Thêm địa chỉ";
}
form.addEventListener("reset", () => setTimeout(resetExtras));

async function load() {
  const data = await api("api/locations.php");
  locations = data.locations;
  $("#locList").innerHTML =
    locations
      .map(
        (l) => `
    <article class="card">
      <h3>${esc(l.label)} ${+l.is_default ? '<span class="tag">Mặc định</span>' : ""}</h3>
      <p>${esc(l.address)}</p>
      <small>Bán kính ${l.radius_m} m · từ mức ${LEVELS[l.min_level]} · ${+l.is_active ? "Đang theo dõi" : "Đã tắt"}</small>
      <ul class="list">${l.alerts.map((a) => `<li><span class="dot" style="background:${COLORS[a.level]}"></span>${a.distance_m} m - ${esc(a.address || a.description)} <small>${statusText(a.status)} · ${esc(a.updated_at)}</small></li>`).join("")}</ul>
      <div class="row"><button class="ghost" data-edit="${l.id}">Sửa</button><button class="danger" data-del="${l.id}">Xóa</button></div>
    </article>`,
      )
      .join("") || "<p>Bạn chưa lưu địa chỉ nào.</p>";
  $("#history").innerHTML =
    data.history
      .map(
        (h) =>
          `<li><span class="dot" style="background:${COLORS[h.level]}"></span><b>${esc(h.label)}</b>: ${esc(h.address || h.description)} (${h.distance_m} m) <small>${esc(h.created_at)}</small></li>`,
      )
      .join("") || "<li>Chưa có.</li>";
}

form.onsubmit = async (e) => {
  e.preventDefault();
  if (!form.elements.lat.value)
    return notify("Hãy chọn vị trí trên bản đồ.", true);
  const fd = new FormData(form);
  fd.set("action", "save");
  try {
    await api("api/locations.php", fd);
    form.reset();
    notify("Đã lưu địa chỉ.");
    await load();
  } catch (err) {
    notify(err.message, true);
  }
};

$("#locList").onclick = async (e) => {
  const { edit, del } = e.target.dataset;
  if (edit) {
    const l = locations.find((x) => x.id == edit),
      f = form.elements;
    f.id.value = l.id;
    f.label.value = l.label;
    f.address.value = l.address;
    f.radius_m.value = l.radius_m;
    f.min_level.value = l.min_level;
    f.is_active.checked = !!+l.is_active;
    f.is_default.checked = !!+l.is_default;
    setPoint(l.lat, l.lng);
    map.setView([l.lat, l.lng], 15);
    $("#formTitle").textContent = "Sửa địa chỉ";
    form.scrollIntoView({ behavior: "smooth" });
  }
  if (del && confirm("Xóa địa chỉ này?")) {
    const fd = new FormData();
    fd.set("action", "delete");
    fd.set("id", del);
    try {
      await api("api/locations.php", fd);
      await load();
    } catch (err) {
      notify(err.message, true);
    }
  }
};
load().catch((e) => notify(e.message, true));
