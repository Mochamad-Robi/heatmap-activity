import Chart from "chart.js/auto";

const MONTHS = [
  "Jan",
  "Feb",
  "Mar",
  "Apr",
  "Mei",
  "Jun",
  "Jul",
  "Agu",
  "Sep",
  "Okt",
  "Nov",
  "Des",
];

const source = document.getElementById("dashboard-chart-data");
if (source) {
  const data = JSON.parse(source.textContent);
  const selected = data.month; // 0 = semua bulan
  const highlight = (color) =>
    MONTHS.map((_, i) =>
      selected === 0 || selected === i + 1 ? color : color + "55",
    );

  Chart.defaults.font.family = "ui-sans-serif, system-ui, sans-serif";
  Chart.defaults.font.size = 11;

  // Honda vs Yamaha per bulan
  const brandEl = document.getElementById("chart-brand");
  if (brandEl) {
    new Chart(brandEl, {
      type: "bar",
      data: {
        labels: MONTHS,
        datasets: [
          {
            label: "Event Honda",
            data: data.brand.honda,
            backgroundColor: highlight("#DC2626"),
            borderRadius: 4,
          },
          {
            label: "Event Yamaha",
            data: data.brand.yamaha,
            backgroundColor: highlight("#1D4ED8"),
            borderRadius: 4,
          },
        ],
      },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { position: "bottom" } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
      },
    });
  }

  // Kategori per wilayah per bulan (kecamatan / titik)
  const catEl = document.getElementById("chart-category");
  if (catEl) {
    const build = (mode) =>
      data.category[mode].map((s) => ({
        label: s.label,
        data: s.data,
        backgroundColor: highlight(s.color),
        borderRadius: 4,
      }));
    const chart = new Chart(catEl, {
      type: "bar",
      data: { labels: MONTHS, datasets: build("kecamatan") },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { position: "bottom" } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
      },
    });

    document.querySelectorAll("[data-category-mode]").forEach((btn) => {
      btn.addEventListener("click", () => {
        chart.data.datasets = build(btn.dataset.categoryMode);
        chart.update();
        document.querySelectorAll("[data-category-mode]").forEach((b) => {
          const on = b === btn;
          b.classList.toggle("bg-slate-900", on);
          b.classList.toggle("text-white", on);
          b.classList.toggle("bg-slate-100", !on);
          b.classList.toggle("text-slate-600", !on);
        });
      });
    });
  }
}
