📄 Product Requirement Document (PRD)

Produk: Kap Shortlink
Jenis: WordPress Plugin
Tujuan:
Menyediakan plugin WordPress untuk membuat dan mengelola shortlink dengan fitur redirection, tracking, SEO control, dan link management, terinspirasi dari Pretty Link.

🎯 Goals

Mempermudah pengguna WordPress dalam membuat shortlink kustom.

Memberikan statistik klik yang detail (total, user, platform).

Menyediakan kontrol penuh pada jenis redirect & pengaturan SEO (nofollow/noindex).

Membantu menjaga kualitas link melalui link health checker.

UI backend yang clean, mudah digunakan, dan ringan.

🔑 Key Features
1. URL Redirection

Buat shortlink dengan tujuan ke URL panjang.

Mendukung redirect: 301 (permanent), 302 (temporary), 307 (temporary), dan JavaScript redirect.

2. Tracking & Analytics

Hitung total klik pada setiap shortlink.

Deteksi unique user (via IP/UA).

Statistik berdasarkan platform/device (desktop, mobile, tablet).

(Opsional ke depan: tracking berdasarkan referer).

3. Customizable Slugs

Slug dapat dibuat manual atau generate otomatis (random string).

Validasi slug unik (tidak bentrok dengan post/page lain).

4. Link Grouping

Kategori/grup untuk mengorganisir shortlink.

Filter & pencarian berdasarkan kategori di dashboard.

5. SEO Control

Opsi nofollow dan noindex untuk setiap link.

Bisa diatur per link atau global default setting.

6. Link Health Checker

Cron job untuk memeriksa status HTTP link (200, 404, 500, dll).

Notifikasi di dashboard jika ada broken link.

(Opsional ke depan: email alert).

7. Backend UI

Halaman admin dengan UI sederhana, mirip custom post type list:

Tabel daftar shortlink (Slug, Target URL, Klik, Status, Group, SEO).

Tombol tambah/edit link dengan form simpel.

Grafik mini untuk statistik (klik harian/mingguan).

Desain sesuai WordPress native UI (WP List Table) agar ringan.

⚙️ Technical Requirements

Platform: WordPress (min WP 5.0, PHP 7.4+).

Database: Custom table wp_kap_shortlinks untuk menyimpan link & statistik.

Security:

Nonce untuk form submission.

Escaping & sanitizing URL input.

Capability check (manage_options) untuk akses menu.

Performance:

Cache untuk statistik klik.

Lightweight JS (hindari dependency berat).

📊 Future Enhancements (Opsional Roadmap)

Export laporan klik ke CSV/Excel.

QR Code generator untuk tiap shortlink.

API endpoint untuk buat shortlink via REST API.

Integrasi dengan WooCommerce (tracking campaign).

✅ Acceptance Criteria

Bisa membuat shortlink dengan slug custom/auto.

Redirect sesuai jenis redirect yang dipilih.

Statistik klik dapat dilihat di dashboard.

Link bisa dikategorikan.

Bisa menandai link nofollow/noindex.

Broken link terdeteksi & ditampilkan di admin.

UI backend sederhana & intuitif.