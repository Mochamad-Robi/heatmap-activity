import "./bootstrap";
import "./ui";
import Alpine from "alpinejs";
import collapse from "@alpinejs/collapse";

/**
 * Komponen umum halaman CRUD: pop-up tambah/edit + pilih banyak untuk hapus massal.
 * Pemakaian: x-data="crudPage(@js($formInit), @js($items->pluck('id')))"
 * $formInit: { open, mode, id, f (isian lama), blank (isian kosong), storeUrl, updateUrl (pakai __ID__) }
 */
Alpine.data("crudPage", (init, allIds = []) => ({
  open: init.open,
  mode: init.mode,
  id: init.id,
  f: { ...init.blank, ...init.f },
  selected: [],
  action() {
    return this.mode === "create"
      ? init.storeUrl
      : init.updateUrl.replace("__ID__", this.id);
  },
  create() {
    this.mode = "create";
    this.id = null;
    this.f = { ...init.blank };
    this.open = true;
  },
  edit(id, data) {
    this.mode = "edit";
    this.id = id;
    this.f = { ...init.blank, ...data };
    this.open = true;
  },
  allSelected() {
    return allIds.length > 0 && this.selected.length === allIds.length;
  },
  toggleAll() {
    this.selected = this.allSelected() ? [] : [...allIds];
  },
}));

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
