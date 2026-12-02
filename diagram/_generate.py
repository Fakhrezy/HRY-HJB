"""Generator diagram draw.io untuk Hureeya Hijab (sumber: doc/design.md)."""
import sys
from pathlib import Path
from xml.sax.saxutils import quoteattr

OUT = Path(sys.argv[1])
OUT.mkdir(parents=True, exist_ok=True)

# Palet Hureeya
ACCENT, ACCENT_STRONG, WARM, BANNER, CANVAS, LINE, INK2 = (
    "#7a5a2b", "#5e4420", "#eee8db", "#fce4e0", "#fafaf7", "#8a8378", "#6b6358")
EXT = "#dae8fc"; EXT_STROKE = "#6c8ebf"   # sistem eksternal
STORE = "#f5f5f5"


class Page:
    def __init__(self, name):
        self.name, self.cells, self.n = name, [], 0

    def _id(self):
        self.n += 1
        return f"c{self.n}"

    def node(self, label, x, y, w, h, style, parent="1", cid=None):
        cid = cid or self._id()
        self.cells.append(
            f'<mxCell id="{cid}" value={quoteattr(label)} style={quoteattr(style)} vertex="1" parent="{parent}">'
            f'<mxGeometry x="{x}" y="{y}" width="{w}" height="{h}" as="geometry"/></mxCell>')
        return cid

    def edge(self, s, t, label="", style="", points=None):
        cid = self._id()
        pts = ""
        if points:
            pts = '<Array as="points">' + "".join(f'<mxPoint x="{px}" y="{py}"/>' for px, py in points) + "</Array>"
        base = "html=1;rounded=0;fontSize=11;labelBackgroundColor=#ffffff;endArrow=block;endFill=1;strokeColor=#555555;"
        self.cells.append(
            f'<mxCell id="{cid}" value={quoteattr(label)} style={quoteattr(base + style)} edge="1" parent="1" source="{s}" target="{t}">'
            f'<mxGeometry relative="1" as="geometry">{pts}</mxGeometry></mxCell>')
        return cid

    def xml(self):
        return (f'<diagram name={quoteattr(self.name)}><mxGraphModel dx="1400" dy="900" grid="1" gridSize="10" '
                f'guides="1" tooltips="1" connect="1" arrows="1" fold="1" page="0" pageScale="1" math="0" shadow="0">'
                f'<root><mxCell id="0"/><mxCell id="1" parent="0"/>{"".join(self.cells)}</root></mxGraphModel></diagram>')


def save(filename, pages):
    body = "".join(p.xml() for p in pages)
    (OUT / filename).write_text(f'<mxfile host="drawio" agent="hureeya-generator">{body}</mxfile>', encoding="utf-8")
    print("tulis", filename, "-", ", ".join(p.name for p in pages))


def title(p, text, x=40, y=-60, w=900):
    p.node(f"<b>{text}</b>", x, y, w, 40,
           f"text;html=1;fontSize=20;fontFamily=Georgia;fontColor={ACCENT_STRONG};align=left;verticalAlign=middle;")


def note(p, text, x, y, w=320, h=80):
    p.node(text, x, y, w, h, f"shape=note;whiteSpace=wrap;html=1;size=14;fillColor=#fff9db;strokeColor=#d6b656;fontSize=11;align=left;spacingLeft=8;")


# ---------------------------------------------------------------- TRD
TABLES = {
    "users": ["PK id", "name", "email (unique)", "password", "role: customer|reseller|admin", "phone", "address",
              "destination_id, destination_label", "reseller_status: pending|approved|rejected",
              "FK reseller_level_id", "approved_at", "remember_token, timestamps"],
    "reseller_levels": ["PK id", "name", "discount_percent", "sort"],
    "favorites": ["PK,FK user_id", "PK,FK product_id"],
    "settings": ["PK key", "value"],
    "carts": ["PK id", "FK user_id (unique, null)", "session_id", "voucher_code", "timestamps"],
    "cart_items": ["PK id", "FK cart_id", "FK product_variant_id", "qty"],
    "vouchers": ["PK id", "code (unique)", "type: percent|fixed", "value", "min_subtotal", "starts_at, ends_at",
                 "quota, used_count", "audience: all|retail|reseller", "is_active"],
    "orders": ["PK id", "number (unique)", "type: retail|reseller_quick", "FK user_id (null)", "email", "access_token",
               "recipient_name, phone, address", "destination_id, destination_label", "total_weight_grams",
               "courier_code, courier_service", "courier_name, shipping_cost, shipping_etd", "subtotal, discount, total",
               "voucher_code", "notes", "status", "payment_expires_at", "confirmed_at, FK confirmed_by",
               "rejection_reason", "tracking_number", "midtrans_snap_token, payment_url",
               "midtrans_transaction_id, payment_type", "paid_at", "timestamps"],
    "order_items": ["PK id", "FK order_id", "FK product_variant_id (null)", "product_name", "color, size",
                    "unit_price", "qty", "line_total"],
    "stock_movements": ["PK id", "FK product_variant_id", "qty (+/−)", "stock_after", "reason", "FK order_id (null)",
                        "FK user_id (null)", "note", "batch (uuid)", "created_at"],
    "restock_requests": ["PK id", "FK product_variant_id", "FK user_id (null)", "phone", "notified_at", "created_at"],
    "product_variants": ["PK id", "FK product_id", "color, color_hex", "size", "sku (unique)", "stock"],
    "product_images": ["PK id", "FK product_id", "color (null)", "path", "sort"],
    "products": ["PK id", "FK brand_id", "FK category_id", "name (series/model)", "slug (unique)", "material",
                 "short_desc, description", "details (json), care", "price", "weight_grams", "is_new, is_featured",
                 "is_active", "sold_count", "timestamps"],
    "brands": ["PK id", "name", "slug (unique)", "logo", "is_active", "sort"],
    "categories": ["PK id", "FK parent_id (null)", "name", "slug (unique)", "sort", "is_active"],
}
TPOS = {  # x, y
    "reseller_levels": (40, 40), "users": (40, 200), "favorites": (40, 520), "settings": (40, 640),
    "carts": (360, 40), "cart_items": (360, 220), "vouchers": (360, 380),
    "orders": (680, 40),
    "order_items": (1000, 40), "stock_movements": (1000, 270), "restock_requests": (1000, 530),
    "product_variants": (1320, 40), "product_images": (1320, 240),
    "products": (1640, 40), "brands": (1640, 400), "categories": (1640, 580),
}
TREL = [  # (parent "1", child "N", label)
    ("reseller_levels", "users", "level"),
    ("users", "favorites", ""), ("products", "favorites", ""),
    ("users", "carts", "0..1"), ("carts", "cart_items", ""), ("product_variants", "cart_items", ""),
    ("users", "orders", ""), ("orders", "order_items", ""), ("product_variants", "order_items", ""),
    ("product_variants", "stock_movements", ""), ("orders", "stock_movements", "sale_web / order_released"),
    ("users", "stock_movements", "admin"),
    ("product_variants", "restock_requests", ""), ("users", "restock_requests", ""),
    ("products", "product_variants", ""), ("products", "product_images", ""),
    ("brands", "products", ""), ("categories", "products", ""), ("categories", "categories", "parent"),
]


def trd():
    p = Page("TRD")
    title(p, "TRD — Table Relationship Diagram (MySQL)")
    ids = {}
    for t, cols in TABLES.items():
        x, y = TPOS[t]
        h = 30 + 20 * len(cols)
        tid = p.node(t, x, y, 260, h,
                     f"swimlane;fontStyle=1;childLayout=stackLayout;horizontal=1;startSize=30;horizontalStack=0;"
                     f"resizeParent=1;resizeParentMax=0;resizeLast=0;collapsible=0;marginBottom=0;html=1;"
                     f"fillColor={ACCENT};fontColor=#ffffff;strokeColor={ACCENT_STRONG};swimlaneFillColor=#ffffff;fontSize=13;")
        ids[t] = tid
        for i, c in enumerate(cols):
            bold = c.startswith(("PK", "FK"))
            lab = f"<b>{c}</b>" if c.startswith("PK") else (f"<i>{c}</i>" if bold else c)
            p.node(lab, 0, 30 + 20 * i, 260, 20,
                   "text;html=1;strokeColor=none;fillColor=none;align=left;verticalAlign=middle;spacingLeft=6;"
                   "overflow=hidden;rotatable=0;points=[[0,0.5],[1,0.5]];portConstraint=eastwest;fontSize=11;",
                   parent=tid)
    for a, b, lab in TREL:
        st = "edgeStyle=orthogonalEdgeStyle;startArrow=ERmandOne;endArrow=ERmany;startFill=0;endFill=0;strokeColor=#8a8378;"
        if a == b:
            st += "exitX=1;exitY=0.25;entryX=1;entryY=0.75;"
        p.edge(ids[a], ids[b], lab, st)
    note(p, "<b>Catatan</b><br>• Garis: 1 (sisi tunggal) ke N (kaki gagak).<br>• orders.voucher_code = snapshot kode voucher (tanpa FK).<br>"
            "• product_variants.stock hanya diubah lewat Stock::move() dan selalu tercatat di stock_movements.<br>"
            "• Tabel bawaan Laravel (sessions, jobs, cache, password_reset_tokens) tidak digambar.",
         40, 780, 560, 110)
    return p


# ---------------------------------------------------------------- ERD (Chen)
def erd():
    p = Page("ERD")
    title(p, "ERD — Konseptual (notasi Chen)")
    ent_style = f"rounded=0;whiteSpace=wrap;html=1;fillColor={WARM};strokeColor={ACCENT};fontStyle=1;fontSize=13;"
    rel_style = f"rhombus;whiteSpace=wrap;html=1;fillColor={BANNER};strokeColor={ACCENT};fontSize=11;"
    E = {}
    ents = {
        "Level Reseller": (150, 105), "User": (490, 105), "Keranjang": (830, 105), "Item Keranjang": (1170, 105),
        "Voucher": (150, 355), "Pesanan": (490, 355), "Item Pesanan": (830, 355), "Varian Produk": (1170, 355),
        "Permintaan Restock": (1510, 355), "Riwayat Stok": (830, 605), "Produk": (1170, 605),
        "Foto Produk": (1510, 605), "Brand": (990, 855), "Kategori": (1350, 855),
    }
    for name, (cx, cy) in ents.items():
        E[name] = p.node(name, cx - 75, cy - 25, 150, 50, ent_style)

    def rel(label, a, ca, b, cb, pos=None, pa=None, pb=None):
        (ax, ay), (bx, by) = ents[a], ents[b]
        cx, cy = pos or ((ax + bx) / 2, (ay + by) / 2)
        r = p.node(label, cx - 60, cy - 30, 120, 60, rel_style)
        line = "endArrow=none;strokeColor=#8a8378;"
        p.edge(r, E[a], ca, line, pa)
        p.edge(r, E[b], cb, line, pb)

    rel("memiliki", "User", "N", "Level Reseller", "1")
    rel("memiliki", "User", "1", "Keranjang", "0..1")
    rel("berisi", "Keranjang", "1", "Item Keranjang", "N")
    rel("merujuk", "Item Keranjang", "N", "Varian Produk", "1")
    rel("membuat", "User", "1", "Pesanan", "N")
    rel("memakai", "Pesanan", "N", "Voucher", "0..1")
    rel("berisi", "Pesanan", "1", "Item Pesanan", "N")
    rel("merujuk", "Item Pesanan", "N", "Varian Produk", "1")
    rel("diminta", "Varian Produk", "1", "Permintaan Restock", "N")
    rel("mencatat", "Varian Produk", "1", "Riwayat Stok", "N")
    rel("memicu", "Pesanan", "1", "Riwayat Stok", "N")
    rel("punya", "Produk", "1", "Varian Produk", "N")
    rel("punya", "Produk", "1", "Foto Produk", "N")
    rel("menaungi", "Brand", "1", "Produk", "N")
    rel("mengelompokkan", "Kategori", "1", "Produk", "N")
    rel("favorit", "User", "M", "Produk", "N", pos=(660, 605), pa=[(580, 230), (580, 605)], pb=[(660, 670), (1120, 670)])
    # relasi rekursif kategori (induk-anak)
    r = p.node("sub-kategori", 1290, 950, 120, 60, rel_style)
    p.edge(r, E["Kategori"], "1 (induk)", "endArrow=none;strokeColor=#8a8378;exitX=0;exitY=0.5;entryX=0.25;entryY=1;")
    p.edge(r, E["Kategori"], "N (anak)", "endArrow=none;strokeColor=#8a8378;exitX=1;exitY=0.5;entryX=0.75;entryY=1;")
    note(p, "<b>Keterangan</b><br>▭ entitas · ◇ relasi · angka = kardinalitas.<br>Atribut lengkap setiap entitas ada di halaman/berkas TRD.",
         40, 560, 360, 80)
    return p


# ---------------------------------------------------------------- Arsitektur
def arsitektur():
    p = Page("Arsitektur")
    title(p, "Arsitektur Sistem — Laravel monolit di shared hosting (cPanel)")
    box = "rounded=1;whiteSpace=wrap;html=1;fontSize=12;arcSize=8;"
    user = f"shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;strokeColor={ACCENT};fillColor={WARM};"
    pemb = p.node("Pembeli<br>(tamu/pelanggan)", 40, 120, 40, 70, user)
    res = p.node("Reseller", 40, 300, 40, 70, user)
    adm = p.node("Admin", 40, 480, 40, 70, user)
    br = p.node("<b>Browser</b><br>HP / desktop<br><i>Blade + Tailwind v4 + JS kecil</i>", 170, 280, 170, 110,
                box + f"fillColor=#ffffff;strokeColor={LINE};")
    for a in (pemb, res, adm):
        p.edge(a, br, "", "endArrow=none;strokeColor=#aaaaaa;")
    host = p.node("<b>Shared hosting cPanel</b> (PHP 8.3, HTTPS)", 420, 40, 760, 620,
                  f"swimlane;html=1;startSize=30;fillColor={WARM};strokeColor={ACCENT};fontColor={ACCENT_STRONG};swimlaneFillColor={CANVAS};rounded=1;arcSize=2;")
    app = p.node("<b>Aplikasi Laravel 13</b>", 20, 50, 470, 420,
                 f"swimlane;html=1;startSize=26;fillColor={ACCENT};fontColor=#ffffff;strokeColor={ACCENT_STRONG};swimlaneFillColor=#ffffff;", parent=host)
    comp = box + f"fillColor={CANVAS};strokeColor={LINE};"
    web = p.node("<b>Toko (web)</b><br>katalog · detail · keranjang<br>checkout · order cepat · akun", 20, 40, 200, 80, comp, parent=app)
    admn = p.node("<b>Panel admin</b> /admin<br>produk · stok · pesanan<br>reseller · voucher · pengaturan", 250, 40, 200, 80, comp, parent=app)
    svc = p.node("<b>Layanan inti</b> (app/Support)<br>Pricing · CartTotals · Stock<br>ShippingRates", 20, 150, 200, 80, comp, parent=app)
    hook = p.node("<b>Webhook</b><br>/midtrans/notification<br>(verifikasi signature)", 250, 150, 200, 80, comp, parent=app)
    notif = p.node("<b>Notifikasi</b><br>mail + WhatsAppChannel<br>(ShouldQueue)", 20, 260, 200, 70, comp, parent=app)
    jobs = p.node("<b>Queue</b> driver database<br>+ <b>Scheduler</b><br>orders:expire · remind-payment", 250, 260, 200, 70, comp, parent=app)
    p.node("Auth: Breeze · Gate admin · CSRF · rate limit", 20, 355, 430, 40, comp + "fontSize=11;", parent=app)
    cron = p.node("<b>Cron cPanel</b><br>* * * * * schedule:run", 520, 330, 210, 60, box + "fillColor=#ffffff;strokeColor=#999999;", parent=host)
    db = p.node("<b>MySQL</b><br>data toko, sessions,<br>jobs, cache", 520, 70, 210, 110,
                "shape=cylinder3;whiteSpace=wrap;html=1;boundedLbl=1;size=12;fillColor=#ffffff;strokeColor=#555555;", parent=host)
    fs = p.node("<b>Storage</b><br>foto produk (public disk)", 520, 210, 210, 70,
                "shape=folder;whiteSpace=wrap;html=1;tabWidth=60;tabHeight=12;fillColor=#ffffff;strokeColor=#555555;", parent=host)
    p.node("Asset dibuild lokal (npm run build) → public/build", 20, 490, 470, 40, comp + "fontSize=11;", parent=host)
    p.edge(br, host, "HTTPS", "strokeColor=#555555;")
    p.edge(app, db, "Eloquent", "")
    p.edge(app, fs, "upload/baca", "")
    p.edge(cron, jobs, "memicu", "dashed=1;")
    ext = f"rounded=1;whiteSpace=wrap;html=1;fillColor={EXT};strokeColor={EXT_STROKE};fontSize=12;"
    mid = p.node("<b>Midtrans Snap</b><br>VA · QRIS (DANA) · ShopeePay", 1280, 60, 220, 70, ext)
    ong = p.node("<b>API Ongkir</b><br>Komerce/Biteship<br>J&amp;T · Lion Parcel", 1280, 200, 220, 80, ext)
    wa = p.node("<b>WhatsApp API</b><br>Fonnte/Wablas", 1280, 350, 220, 60, ext)
    smtp = p.node("<b>SMTP</b><br>email", 1280, 470, 220, 60, ext)
    p.edge(host, mid, "createTransaction / Status API", "")
    p.edge(mid, host, "webhook notifikasi", "dashed=1;", [(1250, 130), (1250, 160)])
    p.edge(host, ong, "cari tujuan · tarif (cache)", "")
    p.edge(host, wa, "kirim pesan (queue)", "")
    p.edge(host, smtp, "kirim email (queue)", "")
    return p


# ---------------------------------------------------------------- Use case
def usecase():
    p = Page("Use Case")
    title(p, "Use Case Diagram — Toko Online Hureeya")
    actor = f"shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;outlineConnect=0;strokeColor={ACCENT};fillColor={WARM};fontStyle=1;"
    exta = f"shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;html=1;outlineConnect=0;strokeColor={EXT_STROKE};fillColor={EXT};"
    uc = f"ellipse;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor={ACCENT};fontSize=11;"
    p.node("<b>Sistem Toko Online Hureeya</b>", 240, 0, 900, 1180,
           f"swimlane;html=1;startSize=30;fillColor={WARM};strokeColor={ACCENT};fontColor={ACCENT_STRONG};swimlaneFillColor={CANVAS};")
    tamu = p.node("Tamu", 80, 150, 40, 70, actor)
    pel = p.node("Pelanggan", 80, 560, 40, 70, actor)
    res = p.node("Reseller", 80, 900, 40, 70, actor)
    adm = p.node("Admin", 1280, 420, 40, 70, actor)
    mid = p.node("Midtrans", 1280, 800, 40, 70, exta)
    ong = p.node("API Ongkir", 1280, 940, 40, 70, exta)
    wa = p.node("WhatsApp API", 1280, 1070, 40, 70, exta)
    gen = "endArrow=block;endFill=0;endSize=12;strokeColor=#555555;"
    p.edge(pel, tamu, "", gen)
    p.edge(res, pel, "", gen)

    left = [  # (label, actor)
        ("Lihat katalog, cari & filter (brand, kategori, harga)", tamu),
        ("Lihat detail produk & stok varian", tamu),
        ("Daftar \"Kabari saya\" saat stok habis", tamu),
        ("Kelola keranjang & pakai voucher", tamu),
        ("Checkout & hitung ongkir", tamu),
        ("Bayar via Midtrans", tamu),
        ("Lacak status pesanan", tamu),
        ("Daftar akun / masuk / reset sandi", pel),
        ("Simpan produk favorit", pel),
        ("Lihat riwayat pesanan", pel),
        ("Daftar sebagai reseller", res),
        ("Lihat harga grosir sesuai level", res),
        ("Order cepat (banyak varian sekaligus)", res),
        ("Bayar link order mitra", res),
    ]
    L = {}
    for i, (lab, a) in enumerate(left):
        L[lab] = p.node(lab, 300, 50 + i * 80, 300, 56, uc)
        p.edge(a, L[lab], "", "endArrow=none;strokeColor=#999999;")
    right = [
        "Kelola produk, varian & foto", "Kelola brand & kategori", "Catat barang masuk / keluar (WA, marketplace)",
        "Stock opname & rekap stok", "Konfirmasi / tolak order mitra", "Kelola pesanan & input resi",
        "Setujui / tolak reseller & atur level", "Kelola voucher & level reseller", "Lihat dasbor & permintaan restock",
        "Pengaturan toko",
    ]
    R = {}
    for i, lab in enumerate(right):
        R[lab] = p.node(lab, 780, 70 + i * 92, 300, 56, uc)
        p.edge(adm, R[lab], "", "endArrow=none;strokeColor=#999999;")
    ex = "endArrow=none;strokeColor=#6c8ebf;dashed=1;"
    p.edge(mid, L["Bayar via Midtrans"], "", ex)
    p.edge(mid, L["Bayar link order mitra"], "", ex)
    p.edge(ong, L["Checkout & hitung ongkir"], "", ex)
    p.edge(ong, L["Order cepat (banyak varian sekaligus)"], "", ex)
    p.edge(wa, L["Daftar \"Kabari saya\" saat stok habis"], "", ex)
    p.edge(wa, R["Konfirmasi / tolak order mitra"], "", ex)
    p.edge(wa, R["Kelola pesanan & input resi"], "", ex)
    note(p, "<b>Pewarisan</b>: Reseller ⊂ Pelanggan ⊂ Tamu<br>(segitiga kosong). Reseller dapat melakukan semua yang dilakukan pelanggan & tamu.",
         -120, 1060, 330, 80)
    return p


# ---------------------------------------------------------------- DFD
def dfd_context():
    p = Page("DFD Level 0 (Konteks)")
    title(p, "DFD Level 0 — Diagram Konteks")
    ent = "rounded=0;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#333333;fontStyle=1;fontSize=12;"
    extst = f"rounded=0;whiteSpace=wrap;html=1;fillColor={EXT};strokeColor={EXT_STROKE};fontStyle=1;fontSize=12;"
    sys_ = p.node("<b>0</b><br>Sistem Toko Online<br>Hureeya Hijab", 600, 330, 220, 220,
                  f"ellipse;whiteSpace=wrap;html=1;fillColor={WARM};strokeColor={ACCENT};fontSize=14;")
    pemb = p.node("Pembeli<br>(tamu/pelanggan)", 80, 120, 170, 70, ent)
    res = p.node("Reseller", 80, 600, 170, 70, ent)
    adm = p.node("Admin", 1180, 120, 170, 70, ent)
    mid = p.node("Midtrans", 1180, 420, 170, 70, extst)
    ong = p.node("API Ongkir", 620, 760, 170, 70, extst)
    wa = p.node("WhatsApp API / SMTP", 1180, 680, 170, 70, extst)
    f = ""
    p.edge(pemb, sys_, "data registrasi, pencarian, isi keranjang,<br>alamat, pilihan kurir, voucher, no WA restock", f, [(330, 170), (560, 330)])
    p.edge(sys_, pemb, "katalog & harga, stok, ringkasan & total,<br>link bayar, status pesanan", f, [(500, 420), (230, 250)])
    p.edge(res, sys_, "data daftar reseller, daftar order cepat", f, [(420, 620)])
    p.edge(sys_, res, "harga grosir, status order, link bayar", f, [(560, 560), (300, 680)])
    p.edge(adm, sys_, "data produk/brand/kategori, barang masuk-keluar,<br>konfirmasi order, resi, persetujuan reseller, voucher", f, [(1000, 180), (840, 360)])
    p.edge(sys_, adm, "dasbor, laporan stok & penjualan,<br>order mitra masuk, permintaan restock", f, [(900, 420), (1260, 240)])
    p.edge(sys_, mid, "detail transaksi (order, total)", f, [(1000, 470)])
    p.edge(mid, sys_, "snap token, notifikasi status bayar", f, [(1050, 510), (860, 520)])
    p.edge(sys_, ong, "kecamatan tujuan, berat", f, [(660, 680)])
    p.edge(ong, sys_, "daftar tarif & estimasi", f, [(760, 680)])
    p.edge(sys_, wa, "pesan notifikasi (pesanan, reseller,<br>link bayar, pengingat, restock)", f, [(900, 600)])
    return p


def dfd_level1():
    p = Page("DFD Level 1")
    title(p, "DFD Level 1 — Proses utama")
    proc = f"ellipse;whiteSpace=wrap;html=1;fillColor={WARM};strokeColor={ACCENT};fontSize=12;"
    ent = "rounded=0;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor=#333333;fontStyle=1;"
    extst = f"rounded=0;whiteSpace=wrap;html=1;fillColor={EXT};strokeColor={EXT_STROKE};fontStyle=1;"
    store = f"shape=partialRectangle;whiteSpace=wrap;html=1;left=1;right=0;top=1;bottom=1;fillColor={STORE};strokeColor=#333333;align=left;spacingLeft=10;fontSize=12;"

    P = {
        1: p.node("<b>1.0</b><br>Kelola Katalog<br>&amp; Produk", 420, 40, 150, 150, proc),
        2: p.node("<b>2.0</b><br>Kelola Akun<br>&amp; Reseller", 420, 420, 150, 150, proc),
        3: p.node("<b>3.0</b><br>Keranjang<br>&amp; Checkout", 760, 420, 150, 150, proc),
        4: p.node("<b>4.0</b><br>Pembayaran", 1100, 420, 150, 150, proc),
        5: p.node("<b>5.0</b><br>Order Cepat<br>Mitra", 420, 800, 150, 150, proc),
        6: p.node("<b>6.0</b><br>Kelola Stok", 1100, 40, 150, 150, proc),
        7: p.node("<b>7.0</b><br>Notifikasi", 760, 1080, 150, 150, proc),
        8: p.node("<b>8.0</b><br>Kelola Pesanan<br>&amp; Pengiriman", 1100, 800, 150, 150, proc),
    }
    D = {
        1: p.node("<b>D1</b> | Produk, Varian, Brand, Kategori", 690, 120, 300, 40, store),
        2: p.node("<b>D2</b> | User &amp; Level Reseller", 360, 640, 280, 40, store),
        3: p.node("<b>D3</b> | Keranjang &amp; Voucher", 700, 640, 280, 40, store),
        4: p.node("<b>D4</b> | Pesanan &amp; Item Pesanan", 1000, 640, 300, 40, store),
        5: p.node("<b>D5</b> | Riwayat Stok", 1360, 260, 220, 40, store),
        6: p.node("<b>D6</b> | Permintaan Restock", 1360, 120, 220, 40, store),
    }
    pemb = p.node("Pembeli", 60, 300, 140, 60, ent)
    res = p.node("Reseller", 60, 840, 140, 60, ent)
    adm = p.node("Admin", 1460, 520, 140, 60, ent)
    mid = p.node("Midtrans", 1460, 420, 140, 50, extst)
    ong = p.node("API Ongkir", 760, 860, 150, 50, extst)
    wa = p.node("WhatsApp / SMTP", 400, 1130, 160, 50, extst)
    e = p.edge
    e(adm, P[1], "data produk, brand, kategori", "", [(1500, 20), (495, 20)])
    e(P[1], D[1], "simpan", "")
    e(D[1], P[1], "", "")
    e(P[1], pemb, "katalog, detail, stok", "", [(130, 115)])
    e(pemb, P[1], "kata kunci, filter, no WA restock", "", [(300, 260)])
    e(P[1], D[6], "permintaan restock", "", [(590, 10), (1470, 10)])
    e(pemb, P[2], "data daftar / login", "", [(300, 400)])
    e(res, P[2], "data daftar reseller", "", [(250, 650)])
    e(adm, P[2], "persetujuan & level", "", [(1440, 600), (600, 600)])
    e(P[2], D[2], "simpan user", "")
    e(pemb, P[3], "isi keranjang, voucher, alamat, kurir", "", [(230, 360), (835, 360)])
    e(D[1], P[3], "harga, stok", "")
    e(D[2], P[3], "level (harga grosir)", "")
    e(P[3], D[3], "keranjang", "")
    e(P[3], ong, "tujuan, berat", "")
    e(ong, P[3], "tarif", "", [(880, 760)])
    e(P[3], D[4], "order pending_payment", "")
    e(P[3], P[6], "tahan stok", "", [(900, 300), (1120, 230)])
    e(P[3], P[4], "order & total", "")
    e(P[4], mid, "detail transaksi", "")
    e(mid, P[4], "token & status bayar", "", [(1420, 500)])
    e(P[4], D[4], "status paid / expired", "")
    e(P[4], P[6], "lepas stok (expired)", "", [(1240, 300)])
    e(res, P[5], "daftar order cepat", "")
    e(D[1], P[5], "stok, harga", "", [(640, 330), (640, 780)])
    e(P[5], D[4], "order awaiting_confirmation", "", [(900, 900), (1000, 700)])
    e(adm, P[8], "konfirmasi, tolak, resi", "", [(1530, 875)])
    e(D[4], P[8], "data pesanan", "")
    e(P[8], P[6], "tahan stok (konfirmasi mitra)", "", [(1290, 875), (1290, 230)])
    e(P[8], P[4], "buat link bayar", "", [(1175, 620)])
    e(adm, P[6], "barang masuk / keluar / opname", "", [(1530, 115)])
    e(P[6], D[1], "update stok", "")
    e(P[6], D[5], "catat pergerakan", "")
    e(D[6], P[6], "peminat", "")
    e(P[6], P[7], "stok kembali tersedia", "", [(1340, 220), (1340, 1155)])
    e(P[4], P[7], "pesanan dibayar", "", [(1000, 1000)])
    e(P[5], P[7], "order mitra masuk", "")
    e(P[8], P[7], "dikirim + resi, link bayar", "", [(1000, 1050)])
    e(P[2], P[7], "status reseller", "", [(300, 880), (300, 1155)])
    e(P[7], wa, "pesan WA / email", "")
    return p


# ---------------------------------------------------------------- Flowchart
class Flow:
    """Flowchart berbasis grid: kolom 300px, baris 110px."""
    STY = {
        "start": f"rounded=1;whiteSpace=wrap;html=1;arcSize=50;fillColor={ACCENT};fontColor=#ffffff;strokeColor={ACCENT_STRONG};fontStyle=1;",
        "end": f"rounded=1;whiteSpace=wrap;html=1;arcSize=50;fillColor={ACCENT_STRONG};fontColor=#ffffff;strokeColor={ACCENT_STRONG};fontStyle=1;",
        "proc": f"rounded=0;whiteSpace=wrap;html=1;fillColor=#ffffff;strokeColor={ACCENT};fontSize=11;",
        "sys": f"rounded=0;whiteSpace=wrap;html=1;fillColor={WARM};strokeColor={ACCENT};fontSize=11;",
        "ext": f"rounded=0;whiteSpace=wrap;html=1;fillColor={EXT};strokeColor={EXT_STROKE};fontSize=11;",
        "dec": f"rhombus;whiteSpace=wrap;html=1;fillColor={BANNER};strokeColor={ACCENT};fontSize=11;",
        "io": f"shape=parallelogram;perimeter=parallelogramPerimeter;whiteSpace=wrap;html=1;fixedSize=1;fillColor=#ffffff;strokeColor={ACCENT};fontSize=11;",
    }
    SIZE = {"start": (200, 50), "end": (200, 50), "proc": (230, 64), "sys": (230, 64), "ext": (230, 64),
            "dec": (210, 90), "io": (230, 60)}

    def __init__(self, name, heading):
        self.p = Page(name)
        title(self.p, heading)
        self.ids = {}

    def n(self, key, kind, label, col, row):
        w, h = self.SIZE[kind]
        x = 40 + col * 300 + (260 - w) / 2
        y = row * 110 + (90 - h) / 2
        self.ids[key] = self.p.node(label, x, y, w, h, self.STY[kind])

    def e(self, a, b, label="", style="", points=None):
        self.p.edge(self.ids[a], self.ids[b], label, "edgeStyle=orthogonalEdgeStyle;" + style, points)


def legend(p, x, y):
    note(p, "<b>Legenda</b><br>■ putih = aksi pengguna/admin<br>■ krem = proses sistem<br>■ biru = layanan eksternal<br>◇ = keputusan",
         x, y, 230, 100)


def flow_checkout():
    f = Flow("Checkout Eceran", "Flowchart — Checkout pembeli eceran (stok ditahan 24 jam)")
    f.n("s", "start", "Mulai", 0, 0)
    f.n("a1", "proc", "Pembeli membuka detail produk,<br>memilih warna, ukuran, jumlah", 0, 1)
    f.n("d1", "dec", "Stok varian > 0?", 0, 2)
    f.n("k1", "proc", "Tampil \"Habis\" → isi no WA<br>\"Kabari saya\"", 1, 2)
    f.n("k2", "end", "Selesai (menunggu restock)", 1, 3)
    f.n("a2", "proc", "Tambah ke keranjang<br>(opsional: terapkan voucher)", 0, 3)
    f.n("a3", "io", "Checkout: email, alamat,<br>cari kecamatan tujuan", 0, 4)
    f.n("x1", "ext", "API Ongkir: tarif J&amp;T / Lion<br>(berdasarkan tujuan &amp; berat)", 0, 5)
    f.n("d2", "dec", "Tarif berhasil<br>didapat?", 0, 6)
    f.n("e2", "proc", "Tampil \"Ongkir tidak bisa<br>dihitung, coba lagi\"", 1, 6)
    f.n("a4", "proc", "Pilih layanan kurir → klik Bayar", 0, 7)
    f.n("s1", "sys", "Server: hitung ulang ongkir &amp; total,<br>kunci baris varian (lockForUpdate)", 0, 8)
    f.n("d3", "dec", "Stok semua item<br>cukup?", 0, 9)
    f.n("e3", "proc", "Tampil varian yang kurang<br>→ ubah keranjang", 1, 9)
    f.n("s2", "sys", "Buat order <b>pending_payment</b><br>+ <b>TAHAN stok</b> (sale_web)", 0, 10)
    f.n("x2", "ext", "Midtrans Snap: token,<br>batas bayar 24 jam", 0, 11)
    f.n("d4", "dec", "Dibayar dalam<br>24 jam?", 0, 12)
    f.n("n0", "sys", "Pengingat WA ±3 jam<br>sebelum kedaluwarsa", 1, 11)
    f.n("s3", "sys", "Webhook settlement → <b>paid</b><br>notif WA+email, kosongkan keranjang", 0, 13)
    f.n("a5", "proc", "Admin proses &amp; kirim,<br>input nomor resi", 0, 14)
    f.n("s4", "sys", "Notifikasi \"dikirim\" + resi", 0, 15)
    f.n("z", "end", "Selesai", 0, 16)
    f.n("s5", "sys", "Webhook expire/cancel atau<br>orders:expire → <b>expired</b><br>stok <b>dilepas</b> (order_released)", 1, 12)
    f.n("z2", "end", "Selesai (stok kembali)", 1, 13)
    for a, b in [("s", "a1"), ("a1", "d1"), ("a2", "a3"), ("a3", "x1"), ("x1", "d2"), ("a4", "s1"), ("s1", "d3"),
                 ("s2", "x2"), ("x2", "d4"), ("s3", "a5"), ("a5", "s4"), ("s4", "z"), ("k1", "k2"), ("s5", "z2")]:
        f.e(a, b)
    f.e("d1", "a2", "Ya"); f.e("d1", "k1", "Tidak")
    f.e("d2", "a4", "Ya"); f.e("d2", "e2", "Tidak"); f.e("e2", "a3", "", "", [(470, 480)])
    f.e("d3", "s2", "Ya"); f.e("d3", "e3", "Tidak"); f.e("e3", "a2", "", "", [(620, 1030), (620, 365)])
    f.e("d4", "s3", "Ya"); f.e("d4", "s5", "Tidak")
    f.e("x2", "n0", "", "dashed=1;")
    legend(f.p, 700, 40)
    return f.p


def flow_quick():
    f = Flow("Order Cepat Mitra", "Flowchart — Order cepat mitra (konfirmasi admin → link bayar)")
    f.n("s", "start", "Mulai (reseller disetujui, login)", 0, 0)
    f.n("a1", "proc", "Buka Order Cepat: isi jumlah<br>untuk banyak varian sekaligus", 0, 1)
    f.n("a2", "io", "Isi alamat, kecamatan tujuan,<br>pilih layanan kurir (API ongkir)", 0, 2)
    f.n("d1", "dec", "Jumlah ≤ stok<br>saat ini?", 0, 3)
    f.n("e1", "proc", "Baris ditandai → mitra<br>menyesuaikan jumlah", 1, 3)
    f.n("s1", "sys", "Simpan order <b>awaiting_confirmation</b><br>(stok <b>belum</b> ditahan)", 0, 4)
    f.n("x1", "ext", "WA ke admin: daftar pesanan + link<br>WA ke mitra: \"sedang dicek\"", 0, 5)
    f.n("d2", "dec", "Diproses admin<br>dalam 3 hari?", 0, 6)
    f.n("r0", "sys", "Otomatis <b>rejected</b><br>\"tidak terkonfirmasi\" + notif", 1, 6)
    f.n("d3", "dec", "Admin<br>menyetujui?", 0, 7)
    f.n("r1", "proc", "Admin tolak + alasan<br>→ status <b>rejected</b>, notif mitra", 1, 7)
    f.n("a3", "proc", "Admin cek &amp; sesuaikan jumlah,<br>klik Konfirmasi", 0, 8)
    f.n("d4", "dec", "Stok cukup saat<br>konfirmasi?", 0, 9)
    f.n("e4", "proc", "Baris lebih stok ditandai<br>→ admin ubah jumlah", 1, 9)
    f.n("s2", "sys", "<b>TAHAN stok</b> → <b>pending_payment</b><br>buat link Snap (24 jam)", 0, 10)
    f.n("x2", "ext", "WA + email ke mitra:<br>total &amp; link bayar", 0, 11)
    f.n("d5", "dec", "Dibayar dalam<br>24 jam?", 0, 12)
    f.n("s3", "sys", "Webhook → <b>paid</b><br>notif ke mitra &amp; admin", 0, 13)
    f.n("a4", "proc", "Admin kirim + input resi", 0, 14)
    f.n("z", "end", "Selesai", 0, 15)
    f.n("s4", "sys", "<b>expired</b>, stok dilepas", 1, 12)
    f.n("z2", "end", "Selesai", 2, 7)
    for a, b in [("s", "a1"), ("a1", "a2"), ("a2", "d1"), ("s1", "x1"), ("x1", "d2"), ("a3", "d4"), ("s2", "x2"),
                 ("x2", "d5"), ("s3", "a4"), ("a4", "z")]:
        f.e(a, b)
    f.e("d1", "s1", "Ya"); f.e("d1", "e1", "Tidak"); f.e("e1", "a1", "", "", [(470, 145)])
    f.e("d2", "d3", "Ya"); f.e("d2", "r0", "Tidak"); f.e("r0", "z2", "", "", [(770, 705)])
    f.e("d3", "a3", "Ya"); f.e("d3", "r1", "Tidak"); f.e("r1", "z2")
    f.e("d4", "s2", "Ya"); f.e("d4", "e4", "Tidak"); f.e("e4", "a3", "", "", [(470, 925)])
    f.e("d5", "s3", "Ya"); f.e("d5", "s4", "Tidak"); f.e("s4", "z2", "", "", [(770, 1365), (1010, 1365)])
    legend(f.p, 700, 40)
    return f.p


def flow_reseller():
    f = Flow("Registrasi Reseller", "Flowchart — Registrasi & persetujuan reseller")
    f.n("s", "start", "Mulai", 0, 0)
    f.n("a1", "io", "Isi form: nama, email, telepon,<br>alamat, sandi, setuju S&amp;K", 0, 1)
    f.n("d1", "dec", "Data valid?<br>(email unik, sandi ≥ 8)", 0, 2)
    f.n("e1", "proc", "Tampil pesan galat per kolom", 1, 2)
    f.n("s1", "sys", "Simpan user <b>role=reseller</b><br><b>status=pending</b>", 0, 3)
    f.n("x1", "ext", "Notif ke pendaftar (diterima)<br>&amp; ke admin (reseller baru)", 0, 4)
    f.n("a2", "proc", "Admin meninjau di /admin/reseller", 0, 5)
    f.n("d2", "dec", "Disetujui?", 0, 6)
    f.n("s2", "sys", "Pilih level → <b>approved</b>,<br>approved_at = now", 0, 7)
    f.n("x2", "ext", "Notif \"disetujui\" + level", 0, 8)
    f.n("a3", "proc", "Reseller login → melihat harga<br>grosir &amp; Order Cepat", 0, 9)
    f.n("z", "end", "Selesai", 0, 10)
    f.n("s3", "sys", "Status <b>rejected</b><br>+ notif \"ditolak\"", 1, 6)
    f.n("z2", "end", "Selesai", 1, 7)
    note(f.p, "Login saat status <b>pending</b>/<b>rejected</b> ditolak<br>dengan pesan yang jelas (FR-28).", 640, 340, 280, 60)
    for a, b in [("s", "a1"), ("a1", "d1"), ("s1", "x1"), ("x1", "a2"), ("a2", "d2"), ("s2", "x2"), ("x2", "a3"),
                 ("a3", "z"), ("s3", "z2")]:
        f.e(a, b)
    f.e("d1", "s1", "Ya"); f.e("d1", "e1", "Tidak"); f.e("e1", "a1", "", "", [(470, 145)])
    f.e("d2", "s2", "Ya"); f.e("d2", "s3", "Tidak")
    legend(f.p, 700, 40)
    return f.p


def flow_stock():
    f = Flow("Siklus Stok", "Flowchart — Perubahan stok (Stock::move) & Kabari Saya")
    f.n("s", "start", "Mulai", 1, 0)
    f.n("i1", "proc", "Admin: Barang Masuk<br>(restock / retur)", 0, 1)
    f.n("i2", "proc", "Admin: Barang Keluar<br>(WA, Shopee, TikTok, offline, rusak)", 1, 1)
    f.n("i3", "sys", "Sistem: order ditahan / dilepas<br>(sale_web / order_released)", 2, 1)
    f.n("i4", "proc", "Admin: Stock opname<br>(input stok fisik → selisih)", 3, 1)
    f.n("s1", "sys", "Stock::move() per baris dalam<br>1 transaksi, kunci baris varian", 1, 2)
    f.n("d1", "dec", "Stok baru < 0?", 1, 3)
    f.n("e1", "sys", "Batalkan seluruh batch,<br>tampilkan varian yang kurang", 2, 3)
    f.n("z1", "end", "Selesai (tidak berubah)", 2, 4)
    f.n("s2", "sys", "Update product_variants.stock<br>+ catat stock_movements", 1, 4)
    f.n("d2", "dec", "Stok tadinya 0<br>dan kini > 0?", 1, 5)
    f.n("x1", "ext", "Kirim WA \"sudah tersedia lagi\"<br>ke peminat Kabari Saya", 0, 6)
    f.n("s3", "sys", "Tandai notified_at", 0, 7)
    f.n("z", "end", "Selesai", 1, 8)
    f.e("s", "i1"); f.e("s", "i2"); f.e("s", "i3"); f.e("s", "i4")
    for a in ("i1", "i2", "i3", "i4"):
        f.e(a, "s1")
    f.e("s1", "d1")
    f.e("d1", "e1", "Ya"); f.e("e1", "z1")
    f.e("d1", "s2", "Tidak"); f.e("s2", "d2")
    f.e("d2", "x1", "Ya"); f.e("x1", "s3"); f.e("s3", "z")
    f.e("d2", "z", "Tidak")
    legend(f.p, 1000, 400)
    return f.p


save("01-arsitektur.drawio", [arsitektur()])
save("02-use-case.drawio", [usecase()])
save("03-dfd.drawio", [dfd_context(), dfd_level1()])
save("04-flowchart.drawio", [flow_checkout(), flow_quick(), flow_reseller(), flow_stock()])
save("05-erd.drawio", [erd()])
save("06-trd.drawio", [trd()])
