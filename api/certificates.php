<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

$input = ($method === 'POST')
    ? (json_decode(file_get_contents('php://input'), true) ?? $_POST)
    : $_GET;

$action = $input['action'] ?? '';

try {
    switch ($action) {
        case 'issue':
        case 'generate':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $userId = sanitize($input['user_id'] ?? '');
            $courseId = sanitize($input['course_id'] ?? '');

            if (empty($userId) || empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'User ID and Course ID are required']);
                exit;
            }

            $profile = $db->where('profiles', 'user_id', $userId);
            if (empty($profile)) {
                echo json_encode(['success' => false, 'message' => 'User not found']);
                exit;
            }

            $course = $db->getById('courses', $courseId);
            if (!$course) {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
                exit;
            }

            $enrollments = $db->where('enrollments', 'course_id', $courseId);
            $isEnrolled = false;
            foreach ($enrollments as $en) {
                if (($en['user_id'] ?? '') === $userId && ($en['status'] ?? '') === 'active') {
                    $isEnrolled = true;
                    break;
                }
            }
            if (!$isEnrolled) {
                echo json_encode(['success' => false, 'message' => 'Student is not enrolled in this course']);
                exit;
            }

            $existingCerts = $db->where('certificates', 'user_id', $userId);
            foreach ($existingCerts as $cert) {
                if ($cert['course_id'] === $courseId && ($cert['is_valid'] ?? 'true') === 'true') {
                    echo json_encode(['success' => false, 'message' => 'Certificate already exists for this user and course']);
                    exit;
                }
            }

            $certNumber = generateCertNumber($db);

            $catInfo = getCertificateCategory($course, $db);
            $validityYears = $catInfo['validity_years'] ?? 0;
            $validUntil = '';
            if ($validityYears > 0) {
                $validUntil = date('Y-m-d H:i:s', strtotime("+{$validityYears} years"));
            }

            $result = $db->insert('certificates', [
                'user_id' => $userId,
                'course_id' => $courseId,
                'certificate_number' => $certNumber,
                'issued_at' => date('Y-m-d H:i:s'),
                'is_valid' => 'true',
                'pdf_url' => '',
                'cert_category' => $catInfo['type'] ?? 'elearning',
                'validity_years' => (string)$validityYears,
                'valid_until' => $validUntil,
                'has_id_card' => ($catInfo['has_id_card'] ?? false) ? 'true' : 'false',
            ]);

            if ($result) {
                $courseName = $course['title'] ?? 'a course';
                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => 'certificate',
                    'title' => 'Certificate Issued',
                    'message' => 'Your certificate for ' . $courseName . ' is ready',
                    'link' => '/student/certificates',
                    'is_read' => '0',
                ]);

                try {
                    $mailer = new Mailer($db);
                    $studentEmail = $profile[0]['email'] ?? '';
                    $studentName = $profile[0]['name'] ?? 'Student';
                    if (!empty($studentEmail)) {
                        $mailer->sendCertificateReady($studentEmail, $studentName, $courseName, $result['certificate_number'] ?? '');
                    }
                } catch (Throwable $e) {}

                echo json_encode(['success' => true, 'message' => 'Certificate generated successfully', 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to generate certificate']);
            }
            break;

        case 'verify':
            $certNumber = sanitize($input['certificate_number'] ?? '');
            if (empty($certNumber)) {
                echo json_encode(['success' => false, 'message' => 'Certificate number is required']);
                exit;
            }

            $certs = $db->where('certificates', 'certificate_number', $certNumber);
            if (empty($certs)) {
                echo json_encode(['success' => false, 'message' => 'Certificate not found']);
                exit;
            }

            $cert = $certs[0];
            $profile = $db->where('profiles', 'user_id', $cert['user_id']);
            $course = $db->getById('courses', $cert['course_id']);

            $avatarUrl = '';
            $maskedAadhar = '';
            if (!empty($profile)) {
                $avatarUrl = $profile[0]['avatar_url'] ?? '';
                $aadhar = $profile[0]['aadhar_number'] ?? '';
                if (!empty($aadhar) && strlen($aadhar) >= 4) {
                    $maskedAadhar = str_repeat('X', strlen($aadhar) - 4) . substr($aadhar, -4);
                    if (strlen($aadhar) === 12) {
                        $maskedAadhar = 'XXXX-XXXX-' . substr($aadhar, -4);
                    }
                }
            }

            $certData = [
                'certificate_number' => $cert['certificate_number'],
                'is_valid' => $cert['is_valid'] === 'true',
                'issued_at' => $cert['issued_at'] ?? $cert['created_at'] ?? '',
                'student_name' => !empty($profile) ? $profile[0]['name'] : '',
                'course_title' => $course ? $course['title'] : '',
                'avatar_url' => $avatarUrl,
                'masked_aadhar' => $maskedAadhar,
            ];

            echo json_encode(['success' => true, 'message' => 'Certificate found', 'data' => $certData]);
            break;

        case 'revoke':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $certId = sanitize($input['certificate_id'] ?? $input['id'] ?? '');
            if (empty($certId)) {
                echo json_encode(['success' => false, 'message' => 'Certificate ID is required']);
                exit;
            }

            $result = $db->update('certificates', $certId, ['is_valid' => 'false']);
            echo json_encode(['success' => $result, 'message' => $result ? 'Certificate revoked successfully' : 'Failed to revoke certificate']);
            break;

        case 'list':
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }

            $certificates = $db->getAll('certificates');
            $certificates = $db->orderBy($certificates, 'created_at', 'desc');

            foreach ($certificates as &$cert) {
                $profile = $db->where('profiles', 'user_id', $cert['user_id']);
                $cert['student_name'] = !empty($profile) ? $profile[0]['name'] : '';
                $course = $db->getById('courses', $cert['course_id']);
                $cert['course_title'] = $course ? $course['title'] : '';
            }
            unset($cert);

            echo json_encode(['success' => true, 'message' => 'Certificates retrieved', 'data' => $certificates]);
            break;

        case 'bulk_issue':
            if ($method !== 'POST') {
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            if (!verify_csrf($input)) {
                echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
                exit;
            }

            $userIds = $input['user_ids'] ?? [];
            $courseId = sanitize($input['course_id'] ?? '');

            if (empty($userIds) || !is_array($userIds) || empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'Students and course are required']);
                exit;
            }

            $course = $db->getById('courses', $courseId);
            if (!$course) {
                echo json_encode(['success' => false, 'message' => 'Course not found']);
                exit;
            }

            $allCerts = $db->getAll('certificates');
            $issuedCount = 0;
            $skippedCount = 0;

            $courseEnrollments = $db->where('enrollments', 'course_id', $courseId);
            $enrolledUserIds = [];
            foreach ($courseEnrollments as $en) {
                if (($en['status'] ?? '') === 'active') {
                    $enrolledUserIds[$en['user_id'] ?? ''] = true;
                }
            }

            foreach ($userIds as $uid) {
                $uid = sanitize($uid);
                if (!isset($enrolledUserIds[$uid])) continue;
                $profile = $db->where('profiles', 'user_id', $uid);
                if (empty($profile)) continue;

                $existingCerts = $db->where('certificates', 'user_id', $uid);
                $alreadyHas = false;
                foreach ($existingCerts as $cert) {
                    if ($cert['course_id'] === $courseId && ($cert['is_valid'] ?? 'true') === 'true') {
                        $alreadyHas = true;
                        break;
                    }
                }
                if ($alreadyHas) {
                    $skippedCount++;
                    continue;
                }

                $certNumber = generateCertNumber($db);

                $catInfo = getCertificateCategory($course, $db);
                $validityYears = $catInfo['validity_years'] ?? 0;
                $validUntil = '';
                if ($validityYears > 0) {
                    $validUntil = date('Y-m-d H:i:s', strtotime("+{$validityYears} years"));
                }

                $db->insert('certificates', [
                    'user_id' => $uid,
                    'course_id' => $courseId,
                    'certificate_number' => $certNumber,
                    'issued_at' => date('Y-m-d H:i:s'),
                    'is_valid' => 'true',
                    'pdf_url' => '',
                    'cert_category' => $catInfo['type'] ?? 'elearning',
                    'validity_years' => (string)$validityYears,
                    'valid_until' => $validUntil,
                    'has_id_card' => ($catInfo['has_id_card'] ?? false) ? 'true' : 'false',
                ]);
                $issuedCount++;
            }

            $msg = $issuedCount . ' certificate(s) issued successfully';
            if ($skippedCount > 0) $msg .= ', ' . $skippedCount . ' already had certificates';
            echo json_encode(['success' => true, 'message' => $msg]);
            break;

        case 'enrolled_students':
            if (!$auth->isLoggedIn() || !$auth->hasRole('admin')) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized']);
                exit;
            }
            $courseId = sanitize($_GET['course_id'] ?? $input['course_id'] ?? '');
            if (empty($courseId)) {
                echo json_encode(['success' => false, 'message' => 'Course ID is required']);
                exit;
            }
            $enrollments = $db->where('enrollments', 'course_id', $courseId);
            $existingCerts = $db->getAll('certificates');
            $certIndex = [];
            foreach ($existingCerts as $cert) {
                if (($cert['course_id'] ?? '') === $courseId && ($cert['is_valid'] ?? 'true') === 'true') {
                    $certIndex[$cert['user_id'] ?? ''] = true;
                }
            }
            $profiles = $db->getAll('profiles');
            $profileMap = [];
            foreach ($profiles as $p) {
                $profileMap[$p['user_id'] ?? ''] = $p['name'] ?? '';
            }
            $enrolledStudents = [];
            $seen = [];
            foreach ($enrollments as $en) {
                $uid = $en['user_id'] ?? '';
                if (empty($uid) || isset($seen[$uid])) continue;
                if (($en['status'] ?? '') !== 'active') continue;
                $seen[$uid] = true;
                $enrolledStudents[] = [
                    'user_id' => $uid,
                    'name' => $profileMap[$uid] ?? $uid,
                    'status' => $en['status'] ?? '',
                    'has_certificate' => isset($certIndex[$uid]),
                ];
            }
            echo json_encode(['success' => true, 'data' => $enrolledStudents]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
