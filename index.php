<?php
    $prefix        = '';
    $judul_halaman = 'Welcome to Mahjong House - Book Your Mahjong Table Now!';
    $halaman_aktif = 'home';

    include('includes/header.php');
?>

        <!-- Hero -->
        <section class="hero">
            <div class="container">
                <div class="hero-grid">
                    <!-- Teks hero -->
                    <div class="hero-content">
                        <h1 class="hero-title">
                            Welcome to <span class="gold-gradient">Mahjong House</span>
                        </h1>
                        <p class="hero-tagline">
                            Book your mahjong table now!
                        </p>
                        <p class="hero-subtitle">
                            Enjoy mahjong at automatic shuffle tables, in air-conditioned private rooms with a warm oriental atmosphere.
                        </p>
                        <div>
                            <a href="<?php echo $booking_url; ?>" class="btn-primary">
                                <i class="fa-solid fa-calendar-check"></i> Book Your Table
                            </a>
                        </div>
                    </div>

                    <!-- Kartu availability -->
                    <div class="hero-visual">
                        <div class="availability-card">
                            <div class="card-top-bar">
                                <span class="availability-label">Availability</span>
                            </div>
                            <div class="card-content-wrap">
                                <div class="card-features-list">
                                    <div class="card-feature-item">
                                        <div class="feature-bullet">
                                            <i class="fa-solid fa-table-cells-large"></i>
                                        </div>
                                        <span>8 Meja Otomatis</span>
                                    </div>
                                    <div class="card-feature-item">
                                        <div class="feature-bullet">
                                            <i class="fa-solid fa-wind"></i>
                                        </div>
                                        <span>Full AC &amp; Bebas Asap Rokok</span>
                                    </div>
                                    <div class="card-feature-item">
                                        <div class="feature-bullet">
                                            <i class="fa-solid fa-mug-hot"></i>
                                        </div>
                                        <span>Free Snack &amp; Free-Flow Mineral</span>
                                    </div>
                                </div>

                                <div class="card-price-row">
                                    <div class="price-text">
                                        Rp 40.000 <span class="unit">/ jam</span>
                                    </div>
                                    <a href="<?php echo $booking_url; ?>" class="btn-card-select">
                                        Pilih Meja <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Lokasi & jam operasional -->
        <section class="location-section section-padding">
            <div class="container">
                <div class="section-header text-center">
                    <span class="section-tag">Kunjungi Kami</span>
                    <h2 class="section-title">Lokasi &amp; Jam Operasional</h2>
                </div>

                <div class="location-box">
                    <!-- Detail lokasi -->
                    <div class="location-info-list">
                        <div class="location-item">
                            <div class="location-icon-wrap">
                                <i class="fa-solid fa-location-dot"></i>
                            </div>
                            <div class="location-detail">
                                <h4>Alamat Lengkap</h4>
                                <p>Jl. Boulevard No. 88, Pakuwon City, Surabaya, Jawa Timur 60112</p>
                            </div>
                        </div>

                        <div class="location-item">
                            <div class="location-icon-wrap">
                                <i class="fa-solid fa-clock"></i>
                            </div>
                            <div class="location-detail">
                                <h4>Jam Operasional</h4>
                                <p>Senin – Minggu: 10:00 – 22:00 WIB (Buka Setiap Hari)</p>
                            </div>
                        </div>

                        <div class="location-item">
                            <div class="location-icon-wrap">
                                <i class="fa-solid fa-phone"></i>
                            </div>
                            <div class="location-detail">
                                <h4>Kontak &amp; Reservasi</h4>
                                <p>WhatsApp: +62 812-3456-7890 | Telepon: (031) 5928888</p>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Google Maps -->
                    <div class="location-maps-cta">
                        <h3>Ingin Lihat Lokasi Mahjong House?</h3>
                        <a href="https://maps.google.com/?q=Pakuwon+City+Surabaya" target="_blank" rel="noopener noreferrer" class="btn-maps">
                            <i class="fa-solid fa-map-location-dot"></i> Buka Google Maps
                        </a>
                    </div>
                </div>
            </div>
        </section>
<?php include('includes/footer.php'); ?>
