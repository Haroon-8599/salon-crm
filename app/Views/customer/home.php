<?php
$sym = $brand['currency_symbol'] ?? '₹';
$heroImg = media_url($brand['hero_banner_path'] ?? null, 'images/salon/hero-salon.webp');
$secImg = media_url($brand['secondary_banner_path'] ?? null, 'images/salon/hero-salon.webp');
?>

<!-- 1. Premium Editorial Hero Section -->
<section class="hero-editorial">
    <div id="heroCarousel" class="carousel slide carousel-fade position-absolute inset-0 w-100 h-100" data-bs-ride="carousel" data-bs-interval="5500">
        <div class="carousel-inner h-100">
            <div class="carousel-item active h-100">
                <div class="hero-editorial-bg" style="background-image:url('<?= e($heroImg) ?>');"></div>
            </div>
            <div class="carousel-item h-100">
                <div class="hero-editorial-bg" style="background-image:url('<?= e(asset_url('images/services/hair-spa.webp')) ?>');"></div>
            </div>
            <div class="carousel-item h-100">
                <div class="hero-editorial-bg" style="background-image:url('<?= e(asset_url('images/services/bridal-makeup.webp')) ?>');"></div>
            </div>
        </div>
    </div>
    <div class="hero-editorial-overlay"></div>

    <div class="container position-relative py-5" style="z-index:2;">
        <div class="row">
            <div class="col-lg-8 hero-stagger">
                <span class="badge bg-white text-dark px-3 py-2 rounded-pill fw-semibold mb-3 shadow-sm">
                    <?= e($brand['tagline'] ?? 'Luxury Hair, Skin & Spa Sanctuary') ?>
                </span>
                <h1 class="display-4 fw-bold mb-3" style="letter-spacing:-0.02em;line-height:1.12;">
                    Crafted Beauty &amp; Signature Style at <?= e($brand['brand_name'] ?? 'Salon CRM') ?>
                </h1>
                <p class="lead opacity-90 mb-4" style="max-width:600px;">
                    <?= e($brand['about_text'] ?? 'Precision cuts, botanical hair spas, luminous facials and bespoke grooming tailored by senior artists.') ?>
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= e(base_url('/book')) ?>" class="btn btn-secondary-brand btn-lg px-4 shadow-sm">Book Appointment</a>
                    <a href="<?= e(base_url('/services')) ?>" class="btn btn-outline-light btn-lg px-4">Explore Services</a>
                </div>
                <div class="mt-4 d-flex flex-wrap gap-4 small opacity-85">
                    <span>Open Daily: <?= e(format_time($brand['opening_time'] ?? '09:30:00')) ?> – <?= e(format_time($brand['closing_time'] ?? '21:00:00')) ?></span>
                    <?php if (!empty($brand['city'])): ?><span><?= e($brand['city']) ?><?= !empty($brand['state']) ? ', ' . e($brand['state']) : '' ?></span><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Salon Introduction (Asymmetric Editorial Split) -->
<section id="about" class="py-5 bg-white">
    <div class="container py-lg-4">
        <div class="row g-4 g-lg-5 align-items-center">
            <div class="col-lg-6 reveal">
                <div class="row g-3 align-items-center">
                    <div class="col-7">
                        <div class="rounded-4 overflow-hidden shadow-sm" style="aspect-ratio:4/5;">
                            <img src="<?= e($secImg) ?>" alt="<?= e($brand['brand_name'] ?? 'Salon Interior') ?>" class="w-100 h-100 object-fit-cover" loading="lazy">
                        </div>
                    </div>
                    <div class="col-5">
                        <div class="rounded-4 overflow-hidden shadow-sm mb-3" style="aspect-ratio:1/1;">
                            <img src="<?= e(asset_url('images/services/hair-spa.webp')) ?>" alt="Hair Spa Sanctuary" class="w-100 h-100 object-fit-cover" loading="lazy">
                        </div>
                        <div class="p-3 rounded-4 bg-brand-soft text-center">
                            <div class="h3 fw-bold text-brand-primary mb-0"><?= count($stylists) ?>+</div>
                            <div class="small fw-semibold text-dark">Master Specialists</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 reveal reveal-delay-1">
                <span class="text-uppercase fw-bold small text-brand-primary" style="letter-spacing:0.08em;">Our Philosophy</span>
                <h2 class="h2 fw-bold mt-2 mb-3">A Contemporary Sanctuary for Hair, Skin &amp; Grooming</h2>
                <p class="text-muted mb-4">
                    <?= e($brand['about_text'] ?? '') ?> Every appointment begins with a personalized consultation so our stylists and aestheticians tailor every cut, colour, and ritual to your features and lifestyle.
                </p>
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="fw-bold small mb-1">Botanical Formulations</div>
                            <div class="text-muted" style="font-size:0.8rem;">Ammonia-free colour &amp; dermatologically tested skincare.</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="fw-bold small mb-1">Zero-Wait Scheduling</div>
                            <div class="text-muted" style="font-size:0.8rem;">Live stylist availability &amp; instant booking confirmation.</div>
                        </div>
                    </div>
                </div>
                <a href="<?= e(base_url('/book')) ?>" class="btn btn-primary px-4">Reserve Your Chair &rarr;</a>
            </div>
        </div>
    </div>
</section>

<!-- 3. Featured Services -->
<section class="py-5 bg-light">
    <div class="container py-lg-3">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4 reveal">
            <div>
                <span class="text-uppercase fw-bold small text-pink" style="letter-spacing:0.08em;">Signature Menu</span>
                <h2 class="h3 fw-bold mb-1">Featured Salon Treatments</h2>
                <p class="text-muted small mb-0">Most booked services across hair, skincare, nails and bridal artistry.</p>
            </div>
            <a href="<?= e(base_url('/services')) ?>" class="btn btn-sm btn-outline-primary px-3">View All <?= count($categories) ?> Categories &rarr;</a>
        </div>
        <div class="row g-3">
            <?php foreach ($popularServices as $idx => $srv):
                $p = (!empty($srv['discounted_price']) && (float) $srv['discounted_price'] > 0) ? $srv['discounted_price'] : $srv['base_price'];
                $img = service_image_url($srv['image_path'], $srv['category_slug'] ?? '', $srv['gender_target'] ?? 'unisex');
                $delayCls = 'reveal-delay-' . (($idx % 3) + 1);
            ?>
            <div class="col-md-6 col-lg-4 reveal <?= $delayCls ?>">
                <div class="service-card">
                    <div class="position-relative overflow-hidden" style="aspect-ratio:16/10;background:#F1F5F9;">
                        <img src="<?= e($img) ?>" class="w-100 h-100 object-fit-cover service-img-zoom" alt="<?= e($srv['image_alt'] ?: $srv['name']) ?>" loading="lazy">
                        <span class="badge bg-white text-dark position-absolute top-0 start-0 m-2 shadow-xs" style="font-size:0.7rem;"><?= e(ucfirst($srv['gender_target'])) ?></span>
                    </div>
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span class="text-brand-primary fw-semibold"><?= e($srv['category_name']) ?></span>
                            <span><?= (int) $srv['duration_minutes'] ?> mins</span>
                        </div>
                        <h3 class="h6 fw-bold mb-1"><?= e($srv['name']) ?></h3>
                        <p class="text-muted small flex-grow-1 mb-3"><?= e(mb_strimwidth((string) ($srv['description'] ?? ''), 0, 82, '...')) ?></p>
                        <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                            <span class="fw-bold fs-6"><?= e(format_money($p, $sym)) ?></span>
                            <a href="<?= e(base_url('/book?services=' . $srv['id'])) ?>" class="btn btn-sm btn-primary px-3">Book Now</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. Men's Grooming Services (Editorial Split) -->
<section class="py-5 bg-white">
    <div class="container py-lg-3">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5 reveal">
                <div class="rounded-4 overflow-hidden shadow-sm position-relative" style="aspect-ratio:4/5;">
                    <img src="<?= e(asset_url('images/services/mens-haircut.webp')) ?>" alt="Men's Precision Haircut & Grooming" class="w-100 h-100 object-fit-cover" loading="lazy">
                    <div class="gallery-tile-caption">Men's Studio &bull; Precision Fades &amp; Beard Artistry</div>
                </div>
            </div>
            <div class="col-lg-7 reveal reveal-delay-1">
                <span class="text-uppercase fw-bold small text-brand-primary" style="letter-spacing:0.08em;">For Gentlemen</span>
                <h2 class="h3 fw-bold mt-1 mb-2">Men's Grooming &amp; Barbering</h2>
                <p class="text-muted small mb-4">Sharp skin fades, tailored scissor cuts, royal hot-towel shaves, and beard conditioning rituals.</p>
                <div class="row g-3">
                    <?php foreach ($mensServices as $ms):
                        $mp = (!empty($ms['discounted_price']) && (float) $ms['discounted_price'] > 0) ? $ms['discounted_price'] : $ms['base_price'];
                        $mImg = service_image_url($ms['image_path'], $ms['category_slug'] ?? '', 'men');
                    ?>
                    <div class="col-sm-6">
                        <div class="border rounded-3 p-3 d-flex align-items-center gap-3 h-100 bg-light">
                            <img src="<?= e($mImg) ?>" alt="<?= e($ms['image_alt'] ?: $ms['name']) ?>" width="64" height="64" class="rounded-3 object-fit-cover flex-shrink-0" loading="lazy">
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold small text-truncate"><?= e($ms['name']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= (int) $ms['duration_minutes'] ?>m &bull; <strong><?= e(format_money($mp, $sym)) ?></strong></div>
                                <a href="<?= e(base_url('/book?services=' . $ms['id'])) ?>" class="small fw-semibold text-brand-primary">Select &rarr;</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4">
                    <a href="<?= e(base_url('/services?gender=men')) ?>" class="btn btn-outline-primary btn-sm px-4">Explore All Men's Services</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. Women's Beauty & Hair Services (Reversed Editorial Split) -->
<section class="py-5 bg-light">
    <div class="container py-lg-3">
        <div class="row g-4 align-items-center flex-lg-row-reverse">
            <div class="col-lg-5 reveal">
                <div class="rounded-4 overflow-hidden shadow-sm position-relative" style="aspect-ratio:4/5;">
                    <img src="<?= e(asset_url('images/services/womens-haircut.webp')) ?>" alt="Women's Haircut, Colour & Beauty Services" class="w-100 h-100 object-fit-cover" loading="lazy">
                    <div class="gallery-tile-caption">Women's Atelier &bull; Cuts, Balayage, Nails &amp; Bridal</div>
                </div>
            </div>
            <div class="col-lg-7 reveal reveal-delay-1">
                <span class="text-uppercase fw-bold small text-pink" style="letter-spacing:0.08em;">For Ladies</span>
                <h2 class="h3 fw-bold mt-1 mb-2">Women's Hair, Skin &amp; Bridal Artistry</h2>
                <p class="text-muted small mb-4">Bespoke layered cuts, silk blowouts, balayage highlights, gel manicures and luminous bridal glam.</p>
                <div class="row g-3">
                    <?php foreach ($womensServices as $ws):
                        $wp = (!empty($ws['discounted_price']) && (float) $ws['discounted_price'] > 0) ? $ws['discounted_price'] : $ws['base_price'];
                        $wImg = service_image_url($ws['image_path'], $ws['category_slug'] ?? '', 'women');
                    ?>
                    <div class="col-sm-6">
                        <div class="border rounded-3 p-3 d-flex align-items-center gap-3 h-100 bg-white">
                            <img src="<?= e($wImg) ?>" alt="<?= e($ws['image_alt'] ?: $ws['name']) ?>" width="64" height="64" class="rounded-3 object-fit-cover flex-shrink-0" loading="lazy">
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-bold small text-truncate"><?= e($ws['name']) ?></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= (int) $ws['duration_minutes'] ?>m &bull; <strong><?= e(format_money($wp, $sym)) ?></strong></div>
                                <a href="<?= e(base_url('/book?services=' . $ws['id'])) ?>" class="small fw-semibold text-pink">Select &rarr;</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-4">
                    <a href="<?= e(base_url('/services?gender=women')) ?>" class="btn btn-outline-primary btn-sm px-4">Explore All Women's Services</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. Kids' Haircut Services -->
<?php if (!empty($kidsServices)): ?>
<section class="py-5 bg-white">
    <div class="container">
        <div class="card-saas p-4 p-lg-5 bg-brand-soft border-0 reveal">
            <div class="row g-4 align-items-center">
                <div class="col-md-5">
                    <div class="rounded-4 overflow-hidden shadow-sm" style="aspect-ratio:4/3;">
                        <img src="<?= e(asset_url('images/services/kids-haircut.webp')) ?>" alt="Child receiving a friendly kids haircut" class="w-100 h-100 object-fit-cover" loading="lazy">
                    </div>
                </div>
                <div class="col-md-7">
                    <span class="badge bg-white text-dark mb-2 px-3 py-1">Junior Guests</span>
                    <h2 class="h3 fw-bold mb-2">Gentle &amp; Fun Kids' Haircuts</h2>
                    <p class="text-muted small mb-3">Patient, experienced stylists ensure boys and girls feel comfortable and leave smiling with neat, easy-to-manage cuts.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($kidsServices as $ks):
                            $kp = (!empty($ks['discounted_price']) && (float) $ks['discounted_price'] > 0) ? $ks['discounted_price'] : $ks['base_price'];
                        ?>
                            <a href="<?= e(base_url('/book?services=' . $ks['id'])) ?>" class="btn btn-primary px-4">
                                Book <?= e($ks['name']) ?> (<?= e(format_money($kp, $sym)) ?>)
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 7. Professional Stylist Profiles -->
<section id="stylists" class="py-5 bg-light">
    <div class="container py-lg-3">
        <div class="text-center mb-4 reveal">
            <span class="text-uppercase fw-bold small text-brand-primary" style="letter-spacing:0.08em;">Creative Team</span>
            <h2 class="h3 fw-bold mb-1">Meet Our Stylists &amp; Specialists</h2>
            <p class="text-muted small">Select your preferred artist during online booking.</p>
        </div>
        <div class="row g-3">
            <?php foreach ($stylists as $idx => $st): ?>
            <div class="col-6 col-md-4 col-lg-3 reveal reveal-delay-<?= ($idx % 3) + 1 ?>">
                <div class="card-saas interactive p-3 text-center h-100">
                    <img src="<?= e(media_url($st['photo_path'], 'images/staff/default-staff.webp')) ?>" alt="<?= e($st['full_name']) ?>" class="rounded-circle object-fit-cover border mx-auto mb-3" width="88" height="88" loading="lazy">
                    <h3 class="h6 fw-bold mb-0"><?= e($st['full_name']) ?></h3>
                    <div class="small text-brand-primary fw-medium"><?= e($st['designation']) ?></div>
                    <div class="small text-muted mt-1"><?= e($st['specializations'] ?? '') ?></div>
                    <div class="mt-2 small fw-semibold text-warning-emphasis">&#9733; <?= number_format((float) $st['public_rating'], 1) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 8. Membership Packages -->
<section id="memberships" class="py-5 bg-white">
    <div class="container py-lg-3">
        <div class="text-center mb-4 reveal">
            <span class="text-uppercase fw-bold small text-pink" style="letter-spacing:0.08em;">Privilege Clubs</span>
            <h2 class="h3 fw-bold mb-1">Exclusive Salon Memberships</h2>
            <p class="text-muted small">Enjoy priority bookings, year-round savings and complimentary rituals.</p>
        </div>
        <div class="row g-3">
            <?php foreach ($memberships as $idx => $mp): ?>
            <div class="col-md-4 reveal reveal-delay-<?= $idx + 1 ?>">
                <div class="membership-card interactive">
                    <div class="membership-card-top" style="background: <?= e($mp['accent_color'] ?: '#6D28D9') ?>;">
                        <span class="badge bg-white text-dark mb-2"><?= e($mp['tier_badge']) ?></span>
                        <h3 class="h5 fw-bold mb-1"><?= e($mp['name']) ?></h3>
                        <div class="h3 fw-bold mb-0"><?= e(format_money($mp['price'], $sym)) ?> <span class="fs-6 fw-normal opacity-75">/ <?= (int) $mp['validity_days'] ?> days</span></div>
                    </div>
                    <div class="p-3 small d-flex flex-column flex-grow-1">
                        <p class="text-muted"><?= e($mp['description'] ?? '') ?></p>
                        <ul class="list-unstyled mb-3 d-flex flex-column gap-1">
                            <li>&#10003; <?= (float) $mp['service_discount_percent'] ?>% off all salon services</li>
                            <li>&#10003; <?= (float) $mp['product_discount_percent'] ?>% off retail beauty products</li>
                            <li>&#10003; <?= (int) $mp['complimentary_sessions'] ?> complimentary sessions included</li>
                        </ul>
                        <a href="<?= e(base_url('/book')) ?>" class="btn btn-outline-primary btn-sm w-100 mt-auto">Book &amp; Enquire at Reception</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 9. Salon Gallery (Asymmetric Mosaic) -->
<section class="py-5 bg-light">
    <div class="container py-lg-3">
        <div class="text-center mb-4 reveal">
            <span class="text-uppercase fw-bold small text-brand-primary" style="letter-spacing:0.08em;">Inside The Studio</span>
            <h2 class="h3 fw-bold mb-1">Our Craft &amp; Spaces</h2>
        </div>
        <div class="row g-3 reveal">
            <div class="col-md-6">
                <div class="gallery-tile h-100" style="min-height:300px;">
                    <img src="<?= e($heroImg) ?>" alt="Salon Main Floor" class="w-100 h-100 object-fit-cover" loading="lazy">
                    <div class="gallery-tile-caption">Architectural Styling Floor</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="gallery-tile" style="aspect-ratio:4/3;">
                            <img src="<?= e(asset_url('images/services/facial-skin.webp')) ?>" alt="Skincare Studio" class="w-100 h-100 object-fit-cover" loading="lazy">
                            <div class="gallery-tile-caption">Skincare &amp; Facials</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="gallery-tile" style="aspect-ratio:4/3;">
                            <img src="<?= e(asset_url('images/services/manicure.webp')) ?>" alt="Nail Bar" class="w-100 h-100 object-fit-cover" loading="lazy">
                            <div class="gallery-tile-caption">Manicure Studio</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="gallery-tile" style="aspect-ratio:4/3;">
                            <img src="<?= e(asset_url('images/services/pedicure.webp')) ?>" alt="Spa Pedicure" class="w-100 h-100 object-fit-cover" loading="lazy">
                            <div class="gallery-tile-caption">Rose Petal Pedicure</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="gallery-tile" style="aspect-ratio:4/3;">
                            <img src="<?= e(asset_url('images/services/bridal-makeup.webp')) ?>" alt="Bridal Suite" class="w-100 h-100 object-fit-cover" loading="lazy">
                            <div class="gallery-tile-caption">Bridal Suite</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 10. Customer Testimonials -->
<?php if (!empty($brand['show_public_reviews']) && !empty($reviews)): ?>
<section class="py-5 bg-white">
    <div class="container py-lg-3">
        <div class="text-center mb-4 reveal">
            <span class="text-uppercase fw-bold small text-pink" style="letter-spacing:0.08em;">Client Love</span>
            <h2 class="h3 fw-bold mb-1">Verified Guest Reviews</h2>
        </div>
        <div class="row g-3">
            <?php foreach ($reviews as $idx => $rv): ?>
            <div class="col-md-4 reveal reveal-delay-<?= ($idx % 3) + 1 ?>">
                <div class="card-saas p-4 h-100">
                    <div class="text-warning mb-2"><?= str_repeat('&#9733;', (int) $rv['rating']) ?></div>
                    <p class="small text-muted mb-3">&ldquo;<?= e($rv['review_text']) ?>&rdquo;</p>
                    <div class="mt-auto">
                        <div class="small fw-bold"><?= e($rv['customer_name']) ?></div>
                        <?php if (!empty($rv['staff_name'])): ?>
                            <div class="text-muted" style="font-size:0.74rem;">Stylist: <?= e($rv['staff_name']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 11. Promotional Offers -->
<?php if (!empty($promoServices)): ?>
<section class="py-5 bg-light">
    <div class="container py-lg-3">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4 reveal">
            <div>
                <span class="badge bg-pink-subtle text-pink mb-1">Limited Time Offers</span>
                <h2 class="h3 fw-bold mb-0">Seasonal Privileges &amp; Savings</h2>
            </div>
            <a href="<?= e(base_url('/book')) ?>" class="btn btn-sm btn-primary">Claim Offer Online &rarr;</a>
        </div>
        <div class="row g-3">
            <?php foreach ($promoServices as $ps):
                $savePct = round((($ps['base_price'] - $ps['discounted_price']) / $ps['base_price']) * 100);
            ?>
            <div class="col-sm-6 col-lg-3 reveal">
                <div class="card-saas interactive p-3 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-danger-subtle text-danger fw-bold">Save <?= $savePct ?>%</span>
                        <span class="small text-muted"><?= (int) $ps['duration_minutes'] ?> mins</span>
                    </div>
                    <h3 class="h6 fw-bold mb-1"><?= e($ps['name']) ?></h3>
                    <div class="text-muted small mb-3"><?= e($ps['category_name']) ?></div>
                    <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top">
                        <div>
                            <span class="fw-bold text-brand-primary"><?= e(format_money($ps['discounted_price'], $sym)) ?></span>
                            <span class="text-muted text-decoration-line-through small ms-1"><?= e(format_money($ps['base_price'], $sym)) ?></span>
                        </div>
                        <a href="<?= e(base_url('/book?services=' . $ps['id'])) ?>" class="btn btn-sm btn-outline-primary">Book</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 12. Appointment Booking CTA Band -->
<section class="py-5 text-white" style="background: linear-gradient(120deg, var(--brand-primary), var(--brand-secondary));">
    <div class="container py-4 text-center reveal">
        <h2 class="h2 fw-bold mb-2">Ready for Your Next Salon Transformation?</h2>
        <p class="opacity-90 mb-4 mx-auto" style="max-width:560px;">Pick your treatments, choose your favourite stylist, and reserve your preferred time slot in under a minute.</p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="<?= e(base_url('/book')) ?>" class="btn btn-light btn-lg px-5 fw-bold text-dark">Book Appointment Now</a>
            <a href="<?= e(base_url('/queue-display')) ?>" class="btn btn-outline-light btn-lg px-4">Check Live Walk-In Queue</a>
        </div>
    </div>
</section>

<!-- 13. Salon Location & Contact Information -->
<section id="contact" class="py-5 bg-white">
    <div class="container py-lg-3">
        <div class="row g-4 align-items-center reveal">
            <div class="col-lg-6">
                <span class="text-uppercase fw-bold small text-brand-primary" style="letter-spacing:0.08em;">Visit The Studio</span>
                <h2 class="h3 fw-bold mt-1 mb-3">Location &amp; Contact Information</h2>
                <div class="d-flex flex-column gap-2 small text-muted mb-4">
                    <div><strong class="text-dark">Address:</strong> <?= e($brand['address_line1'] ?? '') ?> <?= e($brand['address_line2'] ?? '') ?>, <?= e(trim(($brand['city'] ?? '') . ', ' . ($brand['state'] ?? '') . ' ' . ($brand['postal_code'] ?? ''), ', ')) ?></div>
                    <div><strong class="text-dark">Phone:</strong> <?= e($brand['phone'] ?? '') ?></div>
                    <div><strong class="text-dark">Email:</strong> <?= e($brand['email'] ?? '') ?></div>
                    <div><strong class="text-dark">Hours:</strong> Open Daily <?= e(format_time($brand['opening_time'] ?? '09:30:00')) ?> – <?= e(format_time($brand['closing_time'] ?? '21:00:00')) ?></div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (!empty($brand['whatsapp_number'])): ?>
                        <a href="<?= e(\App\Services\NotificationService::whatsappClickToChatUrl($brand['whatsapp_number'], 'Hello! I would like to enquire about a salon appointment.')) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm px-4">Chat on WhatsApp</a>
                    <?php endif; ?>
                    <a href="<?= e(base_url('/book')) ?>" class="btn btn-primary btn-sm px-4">Book Online</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card-saas p-4 bg-light">
                    <h3 class="h6 fw-bold mb-2">Walk-Ins &amp; Advance Bookings Welcome</h3>
                    <p class="small text-muted mb-3"><?= e($brand['cancellation_policy_text'] ?? 'Free cancellation or rescheduling up to 4 hours before your appointment.') ?></p>
                    <div class="row g-2 small">
                        <div class="col-6"><div class="bg-white rounded-3 p-3 border"><strong>Parking &amp; Access</strong><div class="text-muted">Convenient studio access &amp; valet support.</div></div></div>
                        <div class="col-6"><div class="bg-white rounded-3 p-3 border"><strong>Hygiene Standard</strong><div class="text-muted">Sterilized tools &amp; single-use disposables.</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
