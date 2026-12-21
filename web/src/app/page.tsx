import Link from "next/link";
import { Hexagon, QrCode, ArrowRight } from "lucide-react";

const modules = [
    { no: "01", name: "Register Aset", note: "kode, kategori, site, harga" },
    { no: "02", name: "QR Bertanda Tangan", note: "HMAC, tolak label palsu" },
    { no: "03", name: "Transfer Berotorisasi", note: "ajukan → setujui → kirim → terima" },
    { no: "04", name: "Work Order", note: "triage laporan → perbaikan" },
    { no: "05", name: "Stock Opname", note: "hitung fisik per site" },
    { no: "06", name: "Biaya & Audit Log", note: "biaya kepemilikan, jejak aksi" },
];

const features = [
    {
        no: "01",
        title: "QR Code bertanda tangan",
        desc: "Setiap aset punya label QR ber-HMAC. Pindai dari web atau ponsel, aset langsung ketemu. Signature palsu ditolak.",
    },
    {
        no: "02",
        title: "Multi-tenant & multi-site",
        desc: "Satu instalasi melayani banyak perusahaan. Data tiap tenant terisolasi di level query, peran diatur per pengguna.",
    },
    {
        no: "03",
        title: "Transfer dengan otorisasi",
        desc: "Pengajuan transfer dipisah dari persetujuannya. Jejak pindah site dan lokasi tercatat di riwayat aset.",
    },
    {
        no: "04",
        title: "Work order & pemeliharaan",
        desc: "Laporan kerusakan berfoto, triage yang langsung membuka work order, jadwal pemeliharaan, dan perubahan status aset otomatis.",
    },
    {
        no: "05",
        title: "Stock opname",
        desc: "Sesi hitung fisik per site, bandingkan jumlah tercatat dengan temuan, catat selisihnya.",
    },
    {
        no: "06",
        title: "Biaya & audit trail",
        desc: "Biaya kepemilikan terkonsolidasi dari pengadaan sampai pelepasan. Setiap perubahan aset dan approval tercatat.",
    },
];

const steps = [
    { n: "1", title: "Daftarkan aset", desc: "Kategori, site, lokasi, harga beli, lalu cetak label QR." },
    { n: "2", title: "Lacak perpindahan", desc: "Ajukan transfer, setujui, kirim, terima. Status aset ikut berubah." },
    { n: "3", title: "Pelihara & hitung", desc: "Work order, jadwal servis, dan stock opname dalam satu tempat." },
];

function Brand() {
    return (
        <Link href="/" className="flex items-center gap-2.5">
            <Hexagon className="size-6 text-primary" strokeWidth={2.5} />
            <span className="flex flex-col leading-none">
                <span className="font-mono text-sm font-semibold tracking-[0.18em]">AETS</span>
                <span className="mt-1 text-[10px] tracking-wide text-muted-foreground">Asset Tracking</span>
            </span>
        </Link>
    );
}

export default function Home() {
    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            <header className="sticky top-0 z-20 border-b bg-background/85 backdrop-blur">
                <nav className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-6">
                    <Brand />
                    <div className="flex items-center gap-1 sm:gap-6">
                        <a href="#fitur" className="hidden text-sm text-muted-foreground hover:text-foreground sm:inline">
                            Fitur
                        </a>
                        <a href="#alur" className="hidden text-sm text-muted-foreground hover:text-foreground sm:inline">
                            Alur
                        </a>
                        <Link
                            href="/login"
                            className="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            Masuk <ArrowRight className="size-3.5" />
                        </Link>
                    </div>
                </nav>
            </header>

            <main className="flex-1">
                {/* Hero: editorial + kartu indeks modul */}
                <section className="relative overflow-hidden border-b">
                    <div
                        className="pointer-events-none absolute inset-0 opacity-[0.55] dark:opacity-25"
                        style={{
                            backgroundImage:
                                "linear-gradient(to right, var(--border) 1px, transparent 1px), linear-gradient(to bottom, var(--border) 1px, transparent 1px)",
                            backgroundSize: "56px 56px",
                            maskImage: "linear-gradient(to bottom, black, transparent 85%)",
                        }}
                        aria-hidden
                    />
                    <div className="relative mx-auto grid w-full max-w-6xl gap-12 px-6 py-20 sm:py-28 lg:grid-cols-[1.25fr_1fr] lg:items-end">
                        <div>
                            <p className="font-mono text-xs tracking-[0.16em] text-primary uppercase">
                                Asset &amp; Equipment Tracking System
                            </p>
                            <h1 className="mt-5 max-w-2xl text-4xl leading-[1.05] font-semibold tracking-tight text-balance sm:text-6xl">
                                Tahu aset perusahaanmu ada di mana, dalam kondisi apa, dan sudah habis berapa biaya.
                            </h1>
                            <p className="mt-6 max-w-xl text-base leading-7 text-muted-foreground sm:text-lg">
                                Pelacakan aset multi-tenant berbasis QR untuk perusahaan dengan banyak site dan gudang.
                                Admin mengelola lewat web; teknisi dan karyawan memindai label untuk transfer, laporan
                                kerusakan, dan pemeliharaan.
                            </p>
                            <div className="mt-9 flex flex-wrap items-center gap-3">
                                <Link
                                    href="/login"
                                    className="inline-flex h-11 items-center gap-2 rounded-md bg-primary px-6 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                                >
                                    Coba akun demo <ArrowRight className="size-4" />
                                </Link>
                                <a
                                    href="#fitur"
                                    className="inline-flex h-11 items-center rounded-md border bg-card px-6 text-sm font-medium hover:bg-muted"
                                >
                                    Lihat fitur
                                </a>
                            </div>
                            <p className="mt-5 flex items-center gap-2 font-mono text-xs text-muted-foreground">
                                <QrCode className="size-3.5" /> admin@demo.com · password demo tersedia di README
                            </p>
                        </div>

                        <aside className="border border-foreground/15 bg-card shadow-[6px_6px_0_0_var(--border)]">
                            <div className="flex items-center justify-between border-b px-5 py-3">
                                <span className="font-mono text-[11px] tracking-[0.14em] text-muted-foreground uppercase">
                                    Isi sistem
                                </span>
                                <span className="font-mono text-[11px] text-muted-foreground">AETS / v1.3</span>
                            </div>
                            <ul>
                                {modules.map((m) => (
                                    <li
                                        key={m.no}
                                        className="flex items-baseline gap-4 border-b px-5 py-3.5 last:border-b-0"
                                    >
                                        <span className="font-mono text-xs text-primary">{m.no}</span>
                                        <span className="text-sm font-medium">{m.name}</span>
                                        <span className="ml-auto hidden text-right text-xs text-muted-foreground sm:inline">
                                            {m.note}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </aside>
                    </div>
                </section>

                {/* Fitur: register bergaris, bukan kartu seragam */}
                <section id="fitur" className="border-b">
                    <div className="mx-auto w-full max-w-6xl px-6 py-20">
                        <div className="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <h2 className="max-w-xl text-3xl font-semibold tracking-tight sm:text-4xl">
                                Yang bisa dilakukan
                            </h2>
                            <p className="max-w-xs text-sm text-muted-foreground">
                                Enam modul inti, semuanya berjalan di instalasi lokal Laravel + Next.js.
                            </p>
                        </div>

                        <div className="mt-12 border-t">
                            {features.map((f) => (
                                <div
                                    key={f.no}
                                    className="grid gap-2 border-b py-6 sm:grid-cols-[3.5rem_15rem_1fr] sm:items-baseline sm:gap-6"
                                >
                                    <span className="font-mono text-xs text-primary">{f.no}</span>
                                    <h3 className="font-medium">{f.title}</h3>
                                    <p className="text-sm leading-6 text-muted-foreground">{f.desc}</p>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                {/* Alur: pita gelap */}
                <section id="alur" className="bg-[oklch(0.205_0.008_70)] text-[oklch(0.93_0.006_85)]">
                    <div className="mx-auto w-full max-w-6xl px-6 py-20">
                        <p className="font-mono text-xs tracking-[0.16em] text-[oklch(0.68_0.16_48)] uppercase">
                            Alur pemakaian
                        </p>
                        <h2 className="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Tiga langkah pakai</h2>
                        <ol className="mt-12 grid gap-10 sm:grid-cols-3 sm:gap-8">
                            {steps.map((s) => (
                                <li key={s.n} className="border-t border-white/15 pt-5">
                                    <span className="font-mono text-sm text-[oklch(0.68_0.16_48)]">0{s.n}</span>
                                    <h3 className="mt-3 text-lg font-medium">{s.title}</h3>
                                    <p className="mt-2 text-sm leading-6 text-[oklch(0.93_0.006_85)]/65">{s.desc}</p>
                                </li>
                            ))}
                        </ol>
                    </div>
                </section>
            </main>

            <footer className="border-t">
                <div className="mx-auto flex w-full max-w-6xl flex-col gap-2 px-6 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                    <span>AETS — proyek portofolio Laravel + Next.js</span>
                    <span className="font-mono text-xs">Multi-tenant · QR bertanda tangan · RBAC</span>
                </div>
            </footer>
        </div>
    );
}
