<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

$validCategories = ['academic', 'competency_building', 'trade_validation', 'elearning'];

$defaultTemplates = [
    'academic' => [
        'org_name' => '',
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF ACHIEVEMENT',
        'subtitle_text' => '',
        'body_template' => 'This is to certify that {student_name} has successfully completed the course and passed the final examination. He / She has been awarded the degree of \'{course_title}\'',
        'border_color' => '',
        'title_color' => '',
        'name_color' => '',
        'logo_url' => '',
        'signature_url' => '',
        'background_url' => '',
        'signatory_1_name' => '',
        'signatory_1_title' => '',
        'signatory_2_name' => '',
        'signatory_2_title' => '',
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
        'font_size_org' => '',
        'font_size_title' => '',
        'font_size_subtitle' => '',
        'font_size_body' => '',
        'font_size_name' => '',
    ],
    'competency_building' => [
        'org_name' => '',
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF COMPETENCY',
        'subtitle_text' => 'Competency Building Training',
        'body_template' => 'This is to certify that {student_name} has successfully completed the competency building training and has been assessed competent as \'{course_title}\' as per the standards prescribed for Competency Building Training.',
        'border_color' => '',
        'title_color' => '',
        'name_color' => '',
        'logo_url' => '',
        'signature_url' => '',
        'background_url' => '',
        'signatory_1_name' => '',
        'signatory_1_title' => '',
        'signatory_2_name' => '',
        'signatory_2_title' => '',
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
        'font_size_org' => '',
        'font_size_title' => '',
        'font_size_subtitle' => '',
        'font_size_body' => '',
        'font_size_name' => '',
    ],
    'trade_validation' => [
        'org_name' => '',
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF COMPETENCY',
        'subtitle_text' => 'Trade Validation',
        'body_template' => 'This is to certify that {student_name} has been assessed and found competent as \'{course_title}\' as per the standards prescribed for Trade Validation.',
        'border_color' => '',
        'title_color' => '',
        'name_color' => '',
        'logo_url' => '',
        'signature_url' => '',
        'background_url' => '',
        'signatory_1_name' => '',
        'signatory_1_title' => '',
        'signatory_2_name' => '',
        'signatory_2_title' => '',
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
        'font_size_org' => '',
        'font_size_title' => '',
        'font_size_subtitle' => '',
        'font_size_body' => '',
        'font_size_name' => '',
    ],
    'elearning' => [
        'org_name' => '',
        'govt_text' => 'Registered under Govt. of India Ministry of Corporate affairs',
        'reg_text' => '(Reg. No – U85500UP2026PTC244653)',
        'iso_text' => 'An ISO 9001-2015 Certified Institute',
        'title_text' => 'CERTIFICATE OF COMPLETION',
        'subtitle_text' => '',
        'body_template' => 'This is to certify that {student_name} Has successfully completed, the course \'{course_title}\' On {issued_date}.',
        'border_color' => '',
        'title_color' => '',
        'name_color' => '',
        'logo_url' => '',
        'signature_url' => '',
        'background_url' => '',
        'signatory_1_name' => '',
        'signatory_1_title' => '',
        'signatory_2_name' => '',
        'signatory_2_title' => '',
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
        'font_size_org' => '',
        'font_size_title' => '',
        'font_size_subtitle' => '',
        'font_size_body' => '',
        'font_size_name' => '',
    ],
];

try {
    switch ($action) {
        case 'get':
            $category = sanitize($input['category'] ?? '');
            $tradeId = sanitize($input['trade_id'] ?? '');
            if (!in_array($category, $validCategories)) {
                echo json_encode(['success' => false, 'message' => 'Invalid category']);
                exit;
            }

            $allTemplates = $db->getAll('certificate_templates');
            $found = null;
            $baseCategoryTemplate = null;
            foreach ($allTemplates as $t) {
                if (($t['category'] ?? '') === $category) {
                    $tTrade = $t['trade_id'] ?? '';
                    if ($category === 'trade_validation' && !empty($tradeId)) {
                        if ($tTrade === $tradeId) {
                            $found = $t;
                        }
                        if (empty($tTrade)) {
                            $baseCategoryTemplate = $t;
                        }
                    } else {
                        if (empty($tTrade)) {
                            $found = $t;
                        }
                    }
                }
            }

            $globalSettings = $db->getAll('certificate_settings');
            $gs = !empty($globalSettings) ? $globalSettings[0] : [];

            if ($found) {
                $data = $found;
            } elseif ($baseCategoryTemplate && !empty($tradeId)) {
                $data = $baseCategoryTemplate;
                $data['id'] = '';
                $data['trade_id'] = $tradeId;
            } else {
                $data = $defaultTemplates[$category] ?? $defaultTemplates['elearning'];
                $data['category'] = $category;
                $data['trade_id'] = $tradeId;
                $data['id'] = '';
            }

            if (empty($data['org_name'])) $data['org_name'] = $gs['issuer_name'] ?? 'SafeCore Academy';
            if (empty($data['border_color'])) $data['border_color'] = $gs['border_color'] ?? '#c8a951';
            if (empty($data['title_color'])) $data['title_color'] = $gs['title_color'] ?? '#1a237e';
            if (empty($data['name_color'])) $data['name_color'] = $gs['name_color'] ?? '#c62828';
            if (empty($data['logo_url'])) $data['logo_url'] = $gs['logo_url'] ?? '';
            if (empty($data['signature_url'])) $data['signature_url'] = $gs['signature_url'] ?? '';
            if (empty($data['background_url'])) $data['background_url'] = $gs['background_url'] ?? '';
            if (empty($data['signatory_1_name'])) $data['signatory_1_name'] = $gs['signatory_1_name'] ?? '';
            if (empty($data['signatory_1_title'])) $data['signatory_1_title'] = $gs['signatory_1_title'] ?? 'Director';
            if (empty($data['signatory_2_name'])) $data['signatory_2_name'] = $gs['signatory_2_name'] ?? '';
            if (empty($data['signatory_2_title'])) $data['signatory_2_title'] = $gs['signatory_2_title'] ?? 'Authorized Signatory';

            if (!isset($data['show_qr_code'])) $data['show_qr_code'] = '1';
            if (!isset($data['show_cert_number'])) $data['show_cert_number'] = '1';
            if (!isset($data['show_govt_text'])) $data['show_govt_text'] = '1';
            if (!isset($data['show_iso_text'])) $data['show_iso_text'] = '1';

            echo json_encode(['success' => true, 'data' => $data]);
            break;

        case 'get_all':
            $allTemplates = $db->getAll('certificate_templates');
            $globalSettings = $db->getAll('certificate_settings');
            $gs = !empty($globalSettings) ? $globalSettings[0] : [];

            $result = [];
            foreach ($validCategories as $cat) {
                $found = null;
                foreach ($allTemplates as $t) {
                    if (($t['category'] ?? '') === $cat && empty($t['trade_id'])) {
                        $found = $t;
                        break;
                    }
                }
                $result[$cat] = [
                    'customized' => $found !== null,
                    'title_text' => $found ? ($found['title_text'] ?: $defaultTemplates[$cat]['title_text']) : $defaultTemplates[$cat]['title_text'],
                ];
            }
            echo json_encode(['success' => true, 'data' => $result]);
            break;

        case 'get_trade_templates':
            $allTemplates = $db->getAll('certificate_templates');
            $tradeTemplates = [];
            foreach ($allTemplates as $t) {
                if (($t['category'] ?? '') === 'trade_validation' && !empty($t['trade_id'])) {
                    $tradeTemplates[$t['trade_id']] = true;
                }
            }
            echo json_encode(['success' => true, 'data' => $tradeTemplates]);
            break;

        case 'save':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $category = sanitize($_POST['category'] ?? '');
            $tradeId = sanitize($_POST['trade_id'] ?? '');
            if (!in_array($category, $validCategories)) {
                echo json_encode(['success' => false, 'message' => 'Invalid category']);
                exit;
            }

            $logoUrl = '';
            $signatureUrl = '';
            $backgroundUrl = '';

            if (!empty($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $logoUrl = uploadFile($_FILES['logo'], 'certificates', ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp']);
            }
            if (!empty($_FILES['signature']) && $_FILES['signature']['error'] === UPLOAD_ERR_OK) {
                $signatureUrl = uploadFile($_FILES['signature'], 'certificates', ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp']);
            }
            if (!empty($_FILES['background']) && $_FILES['background']['error'] === UPLOAD_ERR_OK) {
                $backgroundUrl = uploadFile($_FILES['background'], 'certificates', ['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp']);
            }

            $allTemplates = $db->getAll('certificate_templates');
            $existing = null;
            foreach ($allTemplates as $t) {
                if (($t['category'] ?? '') === $category) {
                    $tTrade = $t['trade_id'] ?? '';
                    if ($tTrade === $tradeId) {
                        $existing = $t;
                        break;
                    }
                }
            }

            $data = [
                'category' => $category,
                'trade_id' => $tradeId,
                'org_name' => sanitize($_POST['org_name'] ?? ''),
                'govt_text' => sanitize($_POST['govt_text'] ?? ''),
                'reg_text' => sanitize($_POST['reg_text'] ?? ''),
                'iso_text' => sanitize($_POST['iso_text'] ?? ''),
                'title_text' => sanitize($_POST['title_text'] ?? ''),
                'subtitle_text' => sanitize($_POST['subtitle_text'] ?? ''),
                'body_template' => strip_tags($_POST['body_template'] ?? ''),
                'border_color' => sanitize($_POST['border_color'] ?? ''),
                'title_color' => sanitize($_POST['title_color'] ?? ''),
                'name_color' => sanitize($_POST['name_color'] ?? ''),
                'signatory_1_name' => sanitize($_POST['signatory_1_name'] ?? ''),
                'signatory_1_title' => sanitize($_POST['signatory_1_title'] ?? ''),
                'signatory_2_name' => sanitize($_POST['signatory_2_name'] ?? ''),
                'signatory_2_title' => sanitize($_POST['signatory_2_title'] ?? ''),
                'footer_address' => sanitize($_POST['footer_address'] ?? ''),
                'footer_website' => sanitize($_POST['footer_website'] ?? ''),
                'show_father_name' => isset($_POST['show_father_name']) ? '1' : '',
                'show_registration_no' => isset($_POST['show_registration_no']) ? '1' : '',
                'show_duration' => isset($_POST['show_duration']) ? '1' : '',
                'show_validity' => isset($_POST['show_validity']) ? '1' : '',
                'show_issue_date' => isset($_POST['show_issue_date']) ? '1' : '',
                'show_qr_code' => isset($_POST['show_qr_code']) ? '1' : '',
                'show_cert_number' => isset($_POST['show_cert_number']) ? '1' : '',
                'show_govt_text' => isset($_POST['show_govt_text']) ? '1' : '',
                'show_iso_text' => isset($_POST['show_iso_text']) ? '1' : '',
                'font_size_org' => sanitize($_POST['font_size_org'] ?? ''),
                'font_size_title' => sanitize($_POST['font_size_title'] ?? ''),
                'font_size_subtitle' => sanitize($_POST['font_size_subtitle'] ?? ''),
                'font_size_body' => sanitize($_POST['font_size_body'] ?? ''),
                'font_size_name' => sanitize($_POST['font_size_name'] ?? ''),
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if ($existing) {
                $data['logo_url'] = $logoUrl ?: ($_POST['existing_logo_url'] ?? $existing['logo_url'] ?? '');
                $data['signature_url'] = $signatureUrl ?: ($_POST['existing_signature_url'] ?? $existing['signature_url'] ?? '');
                $data['background_url'] = $backgroundUrl ?: ($_POST['existing_background_url'] ?? $existing['background_url'] ?? '');
                $result = $db->update('certificate_templates', $existing['id'], $data);
            } else {
                $data['logo_url'] = $logoUrl ?: ($_POST['existing_logo_url'] ?? '');
                $data['signature_url'] = $signatureUrl ?: ($_POST['existing_signature_url'] ?? '');
                $data['background_url'] = $backgroundUrl ?: ($_POST['existing_background_url'] ?? '');
                $data['created_at'] = date('Y-m-d H:i:s');
                $result = $db->insert('certificate_templates', $data);
            }

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Template saved successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save template']);
            }
            break;

        case 'reset':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $category = sanitize($input['category'] ?? '');
            $tradeId = sanitize($input['trade_id'] ?? '');
            if (!in_array($category, $validCategories)) {
                echo json_encode(['success' => false, 'message' => 'Invalid category']);
                exit;
            }

            $allTemplates = $db->getAll('certificate_templates');
            foreach ($allTemplates as $t) {
                if (($t['category'] ?? '') === $category) {
                    $tTrade = $t['trade_id'] ?? '';
                    if ($tTrade === $tradeId) {
                        $db->delete('certificate_templates', $t['id']);
                        break;
                    }
                }
            }
            echo json_encode(['success' => true, 'message' => 'Template reset to defaults']);
            break;

        case 'remove-image':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $category = sanitize($input['category'] ?? '');
            $tradeId = sanitize($input['trade_id'] ?? '');
            $field = sanitize($input['field'] ?? '');
            if (!in_array($category, $validCategories) || !in_array($field, ['logo_url', 'signature_url', 'background_url'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
                exit;
            }
            $allTemplates = $db->getAll('certificate_templates');
            foreach ($allTemplates as $t) {
                if (($t['category'] ?? '') === $category && ($t['trade_id'] ?? '') === $tradeId) {
                    $db->update('certificate_templates', $t['id'], [$field => '']);
                    break;
                }
            }
            echo json_encode(['success' => true, 'message' => 'Image removed']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
