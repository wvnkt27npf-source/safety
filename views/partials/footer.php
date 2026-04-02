<?php global $lang, $siteLogo, $siteName, $siteSettings;
$socialLinks = json_decode($siteSettings['social_links'] ?? '{}', true) ?: [];
$contactEmail = $siteSettings['contact_email'] ?? 'info@safecoreacademy.com';
$contactPhone = $siteSettings['contact_phone'] ?? '+91 98765 43210';
$contactAddress = $siteSettings['contact_address'] ?? 'New Delhi, India';
?>

<footer class="sc-footer mt-5">
  <div class="sc-footer-top">
    <div class="container">
      <div class="row align-items-center py-4">
        <div class="col-lg-6 mb-3 mb-lg-0">
          <h3 class="text-white fw-bold mb-1"><?php echo sanitize($lang->get('footer.cta_title') ?: 'Ready to get started?'); ?></h3>
          <p class="mb-0" style="color: rgba(255,255,255,0.7);"><?php echo sanitize($lang->get('footer.cta_subtitle') ?: 'Join thousands of safety professionals today'); ?></p>
        </div>
        <div class="col-lg-6 text-lg-end">
          <?php global $auth; if ($auth->isLoggedIn()): ?>
            <?php $role = $_SESSION['role'] ?? 'student'; ?>
            <a href="/<?php echo $role; ?>/dashboard" class="btn btn-sc-accent btn-lg px-4 me-2"><i class="fas fa-tachometer-alt me-2"></i><?php echo sanitize($lang->get('nav.dashboard') ?: 'Dashboard'); ?></a>
          <?php else: ?>
            <a href="/auth/register" class="btn btn-sc-accent btn-lg px-4 me-2"><i class="fas fa-user-plus me-2"></i><?php echo sanitize($lang->get('courses.enroll_now') ?: 'Enroll Now'); ?></a>
          <?php endif; ?>
          <a href="/courses" class="btn btn-outline-light btn-lg px-4"><i class="fas fa-book-open me-2"></i><?php echo sanitize($lang->get('nav.courses') ?: 'Courses'); ?></a>
        </div>
      </div>
    </div>
  </div>

  <div class="container py-5">
    <div class="row g-4">
      <div class="col-lg-4 col-md-6">
        <a href="/" class="text-decoration-none d-flex align-items-center gap-2 mb-3">
          <?php if ($siteLogo): ?>
            <img src="<?php echo sanitize($siteLogo); ?>" alt="Logo" style="max-height:40px;">
          <?php else: ?>
            <i class="fas fa-shield-alt fs-3" style="color: var(--sc-accent);"></i>
          <?php endif; ?>
          <span class="fs-4 fw-bold text-white"><?php echo sanitize($siteName); ?></span>
        </a>
        <p class="sc-footer-tagline"><?php echo sanitize($lang->get('footer.tagline')); ?></p>
        <div class="sc-social-icons mb-4">
          <?php if (!empty($socialLinks['facebook'])): ?>
          <a href="<?php echo sanitize($socialLinks['facebook']); ?>" target="_blank" title="Facebook"><i class="fab fa-facebook-f"></i></a>
          <?php else: ?>
          <a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
          <?php endif; ?>
          <?php if (!empty($socialLinks['twitter'])): ?>
          <a href="<?php echo sanitize($socialLinks['twitter']); ?>" target="_blank" title="Twitter"><i class="fab fa-twitter"></i></a>
          <?php else: ?>
          <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
          <?php endif; ?>
          <?php if (!empty($socialLinks['linkedin'])): ?>
          <a href="<?php echo sanitize($socialLinks['linkedin']); ?>" target="_blank" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
          <?php else: ?>
          <a href="#" title="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
          <?php endif; ?>
          <?php if (!empty($socialLinks['youtube'])): ?>
          <a href="<?php echo sanitize($socialLinks['youtube']); ?>" target="_blank" title="YouTube"><i class="fab fa-youtube"></i></a>
          <?php else: ?>
          <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
          <?php endif; ?>
        </div>
        <h6 class="text-white mb-2"><?php echo sanitize($lang->get('footer.newsletter')); ?></h6>
        <form class="newsletter-form d-flex" onsubmit="event.preventDefault(); if(typeof toastr!=='undefined') toastr.success('<?php echo sanitize($lang->get('footer.subscribe_success')); ?>');">
          <?php echo csrf_field(); ?>
          <input type="email" class="form-control form-control-sm" placeholder="<?php echo sanitize($lang->get('footer.enter_email')); ?>" required>
          <button type="submit" class="btn btn-sc-accent btn-sm"><?php echo sanitize($lang->get('footer.subscribe')); ?></button>
        </form>
      </div>

      <div class="col-lg-2 col-md-6">
        <h5><?php echo sanitize($lang->get('footer.quick_links')); ?></h5>
        <ul class="list-unstyled footer-link-list">
          <li><a href="/"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.home')); ?></a></li>
          <li><a href="/about"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.about')); ?></a></li>
          <li><a href="/courses"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.courses')); ?></a></li>
          <li><a href="/verify-certificate"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.cert_verification')); ?></a></li>
          <li><a href="/trade-validation"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('nav.trade_validation')); ?></a></li>
          <li><a href="/terms"><i class="fas fa-chevron-right"></i>Terms & Conditions</a></li>
        </ul>
      </div>

      <div class="col-lg-3 col-md-6">
        <h5><?php echo sanitize($lang->get('footer.learning_resources')); ?></h5>
        <ul class="list-unstyled footer-link-list">
          <li><a href="/courses"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('home.industrial_safety')); ?></a></li>
          <li><a href="/courses"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('home.fire_safety')); ?></a></li>
          <li><a href="/courses"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('home.construction_safety')); ?></a></li>
          <li><a href="/courses"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('home.electrical_safety')); ?></a></li>
          <li><a href="/courses"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('home.first_aid')); ?></a></li>
          <li><a href="/courses"><i class="fas fa-chevron-right"></i><?php echo sanitize($lang->get('home.environmental_safety')); ?></a></li>
        </ul>
      </div>

      <div class="col-lg-3 col-md-6">
        <h5><?php echo sanitize($lang->get('footer.contact_us')); ?></h5>
        <ul class="list-unstyled sc-footer-contact">
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-map-marker-alt"></i></div>
            <span><?php echo sanitize($contactAddress); ?></span>
          </li>
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-phone"></i></div>
            <a href="tel:<?php echo sanitize(preg_replace('/\s+/', '', $contactPhone)); ?>"><?php echo sanitize($contactPhone); ?></a>
          </li>
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-envelope"></i></div>
            <a href="mailto:<?php echo sanitize($contactEmail); ?>"><?php echo sanitize($contactEmail); ?></a>
          </li>
          <li>
            <div class="sc-footer-contact-icon"><i class="fas fa-clock"></i></div>
            <span>Mon - Sat: 9:00 AM - 6:00 PM</span>
          </li>
        </ul>
      </div>
    </div>
  </div>

  <div class="sc-footer-bottom">
    <div class="container d-flex flex-wrap justify-content-between align-items-center">
      <span>&copy; <?php echo date('Y'); ?> <?php echo sanitize($lang->get('site_name')); ?>. <?php echo sanitize($lang->get('footer.copyright')); ?>.</span>
      <span><?php echo $lang->get('footer.made_in_india'); ?></span>
    </div>
  </div>
</footer>

<button id="backToTop" class="sc-back-to-top" title="<?php echo sanitize($lang->get('footer.back_to_top') ?: 'Back to top'); ?>">
  <i class="fas fa-arrow-up"></i>
</button>

<?php
$isAdminPage = strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/') !== false;
$isInstructorPage = strpos($_SERVER['REQUEST_URI'] ?? '', '/instructor/') !== false;
if (!$isAdminPage && !$isInstructorPage) {
    include __DIR__ . '/chat_widget.php';
}
?>
