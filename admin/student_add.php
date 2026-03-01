<?php 
// ==========================================
// ADMIN : ADD STUDENT (ERP FINAL PRO)
// ==========================================

require_once "../security/auth.php";
require_once "../config/db.php";
require_once "../config/csrf.php";

requireAdmin();
$error = "";

/* ---------- SETTINGS ---------- */
$settings = $conn->query("
    SELECT date_format 
    FROM settings 
    WHERE is_active=1 AND is_deleted=0 
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$dateFormat = $settings['date_format'] ?? 'd-m-Y';

/* ---------- CURRENT SESSION ---------- */
$session = $conn->query("
    SELECT id, title 
    FROM academic_years 
    WHERE is_active=1 AND is_deleted=0 
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

if (!$session) {
    die("No active academic session found");
}

/* ---------- MASTER DATA ---------- */
$classes = $conn->query("
    SELECT id, class_name 
    FROM classes 
    WHERE is_active=1 AND is_deleted=0 
    ORDER BY class_name
")->fetchAll(PDO::FETCH_ASSOC);

$religions = $conn->query("
    SELECT name FROM religions 
    WHERE is_active=1 AND is_deleted=0
")->fetchAll(PDO::FETCH_ASSOC);

$categories = $conn->query("
    SELECT name FROM categories 
    WHERE is_active=1 AND is_deleted=0
")->fetchAll(PDO::FETCH_ASSOC);

/* ---------- SUBMIT ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!validate_csrf_token($_POST['csrf_token'])) {
        die("Invalid CSRF Token");
    }

    $chk = $conn->prepare("SELECT COUNT(*) FROM students WHERE admission_no=?");
    $chk->execute([$_POST['admission_no']]);

    if ($chk->fetchColumn() > 0) {
        $error = "Admission Number already exists";
    } else {
        try {
            $conn->beginTransaction();

            /* PHOTO */
            $photo = null;
            if (!empty($_FILES['photo']['name'])) {
                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $photo = uniqid("stu_") . "." . $ext;
                move_uploaded_file(
                    $_FILES['photo']['tmp_name'],
                    "../uploads/students/" . $photo
                );
            }

            /* GUARDIAN */
            $guardian_id = $_POST['guardian_id'] ?: null;
            if (!$guardian_id && ($_POST['father_name'] || $_POST['guardian_name'])) {
                $stmt = $conn->prepare("
                    INSERT INTO guardians
                    (father_name,father_mobile,father_occupation,
                     mother_name,mother_mobile,mother_occupation,
                     guardian_name,guardian_mobile,guardian_occupation)
                    VALUES (?,?,?,?,?,?,?,?,?)
                ");
                $stmt->execute([
                    $_POST['father_name'],$_POST['father_mobile'],$_POST['father_occupation'],
                    $_POST['mother_name'],$_POST['mother_mobile'],$_POST['mother_occupation'],
                    $_POST['guardian_name'],$_POST['guardian_mobile'],$_POST['guardian_occupation']
                ]);
                $guardian_id = $conn->lastInsertId();
            }

            $dob = $_POST['dob'] ? date('Y-m-d', strtotime($_POST['dob'])) : null;

            /* STUDENT */
            $stmt = $conn->prepare("
                INSERT INTO students
                (guardian_id,admission_no,name,father_name,mother_name,
                 dob,gender,religion,category,email,mobile,
                 govt_id_type,govt_id_number,blood_group,photo,created_by)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $guardian_id,
                $_POST['admission_no'],
                $_POST['name'],
                $_POST['father_name'],
                $_POST['mother_name'],
                $dob,
                $_POST['gender'],
                $_POST['religion'],
                $_POST['category'],
                $_POST['email'],
                $_POST['mobile'],
                $_POST['govt_id_type'],
                $_POST['govt_id_number'],
                $_POST['blood_group'],
                $photo,
                $_SESSION['user_id']
            ]);

            $student_id = $conn->lastInsertId();

            /* SESSION MAP */
            $stmt = $conn->prepare("
                INSERT INTO student_sessions
                (student_id,academic_year_id,class_id,section_id,roll_no,created_by)
                VALUES (?,?,?,?,?,?)
            ");
            $stmt->execute([
                $student_id,
                $session['id'],
                $_POST['class_id'],
                $_POST['section_id'],
                $_POST['roll_no'],
                $_SESSION['user_id']
            ]);

            $conn->commit();
            header("Location: students.php");
            exit;

        } catch (Exception $e) {
            $conn->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>

<?php require_once "../includes/header.php"; ?>

<div class="d-flex justify-content-between mb-3">
    <h3>New Student Admission</h3>
    <a href="students.php" class="btn btn-outline-secondary">← Back</a>
</div>

<?php if ($error): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

<!-- SESSION -->
<div class="card mb-3">
<div class="card-body">
<div class="row g-3">
<div class="col-md-4">
<label>Academic Session</label>
<input class="form-control" value="<?= $session['title'] ?>" readonly>
</div>
<div class="col-md-4">
<label>Admission No *</label>
<input name="admission_no" class="form-control" required>
</div>
</div>
</div>
</div>

<!-- ACADEMIC -->
<div class="card mb-3">
<div class="card-body">
<h6 class="mb-3">Academic Details</h6>
<div class="row g-3">
<div class="col-md-4">
<label>Class *</label>
<select name="class_id" id="class_id" class="form-select" required>
<option value="">Select</option>
<?php foreach($classes as $c): ?>
<option value="<?= $c['id'] ?>"><?= $c['class_name'] ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="col-md-4">
<label>Section *</label>
<select name="section_id" id="section_id" class="form-select" required>
<option value="">Select</option>
</select>
</div>

<div class="col-md-4">
<label>Roll No</label>
<input name="roll_no" class="form-control">
</div>
</div>
</div>
</div>

<!-- STUDENT -->
<div class="card mb-3">
<div class="card-body">
<h6 class="mb-3">Student Details</h6>

<div class="row g-3 align-items-center">

<div class="col-md-3 text-center">
<img id="preview" src="../assets/img/user.png" 
     class="img-thumbnail mb-2" style="width:140px;height:140px;">
<input type="file" name="photo" class="form-control" onchange="previewPhoto(this)">
<small class="text-muted">Student Photo</small>
</div>

<div class="col-md-9">
<div class="row g-3">
<div class="col-md-6">
<label>Name *</label>
<input name="name" class="form-control" required>
</div>

<div class="col-md-3">
<label>DOB (<?= strtoupper($dateFormat) ?>)</label>
<input name="dob" class="form-control">
</div>

<div class="col-md-3">
<label>Gender</label>
<select name="gender" class="form-select">
<option></option>
<option>Male</option>
<option>Female</option>
</select>
</div>

<div class="col-md-4">
<label>Religion</label>
<select name="religion" class="form-select">
<option></option>
<?php foreach($religions as $r): ?>
<option><?= $r['name'] ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="col-md-4">
<label>Category</label>
<select name="category" class="form-select">
<option></option>
<?php foreach($categories as $c): ?>
<option><?= $c['name'] ?></option>
<?php endforeach; ?>
</select>
</div>

<div class="col-md-4">
<label>Blood Group</label>
<input name="blood_group" class="form-control">
</div>
</div>
</div>

</div>
</div>
</div>

<!-- CONTACT -->
<div class="card mb-3">
<div class="card-body">
<h6 class="mb-3">Contact Details</h6>
<div class="row g-3">
<div class="col-md-4"><label>Mobile</label><input name="mobile" class="form-control"></div>
<div class="col-md-4"><label>Email</label><input name="email" class="form-control"></div>
<div class="col-md-4"><label>Govt ID Type</label><input name="govt_id_type" class="form-control"></div>
<div class="col-md-4"><label>Govt ID Number</label><input name="govt_id_number" class="form-control"></div>
</div>
</div>
</div>

<!-- GUARDIAN -->
<div class="card mb-3">
<div class="card-body">
<h6 class="mb-3">Guardian Details</h6>

<div class="row g-2 mb-2">
<div class="col-md-8">
<input id="guardianSearch" class="form-control" placeholder="Search guardian name / mobile">
</div>
<div class="col-md-4">
<button type="button" class="btn btn-primary w-100" onclick="searchGuardian()">Search</button>
</div>
</div>

<div id="guardianResult" class="list-group mb-3"></div>
<input type="hidden" name="guardian_id" id="guardian_id">

<div class="row g-3">
<div class="col-md-4"><label>Father Name</label><input id="father_name" name="father_name" class="form-control"></div>
<div class="col-md-4"><label>Father Mobile</label><input id="father_mobile" name="father_mobile" class="form-control"></div>
<div class="col-md-4"><label>Father Occupation</label><input id="father_occupation" name="father_occupation" class="form-control"></div>

<div class="col-md-4"><label>Mother Name</label><input id="mother_name" name="mother_name" class="form-control"></div>
<div class="col-md-4"><label>Mother Mobile</label><input id="mother_mobile" name="mother_mobile" class="form-control"></div>
<div class="col-md-4"><label>Mother Occupation</label><input id="mother_occupation" name="mother_occupation" class="form-control"></div>

<div class="col-md-4"><label>Guardian Name</label><input id="guardian_name" name="guardian_name" class="form-control"></div>
<div class="col-md-4"><label>Guardian Mobile</label><input id="guardian_mobile" name="guardian_mobile" class="form-control"></div>
<div class="col-md-4"><label>Guardian Occupation</label><input id="guardian_occupation" name="guardian_occupation" class="form-control"></div>
</div>
</div>
</div>

<div class="text-end">
<button class="btn btn-success px-4">Save Student</button>
</div>

</form>

<script>
function previewPhoto(input){
    document.getElementById('preview').src = URL.createObjectURL(input.files[0]);
}
function searchGuardian(){
fetch('ajax_guardian_search.php?q='+guardianSearch.value)
.then(r=>r.text()).then(d=>guardianResult.innerHTML=d);
}
class_id.addEventListener('change',()=>{
fetch('ajax_sections.php?class_id='+class_id.value)
.then(r=>r.text()).then(d=>section_id.innerHTML=d);
});
function selectGuardian(id,g){
guardian_id.value=id;
father_name.value=g.father_name;
father_mobile.value=g.father_mobile;
father_occupation.value=g.father_occupation;
mother_name.value=g.mother_name;
mother_mobile.value=g.mother_mobile;
mother_occupation.value=g.mother_occupation;
guardian_name.value=g.guardian_name;
guardian_mobile.value=g.guardian_mobile;
guardian_occupation.value=g.guardian_occupation;
guardianResult.innerHTML='';
}
</script>

<?php require_once "../includes/footer.php"; ?>
