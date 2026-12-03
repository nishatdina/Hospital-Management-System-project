<?php
// ============================================================
// MediCare BD – Public Homepage
// ============================================================
require_once __DIR__ . '/includes/functions.php';
$pdo = db();
$loggedIn  = isset($_SESSION['user_id']);
$isPatient = ($loggedIn && ($_SESSION['user_role'] ?? '') === 'patient');
$bookUrl   = $isPatient ? BASE_URL . '/patient/appointments.php' : BASE_URL . '/login.php';
$dashUrl   = $loggedIn  ? getDashboardUrl() : BASE_URL . '/login.php';

// Live data
try {
    $doctors = $pdo->query("SELECT doctor_code, name, qualification, specialization, department, availability
                            FROM doctors WHERE status='active' ORDER BY name LIMIT 8")->fetchAll();
} catch (Throwable $e) { $doctors = []; }
try { $docCount  = (int) $pdo->query("SELECT COUNT(*) FROM doctors WHERE status='active'")->fetchColumn();  } catch(Throwable $e){ $docCount=25; }
try { $patCount  = (int) $pdo->query("SELECT COUNT(*) FROM patients WHERE status='active'")->fetchColumn(); } catch(Throwable $e){ $patCount=48; }
try { $deptCount = (int) $pdo->query("SELECT COUNT(DISTINCT department) FROM doctors WHERE department IS NOT NULL AND department<>''")->fetchColumn(); } catch(Throwable $e){ $deptCount=10; }

$services = [
    ['icon'=>'fa-heartbeat',   'color'=>'icon-rd','title'=>'Cardiology',       'desc'=>'Advanced cardiac diagnosis, ECG, echocardiography and heart disease management.'],
    ['icon'=>'fa-brain',       'color'=>'icon-vl','title'=>'Neurology',        'desc'=>'Expert care for brain, spine and nervous system disorders.'],
    ['icon'=>'fa-bone',        'color'=>'icon-gd','title'=>'Orthopedics',      'desc'=>'Bone, joint and musculoskeletal surgery and rehabilitation.'],
    ['icon'=>'fa-baby',        'color'=>'icon-tl','title'=>'Pediatrics',       'desc'=>'Compassionate healthcare for newborns, children and adolescents.'],
    ['icon'=>'fa-stethoscope', 'color'=>'icon-gr','title'=>'General Medicine', 'desc'=>'Comprehensive primary care, check-ups and chronic disease management.'],
    ['icon'=>'fa-truck-medical','color'=>'icon-bl','title'=>'Emergency Care',  'desc'=>'24/7 emergency response with rapid triage and critical care support.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare BD – Leading Hospital in Bangladesh</title>
    <link href="<?= BASE_URL ?>/assets/css/vendor/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/vendor/all.min.css" rel="stylesheet">
    <style>body,*{font-family:'Inter',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif}</style>
    <link href="<?= BASE_URL ?>/assets/css/home.css" rel="stylesheet">
</head>
<body>

<!-- ══════════════ NAVBAR ══════════════ -->
<nav class="site-navbar navbar navbar-expand-lg" id="topNav">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand" href="<?= BASE_URL ?>/index.php">
            <span class="brand-badge">
                <!-- Bangladesh-inspired crescent + cross logo -->
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="12" cy="12" r="10" fill="none" stroke="white" stroke-width="1.5" opacity=".6"/>
                    <path d="M11 7v10M7 12h10" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
                    <circle cx="17" cy="8" r="3" fill="#f42a41"/>
                </svg>
            </span>
            MediCare<span style="color:#f42a41;">BD</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav" aria-controls="mainNav" aria-label="Toggle menu">
            <i class="fas fa-bars"></i>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item"><a class="nav-link" href="#hero">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
                <li class="nav-item"><a class="nav-link" href="#doctors">Doctors</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <?php if ($loggedIn): ?>
                <a href="<?= e($dashUrl) ?>" class="nav-btn-outline btn"><i class="fas fa-gauge-high me-1"></i>Dashboard</a>
                <a href="<?= BASE_URL ?>/logout.php" class="nav-btn-solid btn">Logout</a>
                <?php else: ?>
                <a href="<?= BASE_URL ?>/patient/register.php" class="nav-btn-outline btn"><i class="fas fa-user-plus me-1"></i>Register</a>
                <a href="<?= BASE_URL ?>/login.php" class="nav-btn-solid btn"><i class="fas fa-right-to-bracket me-1"></i>Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<!-- ══════════════ HERO ══════════════ -->
<section class="hero" id="hero">
    <div class="hero-particles">
        <span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span>
    </div>
    <div class="container">
        <div class="row align-items-center g-5">
            <!-- Left copy -->
            <div class="col-lg-6">
                <div class="hero-badge"><span class="dot"></span>Bangladesh's Trusted Healthcare System</div>
                <h1>
                    Your Health is Our <span class="accent-word">Priority</span>
                </h1>
                <p class="lead">
                    MediCare BD delivers world-class medical care with a dedicated team of specialists, modern facilities, and a fully integrated digital platform — book appointments, view records and pay bills in one place.
                </p>
                <div class="hero-cta">
                    <a href="<?= e($bookUrl) ?>" class="btn-hero-primary"><i class="fas fa-calendar-check me-2"></i>Book Appointment</a>
                    <a href="#services" class="btn-hero-outline"><i class="fas fa-circle-info me-2"></i>Our Services</a>
                </div>
                <div class="hero-stats">
                    <div class="hero-stat"><div class="num" data-count="<?= $docCount ?>">0</div><div class="lbl">Expert Doctors</div></div>
                    <div class="hero-stat"><div class="num" data-count="<?= $deptCount ?>">0</div><div class="lbl">Departments</div></div>
                    <div class="hero-stat"><div class="num" data-count="<?= $patCount ?>">0</div><div class="lbl">Patients Treated</div></div>
                    <div class="hero-stat"><div class="num" data-count="15">0</div><div class="lbl">Years of Care</div></div>
                </div>
            </div>
            <!-- Right info card -->
            <div class="col-lg-6 hero-visual">
                <div class="hero-card">
                    <div class="hc-label">Today at MediCare BD</div>
                    <div class="hc-value">Patient Overview</div>
                    <div class="hc-row">
                        <div class="hc-icon g"><i class="fas fa-calendar-check"></i></div>
                        <div class="hc-text"><strong>Appointments Today</strong><small>All departments open</small></div>
                        <span class="hc-badge ok">Active</span>
                    </div>
                    <div class="hc-row">
                        <div class="hc-icon r"><i class="fas fa-truck-medical"></i></div>
                        <div class="hc-text"><strong>Emergency Ward</strong><small>24 / 7 fully staffed</small></div>
                        <span class="hc-badge ok">Open</span>
                    </div>
                    <div class="hc-row">
                        <div class="hc-icon w"><i class="fas fa-prescription-bottle-medical"></i></div>
                        <div class="hc-text"><strong>Pharmacy</strong><small>All medicines in stock</small></div>
                        <span class="hc-badge pending">8am–10pm</span>
                    </div>
                    <div class="hc-row">
                        <div class="hc-icon g"><i class="fas fa-laptop-medical"></i></div>
                        <div class="hc-text"><strong>Patient Portal</strong><small>Book &amp; manage online</small></div>
                        <span class="hc-badge ok">24 / 7</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════ STATS BANNER ══════════════ -->
<section class="stats-banner" id="about">
    <div class="container">
        <div class="row g-3 align-items-center text-center">
            <div class="col-6 col-md-3 stat-item reveal"><div class="stat-num" data-count="<?= $docCount ?>">0</div><div class="stat-lbl"><i class="fas fa-user-doctor me-1"></i>Specialist Doctors</div></div>
            <div class="col-6 col-md-3 stat-item reveal"><div class="stat-num" data-count="<?= $deptCount ?>">0</div><div class="stat-lbl"><i class="fas fa-hospital me-1"></i>Departments</div></div>
            <div class="col-6 col-md-3 stat-item reveal"><div class="stat-num" data-count="<?= $patCount ?>">0</div><div class="stat-lbl"><i class="fas fa-user-injured me-1"></i>Registered Patients</div></div>
            <div class="col-6 col-md-3 stat-item reveal"><div class="stat-num" data-count="15">0</div><div class="stat-lbl"><i class="fas fa-award me-1"></i>Years of Excellence</div></div>
        </div>
    </div>
</section>

<!-- ══════════════ ABOUT ══════════════ -->
<section class="section" id="about-detail">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 reveal-left">
                <div class="section-eyebrow mb-2">About Us</div>
                <h2 class="section-title">A hospital built for <span style="color:var(--primary)">Bangladesh</span></h2>
                <p class="mt-3" style="color:var(--muted);line-height:1.8;">
                    MediCare BD is a modern multi-specialty hospital serving patients across Bangladesh for over 15 years. Our mission is to combine clinical excellence with genuine compassion, putting every patient at the centre of everything we do.
                </p>
                <p style="color:var(--muted);line-height:1.8;">
                    From routine consultations to advanced specialist treatment, our experienced team and integrated digital platform make managing your health effortless — in Bangla and English.
                </p>
                <a href="<?= e($bookUrl) ?>" class="btn-hero-primary btn mt-3"><i class="fas fa-calendar-check me-2"></i>Book an Appointment</a>
            </div>
            <div class="col-lg-6" data-stagger>
                <div class="row g-3">
                    <?php
                    $features = [
                        ['icon'=>'fa-user-doctor', 'color'=>'icon-gr', 'title'=>'Expert Specialists', 'desc'=>'Board-certified doctors across every major department.'],
                        ['icon'=>'fa-microscope',  'color'=>'icon-bl', 'title'=>'Modern Facilities',  'desc'=>'Advanced diagnostics and treatment technology.'],
                        ['icon'=>'fa-clock',       'color'=>'icon-rd', 'title'=>'24/7 Emergency',     'desc'=>'Round-the-clock urgent and critical care support.'],
                        ['icon'=>'fa-laptop-medical','color'=>'icon-gd','title'=>'Patient Portal',   'desc'=>'Manage appointments, records and bills online.'],
                    ];
                    foreach ($features as $f): ?>
                    <div class="col-sm-6 reveal">
                        <div class="feature-card">
                            <div class="fc-icon <?= e($f['color']) ?>"><i class="fas <?= e($f['icon']) ?>"></i></div>
                            <h6><?= e($f['title']) ?></h6>
                            <p><?= e($f['desc']) ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════ SERVICES ══════════════ -->
<section class="section section-alt" id="services">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <div class="section-eyebrow mb-2">Our Services</div>
            <h2 class="section-title">Comprehensive care, all under one roof</h2>
            <p class="section-sub mt-2">We offer a wide range of medical services delivered by dedicated specialists using the latest technology.</p>
        </div>
        <div class="row g-4" data-stagger>
            <?php foreach ($services as $s): ?>
            <div class="col-md-6 col-lg-4 reveal">
                <div class="service-card">
                    <div class="sc-stripe"></div>
                    <div class="sc-icon <?= e($s['color']) ?>"><i class="fas <?= e($s['icon']) ?>"></i></div>
                    <h5><?= e($s['title']) ?></h5>
                    <p><?= e($s['desc']) ?></p>
                    <a href="<?= e($bookUrl) ?>" class="sc-link">Book a consultation <i class="fas fa-arrow-right ms-1 small"></i></a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ══════════════ DOCTORS ══════════════ -->
<section class="section" id="doctors">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <div class="section-eyebrow mb-2">Our Doctors</div>
            <h2 class="section-title">Meet our specialist team</h2>
            <p class="section-sub mt-2">Experienced, compassionate professionals dedicated to your wellbeing.</p>
        </div>
        <div class="row g-4" data-stagger>
            <?php if ($doctors): foreach ($doctors as $d): ?>
            <div class="col-sm-6 col-lg-3 reveal">
                <div class="doctor-card">
                    <div class="doctor-avatar-wrap">
                        <span class="da-initials"><?= strtoupper(substr($d['name'], 0, 1)) ?></span>
                        <div class="da-shimmer"></div>
                    </div>
                    <div class="doctor-info">
                        <h5><?= e($d['name']) ?></h5>
                        <div class="di-spec"><?= e($d['specialization'] ?: 'Specialist') ?></div>
                        <div class="di-dept"><i class="fas fa-hospital me-1"></i><?= e($d['department'] ?: 'General') ?></div>
                        <div class="di-qual mt-1"><?= e($d['qualification'] ?: '') ?></div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <?= availabilityBadge($d['availability']) ?>
                        </div>
                        <a href="<?= e($bookUrl) ?>" class="book-btn"><i class="fas fa-calendar-plus me-2"></i>Book Appointment</a>
                    </div>
                </div>
            </div>
            <?php endforeach; else: ?>
            <div class="col-12 text-center text-muted py-4">No doctors listed yet.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ══════════════ CTA ══════════════ -->
<section class="section pt-0">
    <div class="container">
        <div class="cta-banner reveal">
            <div class="row align-items-center g-4" style="position:relative;z-index:2;">
                <div class="col-lg-8">
                    <h2>Ready to take charge of your health?</h2>
                    <p class="mb-0">Book an appointment with our specialists today, or register on our Patient Portal to access your records, prescriptions and bills anytime — from anywhere in Bangladesh.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?= e($bookUrl) ?>" class="btn-cta btn btn-lg"><i class="fas fa-calendar-check me-2"></i>Book Appointment</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════ CONTACT ══════════════ -->
<section class="section section-alt" id="contact">
    <div class="container">
        <div class="text-center mb-5 reveal">
            <div class="section-eyebrow mb-2">Contact Us</div>
            <h2 class="section-title">Get in touch</h2>
            <p class="section-sub mt-2">We are here to help, 24 hours a day, 7 days a week.</p>
        </div>
        <div class="row g-4">
            <div class="col-lg-5 reveal-left">
                <div class="d-flex flex-column gap-3">
                    <div class="contact-info-card"><div class="ci-icon icon-gr"><i class="fas fa-location-dot"></i></div><div><h6>Visit Us</h6><p>House 12, Road 4, Dhanmondi, Dhaka-1205, Bangladesh</p></div></div>
                    <div class="contact-info-card"><div class="ci-icon icon-rd"><i class="fas fa-phone"></i></div><div><h6>Call Us</h6><p>+880 2-9876543 &nbsp;|&nbsp; Hotline: 16100<br>Emergency: 999 (24/7)</p></div></div>
                    <div class="contact-info-card"><div class="ci-icon icon-gd"><i class="fas fa-envelope"></i></div><div><h6>Email Us</h6><p>care@medicarebd.com<br>info@medicarebd.com</p></div></div>
                    <div class="contact-info-card"><div class="ci-icon icon-vl"><i class="fas fa-clock"></i></div><div><h6>Opening Hours</h6><p>Outpatient: 8:00 AM – 8:00 PM<br>Emergency: Open 24 / 7</p></div></div>
                </div>
            </div>
            <div class="col-lg-7 reveal-right">
                <div class="contact-form-wrap">
                    <div id="contactMsg"></div>
                    <form id="contactForm" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label fw-semibold">Your Name</label><input type="text" class="form-control" required placeholder="Md. Rahim Uddin"></div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Email Address</label><input type="email" class="form-control" required placeholder="rahim@example.com"></div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Phone Number</label><input type="tel" class="form-control" placeholder="+880 1700-000000"></div>
                            <div class="col-md-6"><label class="form-label fw-semibold">Subject</label><input type="text" class="form-control" required placeholder="Appointment inquiry"></div>
                            <div class="col-12"><label class="form-label fw-semibold">Message</label><textarea class="form-control" rows="4" required placeholder="Please describe your query..."></textarea></div>
                            <div class="col-12">
                                <button type="submit" class="btn-contact btn px-5"><i class="fas fa-paper-plane me-2"></i>Send Message</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════ FOOTER ══════════════ -->
<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="footer-brand">
                    <span class="fb-badge">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                            <path d="M11 7v10M7 12h10" stroke="white" stroke-width="2.4" stroke-linecap="round"/>
                            <circle cx="17" cy="8" r="3" fill="#f42a41"/>
                        </svg>
                    </span>
                    MediCare<span style="color:#f42a41;">BD</span>
                </div>
                <p class="small" style="line-height:1.75;">Delivering compassionate, world-class healthcare with a seamless digital experience for every patient across Bangladesh.</p>
                <div class="footer-social d-flex gap-2 mt-3">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Quick Links</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="#about">About Us</a></li>
                    <li><a href="#services">Services</a></li>
                    <li><a href="#doctors">Doctors</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>Services</h6>
                <ul class="list-unstyled footer-links">
                    <li><a href="#services">Cardiology</a></li>
                    <li><a href="#services">Neurology</a></li>
                    <li><a href="#services">Orthopedics</a></li>
                    <li><a href="#services">Pediatrics</a></li>
                    <li><a href="#services">Emergency Care</a></li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6>Contact Info</h6>
                <p class="small mb-2"><i class="fas fa-location-dot me-2 text-accent2"></i>House 12, Rd 4, Dhanmondi, Dhaka</p>
                <p class="small mb-2"><i class="fas fa-phone me-2 text-accent2"></i>+880 2-9876543 | 16100</p>
                <p class="small mb-2"><i class="fas fa-envelope me-2 text-accent2"></i>care@medicarebd.com</p>
                <p class="small mb-0"><i class="fas fa-clock me-2 text-accent2"></i>Emergency: 24 / 7 Open</p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> MediCare BD. All rights reserved.</span>
            <span>
                <a href="<?= BASE_URL ?>/login.php" class="me-3">Staff Login</a>
                <a href="<?= BASE_URL ?>/patient/register.php">Patient Register</a>
            </span>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/vendor/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/home.js"></script>
</body>
</html>
