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
const reduceMotion = window.matchMedia(
  "(prefers-reduced-motion: reduce)",
).matches;

// ---------------------------------------------------------------- Angka naik (count-up)
const fmt = (n, d) =>
  n.toLocaleString("id-ID", {
    minimumFractionDigits: d,
    maximumFractionDigits: d,
  });

function countUp(el) {
  const target = parseFloat(el.dataset.count) || 0;
  const decimals = parseInt(el.dataset.decimals || "0", 10);
  if (reduceMotion || target === 0) {
    el.textContent = fmt(target, decimals);
    return;
  }
  const duration = 1100;
  const start = performance.now();
  const step = (now) => {
    const p = Math.min(1, (now - start) / duration);
    const eased = 1 - Math.pow(1 - p, 3);
    el.textContent = fmt(target * eased, decimals);
    if (p < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

const counters = new IntersectionObserver(
  (entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting) {
        countUp(e.target);
        counters.unobserve(e.target);
      }
    });
  },
  { threshold: 0.3 },
);
document.querySelectorAll("[data-count]").forEach((el) => counters.observe(el));

// ---------------------------------------------------------------- Grafik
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
  Chart.defaults.color = "#64748b";

  const baseOptions = {
    maintainAspectRatio: false,
    animation: reduceMotion
      ? false
      : {
          duration: 900,
          easing: "easeOutQuart",
          delay: (ctx) => (ctx.type === "data" ? ctx.dataIndex * 45 : 0),
        },
    interaction: { mode: "index", intersect: false },
    plugins: {
      legend: {
        position: "bottom",
        labels: { usePointStyle: true, pointStyle: "rectRounded", padding: 16 },
      },
      tooltip: { backgroundColor: "#0f172a", padding: 10, cornerRadius: 8 },
    },
    scales: {
      x: { grid: { display: false } },
      y: {
        beginAtZero: true,
        ticks: { precision: 0 },
        grid: { color: "#f1f5f9" },
        border: { display: false },
      },
    },
  };

  const charts = [];

  const brandEl = document.getElementById("chart-brand");
  if (brandEl) {
    charts.push(
      new Chart(brandEl, {
        type: "bar",
        data: {
          labels: MONTHS,
          datasets: [
            {
              label: "Event Honda",
              data: data.brand.honda,
              backgroundColor: highlight("#DC2626"),
              borderRadius: 6,
              maxBarThickness: 28,
            },
            {
              label: "Event Yamaha",
              data: data.brand.yamaha,
              backgroundColor: highlight("#1D4ED8"),
              borderRadius: 6,
              maxBarThickness: 28,
            },
          ],
        },
        options: baseOptions,
      }),
    );
  }

  const catEl = document.getElementById("chart-category");
  if (catEl) {
    const build = (mode) =>
      data.category[mode].map((s) => ({
        label: s.label,
        data: s.data,
        backgroundColor: highlight(s.color),
        borderRadius: 6,
        maxBarThickness: 22,
      }));
    const chart = new Chart(catEl, {
      type: "bar",
      data: { labels: MONTHS, datasets: build("kecamatan") },
      options: baseOptions,
    });
    charts.push(chart);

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

  // Saat tab Grafik dibuka: ulangi animasi batang dari nol.
  window.addEventListener("dashboard:tab", (e) => {
    if (e.detail !== "grafik") return;
    requestAnimationFrame(() =>
      charts.forEach((c) => {
        c.resize();
        c.reset();
        c.update();
      }),
    );
  });
}
