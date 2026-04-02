<?php
$tradeCategory = $catInfo['trade_category'] ?? '';
$tradeTitle = $catInfo['trade_title'] ?? $courseTitle;
$useCustomBody = !empty($tplBodyTemplate) && isset($renderedBody);

$hasCustomColors = !empty($effectiveTemplate) && !empty($effectiveTemplate['border_color']);
if ($hasCustomColors) {
    $tradeColors = ['border' => $borderColor, 'accent' => !empty($effectiveTemplate['title_color']) ? $effectiveTemplate['title_color'] : $borderColor];
} else {
    $tradeColorMap = [
        'rigger' => ['border' => '#1565c0', 'accent' => '#1976d2'],
        'rigging supervisor' => ['border' => '#2e7d32', 'accent' => '#388e3c'],
        'rigging foreman' => ['border' => '#6a1b9a', 'accent' => '#7b1fa2'],
        'rigging forman' => ['border' => '#6a1b9a', 'accent' => '#7b1fa2'],
        'scaffolder' => ['border' => '#e65100', 'accent' => '#f57c00'],
        'scaffolding supervisor' => ['border' => '#00695c', 'accent' => '#00897b'],
        'scaffolding inspector' => ['border' => '#ad1457', 'accent' => '#c2185b'],
    ];
    $titleLower = strtolower($courseTitle);
    $tradeColors = $tradeColorMap[$titleLower] ?? ['border' => $borderColor, 'accent' => $borderColor];
}

$orgStyle = !empty($tplFontSizeOrg) ? ' style="font-size:' . (int)$tplFontSizeOrg . 'px"' : '';
$titleFontStyle = !empty($tplFontSizeTitle) ? 'font-size:' . (int)$tplFontSizeTitle . 'px;' : '';
$subtitleFontStyle = !empty($tplFontSizeSubtitle) ? 'font-size:' . (int)$tplFontSizeSubtitle . 'px;' : '';
$bodyStyle = !empty($tplFontSizeBody) ? ' style="font-size:' . (int)$tplFontSizeBody . 'px"' : '';
?>
<div class="certificate-wrapper no-print-hide" id="certificateWrapper">
  <div class="cert-a4 cert-category-trade" id="certificateContent">

    <div class="cert-trade-stripe" style="background: linear-gradient(135deg, <?php echo $tradeColors['border']; ?>, <?php echo $tradeColors['accent']; ?>);"></div>

    <div class="cert-frame" style="--cert-border:<?php echo $tradeColors['border']; ?>;--cert-title:<?php echo $tradeColors['border']; ?>;--cert-name:<?php echo sanitize($nameColor); ?>;">
      <div class="cert-frame-inner cert-ref-layout">

        <?php if ($tplShowCertNo): ?>
        <div class="cert-ref-certno">
          Certificate No: <strong><?php echo sanitize($certNumber); ?></strong>
        </div>
        <?php endif; ?>

        <div class="cert-ref-header">
          <?php if (!empty($logoUrl)): ?>
            <img src="<?php echo sanitize($logoUrl); ?>" alt="Logo" class="cert-ref-logo">
          <?php else: ?>
            <div class="cert-ref-logo-icon" style="color:<?php echo $tradeColors['border']; ?>;"><i class="fas fa-shield-alt"></i></div>
          <?php endif; ?>
          <div class="cert-ref-header-text">
            <div class="cert-ref-org"<?php echo $orgStyle; ?>><?php echo sanitize($siteName); ?></div>
            <?php if ($tplShowGovtText): ?>
            <div class="cert-ref-govt"><?php echo sanitize($tplGovtText); ?></div>
            <div class="cert-ref-govt"><?php echo sanitize($tplRegText); ?></div>
            <?php endif; ?>
            <?php if ($tplShowIsoText): ?>
            <div class="cert-ref-iso"><?php echo sanitize($tplIsoText); ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="cert-ref-sep"></div>

        <div class="cert-ref-title" style="color:<?php echo $tradeColors['border']; ?>;<?php echo $titleFontStyle; ?>"><?php echo sanitize($headerText); ?></div>
        <?php if (!empty($subtitleText)): ?>
          <div class="cert-ref-subtitle" style="color:<?php echo $tradeColors['accent']; ?>;<?php echo $subtitleFontStyle; ?>"><?php echo sanitize($subtitleText); ?> &mdash; <?php echo sanitize($courseTitle); ?></div>
        <?php else: ?>
          <div class="cert-ref-subtitle" style="color:<?php echo $tradeColors['accent']; ?>;<?php echo $subtitleFontStyle; ?>">Trade Validation &mdash; <?php echo sanitize($courseTitle); ?></div>
        <?php endif; ?>

        <div class="cert-ref-sep" style="background:<?php echo $tradeColors['border']; ?>;"></div>

        <div class="cert-ref-body">
          <?php if ($useCustomBody): ?>
            <p class="cert-ref-bodytext"<?php echo $bodyStyle; ?>><?php echo $renderedBody; ?></p>
          <?php else: ?>
            <p class="cert-ref-bodytext"<?php echo $bodyStyle; ?>>
              This is to certify that <strong>Mr./Ms. <?php echo sanitize($studentName); ?></strong>
              has been assessed and found competent as
              <strong style="color:<?php echo $tradeColors['border']; ?>;">&lsquo;<?php echo sanitize($courseTitle); ?>&rsquo;</strong>
              as per the standards prescribed for Trade Validation.
            </p>
          <?php endif; ?>
        </div>

        <div class="cert-ref-info-grid">
          <?php if ($tplShowIssueDate): ?>
          <div class="cert-ref-info-item">
            <span class="cert-ref-info-label">Date of Issue</span>
            <span class="cert-ref-info-val"><?php echo sanitize($issuedDate); ?></span>
          </div>
          <?php endif; ?>
          <?php if ($tplShowValidity && !empty($validUntilFormatted)): ?>
          <div class="cert-ref-info-item">
            <span class="cert-ref-info-label">Valid Until</span>
            <span class="cert-ref-info-val"><?php echo sanitize($validUntilFormatted); ?></span>
          </div>
          <?php endif; ?>
          <?php if ($tplShowValidity && !empty($validityLabel)): ?>
          <div class="cert-ref-info-item">
            <span class="cert-ref-info-label">Validity Period</span>
            <span class="cert-ref-info-val"><?php echo sanitize($validityLabel); ?></span>
          </div>
          <?php endif; ?>
          <div class="cert-ref-info-item">
            <span class="cert-ref-info-label">Status</span>
            <span class="cert-ref-info-val <?php echo $isValid ? 'cert-status-valid' : 'cert-status-invalid'; ?>">
              <?php echo sanitize($validText); ?>
            </span>
          </div>
        </div>

        <div class="cert-ref-bottom">
          <div class="cert-ref-sign">
            <?php if (!empty($signatureUrl)): ?>
              <img src="<?php echo sanitize($signatureUrl); ?>" alt="" class="cert-sign-img">
            <?php endif; ?>
            <div class="cert-sign-line"></div>
            <?php if (!empty($sig1Name)): ?>
              <div class="cert-sign-name"><?php echo sanitize($sig1Name); ?></div>
            <?php endif; ?>
            <div class="cert-sign-title"><?php echo sanitize($sig1Title); ?></div>
          </div>

          <?php if ($tplShowQR): ?>
          <div class="cert-ref-qr">
            <img src="<?php echo sanitize($qrUrl); ?>" alt="QR" class="cert-qr-img">
            <div class="cert-qr-label">Scan to Verify</div>
          </div>
          <?php endif; ?>

          <div class="cert-ref-sign">
            <?php if (!empty($signatureUrl)): ?>
              <img src="<?php echo sanitize($signatureUrl); ?>" alt="" class="cert-sign-img">
            <?php endif; ?>
            <div class="cert-sign-line"></div>
            <?php if (!empty($sig2Name)): ?>
              <div class="cert-sign-name"><?php echo sanitize($sig2Name); ?></div>
            <?php endif; ?>
            <div class="cert-sign-title"><?php echo sanitize($sig2Title); ?></div>
          </div>
        </div>

        <div class="cert-ref-footer">
          <div class="cert-ref-address"><?php echo sanitize($tplFooterAddress); ?></div>
          <div class="cert-ref-website"><?php echo sanitize($tplFooterWebsite); ?></div>
        </div>

      </div>
    </div>

    <div class="cert-trade-stripe" style="background: linear-gradient(135deg, <?php echo $tradeColors['border']; ?>, <?php echo $tradeColors['accent']; ?>);"></div>
  </div>
</div>
