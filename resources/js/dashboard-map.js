import L from "leaflet";
import "leaflet/dist/leaflet.css";

window.L = L; // dibutuhkan plugin leaflet.heat

const esc = (s) =>
  String(s ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
const num = (n) =>
  n === null || n === undefined ? "–" : Number(n).toLocaleString("id-ID");
const csrf = () =>
  document.querySelector('meta[name="csrf-token"]')?.content ?? "";

async function postJson(url, payload) {
  const res = await fetch(url, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
      "X-CSRF-TOKEN": csrf(),
    },
    body: JSON.stringify(payload),
  });
  const body = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(body.message ?? "HTTP " + res.status);
  return body;
}

/** Peta GIS Dashboard: basemap, poligon heatmap berwarna, titik Honda/Yamaha, lapisan intensitas. */
async function initDashboardMap(el) {
  const status = document.getElementById("map-status");
  const setStatus = (t) => {
    if (status) status.textContent = t;
  };

  const map = L.map(el, { zoomControl: true, preferCanvas: true }).setView(
    [-6.4, 106.1],
    9,
  );

  // Basemap gratis tanpa API key (CartoDB kini mewajibkan API key).
  const basemaps = {
    OpenStreetMap: L.tileLayer(
      "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
      {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap contributors",
      },
    ),
    "OSM Humanitarian": L.tileLayer(
      "https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png",
      {
        maxZoom: 19,
        subdomains: "abc",
        attribution: "&copy; OpenStreetMap contributors, HOT",
      },
    ),
    OpenTopoMap: L.tileLayer(
      "https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png",
      {
        maxZoom: 17,
        subdomains: "abc",
        attribution:
          "&copy; OpenStreetMap contributors, SRTM | &copy; OpenTopoMap (CC-BY-SA)",
      },
    ),
  };
  basemaps["OpenStreetMap"].addTo(map);

  setStatus("Memuat data peta…");
  let data;
  try {
    const res = await fetch(el.dataset.url, {
      headers: { Accept: "application/json" },
    });
    if (!res.ok) throw new Error("HTTP " + res.status);
    data = await res.json();
  } catch (e) {
    setStatus(
      "Gagal memuat data peta (" + e.message + "). Muat ulang halaman.",
    );
    return;
  }

  // ---- Poligon kecamatan
  const regionStyle = (p) => ({
    color: "#334155",
    weight: 1,
    fillColor: p.color,
    fillOpacity: 0.55,
  });
  const polygons = L.geoJSON(data.regions, {
    style: (feat) => regionStyle(feat.properties),
    onEachFeature: (feat, layer) => {
      layer.on("mouseover", () => layer.setStyle({ weight: 3 }));
      layer.on("mouseout", () => layer.setStyle({ weight: 1 }));
      layer.bindTooltip(() => esc(feat.properties.name), { sticky: true });
      layer.bindPopup(() => regionPopup(feat, layer), { minWidth: 260 });
      layer.on("popupclose", () =>
        layer.setStyle(regionStyle(feat.properties)),
      ); // batalkan pratinjau warna
    },
  }).addTo(map);

  function applyProps(p, layer, body) {
    Object.assign(p, body);
    layer.setStyle(regionStyle(p));
  }

  function regionPopup(feat, layer) {
    const p = feat.properties;
    const div = document.createElement("div");
    div.className = "text-sm";
    div.innerHTML = `
      <p class="text-base font-bold">${esc(p.name)}</p>
      <p class="text-xs text-slate-500">${esc(p.kabupaten)}</p>
      <div class="mt-2 grid grid-cols-2 gap-x-3 gap-y-0.5 text-xs">
        <span class="text-slate-500">Kategori</span><strong>${esc(p.category ?? "–")}${p.categoryManual ? ' <span class="font-normal text-amber-600">(manual)</span>' : ""}</strong>
        ${p.marketShare ? `<span class="text-slate-500">Market Share</span><span>${esc(p.marketShare)}</span>` : ""}
        ${p.volume ? `<span class="text-slate-500">Volume</span><span>${esc(p.volume)}</span>` : ""}
        <span class="text-slate-500">Titik BTL</span><strong>${num(p.titik)}</strong>
      </div>`;

    if (data.canEditColor) {
      const options = data.categories
        .map(
          (c) =>
            `<option value="${c.id}" ${c.id === p.categoryId ? "selected" : ""}>${esc(c.name)}</option>`,
        )
        .join("");

      const box = document.createElement("div");
      box.className = "mt-3 space-y-3 border-t border-slate-200 pt-3";
      box.innerHTML = `
        <div>
          <p class="text-xs font-semibold">Kategori kecamatan (${esc(data.period)})</p>
          <div class="mt-1 flex items-center gap-2">
            <select data-cat class="flex-1 rounded-lg border border-slate-300 px-2 py-1 text-xs">${options}</select>
            <button type="button" data-act="cat-save" class="rounded-lg bg-red-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-red-700">Simpan</button>
          </div>
          ${
            p.categoryManual
              ? `<button type="button" data-act="cat-reset" class="mt-1 text-xs font-semibold text-indigo-600 hover:underline">↺ Kembalikan ke KML (${esc(p.kmlCategory ?? "–")})</button>`
              : `<p class="mt-1 text-[11px] text-slate-400">Sesuai file KML</p>`
          }
        </div>
        <div>
          <p class="text-xs font-semibold">Warna kecamatan</p>
          <div class="mt-1 flex items-center gap-2">
            <input type="color" value="${esc(p.color)}" class="h-8 w-12 cursor-pointer rounded border border-slate-300">
            <button type="button" data-act="color-save" class="rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-900">Simpan</button>
            <button type="button" data-act="color-reset" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs disabled:opacity-40" ${p.overridden ? "" : "disabled"}>Reset</button>
          </div>
          <p class="mt-1 text-[11px] text-slate-400">${p.overridden ? "Warna manual (default " + esc(p.defaultColor) + ")" : "Mengikuti warna kategori"}</p>
        </div>
        <p data-msg class="text-xs font-semibold"></p>`;

      const msg = box.querySelector("[data-msg]");
      const input = box.querySelector('input[type="color"]');
      const run = async (url, payload, okText) => {
        msg.className = "text-xs font-semibold text-slate-500";
        msg.textContent = "Menyimpan…";
        try {
          const body = await postJson(url.replace("__ID__", p.id), payload);
          applyProps(p, layer, body);
          msg.className = "text-xs font-semibold text-green-600";
          msg.textContent = okText(body);
          setTimeout(() => layer.closePopup(), 900);
        } catch (e) {
          layer.setStyle(regionStyle(p));
          msg.className = "text-xs font-semibold text-red-600";
          msg.textContent = "Gagal: " + e.message;
        }
      };

      input.addEventListener("input", () =>
        layer.setStyle({ fillColor: input.value }),
      ); // pratinjau
      box
        .querySelector('[data-act="color-save"]')
        .addEventListener("click", () =>
          run(
            el.dataset.colorUrl,
            { color: input.value },
            () => "✓ Warna disimpan",
          ),
        );
      box
        .querySelector('[data-act="color-reset"]')
        .addEventListener("click", () =>
          run(
            el.dataset.colorUrl,
            { color: null },
            () => "✓ Warna dikembalikan",
          ),
        );
      box
        .querySelector('[data-act="cat-save"]')
        .addEventListener("click", () =>
          run(
            el.dataset.categoryUrl,
            { category_id: Number(box.querySelector("[data-cat]").value) },
            (b) =>
              `✓ Kategori jadi ${b.category} · ${b.relocated} titik diperbarui`,
          ),
        );
      box
        .querySelector('[data-act="cat-reset"]')
        ?.addEventListener("click", () =>
          run(
            el.dataset.categoryUrl,
            { category_id: null },
            (b) => `✓ Kembali ke ${b.category ?? "KML"}`,
          ),
        );

      div.appendChild(box);
    }

    return div;
  }

  // ---- Titik Honda / Yamaha
  const icon = (brand) =>
    L.divIcon({
      className: "",
      html: `<span style="display:flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:9999px;border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,.4);font:700 11px sans-serif;color:#fff;background:${brand === "yamaha" ? "#1D4ED8" : "#DC2626"}">${brand === "yamaha" ? "Y" : "H"}</span>`,
      iconSize: [22, 22],
      iconAnchor: [11, 11],
    });
  const pointPopup = (pt) => `
    <div class="text-sm">
      <p class="font-bold">${esc(pt.name)}</p>
      <p class="text-xs text-slate-500">${esc(pt.type)} · ${esc(pt.period)}</p>
      <p class="mt-1">${esc(pt.kecamatan ?? "–")}, ${esc(pt.kabupaten ?? "")}</p>
      ${pt.dealer ? `<p>Dealer: ${esc(pt.dealer)}</p>` : ""}
      ${pt.category ? `<p>Kategori: <span style="color:${esc(pt.categoryColor)}">●</span> ${esc(pt.category)}</p>` : ""}
      <p>Prospek ${num(pt.prospek)} · Deal <strong>${num(pt.deal)}</strong></p>
    </div>`;

  const honda = L.layerGroup();
  const yamaha = L.layerGroup();
  for (const pt of data.points) {
    L.marker([pt.lat, pt.lng], { icon: icon(pt.brand) })
      .bindPopup(pointPopup(pt))
      .addTo(pt.brand === "yamaha" ? yamaha : honda);
  }
  honda.addTo(map);
  yamaha.addTo(map);

  // ---- Heatmap intensitas (jumlah titik)
  const overlays = {
    "Poligon Kecamatan": polygons,
    [`Titik Honda (${data.points.filter((p) => p.brand === "honda").length})`]:
      honda,
    [`Titik Yamaha (${data.points.filter((p) => p.brand === "yamaha").length})`]:
      yamaha,
  };
  try {
    await import("leaflet.heat");
    overlays["Heatmap Intensitas Titik"] = L.heatLayer(
      data.points.map((p) => [p.lat, p.lng, 1]),
      {
        radius: 28,
        blur: 22,
        maxZoom: 12,
        minOpacity: 0.35,
      },
    );
  } catch (e) {
    console.warn("leaflet.heat tidak termuat", e);
  }

  L.control.layers(basemaps, overlays, { collapsed: true }).addTo(map);
  L.control.scale({ imperial: false }).addTo(map);

  // Arahkan peta ke data yang tampil
  const bounds = L.latLngBounds([]);
  if (data.regions.features.length) bounds.extend(polygons.getBounds());
  data.points.forEach((p) => bounds.extend([p.lat, p.lng]));

  // Peta ada di dalam tab: hitung ulang ukuran & arahkan saat tab Peta dibuka.
  let fitted = false;
  const refreshMap = () => {
    map.invalidateSize();
    if (!fitted && bounds.isValid()) {
      map.fitBounds(bounds, { padding: [20, 20] });
      fitted = true;
    }
  };
  window.addEventListener("dashboard:tab", (e) => {
    if (e.detail === "peta") setTimeout(refreshMap, 60);
  });
  if (el.offsetParent !== null) refreshMap();

  setStatus(
    data.period
      ? `Poligon: Data Heatmap ${data.period} (${data.regions.features.length} kecamatan) · ${data.points.length} titik`
      : `Data Heatmap belum ada untuk filter ini · ${data.points.length} titik`,
  );

  document.getElementById("map-fit")?.addEventListener("click", () => {
    map.invalidateSize();
    if (bounds.isValid()) map.fitBounds(bounds, { padding: [20, 20] });
  });
}

const el = document.getElementById("dashboard-map");
if (el) initDashboardMap(el);
