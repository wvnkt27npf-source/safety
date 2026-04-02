<?php
$showMarksheet = $catInfo['has_marksheet'] ?? false;
$showDuration = $tplShowDuration || ($catInfo['show_duration'] ?? false);
$courseDurationVal = $courseDuration ?? ($course['duration'] ?? '');
$useCustomBody = !empty($tplBodyTemplate) && isset($renderedBody);
$orgStyle = !empty($tplFontSizeOrg) ? ' style="font-size:' . (int)$tplFontSizeOrg . 'px"' : '';
$titleStyle = !empty($tplFontSizeTitle) ? ' style="font-size:' . (int)$tplFontSizeTitle . 'px"' : '';
$subtitleStyle = !empty($tplFontSizeSubtitle) ? ' style="font-size:' . (int)$tplFontSizeSubtitle . 'px"' : '';
$bodyStyle = !empty($tplFontSizeBody) ? ' style="font-size:' . (int)$tplFontSizeBody . 'px"' : '';
?>
<div class="certificate-wrapper no-print-hide" id="certificateWrapper">
  <div class="cert-a4 cert-category-academic" id="certificateContent">

    <div class="cert-frame" style="--cert-border:<?php echo sanitize($borderColor); ?>;--cert-title:<?php echo sanitize($titleColor); ?>;--cert-name:<?php echo sanitize($nameColor); ?>;">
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
            <div class="cert-ref-logo-icon"><i class="fas fa-graduation-cap"></i></div>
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

        <div class="cert-ref-title"<?php echo $titleStyle; ?>><?php echo sanitize($headerText); ?></div>
        <?php if (!empty($subtitleText)): ?>
          <div class="cert-ref-subtitle"<?php echo $subtitleStyle; ?>><?php echo sanitize($subtitleText); ?></div>
        <?php endif; ?>

        <div class="cert-ref-sep"></div>

        <div class="cert-ref-body">
          <?php if ($useCustomBody): ?>
            <p class="cert-ref-bodytext"<?php echo $bodyStyle; ?>><?php echo $renderedBody; ?></p>
          <?php else: ?>
            <p class="cert-ref-bodytext"<?php echo $bodyStyle; ?>>
              This is to certify that <strong>Mr./Ms. <?php echo sanitize($studentName); ?></strong>
              <?php if ($tplShowFather && !empty($fatherName)): ?>
                son/daughter of <strong>Mr./Ms. <?php echo sanitize($fatherName); ?></strong>
              <?php endif; ?>
              <?php if ($tplShowRegNo && !empty($registrationNumber)): ?>
                Bearing Registration No. <strong><?php echo sanitize($registrationNumber); ?></strong>
              <?php endif; ?>
              Has successfully completed the course and passed the final examination<?php
              if ($showMarksheet) {
                  $allExamResults = [];
                  if (isset($db) && !empty($certificate['user_id'])) {
                      $allER = $db->where('exam_results', 'user_id', $certificate['user_id']);
                      foreach ($allER as $er) {
                          $ex = $db->getById('exams', $er['exam_id'] ?? '');
                          if ($ex && ($ex['course_id'] ?? '') === ($certificate['course_id'] ?? '')) {
                              $allExamResults[] = $er;
                          }
                      }
                  }
                  if (!empty($allExamResults)) {
                      $tMax = 0; $tObt = 0;
                      foreach ($allExamResults as $er) {
                          $tMax += (int)($er['total_marks'] ?? 100);
                          $tObt += (int)($er['score'] ?? 0);
                      }
                      $pct = $tMax > 0 ? round(($tObt / $tMax) * 100, 1) : 0;
                      $cls = $pct >= 75 ? 'First Class with Distinction' : ($pct >= 60 ? 'First Class' : ($pct >= 50 ? 'Second Class' : ($pct >= 40 ? 'Third Class' : '')));
                      if ($cls) { echo ' with <strong>' . sanitize($cls) . '</strong>'; }
                  }
              }
              ?>.
              He / She has been awarded the degree of
              &lsquo;<strong><?php echo sanitize($courseTitle); ?></strong>&rsquo;
            </p>
          <?php endif; ?>
          <?php if ($showDuration && !empty($courseDurationVal)): ?>
            <p class="cert-ref-duration">Duration: <?php echo sanitize($courseDurationVal); ?></p>
          <?php endif; ?>
        </div>

        <?php if ($tplShowIssueDate || ($tplShowValidity && !empty($validUntilFormatted))): ?>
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
        </div>
        <?php endif; ?>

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
  </div>
</div>

<?php if ($showMarksheet):
  $examResults = [];
  if (isset($db) && !empty($certificate['user_id'])) {
      $allResults = $db->where('exam_results', 'user_id', $certificate['user_id']);
      foreach ($allResults as $er) {
          $exam = $db->getById('exams', $er['exam_id'] ?? '');
          if ($exam && ($exam['course_id'] ?? '') === ($certificate['course_id'] ?? '')) {
              $examResults[] = [
                  'title' => $exam['title'] ?? 'Exam',
                  'total' => $er['total_marks'] ?? 100,
                  'obtained' => $er['score'] ?? 0,
              ];
          }
      }
  }
  $mapped = [];
  $headCycle = ['TH', 'OR', 'TW', 'SW'];
  foreach ($examResults as $i => $er) {
      $mapped[] = [
          'title' => $er['title'],
          'head' => $headCycle[$i % 4],
          'max' => (int)$er['total'],
          'min' => (int)round((int)$er['total'] * 0.4),
          'obtained' => is_numeric($er['obtained']) ? (int)$er['obtained'] : 0,
      ];
  }
  $examResults = $mapped;
  $totalMax = 0; $totalObtained = 0;
  foreach ($examResults as $er) {
      $totalMax += (int)$er['max'];
      $totalObtained += (int)$er['obtained'];
  }
  $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;
  $classResult = $percentage >= 75 ? 'FIRST CLASS WITH DISTINCTION' : ($percentage >= 60 ? 'FIRST CLASS' : ($percentage >= 50 ? 'SECOND CLASS' : ($percentage >= 40 ? 'PASS CLASS' : 'FAIL')));
  $issuedDateMs = $certificate['issued_at'] ?? date('Y-m-d');
  $msDate = formatDate($issuedDateMs, 'd/m/Y');
?>
<div class="certificate-wrapper no-print-hide mt-4" id="marksheetWrapper">
  <div class="cert-a4 cert-marksheet" id="marksheetContent">
    <div class="ms-outer-border" style="--ms-accent:<?php echo sanitize($borderColor); ?>;--ms-title:<?php echo sanitize($titleColor); ?>;">
      <div class="ms-inner-border">

        <div class="ms-header">
          <div class="ms-header-logo">
            <?php if (!empty($logoUrl)): ?>
              <img src="<?php echo sanitize($logoUrl); ?>" alt="Logo" class="ms-logo-img">
            <?php else: ?>
              <div class="ms-logo-placeholder"><i class="fas fa-graduation-cap"></i></div>
            <?php endif; ?>
          </div>
          <div class="ms-header-center">
            <div class="ms-org-name"><?php echo sanitize($siteName); ?></div>
            <div class="ms-org-sub"><?php echo sanitize($tplGovtText); ?></div>
            <div class="ms-org-sub"><?php echo sanitize($tplRegText); ?></div>
            <div class="ms-org-sub"><?php echo sanitize($tplIsoText); ?></div>
            <div class="ms-stmt-title">STATEMENT OF MARKS</div>
          </div>
          <div class="ms-header-certno">
            <span class="ms-certno-val"><?php echo sanitize($certNumber); ?></span>
          </div>
        </div>

        <div class="ms-student-info">
          <div class="ms-info-line">
            <span class="ms-info-field"><span class="ms-info-lbl">MR. / MS.</span> <span class="ms-info-val ms-info-underline"><?php echo sanitize($studentName); ?></span></span>
          </div>
          <div class="ms-info-line ms-info-line-multi">
            <span class="ms-info-field"><span class="ms-info-lbl">ENROLLMENT NO.</span> <span class="ms-info-val ms-info-underline"><?php echo sanitize($registrationNumber ?: $certNumber); ?></span></span>
            <span class="ms-info-field"><span class="ms-info-lbl">EXAMINATION</span> <span class="ms-info-val ms-info-underline"><?php echo sanitize($issuedDate); ?></span></span>
            <span class="ms-info-field"><span class="ms-info-lbl">SEAT NO.</span> <span class="ms-info-val ms-info-underline"><?php echo sanitize($certNumber); ?></span></span>
            <span class="ms-info-field"><span class="ms-info-lbl">FINAL YEAR</span></span>
          </div>
          <div class="ms-info-line">
            <span class="ms-info-field"><span class="ms-info-lbl">COURSE</span> <span class="ms-info-val ms-info-underline ms-course-val"><?php echo sanitize($courseTitle); ?></span></span>
          </div>
        </div>

        <div class="ms-marks-section">
          <table class="ms-marks-table">
            <thead>
              <tr>
                <th class="ms-th-subject">TITLE OF SUBJECTS</th>
                <th class="ms-th-head">SUBJECT<br>HEAD</th>
                <th class="ms-th-num">MAX.<br>MARKS</th>
                <th class="ms-th-num">MIN.<br>MARKS</th>
                <th class="ms-th-num">MARKS<br>OBTAINED</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($examResults)): ?>
              <tr>
                <td colspan="5" class="ms-td-empty">No examination data available</td>
              </tr>
              <?php else: ?>
                <?php foreach ($examResults as $er): ?>
              <tr>
                <td class="ms-td-subject"><?php echo sanitize($er['title']); ?></td>
                <td class="ms-td-center"><?php echo $er['head']; ?></td>
                <td class="ms-td-center"><?php echo str_pad($er['max'], 3, '0', STR_PAD_LEFT); ?></td>
                <td class="ms-td-center"><?php echo str_pad($er['min'], 3, '0', STR_PAD_LEFT); ?></td>
                <td class="ms-td-center"><?php echo str_pad($er['obtained'], 3, '0', STR_PAD_LEFT); ?></td>
              </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if (!empty($examResults)): ?>
        <div class="ms-totals-section">
          <div class="ms-totals-left">
            <div class="ms-date-line">Date : <?php echo $msDate; ?></div>
            <div class="ms-ref-line">Ref No. : <?php echo sanitize($certNumber); ?></div>
          </div>
          <div class="ms-totals-right">
            <table class="ms-totals-table">
              <thead>
                <tr>
                  <th>TOTAL<br>MAX. MARKS</th>
                  <th>RESULT<br>WITH %</th>
                  <th>TOTAL MARKS<br>OBTAINED</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><?php echo $totalMax; ?></td>
                  <td><?php echo $percentage; ?>%</td>
                  <td><?php echo $totalObtained; ?></td>
                </tr>
              </tbody>
            </table>
            <div class="ms-class-result"><?php echo $classResult; ?></div>
          </div>
        </div>
        <?php endif; ?>

        <div class="ms-signature-section">
          <div class="ms-sign-left">
            <?php if (!empty($signatureUrl)): ?>
              <img src="<?php echo sanitize($signatureUrl); ?>" alt="" class="ms-sign-img">
            <?php endif; ?>
            <div class="ms-sign-line"></div>
            <div class="ms-sign-name"><?php echo sanitize($sig1Name ?: 'Examiner'); ?></div>
            <div class="ms-sign-designation"><?php echo sanitize($sig1Title); ?></div>
          </div>
          <div class="ms-sign-right">
            <?php if (!empty($signatureUrl)): ?>
              <img src="<?php echo sanitize($signatureUrl); ?>" alt="" class="ms-sign-img">
            <?php endif; ?>
            <div class="ms-sign-line"></div>
            <div class="ms-sign-name"><?php echo sanitize($sig2Name ?: 'Director'); ?></div>
            <div class="ms-sign-designation"><?php echo sanitize($siteName); ?></div>
          </div>
        </div>

        <div class="ms-instructions">
          <div class="ms-instructions-title">INSTRUCTIONS</div>
          <div class="ms-instructions-body">
            <div class="ms-instr-col">
              <p>1. Report any discrepancy in this certificate to the head of Institution.</p>
              <p>2. This certificate of marks is issued as per prevailing rules and regulations at the time of this Exam.</p>
              <p>3. Eligibility for further studies is based on total number of passed subjects.</p>
            </div>
            <div class="ms-instr-col">
              <p>4. Candidate is eligible for advanced certification only if he/she has fully passed in all subjects.</p>
              <p>5. The result is subject to verification by the issuing authority.</p>
            </div>
          </div>
        </div>

        <div class="ms-abbreviations">
          <div class="ms-abbr-title">ABBREVIATION DETAILS</div>
          <div class="ms-abbr-grid">
            <div class="ms-abbr-col">
              <div class="ms-abbr-item"><span class="ms-abbr-code">TH</span> Theory</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">TM</span> Theory Test Marks</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">PR</span> Practical</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">PM</span> Practical Test Marks</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">AG</span> Aggregate</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">AP</span> Additional Practical</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">OR</span> Oral</div>
            </div>
            <div class="ms-abbr-col">
              <div class="ms-abbr-item"><span class="ms-abbr-code">TW</span> Term Work</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">PJ</span> Project Work</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">SW</span> Sessional</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">IT</span> Industrial Training</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">@</span> Condoned Marks</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">#</span> Carry Forward Marks</div>
            </div>
            <div class="ms-abbr-col">
              <div class="ms-abbr-item"><span class="ms-abbr-code">AB</span> Absent</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">EX</span> Exemption</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">OPT</span> Optional</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">LSP</span> Lower Semester Pending</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">PLY</span> Pending Lower Year</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">WFLS</span> Result Withheld Due to Pending Lower Semester</div>
            </div>
            <div class="ms-abbr-col">
              <div class="ms-abbr-item"><span class="ms-abbr-code">%</span> Percentage of Marks</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">WFLY</span> Result Withheld Due to Pending Lower Year</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">CON</span> Condoned</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">F.T.</span> Failure But Allowed to keep Term</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">A.T.K.T.</span> Allowed to Keep Term</div>
              <div class="ms-abbr-item"><span class="ms-abbr-code">DIST.</span> Distinction</div>
            </div>
          </div>
          <div class="ms-abbr-website"><?php echo sanitize($tplFooterWebsite); ?></div>
        </div>

      </div>
    </div>
  </div>
</div>
<?php endif; ?>
