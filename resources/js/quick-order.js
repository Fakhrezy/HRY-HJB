// Order Cepat mitra: filter di browser (qty tetap tersimpan) + ringkasan langsung. Total final dihitung server.
export default (init) => ({
    variants: init.variants, // {id: {price, weight, stock}}
    qty: init.qty ?? {},
    brand: '',
    category: '',
    q: '',

    init() {
        this.$watch('weight', (weight) => this.$dispatch('weight-changed', { weight }));
        this.$nextTick(() => this.$dispatch('weight-changed', { weight: this.weight }));
    },

    visible(p) {
        const q = this.q.trim().toLowerCase();
        return (!this.brand || p.brand === this.brand)
            && (!this.category || p.categories.includes(this.category))
            && (!q || p.name.includes(q));
    },

    lines() {
        return Object.entries(this.qty)
            .map(([id, n]) => [this.variants[id], Math.max(0, parseInt(n, 10) || 0)])
            .filter(([v, n]) => v && n > 0);
    },

    get pcs() {
        return this.lines().reduce((s, [, n]) => s + n, 0);
    },

    get subtotal() {
        return this.lines().reduce((s, [v, n]) => s + v.price * n, 0);
    },

    get weight() {
        return this.lines().reduce((s, [v, n]) => s + v.weight * n, 0);
    },

    get overStock() {
        return this.lines().some(([v, n]) => n > v.stock);
    },

    rupiah(n) {
        return 'Rp ' + n.toLocaleString('id-ID');
    },
});
