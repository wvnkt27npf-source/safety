<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = 'Certificate Designer';

$globalSettings = $db->getAll('certificate_settings');
$gs = !empty($globalSettings) ? $globalSettings[0] : [];

$categories = [
    'academic' => ['label' => 'Academic', 'icon' => 'fas fa-graduation-cap', 'color' => '#1565c0'],
    'competency_building' => ['label' => 'Competency Building', 'icon' => 'fas fa-hard-hat', 'color' => '#2e7d32'],
    'trade_validation' => ['label' => 'Trade Validation', 'icon' => 'fas fa-shield-alt', 'color' => '#e65100'],
    'elearning' => ['label' => 'E-Learning', 'icon' => 'fas fa-laptop', 'color' => '#6a1b9a'],
];

$allTemplates = $db->getAll('certificate_templates');
$customized = [];
foreach ($allTemplates as $t) {
    $key = ($t['category'] ?? '');
    if (!empty($t['trade_id'])) $key .= ':' . $t['trade_id'];
    $customized[$key] = true;
}

$tradeCategories = $db->getAll('trade_categories');
usort($tradeCategories, function($a, $b) {
    return ((int)($a['display_order'] ?? 999)) - ((int)($b['display_order'] ?? 999));
});

ob_start();
?>

<link rel="stylesheet" href="/assets/css/certificates.css">

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h4 class="mb-1"><i class="fas fa-paint-brush me-2 text-primary"></i>Certificate Designer</h4>
    <p class="text-muted mb-0 small">Design unique certificate templates for each category</p>
  </div>
  <div class="d-flex gap-2">
    <a href="/admin/certificate-settings" class="btn btn-outline-secondary btn-sm">
      <i class="fas fa-cog me-1"></i>Global Settings
    </a>
    <a href="/admin/certificates" class="btn btn-outline-secondary btn-sm">
      <i class="fas fa-arrow-left me-1"></i>Certificates
    </a>
  </div>
</div>

<ul class="nav nav-pills mb-4 gap-2 flex-wrap" id="categoryTabs" role="tablist">
  <?php $first = true; foreach ($categories as $catKey => $catInfo): ?>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?php echo $first ? 'active' : ''; ?> d-flex align-items-center gap-2" 
            id="tab-<?php echo $catKey; ?>" data-bs-toggle="pill" data-bs-target="#pane-<?php echo $catKey; ?>" 
            type="button" role="tab" data-category="<?php echo $catKey; ?>"
            style="<?php echo $first ? 'background:'.$catInfo['color'].';border-color:'.$catInfo['color'].';' : ''; ?>">
      <i class="<?php echo $catInfo['icon']; ?>"></i>
      <span><?php echo $catInfo['label']; ?></span>
      <?php if (isset($customized[$catKey])): ?>
        <span class="badge bg-white text-dark" style="font-size:0.6rem;"><i class="fas fa-check text-success"></i></span>
      <?php endif; ?>
    </button>
  </li>
  <?php $first = false; endforeach; ?>
</ul>

<div class="tab-content" id="categoryTabContent">
  <?php $first = true; foreach ($categories as $catKey => $catInfo): ?>
  <div class="tab-pane fade <?php echo $first ? 'show active' : ''; ?>" id="pane-<?php echo $catKey; ?>" role="tabpanel">

    <?php if ($catKey === 'trade_validation'): ?>
    <div class="mb-3">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <label class="fw-semibold small text-muted">Select Trade Category:</label>
        <select class="form-select form-select-sm" id="tradeSelector" style="max-width:250px;" onchange="onTradeSelected()">
          <option value="">All Trades (Default)</option>
          <?php foreach ($tradeCategories as $tc): ?>
            <?php if (($tc['is_active'] ?? 'true') === 'true'): ?>
            <option value="<?php echo sanitize($tc['name']); ?>"
              <?php if (isset($customized['trade_validation:' . ($tc['name'] ?? '')])): ?> data-customized="1"<?php endif; ?>>
              <?php echo sanitize($tc['name']); ?>
              <?php if (isset($customized['trade_validation:' . ($tc['name'] ?? '')])): ?> ✓<?php endif; ?>
            </option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
        <span class="badge bg-light text-dark border small" id="tradeCustomBadge" style="display:none;">
          <i class="fas fa-check text-success me-1"></i>Customized
        </span>
      </div>
    </div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-5">
        <form class="cert-designer-form" data-category="<?php echo $catKey; ?>" enctype="multipart/form-data">
          <input type="hidden" name="action" value="save">
          <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
          <input type="hidden" name="category" value="<?php echo $catKey; ?>">
          <input type="hidden" name="trade_id" class="field-trade-id" value="">
          <input type="hidden" name="existing_logo_url" class="existing-logo-url" value="">
          <input type="hidden" name="existing_signature_url" class="existing-sig-url" value="">
          <input type="hidden" name="existing_background_url" class="existing-bg-url" value="">

          <div class="card border-0 shadow-sm mb-3">
            <div class="card-header text-white py-2" style="background:<?php echo $catInfo['color']; ?>;">
              <i class="fas fa-building me-2"></i>Header Section
            </div>
            <div class="card-body">
              <div class="mb-3">
                <label class="form-label fw-semibold small">Organization Name</label>
                <div class="input-group input-group-sm">
                  <input type="text" class="form-control field-org-name" name="org_name" placeholder="SafeCore Academy">
                  <select class="form-select" name="font_size_org" style="max-width:80px;" title="Font Size">
                    <option value="">Auto</option>
                    <option value="14">14px</option>
                    <option value="16">16px</option>
                    <option value="18">18px</option>
                    <option value="20">20px</option>
                    <option value="22">22px</option>
                    <option value="24">24px</option>
                    <option value="28">28px</option>
                    <option value="32">32px</option>
                  </select>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold small">Government Registration Text</label>
                <input type="text" class="form-control form-control-sm field-govt-text" name="govt_text" placeholder="Registered under Govt. of India...">
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold small">Registration Number Text</label>
                <input type="text" class="form-control form-control-sm field-reg-text" name="reg_text" placeholder="(Reg. No – ...)">
              </div>
              <div class="mb-0">
                <label class="form-label fw-semibold small">ISO / Accreditation Text</label>
                <input type="text" class="form-control form-control-sm field-iso-text" name="iso_text" placeholder="An ISO 9001-2015 Certified Institute">
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-3">
            <div class="card-header text-white py-2" style="background:<?php echo $catInfo['color']; ?>;">
              <i class="fas fa-heading me-2"></i>Title & Body
            </div>
            <div class="card-body">
              <div class="mb-3">
                <label class="form-label fw-semibold small">Certificate Title</label>
                <div class="input-group">
                  <input type="text" class="form-control field-title-text" name="title_text" placeholder="CERTIFICATE OF ACHIEVEMENT">
                  <select class="form-select" name="font_size_title" style="max-width:80px;" title="Font Size">
                    <option value="">Auto</option>
                    <option value="18">18px</option>
                    <option value="20">20px</option>
                    <option value="24">24px</option>
                    <option value="28">28px</option>
                    <option value="32">32px</option>
                    <option value="36">36px</option>
                    <option value="40">40px</option>
                  </select>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold small">Subtitle</label>
                <div class="input-group input-group-sm">
                  <input type="text" class="form-control field-subtitle-text" name="subtitle_text" placeholder="Optional subtitle text">
                  <select class="form-select" name="font_size_subtitle" style="max-width:80px;" title="Font Size">
                    <option value="">Auto</option>
                    <option value="10">10px</option>
                    <option value="12">12px</option>
                    <option value="14">14px</option>
                    <option value="16">16px</option>
                    <option value="18">18px</option>
                  </select>
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold small">Body Text Template</label>
                <textarea class="form-control field-body-template" name="body_template" rows="4" placeholder="Use placeholders: {student_name}, {father_name}, {course_title}, {cert_number}, {registration_no}, {duration}, {issued_date}"></textarea>
                <div class="d-flex align-items-center mt-1 gap-1">
                  <select class="form-select form-select-sm" name="font_size_body" style="max-width:90px;" title="Body Font Size">
                    <option value="">Auto</option>
                    <option value="10">10px</option>
                    <option value="11">11px</option>
                    <option value="12">12px</option>
                    <option value="13">13px</option>
                    <option value="14">14px</option>
                    <option value="16">16px</option>
                  </select>
                  <select class="form-select form-select-sm" name="font_size_name" style="max-width:90px;" title="Student Name Size">
                    <option value="">Name Auto</option>
                    <option value="16">16px</option>
                    <option value="18">18px</option>
                    <option value="20">20px</option>
                    <option value="22">22px</option>
                    <option value="24">24px</option>
                    <option value="28">28px</option>
                  </select>
                </div>
                <div class="mt-1">
                  <span class="badge bg-light text-dark border me-1 small" style="cursor:pointer;" onclick="insertPlaceholder(this, '{student_name}')"><code>{student_name}</code></span>
                  <span class="badge bg-light text-dark border me-1 small" style="cursor:pointer;" onclick="insertPlaceholder(this, '{father_name}')"><code>{father_name}</code></span>
                  <span class="badge bg-light text-dark border me-1 small" style="cursor:pointer;" onclick="insertPlaceholder(this, '{course_title}')"><code>{course_title}</code></span>
                  <span class="badge bg-light text-dark border me-1 small" style="cursor:pointer;" onclick="insertPlaceholder(this, '{cert_number}')"><code>{cert_number}</code></span>
                  <span class="badge bg-light text-dark border me-1 small" style="cursor:pointer;" onclick="insertPlaceholder(this, '{registration_no}')"><code>{registration_no}</code></span>
                  <span class="badge bg-light text-dark border me-1 small" style="cursor:pointer;" onclick="insertPlaceholder(this, '{duration}')"><code>{duration}</code></span>
                  <span class="badge bg-light text-dark border me-1 small" style="cursor:pointer;" onclick="insertPlaceholder(this, '{issued_date}')"><code>{issued_date}</code></span>
                </div>
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-3">
            <div class="card-header text-white py-2" style="background:<?php echo $catInfo['color']; ?>;">
              <i class="fas fa-paint-brush me-2"></i>Colors
            </div>
            <div class="card-body">
              <div class="row g-3">
                <div class="col-4">
                  <label class="form-label fw-semibold small">Border</label>
                  <input type="color" class="form-control form-control-color w-100 field-border-color" name="border_color" value="#c8a951">
                </div>
                <div class="col-4">
                  <label class="form-label fw-semibold small">Title</label>
                  <input type="color" class="form-control form-control-color w-100 field-title-color" name="title_color" value="#1a237e">
                </div>
                <div class="col-4">
                  <label class="form-label fw-semibold small">Name</label>
                  <input type="color" class="form-control form-control-color w-100 field-name-color" name="name_color" value="#c62828">
                </div>
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-3">
            <div class="card-header text-white py-2" style="background:<?php echo $catInfo['color']; ?>;">
              <i class="fas fa-image me-2"></i>Images
            </div>
            <div class="card-body">
              <div class="mb-3">
                <label class="form-label fw-semibold small">Logo</label>
                <div class="img-upload-zone img-upload-zone-sm logo-zone">
                  <div class="upload-placeholder">
                    <i class="fas fa-cloud-upload-alt text-muted"></i>
                    <span class="text-muted small">Upload logo</span>
                  </div>
                  <input type="file" class="form-control d-none" name="logo" accept="image/*">
                </div>
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold small">Signature</label>
                <div class="img-upload-zone img-upload-zone-sm sig-zone">
                  <div class="upload-placeholder">
                    <i class="fas fa-pen-fancy text-muted"></i>
                    <span class="text-muted small">Upload signature</span>
                  </div>
                  <input type="file" class="form-control d-none" name="signature" accept="image/*">
                </div>
              </div>
              <div class="mb-0">
                <label class="form-label fw-semibold small">Background <span class="badge bg-light text-muted border">Optional</span></label>
                <div class="img-upload-zone img-upload-zone-sm bg-zone">
                  <div class="upload-placeholder">
                    <i class="fas fa-image text-muted"></i>
                    <span class="text-muted small">Upload background</span>
                  </div>
                  <input type="file" class="form-control d-none" name="background" accept="image/*">
                </div>
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-3">
            <div class="card-header text-white py-2" style="background:<?php echo $catInfo['color']; ?>;">
              <i class="fas fa-user-tie me-2"></i>Signatories
            </div>
            <div class="card-body">
              <div class="row g-2">
                <div class="col-6">
                  <label class="form-label fw-semibold small">Signatory 1 Name</label>
                  <input type="text" class="form-control form-control-sm field-sig1-name" name="signatory_1_name" placeholder="Name">
                </div>
                <div class="col-6">
                  <label class="form-label fw-semibold small">Designation</label>
                  <input type="text" class="form-control form-control-sm field-sig1-title" name="signatory_1_title" placeholder="Director">
                </div>
                <div class="col-12"><hr class="my-1"></div>
                <div class="col-6">
                  <label class="form-label fw-semibold small">Signatory 2 Name</label>
                  <input type="text" class="form-control form-control-sm field-sig2-name" name="signatory_2_name" placeholder="Name">
                </div>
                <div class="col-6">
                  <label class="form-label fw-semibold small">Designation</label>
                  <input type="text" class="form-control form-control-sm field-sig2-title" name="signatory_2_title" placeholder="Authorized Signatory">
                </div>
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-3">
            <div class="card-header text-white py-2" style="background:<?php echo $catInfo['color']; ?>;">
              <i class="fas fa-map-marker-alt me-2"></i>Footer
            </div>
            <div class="card-body">
              <div class="mb-2">
                <label class="form-label fw-semibold small">Address</label>
                <input type="text" class="form-control form-control-sm field-footer-address" name="footer_address" placeholder="Address line">
              </div>
              <div class="mb-0">
                <label class="form-label fw-semibold small">Website</label>
                <input type="text" class="form-control form-control-sm field-footer-website" name="footer_website" placeholder="www.example.com">
              </div>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-3">
            <div class="card-header text-white py-2" style="background:<?php echo $catInfo['color']; ?>;">
              <i class="fas fa-toggle-on me-2"></i>Visibility Toggles
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-6">
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input field-show-father" type="checkbox" name="show_father_name" id="showFather_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showFather_<?php echo $catKey; ?>">Father's Name</label>
                  </div>
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input field-show-regno" type="checkbox" name="show_registration_no" id="showRegNo_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showRegNo_<?php echo $catKey; ?>">Registration No.</label>
                  </div>
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input field-show-duration" type="checkbox" name="show_duration" id="showDuration_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showDuration_<?php echo $catKey; ?>">Duration</label>
                  </div>
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input field-show-validity" type="checkbox" name="show_validity" id="showValidity_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showValidity_<?php echo $catKey; ?>">Validity Period</label>
                  </div>
                  <div class="form-check form-switch mb-0">
                    <input class="form-check-input field-show-issuedate" type="checkbox" name="show_issue_date" id="showIssueDate_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showIssueDate_<?php echo $catKey; ?>">Issue Date</label>
                  </div>
                </div>
                <div class="col-6">
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input field-show-qr" type="checkbox" name="show_qr_code" id="showQR_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showQR_<?php echo $catKey; ?>">QR Code</label>
                  </div>
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input field-show-certno" type="checkbox" name="show_cert_number" id="showCertNo_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showCertNo_<?php echo $catKey; ?>">Certificate Number</label>
                  </div>
                  <div class="form-check form-switch mb-2">
                    <input class="form-check-input field-show-govttext" type="checkbox" name="show_govt_text" id="showGovt_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showGovt_<?php echo $catKey; ?>">Govt. Reg. Text</label>
                  </div>
                  <div class="form-check form-switch mb-0">
                    <input class="form-check-input field-show-isotext" type="checkbox" name="show_iso_text" id="showISO_<?php echo $catKey; ?>">
                    <label class="form-check-label small" for="showISO_<?php echo $catKey; ?>">ISO Text</label>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="d-flex gap-2 mb-4">
            <button type="submit" class="btn btn-primary flex-fill">
              <i class="fas fa-save me-2"></i>Save Template
            </button>
            <button type="button" class="btn btn-outline-danger btn-reset-template" data-category="<?php echo $catKey; ?>">
              <i class="fas fa-undo me-1"></i>Reset
            </button>
          </div>
        </form>
      </div>

      <div class="col-lg-7">
        <div class="card border-0 shadow-sm sticky-top" style="top:80px;">
          <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2">
            <span><i class="fas fa-eye me-2"></i>Live Preview — <?php echo $catInfo['label']; ?></span>
          </div>
          <div class="card-body p-2" style="overflow:hidden;background:#e8e8e8;">
            <div class="cert-preview-wrap" data-category="<?php echo $catKey; ?>" style="transform-origin:top left;">
              <div class="certificate-wrapper no-print-hide" style="padding:0;justify-content:flex-start;">
                <div class="cert-a4 cert-category-<?php echo str_replace('_', '-', $catKey); ?>" id="previewCert_<?php echo $catKey; ?>">
                  <div class="cert-frame" style="--cert-border:#c8a951;--cert-title:#1a237e;--cert-name:#c62828;">
                    <div class="cert-frame-inner cert-ref-layout">

                      <div class="cert-ref-certno preview-certno-wrap">
                        Certificate No: <strong>SC-2026-00001</strong>
                      </div>

                      <div class="cert-ref-header">
                        <div class="cert-ref-logo-icon preview-logo-icon"><i class="fas fa-graduation-cap"></i></div>
                        <img src="" alt="Logo" class="cert-ref-logo preview-logo-img" style="display:none;">
                        <div class="cert-ref-header-text">
                          <div class="cert-ref-org preview-org-name">SafeCore Academy</div>
                          <div class="cert-ref-govt preview-govt-text">Registered under Govt. of India Ministry of Corporate affairs</div>
                          <div class="cert-ref-govt preview-reg-text">(Reg. No – U85500UP2026PTC244653)</div>
                          <div class="cert-ref-iso preview-iso-text">An ISO 9001-2015 Certified Institute</div>
                        </div>
                      </div>

                      <div class="cert-ref-sep"></div>

                      <div class="cert-ref-title preview-title-text">CERTIFICATE OF ACHIEVEMENT</div>
                      <div class="cert-ref-subtitle preview-subtitle-text" style="display:none;"></div>

                      <div class="cert-ref-sep"></div>

                      <div class="cert-ref-body">
                        <p class="cert-ref-bodytext preview-body-text">
                          This is to certify that <strong>Mr./Ms. John Doe</strong> has successfully completed the course <strong>'Industrial Safety Management'</strong>.
                        </p>
                        <p class="cert-ref-duration preview-duration-text" style="display:none;">Duration: 6 Months</p>
                      </div>

                      <div class="cert-ref-info-grid preview-info-grid" style="display:none;">
                        <div class="cert-ref-info-item preview-issue-date-item">
                          <span class="cert-ref-info-label">Date of Issue</span>
                          <span class="cert-ref-info-val"><?php echo date('d M Y'); ?></span>
                        </div>
                        <div class="cert-ref-info-item preview-valid-until-item" style="display:none;">
                          <span class="cert-ref-info-label">Valid Until</span>
                          <span class="cert-ref-info-val"><?php echo date('d M Y', strtotime('+3 years')); ?></span>
                        </div>
                      </div>

                      <div class="cert-ref-bottom">
                        <div class="cert-ref-sign">
                          <img src="" alt="" class="cert-sign-img preview-sig1-img" style="display:none;">
                          <div class="cert-sign-line"></div>
                          <div class="cert-sign-name preview-sig1-name"></div>
                          <div class="cert-sign-title preview-sig1-title">Director</div>
                        </div>

                        <div class="cert-ref-qr preview-qr-wrap">
                          <div style="width:60px;height:60px;background:#f0f0f0;display:flex;align-items:center;justify-content:center;border:1px solid #ddd;">
                            <i class="fas fa-qrcode fa-2x text-muted"></i>
                          </div>
                          <div class="cert-qr-label">Scan to Verify</div>
                        </div>

                        <div class="cert-ref-sign">
                          <img src="" alt="" class="cert-sign-img preview-sig2-img" style="display:none;">
                          <div class="cert-sign-line"></div>
                          <div class="cert-sign-name preview-sig2-name"></div>
                          <div class="cert-sign-title preview-sig2-title">Authorized Signatory</div>
                        </div>
                      </div>

                      <div class="cert-ref-footer">
                        <div class="cert-ref-address preview-footer-address">Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh</div>
                        <div class="cert-ref-website preview-footer-website">www.safecoresafetyacademy.com</div>
                      </div>

                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php $first = false; endforeach; ?>
</div>

<style>
.img-upload-zone {
  border: 2px dashed #dee2e6;
  border-radius: 8px;
  padding: 12px;
  text-align: center;
  cursor: pointer;
  transition: all 0.2s;
  position: relative;
  min-height: 60px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.img-upload-zone:hover { border-color: #667eea; background: #f8f9ff; }
.img-upload-zone-sm { min-height: 50px; padding: 8px; }
.upload-placeholder { display: flex; flex-direction: column; align-items: center; gap: 4px; }
.uploaded-img-box { position: relative; display: inline-block; }
.uploaded-img { max-height: 50px; max-width: 100%; border-radius: 4px; }
.uploaded-img-actions { position: absolute; top: -8px; right: -8px; }
.nav-pills .nav-link { border: 2px solid #e0e0e0; color: #555; font-weight: 600; font-size: 0.85rem; transition: all 0.3s; }
.nav-pills .nav-link:hover { border-color: #667eea; color: #333; }
.nav-pills .nav-link.active { color: #fff !important; border-color: transparent; }
.cert-preview-wrap .certificate-wrapper { padding: 0 !important; justify-content: flex-start !important; }
</style>

<script>
const csrfToken = '<?php echo csrf_token(); ?>';
const categoryColors = <?php echo json_encode(array_map(function($c) { return $c['color']; }, $categories)); ?>;

document.querySelectorAll('#categoryTabs .nav-link').forEach(function(tab) {
  tab.addEventListener('shown.bs.tab', function() {
    var cat = this.dataset.category;
    document.querySelectorAll('#categoryTabs .nav-link').forEach(function(t) { t.style.background = ''; t.style.borderColor = '#e0e0e0'; });
    this.style.background = categoryColors[cat];
    this.style.borderColor = categoryColors[cat];
    var tradeId = '';
    if (cat === 'trade_validation') {
      var sel = document.getElementById('tradeSelector');
      if (sel) tradeId = sel.value;
    }
    loadCategoryTemplate(cat, tradeId);
    setTimeout(function() { scalePreview(cat); }, 100);
  });
});

function onTradeSelected() {
  var sel = document.getElementById('tradeSelector');
  var tradeId = sel ? sel.value : '';
  var badge = document.getElementById('tradeCustomBadge');
  var opt = sel.options[sel.selectedIndex];
  if (badge) badge.style.display = (opt && opt.dataset.customized) ? '' : 'none';

  var form = document.querySelector('#pane-trade_validation .cert-designer-form');
  if (form) form.querySelector('.field-trade-id').value = tradeId;

  loadCategoryTemplate('trade_validation', tradeId);
}

function loadCategoryTemplate(category, tradeId) {
  var pane = document.getElementById('pane-' + category);
  if (!pane) return;
  var form = pane.querySelector('.cert-designer-form');
  tradeId = tradeId || '';

  var url = '/api/certificate_templates?action=get&category=' + category;
  if (tradeId) url += '&trade_id=' + encodeURIComponent(tradeId);

  fetch(url)
    .then(function(r) { return r.json(); })
    .then(function(res) {
      if (!res.success) return;
      var d = res.data;

      form.querySelector('.field-trade-id').value = tradeId;
      form.querySelector('.field-org-name').value = d.org_name || '';
      form.querySelector('.field-govt-text').value = d.govt_text || '';
      form.querySelector('.field-reg-text').value = d.reg_text || '';
      form.querySelector('.field-iso-text').value = d.iso_text || '';
      form.querySelector('.field-title-text').value = d.title_text || '';
      form.querySelector('.field-subtitle-text').value = d.subtitle_text || '';
      form.querySelector('.field-body-template').value = d.body_template || '';
      form.querySelector('.field-border-color').value = d.border_color || '#c8a951';
      form.querySelector('.field-title-color').value = d.title_color || '#1a237e';
      form.querySelector('.field-name-color').value = d.name_color || '#c62828';
      form.querySelector('.field-sig1-name').value = d.signatory_1_name || '';
      form.querySelector('.field-sig1-title').value = d.signatory_1_title || '';
      form.querySelector('.field-sig2-name').value = d.signatory_2_name || '';
      form.querySelector('.field-sig2-title').value = d.signatory_2_title || '';
      form.querySelector('.field-footer-address').value = d.footer_address || '';
      form.querySelector('.field-footer-website').value = d.footer_website || '';

      form.querySelector('.field-show-father').checked = d.show_father_name === '1';
      form.querySelector('.field-show-regno').checked = d.show_registration_no === '1';
      form.querySelector('.field-show-duration').checked = d.show_duration === '1';
      form.querySelector('.field-show-validity').checked = d.show_validity === '1';
      form.querySelector('.field-show-issuedate').checked = d.show_issue_date === '1';
      form.querySelector('.field-show-qr').checked = d.show_qr_code === '1';
      form.querySelector('.field-show-certno').checked = d.show_cert_number === '1';
      form.querySelector('.field-show-govttext').checked = d.show_govt_text === '1';
      form.querySelector('.field-show-isotext').checked = d.show_iso_text === '1';

      var fsOrg = form.querySelector('[name="font_size_org"]');
      var fsTitle = form.querySelector('[name="font_size_title"]');
      var fsSubtitle = form.querySelector('[name="font_size_subtitle"]');
      var fsBody = form.querySelector('[name="font_size_body"]');
      var fsName = form.querySelector('[name="font_size_name"]');
      if (fsOrg) fsOrg.value = d.font_size_org || '';
      if (fsTitle) fsTitle.value = d.font_size_title || '';
      if (fsSubtitle) fsSubtitle.value = d.font_size_subtitle || '';
      if (fsBody) fsBody.value = d.font_size_body || '';
      if (fsName) fsName.value = d.font_size_name || '';

      form.querySelector('.existing-logo-url').value = d.logo_url || '';
      form.querySelector('.existing-sig-url').value = d.signature_url || '';
      form.querySelector('.existing-bg-url').value = d.background_url || '';

      updateImageZone(form, 'logo', d.logo_url);
      updateImageZone(form, 'sig', d.signature_url);
      updateImageZone(form, 'bg', d.background_url);

      updateLivePreview(category);
    });
}

function updateImageZone(form, type, url) {
  var zoneClass = type === 'logo' ? '.logo-zone' : (type === 'sig' ? '.sig-zone' : '.bg-zone');
  var zone = form.querySelector(zoneClass);
  if (!zone) return;

  var fileInput = zone.querySelector('input[type="file"]');
  var inputHTML = fileInput.outerHTML;

  if (url) {
    zone.innerHTML = '<div class="uploaded-img-box"><img src="' + url + '" alt="" class="uploaded-img">' +
      '<div class="uploaded-img-actions"><button type="button" class="btn btn-sm btn-danger btn-clear-img" data-type="' + type + '" style="padding:1px 5px;font-size:0.65rem;"><i class="fas fa-times"></i></button></div></div>' + inputHTML;
  } else {
    var icons = { logo: 'fa-cloud-upload-alt', sig: 'fa-pen-fancy', bg: 'fa-image' };
    var labels = { logo: 'Upload logo', sig: 'Upload signature', bg: 'Upload background' };
    zone.innerHTML = '<div class="upload-placeholder"><i class="fas ' + icons[type] + ' text-muted"></i><span class="text-muted small">' + labels[type] + '</span></div>' + inputHTML;
  }
  bindZoneEvents(zone);
}

function bindZoneEvents(zone) {
  zone.addEventListener('click', function(e) {
    if (e.target.closest('button')) return;
    var input = zone.querySelector('input[type="file"]');
    if (input) input.click();
  });
  var clearBtn = zone.querySelector('.btn-clear-img');
  if (clearBtn) {
    clearBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      var type = this.dataset.type;
      var form = this.closest('.cert-designer-form');
      var hiddenField = type === 'logo' ? '.existing-logo-url' : (type === 'sig' ? '.existing-sig-url' : '.existing-bg-url');
      form.querySelector(hiddenField).value = '';
      updateImageZone(form, type, '');
    });
  }
}

document.querySelectorAll('.img-upload-zone').forEach(function(zone) {
  bindZoneEvents(zone);
  var fileInput = zone.querySelector('input[type="file"]');
  if (fileInput) {
    fileInput.addEventListener('change', function() {
      if (!this.files[0]) return;
      var form = this.closest('.cert-designer-form');
      var cat = form.dataset.category;
      var reader = new FileReader();
      var input = this;
      reader.onload = function(e) {
        var zone = input.closest('.img-upload-zone');
        var type = input.name === 'logo' ? 'logo' : (input.name === 'signature' ? 'sig' : 'bg');
        zone.innerHTML = '<div class="uploaded-img-box"><img src="' + e.target.result + '" alt="" class="uploaded-img">' +
          '<div class="uploaded-img-actions"><button type="button" class="btn btn-sm btn-danger btn-clear-img" data-type="' + type + '" style="padding:1px 5px;font-size:0.65rem;"><i class="fas fa-times"></i></button></div></div>' + input.outerHTML;
        var newInput = zone.querySelector('input[type="file"]');
        newInput.files = input.files;
        bindZoneEvents(zone);
        newInput.addEventListener('change', arguments.callee);

        var previewPane = document.getElementById('pane-' + cat);
        if (type === 'logo') {
          var logoImg = previewPane.querySelector('.preview-logo-img');
          var logoIcon = previewPane.querySelector('.preview-logo-icon');
          if (logoImg) { logoImg.src = e.target.result; logoImg.style.display = ''; }
          if (logoIcon) logoIcon.style.display = 'none';
        } else if (type === 'sig') {
          previewPane.querySelectorAll('.preview-sig1-img, .preview-sig2-img').forEach(function(img) {
            img.src = e.target.result; img.style.display = '';
          });
        }
      };
      reader.readAsDataURL(this.files[0]);
    });
  }
});

document.querySelectorAll('.cert-designer-form input:not([type="file"]):not([type="hidden"]):not([type="checkbox"]), .cert-designer-form textarea, .cert-designer-form select').forEach(function(input) {
  input.addEventListener('input', function() {
    var form = this.closest('.cert-designer-form');
    updateLivePreview(form.dataset.category);
  });
  input.addEventListener('change', function() {
    var form = this.closest('.cert-designer-form');
    updateLivePreview(form.dataset.category);
  });
});

document.querySelectorAll('.cert-designer-form input[type="checkbox"]').forEach(function(cb) {
  cb.addEventListener('change', function() {
    var form = this.closest('.cert-designer-form');
    updateLivePreview(form.dataset.category);
  });
});

function updateLivePreview(category) {
  var pane = document.getElementById('pane-' + category);
  if (!pane) return;
  var form = pane.querySelector('.cert-designer-form');

  var orgName = form.querySelector('.field-org-name').value || 'SafeCore Academy';
  var govtText = form.querySelector('.field-govt-text').value;
  var regText = form.querySelector('.field-reg-text').value;
  var isoText = form.querySelector('.field-iso-text').value;
  var titleText = form.querySelector('.field-title-text').value || 'CERTIFICATE';
  var subtitleText = form.querySelector('.field-subtitle-text').value;
  var bodyTemplate = form.querySelector('.field-body-template').value;
  var borderColor = form.querySelector('.field-border-color').value;
  var titleColor = form.querySelector('.field-title-color').value;
  var nameColor = form.querySelector('.field-name-color').value;
  var sig1Name = form.querySelector('.field-sig1-name').value;
  var sig1Title = form.querySelector('.field-sig1-title').value || 'Director';
  var sig2Name = form.querySelector('.field-sig2-name').value;
  var sig2Title = form.querySelector('.field-sig2-title').value || 'Authorized Signatory';
  var footerAddr = form.querySelector('.field-footer-address').value;
  var footerWeb = form.querySelector('.field-footer-website').value;

  var showFather = form.querySelector('.field-show-father').checked;
  var showRegNo = form.querySelector('.field-show-regno').checked;
  var showDuration = form.querySelector('.field-show-duration').checked;
  var showValidity = form.querySelector('.field-show-validity').checked;
  var showIssueDate = form.querySelector('.field-show-issuedate').checked;
  var showQR = form.querySelector('.field-show-qr').checked;
  var showCertNo = form.querySelector('.field-show-certno').checked;
  var showGovt = form.querySelector('.field-show-govttext').checked;
  var showISO = form.querySelector('.field-show-isotext').checked;

  var fsOrg = form.querySelector('[name="font_size_org"]').value;
  var fsTitle = form.querySelector('[name="font_size_title"]').value;
  var fsSubtitle = form.querySelector('[name="font_size_subtitle"]').value;
  var fsBody = form.querySelector('[name="font_size_body"]').value;

  var orgEl = pane.querySelector('.preview-org-name');
  orgEl.textContent = orgName;
  orgEl.style.fontSize = fsOrg ? fsOrg + 'px' : '';

  pane.querySelector('.preview-govt-text').textContent = govtText;
  pane.querySelector('.preview-govt-text').style.display = showGovt ? '' : 'none';
  pane.querySelector('.preview-reg-text').textContent = regText;
  pane.querySelector('.preview-reg-text').style.display = showGovt ? '' : 'none';
  pane.querySelector('.preview-iso-text').textContent = isoText;
  pane.querySelector('.preview-iso-text').style.display = showISO ? '' : 'none';

  var certNoWrap = pane.querySelector('.preview-certno-wrap');
  if (certNoWrap) certNoWrap.style.display = showCertNo ? '' : 'none';

  var titleEl = pane.querySelector('.preview-title-text');
  titleEl.textContent = titleText;
  titleEl.style.color = titleColor;
  titleEl.style.fontSize = fsTitle ? fsTitle + 'px' : '';

  var subtitleEl = pane.querySelector('.preview-subtitle-text');
  subtitleEl.textContent = subtitleText;
  subtitleEl.style.display = subtitleText ? '' : 'none';
  subtitleEl.style.fontSize = fsSubtitle ? fsSubtitle + 'px' : '';

  var bodyHtml = renderBodyTemplate(bodyTemplate, showFather, showRegNo);
  var bodyEl = pane.querySelector('.preview-body-text');
  bodyEl.innerHTML = bodyHtml;
  bodyEl.style.fontSize = fsBody ? fsBody + 'px' : '';

  var durationEl = pane.querySelector('.preview-duration-text');
  if (durationEl) durationEl.style.display = showDuration ? '' : 'none';

  var infoGrid = pane.querySelector('.preview-info-grid');
  if (infoGrid) {
    infoGrid.style.display = (showIssueDate || showValidity) ? '' : 'none';
    var issueDateItem = pane.querySelector('.preview-issue-date-item');
    if (issueDateItem) issueDateItem.style.display = showIssueDate ? '' : 'none';
    var validItem = pane.querySelector('.preview-valid-until-item');
    if (validItem) validItem.style.display = showValidity ? '' : 'none';
  }

  var qrWrap = pane.querySelector('.preview-qr-wrap');
  if (qrWrap) qrWrap.style.display = showQR ? '' : 'none';

  var frame = pane.querySelector('.cert-frame');
  if (frame) {
    frame.style.setProperty('--cert-border', borderColor);
    frame.style.setProperty('--cert-title', titleColor);
    frame.style.setProperty('--cert-name', nameColor);
  }

  pane.querySelector('.preview-sig1-name').textContent = sig1Name;
  pane.querySelector('.preview-sig1-title').textContent = sig1Title;
  pane.querySelector('.preview-sig2-name').textContent = sig2Name;
  pane.querySelector('.preview-sig2-title').textContent = sig2Title;
  pane.querySelector('.preview-footer-address').textContent = footerAddr;
  pane.querySelector('.preview-footer-website').textContent = footerWeb;

  scalePreview(category);
}

function renderBodyTemplate(template, showFather, showRegNo) {
  if (!template) return 'This is to certify that <strong>Mr./Ms. John Doe</strong> has successfully completed the course <strong>\'Industrial Safety Management\'</strong>.';

  var text = template;
  text = text.replace(/\{student_name\}/g, '<strong>Mr./Ms. John Doe</strong>');
  text = text.replace(/\{course_title\}/g, '<strong>\'Industrial Safety Management\'</strong>');
  text = text.replace(/\{cert_number\}/g, '<strong>SC-2026-00001</strong>');
  text = text.replace(/\{issued_date\}/g, '<strong>' + new Date().toLocaleDateString('en-GB', {day:'2-digit',month:'short',year:'numeric'}) + '</strong>');
  text = text.replace(/\{duration\}/g, '<strong>6 Months</strong>');

  if (showFather) {
    text = text.replace(/\{father_name\}/g, '<strong>Mr./Ms. Ram Kumar</strong>');
  } else {
    text = text.replace(/\s*son\/daughter of\s*\{father_name\}\s*/g, ' ');
    text = text.replace(/\{father_name\}/g, '');
  }

  if (showRegNo) {
    text = text.replace(/\{registration_no\}/g, '<strong>REG-2026-001</strong>');
  } else {
    text = text.replace(/\s*Bearing Registration No\.\s*\{registration_no\}\s*/g, ' ');
    text = text.replace(/\{registration_no\}/g, '');
  }

  return text;
}

function insertPlaceholder(badge, placeholder) {
  var form = badge.closest('.cert-designer-form');
  var textarea = form.querySelector('.field-body-template');
  var start = textarea.selectionStart;
  var end = textarea.selectionEnd;
  var val = textarea.value;
  textarea.value = val.substring(0, start) + placeholder + val.substring(end);
  textarea.selectionStart = textarea.selectionEnd = start + placeholder.length;
  textarea.focus();
  updateLivePreview(form.dataset.category);
}

function scalePreview(category) {
  var pane = document.getElementById('pane-' + category);
  if (!pane) return;
  var wrap = pane.querySelector('.cert-preview-wrap');
  var certEl = pane.querySelector('.cert-a4');
  if (!wrap || !certEl) return;
  var container = wrap.parentElement;
  var cw = container.clientWidth - 8;
  var pw = certEl.scrollWidth || 1122;
  var scale = cw / pw;
  if (scale > 1) scale = 1;
  wrap.style.transform = 'scale(' + scale + ')';
  wrap.style.width = pw + 'px';
  var h = (certEl.scrollHeight || 793) * scale + 10;
  container.style.height = h + 'px';
}

document.querySelectorAll('.cert-designer-form').forEach(function(form) {
  form.addEventListener('submit', function(e) {
    e.preventDefault();
    var btn = this.querySelector('[type="submit"]');
    var origHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving...';

    var formData = new FormData(this);

    fetch('/api/certificate_templates', {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrfToken },
      body: formData
    }).then(function(r) { return r.json(); }).then(function(d) {
      btn.disabled = false;
      btn.innerHTML = origHTML;
      if (d.success) {
        if (typeof toastr !== 'undefined') toastr.success(d.message || 'Template saved!');
      } else {
        if (typeof toastr !== 'undefined') toastr.error(d.message || 'Failed to save');
      }
    }).catch(function() {
      btn.disabled = false;
      btn.innerHTML = origHTML;
      if (typeof toastr !== 'undefined') toastr.error('Error saving template');
    });
  });
});

document.querySelectorAll('.btn-reset-template').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var cat = this.dataset.category;
    var form = this.closest('.cert-designer-form');
    var tradeId = form ? form.querySelector('.field-trade-id').value : '';

    Swal.fire({
      title: 'Reset Template?',
      text: 'This will reset the template to default values.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc3545',
      confirmButtonText: 'Yes, reset it'
    }).then(function(r) {
      if (r.isConfirmed) {
        var payload = { action: 'reset', category: cat, csrf_token: csrfToken };
        if (tradeId) payload.trade_id = tradeId;
        fetch('/api/certificate_templates', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
          body: JSON.stringify(payload)
        }).then(function(r) { return r.json(); }).then(function(d) {
          if (d.success) {
            toastr.success('Template reset to defaults');
            loadCategoryTemplate(cat, tradeId);
          } else {
            toastr.error(d.message || 'Error');
          }
        });
      }
    });
  });
});

document.addEventListener('DOMContentLoaded', function() {
  loadCategoryTemplate('academic', '');
  setTimeout(function() { scalePreview('academic'); }, 200);
});
window.addEventListener('resize', function() {
  var activeTab = document.querySelector('#categoryTabs .nav-link.active');
  if (activeTab) scalePreview(activeTab.dataset.category);
});
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
