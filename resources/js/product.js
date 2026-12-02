// Detail produk: pilih warna/ukuran → varian, stok, foto; qty dibatasi 1..stok (FR-07).
export default (init) => ({
    variants: init.variants,
    images: init.images,
    color: init.color,
    size: init.size,
    qty: 1,
    photo_i: 0,
    notify: init.notify ?? false,

    get variant() {
        return this.variants.find((v) => v.color === this.color && v.size === this.size) ?? null;
    },
    get stock() {
        return this.variant?.stock ?? 0;
    },
    get photos() {
        const own = this.images.filter((i) => i.color === this.color);
        return own.length ? own : this.images;
    },
    soldOut(size) {
        const v = this.variants.find((v) => v.color === this.color && v.size === size);
        return !v || v.stock < 1;
    },
    pickColor(color) {
        this.color = color;
        this.photo_i = 0;
        this.clampQty();
    },
    clampQty() {
        this.qty = Math.max(1, Math.min(this.qty, this.stock || 1));
    },
});
