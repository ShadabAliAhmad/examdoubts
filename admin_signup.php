<?php
require_once "config/db.php";

/* =====================================================
   ONE-TIME SIGNUP LOCK (Super Admin only once)
===================================================== */
$adminCount = $conn->query("SELECT COUNT(*) FROM staff WHERE is_deleted = 0")->fetchColumn();
if ($adminCount > 0) {

    // Error page ke variables
    $code    = 403;
    $title   = 'Signup Disabled';
    $message = 'The Super Administrator account has already been created. For security reasons, further registrations are not allowed.';
    $buttons = [
        [
            'text'  => 'View Administrator',
            'link'  => 'admin_view.php',
            'class' => 'btn-warning'
        ],
        [
            'text'  => 'Login',
            'link'  => 'login.php',
            'class' => 'btn-success'
        ]
    ];

    http_response_code(403);

    require __DIR__ . '/errors/error.php';
    exit;
}


$success = "";
$error   = "";

/* =====================================================
   DATE CONVERTER (DD-MM-YYYY → YYYY-MM-DD)
===================================================== */
function formatDate($date)
{
    if (!$date) return null;
    $p = explode('-', $date);
    return (count($p) === 3) ? "{$p[2]}-{$p[1]}-{$p[0]}" : null;
}

/* =====================================================
   SAFE FILENAME HELPER (NEW)
===================================================== */
function safeFileName($string)
{
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9]+/', '_', $string);
    return trim($string, '_');
}

/* =====================================================
   FORM SUBMIT
===================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $staff_code = trim($_POST['staff_code'] ?? '');
    $name       = trim($_POST['name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $mobile     = $_POST['mobile'] ?? null;
    $dob        = formatDate($_POST['dob'] ?? null);
    $gender     = $_POST['gender'] ?? null;
    $father     = $_POST['father_name'] ?? null;
    $mother     = $_POST['mother_name'] ?? null;
    $qualification = $_POST['qualification'] ?? null;
    $experience = $_POST['experience_years'] ?? null;
    $joining    = formatDate($_POST['joining_date'] ?? null);
    $govt_type  = $_POST['govt_id_type'] ?? null;
    $govt_no    = $_POST['govt_id_number'] ?? null;
    $address    = $_POST['address'] ?? null;

    if ($staff_code === "" || $name === "" || $email === "" || $password === "") {
        $error = "Please fill all required fields.";
    } else {

        /* ---- ROLE CHECK ---- */
        $role = $conn->query("SELECT id FROM roles WHERE name='Super Admin' LIMIT 1")->fetch();
        if (!$role) {
            $conn->prepare(
                "INSERT INTO roles (name, permissions, is_active)
                 VALUES ('Super Admin', '[\"All\"]', 1)"
            )->execute();
            $role_id = $conn->lastInsertId();
        } else {
            $role_id = $role['id'];
        }

        /* ---- EMAIL CHECK ---- */
        $chk = $conn->prepare("SELECT id FROM staff WHERE email=?");
        $chk->execute([$email]);
        if ($chk->rowCount() > 0) {
            $error = "Email already exists.";
        } else {

            /* =====================================================
               PHOTO UPLOAD (UPDATED – DESIGN UNCHANGED)
            ===================================================== */
            $photo = null;

            if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {

                $uploadDir = "uploads/staff_photo/";

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'webp'];

                if (!in_array($ext, $allowed)) {
                    $error = "Only JPG, PNG, WEBP images are allowed.";
                } else {

                    $safeName = safeFileName($name);
                    $safeCode = safeFileName($staff_code);
                    $timePart = date('Hi_dmy'); // HHMM_DDMMYY

                    $fileName = "{$safeName}_{$safeCode}_{$timePart}.{$ext}";
                    $filePath = $uploadDir . $fileName;

                    // SAME minute = same filename → replace
                    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $filePath)) {
                        $error = "Photo upload failed.";
                    } else {
                        $photo = $filePath; // store path in DB
                    }
                }
            }

            if ($error === "") {

                $hashed = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $conn->prepare("
                    INSERT INTO staff (
                        role_id, staff_code, name, email, mobile, dob, gender,
                        father_name, mother_name, qualification, experience_years,
                        joining_date, govt_id_type, govt_id_number, address, photo,
                        password, is_active, is_deleted, created_by, updated_by
                    ) VALUES (
                        ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,0,NULL,NULL
                    )
                ");

                if ($stmt->execute([
                    $role_id,
                    $staff_code,
                    $name,
                    $email,
                    $mobile,
                    $dob,
                    $gender,
                    $father,
                    $mother,
                    $qualification,
                    $experience,
                    $joining,
                    $govt_type,
                    $govt_no,
                    $address,
                    $photo,
                    $hashed
                ])) {
                    $success = "The Super Administrator account has been created successfully. You will be redirected to the sign-in page momentarily.";
                    header("refresh:5;url=login.php");
                } else {
                    $error = "Something went wrong.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Create Super Admin</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">

    <style>
        .photo-box {
            border: 2px dashed #d0d5dd;
            border-radius: 8px;
            height: 210px;
            width: 100%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            cursor: pointer;
            overflow: hidden;
            background: #fff;
        }

        .photo-box img {
            max-width: 100%;
            max-height: 140px;
            object-fit: contain;
            display: block;
            margin-bottom: 10px;
        }

        .photo-box:hover {
            border-color: #dc3534;
            background: #fff5f5;
            transition: all 0.25s ease;
        }
    </style>
</head>

<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">

<div class="card shadow-sm" style="max-width:1100px;width:100%;">

    <div class="card-header bg-success text-white text-center fs-5 fw-bold">CREATE SUPER ADMIN</div>

    <div class="card-body p-4">

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="row g-4 mb-4">

                <div class="col-md-2 text-center">
                    <div class="photo-box mx-auto" onclick="document.getElementById('photo').click()">
                        <img id="preview" src="assets/images/user-placeholder.png" alt="Photo">
                        <small class="text-muted">Upload Photo</small>
                        <input type="file" name="photo" id="photo" class="d-none" accept="image/*" onchange="previewImg()">
                    </div>
                </div>

                <div class="col-md-10">
                    <h6 class="text-muted mb-3">Account Credentials</h6>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <input class="form-control" name="staff_code" placeholder="Staff Code *" required>
                        </div>
                        <div class="col-md-3">
                            <input class="form-control" name="name" placeholder="Full Name *" required>
                        </div>
                        <div class="col-md-3">
                            <input class="form-control" name="email" placeholder="Email *" required>
                        </div>
                        <div class="col-md-3">
                            <input class="form-control" type="password" name="password" placeholder="Password *" required>
                        </div>

                        <div class="col-md-3">
                            <select class="form-control" name="gender">
                                <option value="">Gender</option>
                                <option>Male</option>
                                <option>Female</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <input class="form-control date-input" name="dob" placeholder="DOB DD-MM-YYYY">
                        </div>

                        <div class="col-md-3">
                            <input class="form-control" name="mobile" placeholder="Mobile">
                        </div>

                        <div class="col-md-3">
                            <input class="form-control date-input" name="joining_date" placeholder="Joining Date DD-MM-YYYY">
                        </div>

                        <div class="col-md-3">
                            <input class="form-control" name="govt_id_type" placeholder="Govt ID Type">
                        </div>

                        <div class="col-md-3">
                            <input class="form-control" name="govt_id_number" placeholder="Govt ID Number">
                        </div>
                    </div>
                </div>
            </div>

            <hr>

            <h6 class="text-muted mb-3">Personal & Background</h6>

            <div class="row g-3">
                <div class="col-md-3">
                    <input class="form-control" name="father_name" placeholder="Father Name">
                </div>
                <div class="col-md-3">
                    <input class="form-control" name="mother_name" placeholder="Mother Name">
                </div>
                <div class="col-md-3">
                    <input class="form-control" name="qualification" placeholder="Qualification">
                </div>
                <div class="col-md-3">
                    <input class="form-control" name="experience_years" placeholder="Experience (Yrs)">
                </div>

                <div class="col-md-12">
                    <textarea class="form-control" name="address" placeholder="Address"></textarea>
                </div>
            </div>

            <div class="text-end mt-4">
                <button class="btn btn-success">
                    Register Super Admin
                </button>
            </div>

        </form>
    </div>
</div>

</body>


    <script>
        function previewImg() {
            const f = document.getElementById('photo').files[0];
            const r = new FileReader();
            r.onload = e => document.getElementById('preview').src = e.target.result;
            if (f) r.readAsDataURL(f);
        }
        document.querySelectorAll('.date-input').forEach(i => {
            i.addEventListener('input', () => {
                let v = i.value.replace(/\D/g, '').slice(0, 8);
                if (v.length >= 5) i.value = v.slice(0, 2) + '-' + v.slice(2, 4) + '-' + v.slice(4);
                else if (v.length >= 3) i.value = v.slice(0, 2) + '-' + v.slice(2);
                else i.value = v;
            });
        });
    </script>

</body>

</html>