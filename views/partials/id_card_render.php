<?php
$cardColor = '#1565c0';
if ($certCategoryType === 'competency_building') {
    $cardColor = '#2e7d32';
} elseif ($certCategoryType === 'trade_validation') {
    $titleLower = strtolower($courseTitle);
    $tradeCardColors = [
        'rigger' => '#1565c0',
        'rigging supervisor' => '#2e7d32',
        'rigging foreman' => '#6a1b9a',
        'rigging forman' => '#6a1b9a',
        'scaffolder' => '#e65100',
        'scaffolding supervisor' => '#00695c',
        'scaffolding inspector' => '#ad1457',
    ];
    $cardColor = $tradeCardColors[$titleLower] ?? '#1565c0';
}
?>
<div class="id-card-wrapper no-print-hide" id="idCardWrapper">
  <div class="id-card" id="idCardContent" style="--id-card-color:<?php echo $cardColor; ?>;">

    <div class="id-card-front">
      <div class="id-card-header">
        <div class="id-card-header-inner">
          <?php if (!empty($logoUrl)): ?>
            <img src="<?php echo sanitize($logoUrl); ?>" alt="Logo" class="id-card-logo">
          <?php else: ?>
            <i class="fas fa-shield-alt id-card-logo-icon"></i>
          <?php endif; ?>
          <div class="id-card-header-text">
            <div class="id-card-org"><?php echo sanitize($siteName); ?></div>
            <div class="id-card-org-sub">An ISO 9001-2015 Certified Institute</div>
          </div>
        </div>
      </div>

      <div class="id-card-body">
        <div class="id-card-photo-section">
          <?php if (!empty($avatarUrl)): ?>
            <img src="<?php echo sanitize($avatarUrl); ?>" alt="Photo" class="id-card-photo">
          <?php else: ?>
            <div class="id-card-photo-placeholder">
              <i class="fas fa-user"></i>
            </div>
          <?php endif; ?>
        </div>

        <div class="id-card-details">
          <div class="id-card-name"><?php echo sanitize($studentName); ?></div>
          <div class="id-card-field">
            <span class="id-card-label">Designation</span>
            <span class="id-card-value"><?php echo sanitize($courseTitle); ?></span>
          </div>
          <div class="id-card-field">
            <span class="id-card-label">Certificate No</span>
            <span class="id-card-value"><?php echo sanitize($certNumber); ?></span>
          </div>
          <div class="id-card-field">
            <span class="id-card-label">Date of Issue</span>
            <span class="id-card-value"><?php echo sanitize($issuedDate); ?></span>
          </div>
          <?php if (!empty($validUntilFormatted)): ?>
          <div class="id-card-field">
            <span class="id-card-label">Valid Until</span>
            <span class="id-card-value id-card-validity"><?php echo sanitize($validUntilFormatted); ?></span>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="id-card-footer">
        <div class="id-card-qr">
          <img src="<?php echo sanitize($qrUrl); ?>" alt="QR" class="id-card-qr-img">
        </div>
        <div class="id-card-footer-text">
          <div class="id-card-reg-text">Reg. No: U85500UP2026PTC244653</div>
          <?php if (!empty($validityLabel)): ?>
            <div class="id-card-validity-badge">
              <span class="badge bg-dark"><?php echo sanitize($validityLabel); ?> Validity</span>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

  </div>
</div>
