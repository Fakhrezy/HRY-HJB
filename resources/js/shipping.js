// Pilih tujuan (autocomplete kecamatan) lalu layanan kurir. Dipakai checkout & order cepat.
// Mengirim event `shipping-changed` {cost} agar ringkasan total bisa diperbarui; total final tetap dihitung server.
const FAIL = 'Ongkir sedang tidak bisa dihitung, coba lagi.';

export default (init) => ({
    q: init.label ?? '',
    destId: init.id ?? '',
    destLabel: init.label ?? '',
    weight: init.weight,
    selected: init.selected ?? '',
    results: [],
    rates: [],
    open: false,
    loading: false,
    error: init.error ?? '',

    init() {
        this.$watch('selected', () => this.$dispatch('shipping-changed', { cost: this.cost }));
        if (this.destId) this.loadRates(true);
    },

    key(r) {
        return `${r.courier}|${r.service}`;
    },

    get cost() {
        return this.rates.find((r) => this.key(r) === this.selected)?.cost ?? null;
    },

    async getJson(url) {
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(json.message ?? FAIL);
        return json.data;
    },

    async search() {
        this.destId = '';
        this.rates = [];
        this.selected = '';
        if (this.q.trim().length < 3) {
            this.results = [];
            return;
        }
        try {
            this.results = await this.getJson(`${init.urls.destinations}?q=${encodeURIComponent(this.q)}`);
            this.open = true;
            this.error = '';
        } catch (e) {
            this.error = e.message;
        }
    },

    // Order cepat: berat berubah mengikuti qty (event weight-changed).
    setWeight(w) {
        if (w === this.weight) return;
        this.weight = w;
        if (this.destId) this.loadRates();
    },

    pick(d) {
        this.destId = d.id;
        this.destLabel = this.q = d.label;
        this.open = false;
        this.loadRates();
    },

    async loadRates(keepError = false) {
        if (this.weight < 1) {
            this.rates = [];
            this.selected = '';
            this.$dispatch('shipping-changed', { cost: null });
            return;
        }
        this.loading = true;
        if (!keepError) this.error = '';
        try {
            this.rates = await this.getJson(`${init.urls.rates}?tujuan=${encodeURIComponent(this.destId)}&berat=${this.weight}`);
            if (!this.rates.some((r) => this.key(r) === this.selected)) this.selected = '';
            if (!this.rates.length) this.error = 'Belum ada layanan J&T atau Lion Parcel ke tujuan ini.';
        } catch (e) {
            this.rates = [];
            this.error = e.message;
        }
        this.loading = false;
        this.$dispatch('shipping-changed', { cost: this.cost });
    },
});
