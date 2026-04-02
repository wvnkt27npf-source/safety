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

try {
    switch ($action) {
        case 'get':
            $settings = $db->getAll('certificate_settings');
            if (!empty($settings)) {
                echo json_encode(['success' => true, 'data' => $settings[0]]);
            } else {
                echo json_encode(['success' => true, 'data' => [
                    'template_name' => 'Default',
                    'logo_url' => '',
                    'signature_url' => '',
                    'issuer_name' => 'Director',
                    'issuer_title' => 'SafeCore Safety Academy',
                    'background_url' => '',
                    'border_color' => '#c8a951',
                    'title_color' => '#1a237e',
                    'name_color' => '#c62828',
                    'header_text' => 'CERTIFICATE OF COMPLETION',
                    'subtitle_text' => 'Empowering Safety Professionals',
                    'signatory_1_name' => '',
                    'signatory_1_title' => 'Director',
                    'signatory_2_name' => '',
                    'signatory_2_title' => 'Authorized Signatory',
                    'certificate_template' => 'classic_gold',
                ]]);
            }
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

            $existing = $db->getAll('certificate_settings');

            $data = [
                'template_name' => sanitize($_POST['template_name'] ?? 'Default'),
                'issuer_name' => sanitize($_POST['issuer_name'] ?? ''),
                'issuer_title' => sanitize($_POST['issuer_title'] ?? ''),
                'border_color' => sanitize($_POST['border_color'] ?? '#c8a951'),
                'title_color' => sanitize($_POST['title_color'] ?? '#1a237e'),
                'name_color' => sanitize($_POST['name_color'] ?? '#c62828'),
                'header_text' => sanitize($_POST['header_text'] ?? 'CERTIFICATE OF COMPLETION'),
                'subtitle_text' => sanitize($_POST['subtitle_text'] ?? ''),
                'signatory_1_name' => sanitize($_POST['signatory_1_name'] ?? ''),
                'signatory_1_title' => sanitize($_POST['signatory_1_title'] ?? 'Director'),
                'signatory_2_name' => sanitize($_POST['signatory_2_name'] ?? ''),
                'signatory_2_title' => sanitize($_POST['signatory_2_title'] ?? 'Authorized Signatory'),
                'certificate_template' => sanitize($_POST['certificate_template'] ?? 'classic_gold'),
            ];

            if (!empty($existing)) {
                $old = $existing[0];
                $data['logo_url'] = $logoUrl ?: ($_POST['existing_logo_url'] ?? $old['logo_url'] ?? '');
                $data['signature_url'] = $signatureUrl ?: ($_POST['existing_signature_url'] ?? $old['signature_url'] ?? '');
                $data['background_url'] = $backgroundUrl ?: ($_POST['existing_background_url'] ?? $old['background_url'] ?? '');
                $result = $db->update('certificate_settings', $old['id'], $data);
            } else {
                $data['logo_url'] = $logoUrl ?: '';
                $data['signature_url'] = $signatureUrl ?: '';
                $data['background_url'] = $backgroundUrl ?: '';
                $result = $db->insert('certificate_settings', $data);
            }

            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Certificate settings saved successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save settings']);
            }
            break;

        case 'remove-logo':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }
            $field = sanitize($input['field'] ?? '');
            if (!in_array($field, ['logo_url', 'signature_url', 'background_url'])) {
                echo json_encode(['success' => false, 'message' => 'Invalid field']);
                exit;
            }
            $existing = $db->getAll('certificate_settings');
            if (!empty($existing)) {
                $db->update('certificate_settings', $existing[0]['id'], [$field => '']);
            }
            echo json_encode(['success' => true, 'message' => 'Removed successfully']);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
