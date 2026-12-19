/**
 * UI global:
 * 1) Pop-up konfirmasi bergaya aplikasi (menggantikan confirm() bawaan browser) untuk hapus & keluar.
 *    Semua form lama yang memakai confirm('...') otomatis ikut, tanpa perlu mengubah view.
 *    Opsional di <form>: data-confirm-title, data-confirm-ok, data-confirm-variant="danger|primary".
 * 2) Indikator loading (bar di atas + label "Memuat…") saat pindah halaman, filter, pencarian, dan simpan.
 */

const esc = (s) =>
  String(s ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );

// ============================================================ Loading
let loaderEl = null;
let loaderTimer = null;

function ensureLoader() {
  if (loaderEl) return loaderEl;
  loaderEl = document.createElement("div");
  loaderEl.setAttribute("aria-live", "polite");
  loaderEl.innerHTML = `
        <div class="ui-loadbar fixed inset-x-0 top-0 z-[200] h-[3px] overflow-hidden">
            <div class="ui-loadbar-fill h-full bg-gradient-to-r from-red-500 via-rose-500 to-amber-400"></div>
        </div>
        <div class="ui-loadpill fixed right-4 top-4 z-[200] flex items-center gap-2 rounded-full bg-slate-900/90 px-3.5 py-2 text-xs font-semibold text-white shadow-lg backdrop-blur">
            <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
            <span data-text>Memuat…</span>
        </div>`;
  loaderEl.style.display = "none";
  document.body.appendChild(loaderEl);
  return loaderEl;
}

export function showLoading(text = "Memuat…") {
  const el = ensureLoader();
  el.querySelector("[data-text]").textContent = text;
  el.style.display = "";
  document.querySelector("main")?.classList.add("ui-busy");
  clearTimeout(loaderTimer);
  loaderTimer = setTimeout(hideLoading, 20000); // pengaman bila halaman tidak berpindah
}

export function hideLoading() {
  clearTimeout(loaderTimer);
  if (loaderEl) loaderEl.style.display = "none";
  document.querySelector("main")?.classList.remove("ui-busy");
}

// Kembali lewat tombol Back (bfcache) → matikan loader.
window.addEventListener("pageshow", hideLoading);

const isDownload = (url) =>
  /\/(export|template)(\/|\?|$)/.test(url.pathname) ||
  url.pathname.startsWith("/captcha");

// Klik tautan internal
document.addEventListener(
  "click",
  (e) => {
    if (
      e.defaultPrevented ||
      e.button !== 0 ||
      e.metaKey ||
      e.ctrlKey ||
      e.shiftKey ||
      e.altKey
    )
      return;
    const a = e.target.closest("a[href]");
    if (
      !a ||
      a.target === "_blank" ||
      a.hasAttribute("download") ||
      a.dataset.noLoading !== undefined
    )
      return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || isDownload(url)) return;
    if (
      url.pathname === location.pathname &&
      url.search === location.search &&
      url.hash
    )
      return; // hanya pindah anchor
    showLoading();
  },
  false,
);

// Submit form (setelah konfirmasi lolos)
document.addEventListener("submit", (e) => {
  if (e.defaultPrevented) return;
  const form = e.target;
  if (form.dataset.noLoading !== undefined) return;
  const url = new URL(form.action || location.href, location.href);
  if (isDownload(url)) return;
  const method = (form.getAttribute("method") || "get").toLowerCase();
  showLoading(method === "get" ? "Mencari…" : "Menyimpan…");
});

// form.submit() (dipakai filter onchange) tidak memicu event submit → tangkap di sini.
const nativeSubmit = HTMLFormElement.prototype.submit;
HTMLFormElement.prototype.submit = function () {
  const method = (this.getAttribute("method") || "get").toLowerCase();
  if (this.dataset.noLoading === undefined)
    showLoading(method === "get" ? "Mencari…" : "Menyimpan…");
  return nativeSubmit.call(this);
};

// ============================================================ Pop-up konfirmasi
const ICONS = {
  danger:
    '<path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
  logout:
    '<path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
  primary:
    '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/>',
};

export function confirmDialog({
  title,
  message,
  okText = "Ya, lanjutkan",
  variant = "danger",
  icon = null,
}) {
  return new Promise((resolve) => {
    const danger = variant === "danger";
    const wrap = document.createElement("div");
    wrap.className =
      "ui-modal fixed inset-0 z-[300] flex items-center justify-center p-4";
    wrap.setAttribute("role", "dialog");
    wrap.setAttribute("aria-modal", "true");
    wrap.innerHTML = `
            <div data-backdrop class="ui-modal-backdrop absolute inset-0 bg-slate-900/50 backdrop-blur-sm"></div>
            <div class="ui-modal-panel relative w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="px-6 pb-5 pt-6 text-center">
                    <span class="ui-modal-icon mx-auto grid h-14 w-14 place-items-center rounded-full ${danger ? "bg-red-100 text-red-600" : "bg-slate-100 text-slate-700"}">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">${ICONS[icon ?? (danger ? "danger" : "primary")]}</svg>
                    </span>
                    <h3 class="mt-4 text-lg font-bold text-slate-900">${esc(title)}</h3>
                    <p class="mt-1.5 text-sm text-slate-500">${esc(message)}</p>
                </div>
                <div class="flex gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button" data-cancel class="flex-1 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">Batal</button>
                    <button type="button" data-ok class="flex-1 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition ${danger ? "bg-red-600 hover:bg-red-700" : "bg-slate-900 hover:bg-slate-800"}">${esc(okText)}</button>
                </div>
            </div>`;
    document.body.appendChild(wrap);
    const prevFocus = document.activeElement;

    const close = (result) => {
      wrap.classList.add("ui-modal-out");
      document.removeEventListener("keydown", onKey, true);
      setTimeout(() => {
        wrap.remove();
        prevFocus?.focus?.();
      }, 180);
      resolve(result);
    };
    const onKey = (e) => {
      if (e.key === "Escape") {
        e.preventDefault();
        close(false);
      }
      if (e.key === "Enter") {
        e.preventDefault();
        close(true);
      }
    };
    wrap
      .querySelector("[data-cancel]")
      .addEventListener("click", () => close(false));
    wrap
      .querySelector("[data-backdrop]")
      .addEventListener("click", () => close(false));
    wrap
      .querySelector("[data-ok]")
      .addEventListener("click", () => close(true));
    document.addEventListener("keydown", onKey, true);
    requestAnimationFrame(() => wrap.querySelector("[data-cancel]").focus());
  });
}

/**
 * Ganti window.confirm: bila dipanggil di tengah submit form, submit ditahan, pop-up tampil,
 * dan bila disetujui form dikirim ulang (confirm() kali kedua langsung bernilai true).
 */
const nativeConfirm = window.confirm.bind(window);
let bypass = false;

window.confirm = function (message) {
  if (bypass) return true;
  const ev = window.event;
  const form =
    ev?.target instanceof HTMLFormElement
      ? ev.target
      : ev?.target?.closest?.("form");
  if (!form || ev.type !== "submit") return nativeConfirm(message);

  const text = String(message ?? "");
  const isLogout = form.action.includes("/logout");
  const isDelete = /hapus|delete/i.test(text);
  confirmDialog({
    title:
      form.dataset.confirmTitle ??
      (isLogout
        ? "Keluar dari aplikasi?"
        : isDelete
          ? "Hapus data ini?"
          : "Lanjutkan?"),
    message: text,
    okText:
      form.dataset.confirmOk ??
      (isLogout ? "Ya, keluar" : isDelete ? "Ya, hapus" : "Ya, lanjutkan"),
    variant:
      form.dataset.confirmVariant ??
      (isDelete || isLogout ? "danger" : "primary"),
    icon: isLogout ? "logout" : null,
  }).then((ok) => {
    if (!ok) return;
    bypass = true;
    try {
      if (form.requestSubmit) form.requestSubmit();
      else {
        showLoading("Menyimpan…");
        nativeSubmit.call(form);
      }
    } finally {
      bypass = false;
    }
  });

  return false;
};
