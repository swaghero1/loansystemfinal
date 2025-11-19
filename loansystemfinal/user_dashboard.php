<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "db_connect.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user_id"];
$error = "";
$success = "";

// Helper
function e($s){ return htmlspecialchars($s ?? '', ENT_QUOTES); }

// LOGOUT
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

// PROFILE UPLOAD
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["profile_photo"]) && isset($_POST['profile_upload'])) {
    $targetDir = "uploads/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $fileName = basename($_FILES["profile_photo"]["name"]);
    $targetFilePath = $targetDir . $user_id . "_" . time() . "_" . $fileName;

    if (move_uploaded_file($_FILES["profile_photo"]["tmp_name"], $targetFilePath)) {
        $stmt = $conn->prepare("UPDATE users SET profile_photo = ? WHERE id = ?");
        $stmt->bind_param("si", $targetFilePath, $user_id);
        $stmt->execute();
        $stmt->close();
        $success = "Profile photo uploaded.";
    } else {
        $error = "Failed uploading profile photo.";
    }
}

// APPLY FOR LOAN
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["apply_loan"]) && !isset($_POST['profile_upload'])) {

    // Check active loan
    $checkLoan = $conn->prepare("SELECT id FROM loan WHERE user_id = ? AND status IN ('pending','approved') LIMIT 1");
    $checkLoan->bind_param("i", $user_id);
    $checkLoan->execute();
    $existingLoan = $checkLoan->get_result();
    $checkLoan->close();

    if ($existingLoan->num_rows > 0) {
        $error = "You already have an active loan. You cannot apply for a new loan until your current loan is fully paid.";
    } else {
        // Validate amount and inputs
        $allowedAmounts = [3000,5000,15000];
        $loan_amount = (int)($_POST['loan_amount'] ?? 0);
        if (!in_array($loan_amount, $allowedAmounts)) {
            $error = "Please select a valid loan amount.";
        } else {
            $kindofloan = trim($_POST['kindofloan'] ?? '');
            $phone = trim($_POST['phone_number'] ?? '');
            $address = trim($_POST['address'] ?? '');
            $months_to_pay = (int)($_POST['months_to_pay'] ?? 12);
            if ($months_to_pay <= 0) $months_to_pay = 12;

            // interest mapping
            $interestRates = [
                "Personal Loan" => 0.06,
                "Business Loan" => 0.07,
                "Home Loan" => 0.055,
                "Auto Loan" => 0.065,
                "Educational Loan" => 0.045
            ];
            $rate = $interestRates[$kindofloan] ?? 0.06;
            $monthly_payment = ($loan_amount + ($loan_amount * $rate)) / $months_to_pay;

            $uploadsDir = "uploads/";
            if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0777, true);

            function uploadFileLocal($field, $user_id, $uploadsDir) {
                if (!isset($_FILES[$field])) return null;
                if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) return null;
                $fn = $user_id . "_" . time() . "_" . basename($_FILES[$field]['name']);
                $dst = rtrim($uploadsDir, '/') . '/' . $fn;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $dst)) return $dst;
                return null;
            }

            $valid_id = uploadFileLocal("valid_id", $user_id, $uploadsDir);
            $id_with_address = uploadFileLocal("id_with_address", $user_id, $uploadsDir);
            $certificate_of_employment = uploadFileLocal("certificate_of_employment", $user_id, $uploadsDir);

            $stmt = $conn->prepare("INSERT INTO loan (user_id, kindofloan, loan_amount, phone_number, address, valid_id, id_with_address, certificate_of_employment, date_applied, due_date, monthly_payment, months_to_pay, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            $date_loaned = date('Y-m-d H:i:s');
            $due_date = date('Y-m-d', strtotime("+$months_to_pay months"));
            $stmt->bind_param("isdsssssssdi", $user_id, $kindofloan, $loan_amount, $phone, $address, $valid_id, $id_with_address, $certificate_of_employment, $date_loaned, $due_date, $monthly_payment, $months_to_pay);

            if ($stmt->execute()) {
                $success = "Loan applied successfully! Waiting for approval.";
            } else {
                $error = "Error submitting loan. Please try again.";
            }
            $stmt->close();
        }
    }
}

// FETCH USER INFO
$stmt = $conn->prepare("SELECT email, profile_photo, name FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// FETCH USER LOANS
$loanQuery = $conn->prepare("SELECT * FROM loan WHERE user_id = ? ORDER BY date_applied DESC");
$loanQuery->bind_param("i", $user_id);
$loanQuery->execute();
$loans = $loanQuery->get_result();
$loanQuery->close();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>User Dashboard | Hawak Kamay</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
/* KEEP CSS INTACT */
body { margin: 0; font-family: Poppins, sans-serif; background: linear-gradient(135deg,#0f001f,#2b0057); color:white; }
header{background:#000;padding:20px 40px;display:flex;justify-content:space-between;align-items:center;}
.logout-btn{background:#8b5cf6;border:none;color:white;padding:10px 20px;border-radius:30px;font-weight:bold;cursor:pointer;}
.dashboard{display:flex;gap:40px;padding:40px;flex-wrap:wrap;}
.sidebar{flex:1;max-width:300px;background:rgba(255,255,255,0.05);border-radius:20px;padding:20px;text-align:center;}
.main{flex:3;background:rgba(255,255,255,0.05);border-radius:20px;padding:30px;}
.loan-card {background:rgba(255,255,255,0.1); padding:10px; margin-bottom:10px; border-radius:10px;}
button.upload-btn {margin-top:10px; background:#4b0082; color:white; border:none; padding:8px 12px; border-radius:6px; cursor:pointer;}
.modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); justify-content:center; align-items:center; z-index:1000; }
.modal-content { background:white; padding:20px; border-radius:10px; max-width:700px; width:90%; max-height:90%; overflow:auto; position:relative; color:black; }
.close { position:absolute; top:10px; right:15px; cursor:pointer; font-size:20px; font-weight:bold; }
.modal img { max-width:100%; margin-bottom:10px; border-radius:6px; }
.loan-form { display: flex; flex-direction: column; gap: 12px; }
.loan-form label { font-weight: 600; margin-top: 8px; }
.loan-form input[type="text"], .loan-form input[type="number"], .loan-form input[type="file"], .loan-form select { padding: 10px; border-radius: 6px; border: 1px solid #ddd; font-size: 14px; width: 100%; box-sizing: border-box; background: rgba(255,255,255,0.9); color: #000; }
.loan-form button.apply-btn { background: #6c3ac1; color: #fff; border: none; padding: 12px; font-size: 16px; font-weight: bold; border-radius: 10px; margin-top: 10px; cursor: pointer; transition: background 0.3s ease; }
.loan-form button.apply-btn:hover { background: #4b0082; }
.payment-status { margin-top:10px; padding:10px; background:rgba(0,0,0,0.1); border-radius:8px; }
.payment-status div { display:block; padding:6px 0; }
.paid { color:gray; font-weight:bold; opacity:0.85; }
.unpaid { color:#fff; font-weight:600; }
.alert { padding:10px; border-radius:8px; margin-bottom:10px; }
.alert-error { background:#ff4d4f; color:#fff; }
.alert-success { background:#22c55e; color:#fff; }
.preview { max-width:120px; border-radius:8px; cursor:pointer; border:2px solid #ddd; margin-top:8px; }
</style>
</head>
<body>
<header>
  <h1>Hawak Kamay</h1>
  <form method="POST" style="display:flex; gap:8px; align-items:center;">
    <button class="logout-btn" name="logout">Logout</button>
  </form>
</header>

<div class="dashboard">
  <div class="sidebar">
    <form method="POST" enctype="multipart/form-data">
      <img src="<?= e($user['profile_photo'] ?? 'default.png') ?>" alt="Profile" width="120" height="120" style="border-radius:50%;object-fit:cover;">
      <input type="file" name="profile_photo" accept="image/*">
      <input type="hidden" name="profile_upload" value="1">
      <button class="upload-btn" type="submit">Upload</button>
    </form>

    <?php if(!empty($error)): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if(!empty($success)): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <h3>My Uploaded Documents</h3>
    <?php
    $stmt = $conn->prepare("SELECT valid_id, id_with_address, certificate_of_employment FROM loan WHERE user_id=? ORDER BY date_applied DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $displayed = [];
    while($row = $res->fetch_assoc()):
    ?>
      <?php foreach(['valid_id','id_with_address','certificate_of_employment'] as $doc): ?>
        <?php if(!empty($row[$doc]) && !in_array($row[$doc], $displayed)): 
            $displayed[] = $row[$doc];
            $path = $row[$doc];
            // normalize path
            if (!file_exists(__DIR__ . '/' . $path) && file_exists(__DIR__ . '/uploads/' . $path)) $path = 'uploads/' . $path;
        ?>
          <div class="loan-card">
            <p><?= ucfirst(str_replace("_"," ",$doc)); ?></p>
            <img src="<?= e($path) ?>" alt="<?= e($doc) ?>" class="preview" onclick="openModal('<?= e($path) ?>')">
            <br>
            <button type="button" onclick="openModal('<?= e($path) ?>')">View</button>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php endwhile; $stmt->close(); ?>
  </div>

  <div class="main">
    <h2>Good Day, <?= e($user['name'] ?? 'User') ?>! Apply for a Loan?</h2>
    <form method="POST" enctype="multipart/form-data" class="loan-form">
      <label>Loan Type:</label>
      <select name="kindofloan" required>
        <option value="">Select Loan Type</option>
        <option value="Personal Loan">Personal Loan 5% - 7%</option>
        <option value="Business Loan">Business Loan 6% - 8%</option>
        <option value="Home Loan">Home Loan 4.5% - 6.5%</option>
        <option value="Auto Loan">Auto Loan5% - 7.5%</option>
        <option value="Educational Loan">Educational Loan 3.5% - 4%</option>
      </select>

      <label>Amount (₱):</label>
      <div style="display:flex; gap:10px; margin-bottom:10px;">
          <label><input type="radio" name="loan_amount" value="3000" required> ₱3,000</label>
          <label><input type="radio" name="loan_amount" value="5000"> ₱5,000</label>
          <label><input type="radio" name="loan_amount" value="15000"> ₱15,000</label>
      </div>

      <label>Phone Number:</label>
      <input type="text" name="phone_number" placeholder="Enter Phone Number" required>
      <label>Address:</label>
      <input type="text" name="address" placeholder="Enter Address" required>
      <label>Months to Pay:</label>
      <select name="months_to_pay" required>
        <option value="6">6 months</option>
        <option value="12">12 months</option>
        <option value="24">24 months</option>
      </select>
      <label>Valid ID:</label>
      <input type="file" name="valid_id" required>
      <label>ID with Address:</label>
      <input type="file" name="id_with_address" required>
      <label>Certificate of Employment:</label>
      <input type="file" name="certificate_of_employment" required>
      <button type="submit" name="apply_loan" class="apply-btn">Apply Now</button>
    </form>

    <h2 style="margin-top:30px;">My Loans - (Please pay on your nearest Hawak-Kamay Branch)</h2>
    <?php
    // iterate loans
    while($loan = $loans->fetch_assoc()):
        $loan_id = (int)$loan["id"];
        $stmt2 = $conn->prepare("SELECT id, month, status FROM payments WHERE loan_id=? ORDER BY month ASC");
        $stmt2->bind_param("i", $loan_id);
        $stmt2->execute();
        $payments = $stmt2->get_result();
    ?>
      <div class="loan-card" id="loan_card_<?= $loan_id ?>">
        <p><strong><?= e($loan["kindofloan"]); ?></strong> - ₱<?= number_format($loan["loan_amount"],2); ?></p>
        <p>Status: <b><?= e(ucfirst($loan["status"])); ?></b></p>

        <?php if($loan["status"] === "approved"): ?>
          <div class="payment-status" id="payment_status_<?= $loan_id ?>">
            <h4>Payment Schedule:</h4>
            <?php while($p = $payments->fetch_assoc()):
                $displayMonth = date("M Y", strtotime($p["month"]));
                $amount = number_format($loan['monthly_payment'],2);
                $cls = ($p["status"]==='paid') ? 'paid' : 'unpaid';
            ?>
              <div class="<?= $cls ?>" id="user_payment_<?= (int)$p['id'] ?>">
                <?= e($displayMonth) ?> — ₱<?= $amount ?> — <?= strtoupper(e($p["status"])) ?>
              </div>
            <?php endwhile; ?>
          </div>
        <?php else: ?>
          <div class="payment-status">
            <small>No payment schedule yet. Wait for admin approval.</small>
          </div>
        <?php endif; ?>
      </div>
    <?php
        $stmt2->close();
    endwhile;
    ?>
  </div>
</div>

<!-- Modal for viewing documents -->
<div class="modal" id="docModal">
  <div class="modal-content">
    <span class="close" onclick="closeModal()">&times;</span>
    <img id="modalImage" src="">
  </div>
</div>

<script>
// open image modal
function openModal(src){
  document.getElementById('modalImage').src = src;
  document.getElementById('docModal').style.display = 'flex';
}
function closeModal(){
  document.getElementById('docModal').style.display = 'none';
}

// Polling to refresh payments every 6 seconds (so user sees admin updates live)
function refreshPaymentsForLoan(loanId){
    fetch('user_dashboard.php?fetch_payments=1&loan_id=' + encodeURIComponent(loanId))
    .then(r => r.json())
    .then(data => {
        if (!data || !Array.isArray(data)) return;
        const container = document.getElementById('payment_status_' + loanId);
        if (!container) return;
        // rebuild innerHTML
        let html = '<h4>Payment Schedule:</h4>';
        data.forEach(p => {
            const cls = (p.status === 'paid') ? 'paid' : 'unpaid';
            html += `<div class="${cls}" id="user_payment_${p.id}">${p.display} — ₱${p.amount} — ${p.status.toUpperCase()}</div>`;
        });
        container.innerHTML = html;
    }).catch(()=>{/* silent */});
}

// find all loan cards that are approved and start polling
function startPolling(){
    document.querySelectorAll('[id^="payment_status_"]').forEach(div => {
        const loanId = div.id.replace('payment_status_','');
        // initial fetch
        refreshPaymentsForLoan(loanId);
        // set interval
        setInterval(()=> refreshPaymentsForLoan(loanId), 6000);
    });
}

// When page loads start polling
window.addEventListener('load', startPolling);
</script>

</body>
</html>
