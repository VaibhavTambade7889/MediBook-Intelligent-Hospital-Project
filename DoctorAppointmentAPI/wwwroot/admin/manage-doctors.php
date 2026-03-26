<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

$currentUser = $auth->getCurrentUser();
if (!$currentUser || $currentUser['type'] !== 'user' || $currentUser['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$error = '';

// Handle add/edit
if (isset($_POST['save_doctor'])) {
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'] ?? '';
    $specialization = sanitize($_POST['specialization']);
    $qualification = sanitize($_POST['qualification']);
    $experience = (int)$_POST['experience_years'];
    $fee = (float)$_POST['consultation_fee'];
    $phone = sanitize($_POST['phone']);
    $bio = sanitize($_POST['bio']);

    if ($doctor_id == 0) {
        // Insert new doctor
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO doctors (full_name, email, password, specialization, qualification, experience_years, consultation_fee, phone, bio) 
                VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9)";
        $result = executeQuery($conn, $sql, [$full_name, $email, $hashed, $specialization, $qualification, $experience, $fee, $phone, $bio]);
        if ($result) $message = "Doctor added successfully.";
        else $error = "Failed to add doctor.";
    } else {
        // Update existing
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $sql = "UPDATE doctors SET full_name=$1, email=$2, password=$3, specialization=$4, qualification=$5, experience_years=$6, consultation_fee=$7, phone=$8, bio=$9 WHERE doctor_id=$10";
            $result = executeQuery($conn, $sql, [$full_name, $email, $hashed, $specialization, $qualification, $experience, $fee, $phone, $bio, $doctor_id]);
        } else {
            $sql = "UPDATE doctors SET full_name=$1, email=$2, specialization=$3, qualification=$4, experience_years=$5, consultation_fee=$6, phone=$7, bio=$8 WHERE doctor_id=$9";
            $result = executeQuery($conn, $sql, [$full_name, $email, $specialization, $qualification, $experience, $fee, $phone, $bio, $doctor_id]);
        }
        if ($result) $message = "Doctor updated successfully.";
        else $error = "Failed to update doctor.";
    }
    // Redirect to avoid resubmission
    header("Location: manage-doctors.php?msg=" . urlencode($message) . "&error=" . urlencode($error));
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $doctor_id = (int)$_GET['delete'];
    $sql = "DELETE FROM doctors WHERE doctor_id = $1";
    if (executeQuery($conn, $sql, [$doctor_id])) {
        $message = "Doctor deleted.";
    } else {
        $error = "Cannot delete doctor with existing appointments.";
    }
    header("Location: manage-doctors.php?msg=" . urlencode($message) . "&error=" . urlencode($error));
    exit;
}

// Get messages
if (isset($_GET['msg'])) $message = $_GET['msg'];
if (isset($_GET['error'])) $error = $_GET['error'];

// Fetch all doctors
$doctors = getAllDoctors($conn);
?>
<?php
$page_title = 'Manage Doctors';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>
<div class="dashboard-header-title" style="margin-bottom: 2rem;">
    <h1 style="font-size: 2.5rem;"><i class="fas fa-user-md text-gradient"></i> Manage Doctors</h1>
</div>

        <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

        <!-- Add New Doctor Button -->
        <button class="btn btn-primary" onclick="window.scrollTo(0, 0); document.getElementById('doctorFormWrapper').style.display='block'; document.getElementById('formTitle').innerText='Add New Doctor'; document.getElementById('doctor_id').value='0'; clearForm();" style="margin-bottom: 2rem;">
            <i class="fas fa-plus"></i> Add New Doctor
        </button>

        <!-- Doctor Form (inline form section) -->
        <div id="doctorFormWrapper" class="form-section glass-card" style="display: none; margin-bottom: 3rem;">
            <h2 id="formTitle" style="margin-bottom: 1.5rem;">Add New Doctor</h2>
            <form method="POST">
                <input type="hidden" name="doctor_id" id="doctor_id" value="0">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" id="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Password <small class="text-muted">(leave blank to keep current)</small></label>
                        <input type="password" name="password" id="password" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Specialization</label>
                        <input type="text" name="specialization" id="specialization" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Qualification</label>
                        <input type="text" name="qualification" id="qualification" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Experience (years)</label>
                        <input type="number" name="experience_years" id="experience_years" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Consultation Fee ($)</label>
                        <input type="number" step="0.01" name="consultation_fee" id="consultation_fee" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" id="phone" class="form-control">
                    </div>
                </div>
                <div class="form-group" style="margin-top: 1.5rem;">
                    <label>Bio</label>
                    <textarea name="bio" id="bio" rows="4" class="form-control"></textarea>
                </div>
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" name="save_doctor" class="btn btn-primary"><i class="fas fa-save"></i> Save Doctor</button>
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('doctorFormWrapper').style.display='none';"><i class="fas fa-times"></i> Cancel</button>
                </div>
            </form>
        </div>

        <!-- Doctors List -->
        <div class="table-wrapper">
            <h2>Current Doctors</h2>
            <div style="overflow-x: auto;">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Specialization</th>
                            <th>Email & Phone</th>
                            <th>Fee</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($doctors as $doc): ?>
                        <tr>
                            <td>#<?php echo $doc['doctor_id']; ?></td>
                            <td><strong>Dr. <?php echo htmlspecialchars($doc['full_name']); ?></strong></td>
                            <td><span class="badge badge-completed"><?php echo htmlspecialchars($doc['specialization']); ?></span></td>
                            <td>
                                <div><?php echo $doc['email']; ?></div>
                                <small class="text-muted"><?php echo $doc['phone']; ?></small>
                            </td>
                            <td><strong>$<?php echo number_format($doc['consultation_fee'], 2); ?></strong></td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn btn-secondary btn-icon" title="Edit Doctor" onclick="editDoctor(<?php echo htmlspecialchars(json_encode($doc)); ?>)"><i class="fas fa-edit"></i></button>
                                    <a href="?delete=<?php echo $doc['doctor_id']; ?>" class="btn btn-danger btn-icon" title="Delete Doctor" onclick="return confirm('Archive/Delete this doctor?')"><i class="fas fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <script>
    function editDoctor(doc) {
        window.scrollTo(0, 0);
        document.getElementById('doctorFormWrapper').style.display = 'block';
        document.getElementById('formTitle').innerText = 'Edit Doctor: ' + doc.full_name;
        document.getElementById('doctor_id').value = doc.doctor_id;
        document.getElementById('full_name').value = doc.full_name;
        document.getElementById('email').value = doc.email;
        document.getElementById('password').value = ''; // leave blank
        document.getElementById('specialization').value = doc.specialization;
        document.getElementById('qualification').value = doc.qualification || '';
        document.getElementById('experience_years').value = doc.experience_years || '';
        document.getElementById('consultation_fee').value = doc.consultation_fee || '';
        document.getElementById('phone').value = doc.phone || '';
        document.getElementById('bio').value = doc.bio || '';
    }
    function clearForm() {
        document.getElementById('full_name').value = '';
        document.getElementById('email').value = '';
        document.getElementById('password').value = '';
        document.getElementById('specialization').value = '';
        document.getElementById('qualification').value = '';
        document.getElementById('experience_years').value = '';
        document.getElementById('consultation_fee').value = '';
        document.getElementById('phone').value = '';
        document.getElementById('bio').value = '';
    }
    </script>
<?php require_once '../includes/footer.php'; ?>