<?php
/**
 * Certificate Render Dispatcher
 * Determines the certificate category and includes the appropriate template.
 * Loads per-category template overrides from certificate_templates CSV.
 * Supports per-trade templates for trade_validation category.
 */

$certCategoryType = $certCategory ?? 'elearning';

if (!empty($course)) {
    $catInfo = getCertificateCategory($course, $db ?? null);
    if (empty($certCategory)) {
        $certCategoryType = $catInfo['type'] ?? 'elearning';
    }
} else {
    $catInfo = ['type' => $certCategoryType];
}

$siteName = $lang->get('site_name');
$validText = $isValid ? ($lang->get('certificates.valid') ?? 'Valid') : ($lang->get('certificates.invalid') ?? 'Invalid');

$fatherName = $fatherName ?? '';
$registrationNumber = $registrationNumber ?? '';

$validUntilFormatted = '';
if (!empty($validUntil)) {
    $validUntilFormatted = formatDate($validUntil, 'd M Y');
}
$validityLabel = '';
if (!empty($validityYears) && (int)$validityYears > 0) {
    $validityLabel = $validityYears . ' Year' . ((int)$validityYears > 1 ? 's' : '');
}

$categoryDefaults = [
    'academic' => [
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF ACHIEVEMENT',
        'subtitle_text' => '',
        'body_template' => 'This is to certify that {student_name} has successfully completed the course and passed the final examination. He / She has been awarded the degree of \'{course_title}\'',
        'footer_address' => 'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
        'footer_website' => 'www.safecoresafetyacademy.com',
        'show_father_name' => '1',
        'show_registration_no' => '1',
        'show_duration' => '1',
        'show_validity' => '',
        'show_issue_date' => '1',
        'show_qr_code' => '1',
        'show_cert_number' => '1',
        'show_govt_text' => '1',
        'show_iso_text' => '1',
    ],
    'competency_building' => [
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF COMPETENCY',
        'subtitle_text' => 'Competency Building Training',
        'body_template' => 'This is to certify that {student_name} has successfully completed the competency building training and has been assessed competent as \'{course_title}\' as per the standards prescribed for Competency Building Training.',
        'footer_address' => 'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
        'footer_website' => 'www.safecoresafetyacademy.com',
        'show_father_name' => '',
        'show_registration_no' => '',
        'show_duration' => '',
        'show_validity' => '1',
        'show_issue_date' => '1',
        'show_qr_code' => '1',
        'show_cert_number' => '1',
        'show_govt_text' => '1',
        'show_iso_text' => '1',
    ],
    'trade_validation' => [
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF COMPETENCY',
        'subtitle_text' => 'Trade Validation',
        'body_template' => 'This is to certify that {student_name} has been assessed and found competent as \'{course_title}\' as per the standards prescribed for Trade Validation.',
        'footer_address' => 'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
        'footer_website' => 'www.safecoresafetyacademy.com',
        'show_father_name' => '',
        'show_registration_no' => '',
        'show_duration' => '',
        'show_validity' => '1',
        'show_issue_date' => '1',
        'show_qr_code' => '1',
        'show_cert_number' => '1',
        'show_govt_text' => '1',
        'show_iso_text' => '1',
    ],
    'elearning' => [
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF COMPLETION',
        'subtitle_text' => '',
        'body_template' => 'This is to certify that {student_name} Has successfully completed, the course \'{course_title}\' On {issued_date}.',
        'footer_address' => 'Mohanpur, Chauhan Tola, Padri Bazar, Gorakhpur- 273014, Uttar Pradesh',
        'footer_website' => 'www.safecoresafetyacademy.com',
        'show_father_name' => '',
        'show_registration_no' => '',
        'show_duration' => '',
        'show_validity' => '',
        'show_issue_date' => '1',
        'show_qr_code' => '1',
        'show_cert_number' => '1',
        'show_govt_text' => '1',
        'show_iso_text' => '1',
    ],
];

$catDefault = $categoryDefaults[$certCategoryType] ?? $categoryDefaults['elearning'];

$catTemplate = null;
$tradeTemplate = null;
if (isset($db)) {
    $allCatTemplates = $db->getAll('certificate_templates');

    foreach ($allCatTemplates as $_ct) {
        if (($_ct['category'] ?? '') === $certCategoryType) {
            $tTrade = $_ct['trade_id'] ?? '';
            if (empty($tTrade)) {
                $catTemplate = $_ct;
            }
        }
    }

    if ($certCategoryType === 'trade_validation' && !empty($catInfo['trade_category'])) {
        $tradeCatName = $catInfo['trade_category'];
        foreach ($allCatTemplates as $_ct) {
            if (($_ct['category'] ?? '') === 'trade_validation' && ($_ct['trade_id'] ?? '') === $tradeCatName) {
                $tradeTemplate = $_ct;
                break;
            }
        }
    }
}

$effectiveTemplate = $tradeTemplate ?? $catTemplate;

if ($effectiveTemplate) {
    if (!empty($effectiveTemplate['org_name'])) $siteName = $effectiveTemplate['org_name'];
    if (!empty($effectiveTemplate['border_color'])) $borderColor = $effectiveTemplate['border_color'];
    if (!empty($effectiveTemplate['title_color'])) $titleColor = $effectiveTemplate['title_color'];
    if (!empty($effectiveTemplate['name_color'])) $nameColor = $effectiveTemplate['name_color'];
    if (!empty($effectiveTemplate['logo_url'])) $logoUrl = $effectiveTemplate['logo_url'];
    if (!empty($effectiveTemplate['signature_url'])) $signatureUrl = $effectiveTemplate['signature_url'];
    if (!empty($effectiveTemplate['background_url'])) $backgroundUrl = $effectiveTemplate['background_url'];
    if (!empty($effectiveTemplate['signatory_1_name'])) $sig1Name = $effectiveTemplate['signatory_1_name'];
    if (!empty($effectiveTemplate['signatory_1_title'])) $sig1Title = $effectiveTemplate['signatory_1_title'];
    if (!empty($effectiveTemplate['signatory_2_name'])) $sig2Name = $effectiveTemplate['signatory_2_name'];
    if (!empty($effectiveTemplate['signatory_2_title'])) $sig2Title = $effectiveTemplate['signatory_2_title'];
    if (!empty($effectiveTemplate['title_text'])) $headerText = $effectiveTemplate['title_text'];
    $subtitleText = $effectiveTemplate['subtitle_text'] ?? $catDefault['subtitle_text'];
} else {
    if (!empty($catDefault['title_text'])) $headerText = $catDefault['title_text'];
    $subtitleText = $catDefault['subtitle_text'];
}

$tplSource = $effectiveTemplate ?? $catDefault;
$tplGovtText = $tplSource['govt_text'] ?? $catDefault['govt_text'];
$tplRegText = $tplSource['reg_text'] ?? $catDefault['reg_text'];
$tplIsoText = $tplSource['iso_text'] ?? $catDefault['iso_text'];
$tplBodyTemplate = $tplSource['body_template'] ?? $catDefault['body_template'];
$tplFooterAddress = $tplSource['footer_address'] ?? $catDefault['footer_address'];
$tplFooterWebsite = $tplSource['footer_website'] ?? $catDefault['footer_website'];
$tplShowFather = ($tplSource['show_father_name'] ?? $catDefault['show_father_name']) === '1';
$tplShowRegNo = ($tplSource['show_registration_no'] ?? $catDefault['show_registration_no']) === '1';
$tplShowDuration = ($tplSource['show_duration'] ?? $catDefault['show_duration']) === '1';
$tplShowValidity = ($tplSource['show_validity'] ?? $catDefault['show_validity']) === '1';
$tplShowIssueDate = ($tplSource['show_issue_date'] ?? $catDefault['show_issue_date']) === '1';
$tplShowQR = ($tplSource['show_qr_code'] ?? $catDefault['show_qr_code'] ?? '1') === '1';
$tplShowCertNo = ($tplSource['show_cert_number'] ?? $catDefault['show_cert_number'] ?? '1') === '1';
$tplShowGovtText = ($tplSource['show_govt_text'] ?? $catDefault['show_govt_text'] ?? '1') === '1';
$tplShowIsoText = ($tplSource['show_iso_text'] ?? $catDefault['show_iso_text'] ?? '1') === '1';

$tplFontSizeOrg = $tplSource['font_size_org'] ?? '';
$tplFontSizeTitle = $tplSource['font_size_title'] ?? '';
$tplFontSizeSubtitle = $tplSource['font_size_subtitle'] ?? '';
$tplFontSizeBody = $tplSource['font_size_body'] ?? '';
$tplFontSizeName = $tplSource['font_size_name'] ?? '';

if (!empty($tplBodyTemplate)) {
    $courseDurationVal = $courseDuration ?? ($course['duration'] ?? '');
    $renderedBody = htmlspecialchars($tplBodyTemplate, ENT_QUOTES, 'UTF-8');
    $nameStyle = '';
    if (!empty($tplFontSizeName)) {
        $nameStyle = ' style="font-size:' . (int)$tplFontSizeName . 'px"';
    }
    $renderedBody = str_replace('{student_name}', '<strong' . $nameStyle . '>Mr./Ms. ' . sanitize($studentName) . '</strong>', $renderedBody);
    if ($tplShowFather && !empty($fatherName)) {
        $renderedBody = str_replace('{father_name}', '<strong>Mr./Ms. ' . sanitize($fatherName) . '</strong>', $renderedBody);
    } else {
        $renderedBody = preg_replace('/\s*son\/daughter of\s*\{father_name\}\s*/u', ' ', $renderedBody);
        $renderedBody = str_replace('{father_name}', '', $renderedBody);
    }
    if ($tplShowRegNo && !empty($registrationNumber)) {
        $renderedBody = str_replace('{registration_no}', '<strong>' . sanitize($registrationNumber) . '</strong>', $renderedBody);
    } else {
        $renderedBody = preg_replace('/\s*Bearing Registration No\.\s*\{registration_no\}\s*/u', ' ', $renderedBody);
        $renderedBody = str_replace('{registration_no}', '', $renderedBody);
    }
    $renderedBody = str_replace('{course_title}', '<strong>' . sanitize($courseTitle) . '</strong>', $renderedBody);
    $renderedBody = str_replace('{cert_number}', '<strong>' . sanitize($certNumber) . '</strong>', $renderedBody);
    $renderedBody = str_replace('{issued_date}', '<strong>' . sanitize($issuedDate) . '</strong>', $renderedBody);
    $renderedBody = str_replace('{duration}', '<strong>' . sanitize($courseDurationVal) . '</strong>', $renderedBody);
}

switch ($certCategoryType) {
    case 'academic':
        include BASE_PATH . '/views/partials/cert_academic.php';
        break;
    case 'competency_building':
        include BASE_PATH . '/views/partials/cert_competency.php';
        break;
    case 'trade_validation':
        include BASE_PATH . '/views/partials/cert_trade.php';
        break;
    case 'elearning':
    default:
        include BASE_PATH . '/views/partials/cert_elearning.php';
        break;
}
