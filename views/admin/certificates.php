<?php
global $db, $auth, $lang;
$auth->requireAuth('admin');
$user = $auth->getCurrentUser();
$pageTitle = $lang->get('admin.manage_certificates');

$certificates = $db->getAll('certificates');
$certificates = $db->orderBy($certificates, 'created_at', 'desc');
$courses = $db->getAll('courses');
$profiles = $db->getAll('profiles');

$courseMap = [];
$courseObjMap = [];
foreach ($courses as $c) {
    $courseMap[$c['id']] = $c['title'] ?? '';
    $courseObjMap[$c['id']] = $c;
}
$userMap = [];
foreach ($profiles as $p) $userMap[$p['user_id'] ?? ''] = $p['name'] ?? '';

$catLabels = [
    'academic' => 'Academic',
    'competency_building' => 'Competency Building',
    'trade_validation' => 'Trade Validation',
    'elearning' => 'E-Learning',
];
$catBadgeColors = [
    'academic' => 'bg-primary',
    'competency_building' => 'bg-success',
    'trade_validation' => 'bg-warning text-dark',
    'elearning' => 'bg-info',
];

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h4 class="mb-0"><i class="fas fa-certificate me-2"></i><?php echo sanitize($lang->get('admin.manage_certificates')); ?></h4>
  <div class="d-flex gap-2">
    <a href="/admin/certificate-settings" class="btn btn-outline-primary">
      <i class="fas fa-palette me-1"></i>Template Settings
    </a>
    <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#bulkIssueCertModal">
      <i class="fas fa-layer-group me-1"></i>Bulk Issue
    </button>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#issueCertModal">
      <i class="fas fa-plus me-1"></i><?php echo sanitize($lang->get('certificates.issue_certificate')); ?>
    </button>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body">
    <div class="table-responsive">
    <table class="table table-hover datatable w-100">
      <thead>
        <tr>
          <th>#</th>
          <th><?php echo sanitize($lang->get('certificates.certificate_number')); ?></th>
          <th><?php echo sanitize($lang->get('certificates.issued_to')); ?></th>
          <th><?php echo sanitize($lang->get('certificates.course_name')); ?></th>
          <th>Category</th>
          <th><?php echo sanitize($lang->get('certificates.issued_date')); ?></th>
          <th>Validity</th>
          <th><?php echo sanitize($lang->get('common.status')); ?></th>
          <th><?php echo sanitize($lang->get('common.actions')); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php $idx = 1; foreach ($certificates as $cert):
          $certCat = $cert['cert_category'] ?? '';
          $certHasIdCard = ($cert['has_id_card'] ?? 'false') === 'true';
          $certValidUntil = $cert['valid_until'] ?? '';
          $certValidYears = $cert['validity_years'] ?? '0';
          $courseObj = $courseObjMap[$cert['course_id'] ?? ''] ?? null;
          if ($courseObj) {
              $catI = getCertificateCategory($courseObj, $db);
              if (empty($certCat)) {
                  $certCat = $catI['type'] ?? 'elearning';
              }
              if (!$certHasIdCard && ($catI['has_id_card'] ?? false)) {
                  $certHasIdCard = true;
              }
              if ((empty($certValidYears) || $certValidYears === '0') && ($catI['validity_years'] ?? 0) > 0) {
                  $certValidYears = (string)$catI['validity_years'];
              }
              if (empty($certValidUntil) && (int)$certValidYears > 0 && !empty($cert['issued_at'])) {
                  $certValidUntil = date('Y-m-d', strtotime($cert['issued_at'] . ' + ' . $certValidYears . ' years'));
              }
          }
          $certIsExpired = !empty($certValidUntil) && strtotime($certValidUntil) < time();
        ?>
          <tr>
            <td><?php echo $idx++; ?></td>
            <td><code><?php echo sanitize($cert['certificate_number'] ?? ''); ?></code></td>
            <td><?php echo sanitize($userMap[$cert['user_id'] ?? ''] ?? 'Unknown'); ?></td>
            <td><?php echo sanitize($courseMap[$cert['course_id'] ?? ''] ?? 'Unknown'); ?></td>
            <td>
              <span class="badge <?php echo $catBadgeColors[$certCat] ?? 'bg-secondary'; ?>"><?php echo $catLabels[$certCat] ?? 'Unknown'; ?></span>
            </td>
            <td><?php echo formatDate($cert['issued_at'] ?? $cert['created_at'] ?? ''); ?></td>
            <td>
              <?php if (!empty($certValidUntil)): ?>
                <?php if ($certIsExpired): ?>
                  <span class="text-danger small"><i class="fas fa-exclamation-triangle me-1"></i><?php echo formatDate($certValidUntil, 'd M Y'); ?></span>
                <?php else: ?>
                  <span class="text-success small"><i class="fas fa-check-circle me-1"></i><?php echo formatDate($certValidUntil, 'd M Y'); ?></span>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-muted small">Lifetime</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (($cert['is_valid'] ?? 'true') === 'true'): ?>
                <span class="badge bg-success"><?php echo sanitize($lang->get('certificates.valid')); ?></span>
              <?php else: ?>
                <span class="badge bg-danger"><?php echo sanitize($lang->get('certificates.invalid')); ?></span>
              <?php endif; ?>
            </td>
            <td>
              <a href="/admin/certificate-view/<?php echo sanitize($cert['id']); ?>" class="btn btn-sm btn-outline-primary" title="View Certificate">
                <i class="fas fa-eye"></i>
              </a>
              <?php if ($certHasIdCard): ?>
              <a href="/admin/certificate-view/<?php echo sanitize($cert['id']); ?>?view=idcard" class="btn btn-sm btn-outline-info" title="View ID Card">
                <i class="fas fa-id-card"></i>
              </a>
              <?php endif; ?>
              <button class="btn btn-sm btn-outline-success" onclick="adminDownloadCert('<?php echo sanitize($cert['id']); ?>','<?php echo sanitize($cert['certificate_number'] ?? ''); ?>')" title="Quick Download PDF">
                <i class="fas fa-download"></i>
              </button>
              <?php if (($cert['is_valid'] ?? 'true') === 'true'): ?>
                <button class="btn btn-sm btn-outline-danger" onclick="revokeCertificate('<?php echo sanitize($cert['id']); ?>')" title="Revoke">
                  <i class="fas fa-ban"></i>
                </button>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="modal fade" id="issueCertModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><?php echo sanitize($lang->get('certificates.issue_certificate')); ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="issueCertForm">
        <?php echo csrf_field(); ?>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('courses.course_detail')); ?></label>
            <select class="form-select" name="course_id" id="issueCertCourseSelect" required>
              <option value=""><?php echo sanitize($lang->get('common.select')); ?></option>
              <?php foreach ($courses as $c): ?>
                <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('auth.name')); ?></label>
            <select class="form-select" name="user_id" id="issueCertStudentSelect" required disabled>
              <option value="">-- Select course first --</option>
            </select>
            <small class="text-muted" id="issueCertStudentHint"></small>
          </div>
          <div class="mb-3">
            <label class="form-label"><?php echo sanitize($lang->get('certificates.certificate_number')); ?></label>
            <input type="text" class="form-control" name="certificate_number" value="SC-<?php echo date('Y'); ?>-<?php echo str_pad(rand(1,99999),5,'0',STR_PAD_LEFT); ?>" readonly>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo sanitize($lang->get('common.cancel')); ?></button>
          <button type="submit" class="btn btn-primary"><?php echo sanitize($lang->get('certificates.issue_certificate')); ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="bulkIssueCertModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-layer-group me-2"></i>Bulk Issue Certificates</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold">Select Course</label>
          <select class="form-select" id="bulkCertCourseSelect" required>
            <option value="">-- Select Course --</option>
            <?php foreach ($courses as $c): ?>
              <option value="<?php echo sanitize($c['id']); ?>"><?php echo sanitize($c['title'] ?? ''); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Enrolled Students</label>
          <div class="mb-2">
            <input type="text" class="form-control form-control-sm" id="bulkCertStudentSearch" placeholder="Search students...">
          </div>
          <div class="border rounded p-2" style="max-height:250px;overflow-y:auto;" id="bulkCertStudentList">
            <div class="text-center text-muted py-3" id="bulkCertPlaceholder">
              <i class="fas fa-info-circle me-1"></i>Select a course to see enrolled students
            </div>
          </div>
          <small class="text-muted"><span id="bulkCertSelectedCount">0</span> student(s) selected</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="submitBulkCerts()"><i class="fas fa-certificate me-1"></i>Issue Certificates</button>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  $('.datatable').DataTable({responsive:true, dom:'Bfrtip', buttons:['csv','excel','print']});
});
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

function fetchEnrolledStudents(courseId) {
  return fetch('/api/certificates?action=enrolled_students&course_id=' + encodeURIComponent(courseId), {
    headers: {'X-Requested-With':'XMLHttpRequest'}
  }).then(r => r.json());
}

function escHtml(str) {
  var d = document.createElement('div');
  d.textContent = str || '';
  return d.innerHTML;
}

document.getElementById('issueCertCourseSelect').addEventListener('change', function() {
  var sel = document.getElementById('issueCertStudentSelect');
  var hint = document.getElementById('issueCertStudentHint');
  var courseId = this.value;
  if (!courseId) {
    sel.innerHTML = '<option value="">-- Select course first --</option>';
    sel.disabled = true;
    hint.textContent = '';
    return;
  }
  sel.innerHTML = '<option value="">Loading...</option>';
  sel.disabled = true;
  hint.textContent = '';
  fetchEnrolledStudents(courseId).then(function(res) {
    if (!res.success || !res.data || res.data.length === 0) {
      sel.innerHTML = '<option value="">No enrolled students found</option>';
      hint.textContent = 'No students are enrolled in this course';
      hint.className = 'text-danger small';
      return;
    }
    var available = res.data.filter(function(s) { return !s.has_certificate; });
    sel.innerHTML = '';
    var defOpt = document.createElement('option');
    defOpt.value = '';
    defOpt.textContent = '-- Select Student (' + available.length + ' available) --';
    sel.appendChild(defOpt);
    res.data.forEach(function(s) {
      var opt = document.createElement('option');
      opt.value = s.user_id;
      if (s.has_certificate) {
        opt.textContent = s.name + ' (already has certificate)';
        opt.disabled = true;
      } else {
        opt.textContent = s.name;
      }
      sel.appendChild(opt);
    });
    sel.disabled = false;
    hint.textContent = available.length + ' of ' + res.data.length + ' enrolled student(s) eligible';
    hint.className = 'text-muted small';
  });
});

document.getElementById('bulkCertCourseSelect').addEventListener('change', function() {
  var list = document.getElementById('bulkCertStudentList');
  var courseId = this.value;
  document.getElementById('bulkCertSelectedCount').textContent = '0';
  if (!courseId) {
    list.innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-info-circle me-1"></i>Select a course to see enrolled students</div>';
    return;
  }
  list.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin me-1"></i>Loading enrolled students...</div>';
  fetchEnrolledStudents(courseId).then(function(res) {
    if (!res.success || !res.data || res.data.length === 0) {
      list.innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-user-slash me-1"></i>No students enrolled in this course</div>';
      return;
    }
    list.innerHTML = '';
    var selAllWrap = document.createElement('div');
    selAllWrap.className = 'form-check mb-1';
    selAllWrap.innerHTML = '<input class="form-check-input" type="checkbox" id="bulkCertSelectAll" onchange="toggleBulkCertSelectAll(this)"><label class="form-check-label fw-semibold" for="bulkCertSelectAll">Select All Eligible</label>';
    list.appendChild(selAllWrap);
    var hr = document.createElement('hr');
    hr.className = 'my-1';
    list.appendChild(hr);
    var eligibleCount = 0;
    res.data.forEach(function(s) {
      var div = document.createElement('div');
      div.className = 'form-check mb-1 bulk-cert-student-item';
      if (s.has_certificate) {
        div.classList.add('opacity-50');
        div.innerHTML = '<input class="form-check-input" type="checkbox" disabled checked>';
        var lbl = document.createElement('label');
        lbl.className = 'form-check-label';
        var strike = document.createElement('s');
        strike.textContent = s.name;
        lbl.appendChild(strike);
        var badge = document.createElement('span');
        badge.className = 'badge bg-success ms-1';
        badge.textContent = 'Already issued';
        lbl.appendChild(badge);
        div.appendChild(lbl);
      } else {
        eligibleCount++;
        var cbId = 'bcs_' + escHtml(s.user_id);
        var cb = document.createElement('input');
        cb.className = 'form-check-input bulk-cert-student-cb';
        cb.type = 'checkbox';
        cb.value = s.user_id;
        cb.id = cbId;
        cb.onchange = updateBulkCertCount;
        div.appendChild(cb);
        var lbl = document.createElement('label');
        lbl.className = 'form-check-label';
        lbl.setAttribute('for', cbId);
        lbl.textContent = s.name;
        div.appendChild(lbl);
      }
      list.appendChild(div);
    });
    if (eligibleCount === 0) {
      var msg = document.createElement('div');
      msg.className = 'text-center text-success py-2';
      msg.innerHTML = '<i class="fas fa-check-circle me-1"></i>';
      msg.appendChild(document.createTextNode('All enrolled students already have certificates'));
      list.appendChild(msg);
    }
  });
});

document.getElementById('issueCertForm').addEventListener('submit', function(e) {
  e.preventDefault();
  var data = Object.fromEntries(new FormData(this));
  data.action = 'issue';
  data.csrf_token = csrfToken;
  fetch('/api/certificates', {
    method:'POST',
    headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
    body:JSON.stringify(data)
  }).then(r=>r.json()).then(d=>{
    if(d.success) { toastr.success(d.message||'Certificate issued'); location.reload(); }
    else toastr.error(d.message||d.error||'Error');
  });
});

function revokeCertificate(id) {
  Swal.fire({title:'<?php echo sanitize($lang->get('common.are_you_sure')); ?>',text:'<?php echo sanitize($lang->get('certificates.revoke_certificate')); ?>',icon:'warning',showCancelButton:true,confirmButtonColor:'#dc3545'}).then(r=>{
    if(r.isConfirmed){
      fetch('/api/certificates', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'revoke',id:id,csrf_token:csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) { toastr.success('Certificate revoked'); location.reload(); }
        else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}

function toggleBulkCertSelectAll(el) {
  document.querySelectorAll('.bulk-cert-student-cb').forEach(function(cb) {
    if (cb.closest('.bulk-cert-student-item').style.display !== 'none') cb.checked = el.checked;
  });
  updateBulkCertCount();
}

function updateBulkCertCount() {
  var count = document.querySelectorAll('.bulk-cert-student-cb:checked').length;
  document.getElementById('bulkCertSelectedCount').textContent = count;
}

document.getElementById('bulkCertStudentSearch').addEventListener('input', function() {
  var q = this.value.toLowerCase();
  document.querySelectorAll('.bulk-cert-student-item').forEach(function(item) {
    var name = item.querySelector('label').textContent.toLowerCase();
    item.style.display = name.includes(q) ? '' : 'none';
  });
});

function adminDownloadCert(id, certNumber) {
  window.open('/admin/certificate-view/' + id + '?auto_download=1', '_blank');
}

function submitBulkCerts() {
  var courseId = document.getElementById('bulkCertCourseSelect').value;
  var userIds = Array.from(document.querySelectorAll('.bulk-cert-student-cb:checked')).map(function(cb) { return cb.value; });
  if (!courseId) { toastr.warning('Please select a course'); return; }
  if (userIds.length === 0) { toastr.warning('Please select at least one student'); return; }

  Swal.fire({
    title: 'Issue ' + userIds.length + ' Certificate(s)?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, issue them'
  }).then(r => {
    if (r.isConfirmed) {
      fetch('/api/certificates', {
        method:'POST',
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrfToken},
        body:JSON.stringify({action:'bulk_issue', user_ids: userIds, course_id: courseId, csrf_token: csrfToken})
      }).then(r=>r.json()).then(d=>{
        if(d.success) {
          toastr.success(d.message);
          bootstrap.Modal.getInstance(document.getElementById('bulkIssueCertModal')).hide();
          setTimeout(()=>location.reload(), 1000);
        } else toastr.error(d.message||d.error||'Error');
      });
    }
  });
}
</script>

<?php
$content = ob_get_clean();
include BASE_PATH . '/views/layouts/admin.php';
