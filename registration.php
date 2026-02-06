<?php
session_start();

// Strict Gate: Check for verified session
if (!isset($_SESSION['verified_enquiry'])) {
    header("Location: verify.php");
    exit;
}

$data = $_SESSION['verified_enquiry'];

// Pre-fill variables from Session Data
$enquiry_id = $data['enquiry_id'] ?? '';
$full_name = $data['full_name'] ?? '';
$course = $data['course'] ?? '';
$enrolment_no = $data['enrolment_no'] ?? ''; // Might not be set in enquiries table usually, but code supports it
$email = $data['email'] ?? '';
$phone = $data['phone'] ?? ''; // For JS use if needed
$address = $data['address'] ?? '';
$category = $data['category'] ?? '';
$preferred_timing = $data['preferred_timing'] ?? '';

// Split Full Name into Surname, First Name, Middle Name
$parts = explode(' ', trim($full_name));
$surname = '';
$firstName = '';
$middleName = '';

if (count($parts) >= 3) {
    $surname = $parts[0];
    $firstName = $parts[1];
    $middleName = implode(' ', array_slice($parts, 2));
} elseif (count($parts) == 2) {
    $surname = $parts[0];
    $firstName = $parts[1];
} else {
    $firstName = $parts[0];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Registration Form - IDEMI</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
</head>

<body>
    <div class="theme-toggle">
        <button id="themeBtn" title="Toggle Light/Dark Mode">🌓</button>
    </div>
    <div class="container">
        <div class="form-card">
            <header class="modern-header">
                <img src="images/idemi_logo.png" alt="IDEMI Logo" class="header-logo">
                <div class="header-content">
                    <h1>Official Registration</h1>
                    <p>Institute for Design of Electrical Measuring Instruments</p>
                </div>
            </header>

            <form id="registrationForm">
                <input type="hidden" name="enquiryId" id="enquiryId"
                    value="<?php echo htmlspecialchars($enquiry_id); ?>">

                <!-- Section 1: Official Details -->
                <div class="form-section active" id="section1">
                    <h2 class="section-title"><span class="step-num">01</span> Admission Details</h2>

                    <div class="row">
                        <div class="form-group">
                            <label for="enrollmentNo">Enrollment-Cum-Batch No
                                <?php if (!$enrolment_no)
                                    echo '<span style="font-size:10px;color:var(--text-secondary);">(Auto-Generated if empty)</span>'; ?></label>
                            <input type="text" id="enrollmentNo" name="enrollmentNo"
                                placeholder="STU-YYYY-BATCH-NO (Leave empty to auto-generate)"
                                value="<?php echo htmlspecialchars($enrolment_no); ?>" <?php if ($enrolment_no)
                                       echo 'readonly class="readonly-input"'; ?>>
                        </div>
                        <div class="form-group">
                            <label for="date">Registration Date</label>
                            <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="course">Course Name</label>
                        <?php if ($course): ?>
                            <input type="text" id="course" name="course" value="<?php echo htmlspecialchars($course); ?>"
                                required readonly class="readonly-input">
                        <?php else: ?>
                            <select id="course" name="course" class="modern-select" required
                                style="width:100%; padding:12px; border-radius:12px; background:var(--bg-input); color:var(--text-primary); border:1px solid var(--border-glass);">
                                <option value="" disabled selected>Select a Course</option>
                            </select>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="form-group" style="flex: 1;">
                            <label for="preferredTiming">Preferred Timing</label>
                            <select id="preferredTiming" name="preferredTiming" class="modern-select" required
                                style="width:100%; padding:12px; border-radius:12px; background:var(--bg-input); color:var(--text-primary); border:1px solid var(--border-glass);">
                                <option value="" disabled <?php echo !$preferred_timing ? 'selected' : ''; ?>>Select
                                    Timing</option>
                                <option value="08:00 AM - 10:00 AM" <?php echo ($preferred_timing == '08:00 AM - 10:00 AM') ? 'selected' : ''; ?>>08:00 AM - 10:00 AM</option>
                                <option value="10:00 AM - 12:00 PM" <?php echo ($preferred_timing == '10:00 AM - 12:00 PM') ? 'selected' : ''; ?>>10:00 AM - 12:00 PM</option>
                                <option value="12:00 PM - 02:00 PM" <?php echo ($preferred_timing == '12:00 PM - 02:00 PM') ? 'selected' : ''; ?>>12:00 PM - 02:00 PM</option>
                                <option value="02:00 PM - 04:00 PM" <?php echo ($preferred_timing == '02:00 PM - 04:00 PM') ? 'selected' : ''; ?>>02:00 PM - 04:00 PM</option>
                                <option value="04:00 PM - 06:00 PM" <?php echo ($preferred_timing == '04:00 PM - 06:00 PM') ? 'selected' : ''; ?>>04:00 PM - 06:00 PM</option>
                            </select>
                        </div>
                        <div class="form-group" style="flex: 1;" id="batchSelectionGroup">
                            <label for="batchId">Available Batches</label>
                            <select id="batchId" name="batchId" class="modern-select" required
                                style="width:100%; padding:12px; border-radius:12px; background:var(--bg-input); color:var(--text-primary); border:1px solid var(--border-glass);">
                                <option value="" disabled selected>Select a Batch</option>
                            </select>
                            <p id="batchStatusMsg"
                                style="font-size: 12px; margin-top: 5px; color: var(--text-secondary);">
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Personal Information -->
                <div class="form-section" id="section2">
                    <h2 class="section-title"><span class="step-num">02</span> Personal Information</h2>

                    <div class="row">
                        <div class="form-group">
                            <label for="surname">Surname</label>
                            <input type="text" id="surname" name="surname" placeholder="CAPITAL LETTERS"
                                value="<?php echo htmlspecialchars($surname); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="firstName">First Name</label>
                            <input type="text" id="firstName" name="firstName" placeholder="CAPITAL LETTERS"
                                value="<?php echo htmlspecialchars($firstName); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="middleName">Middle Name</label>
                            <input type="text" id="middleName" name="middleName" placeholder="CAPITAL LETTERS"
                                value="<?php echo htmlspecialchars($middleName); ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group">
                            <label for="fatherName">Father's Name</label>
                            <input type="text" id="fatherName" name="fatherName" placeholder="CAPITAL LETTERS" required>
                        </div>
                        <div class="form-group">
                            <label for="motherName">Mother's Name</label>
                            <input type="text" id="motherName" name="motherName" placeholder="CAPITAL LETTERS" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group">
                            <label for="dob">Date of Birth</label>
                            <input type="date" id="dob" name="dob" required>
                        </div>
                        <div class="form-group">
                            <label>Gender</label>
                            <div class="modern-chips">
                                <label class="chip">
                                    <input type="radio" name="gender" value="Male" required>
                                    <span>Male</span>
                                </label>
                                <label class="chip">
                                    <input type="radio" name="gender" value="Female" required>
                                    <span>Female</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Category / Caste</label>
                        <div class="modern-chips">
                            <label class="chip"><input type="radio" name="category" value="SC"
                                    required><span>SC</span></label>
                            <label class="chip"><input type="radio" name="category" value="ST"
                                    required><span>ST</span></label>
                            <label class="chip"><input type="radio" name="category" value="OBC"
                                    required><span>OBC</span></label>
                            <label class="chip"><input type="radio" name="category" value="General"
                                    required><span>General</span></label>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Contact & Documents -->
                <div class="form-section" id="section3">
                    <h2 class="section-title"><span class="step-num">03</span> Contact & Documents</h2>

                    <div class="row">
                        <div class="form-group">
                            <label for="phoneMobile">Mobile No</label>
                            <input type="tel" id="phoneMobile" name="phoneMobile" placeholder="10-digit number"
                                pattern="[0-9]{10}" required value="<?php echo htmlspecialchars($phone); ?>">
                        </div>
                        <div class="form-group">
                            <label for="altMobile">Alt Mobile No</label>
                            <input type="tel" id="altMobile" name="altMobile" placeholder="10-digit number"
                                pattern="[0-9]{10}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">E-mail ID</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email); ?>"
                            required>
                    </div>

                    <div class="row">
                        <div class="form-group">
                            <label for="identityType">Identity Document</label>
                            <select id="identityType" name="identityType" class="modern-select" required
                                style="width:100%; padding:12px; border-radius:12px; background:var(--bg-input); color:var(--text-primary); border:1px solid var(--border-glass);">
                                <option value="" disabled selected>Select Document Type</option>
                                <option value="Aadhar Card">Aadhar Card</option>
                                <option value="PAN Card">PAN Card</option>
                                <option value="Voter ID">Voter ID</option>
                                <option value="Driving License">Driving License</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="identityNo">Document Number</label>
                            <input type="text" id="identityNo" name="identityNo" placeholder="Enter ID number" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="address">Permanent Address</label>
                        <textarea id="address" name="address" rows="2"
                            required><?php echo htmlspecialchars($address); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label>Training Objective</label>
                        <div class="modern-chips">
                            <label class="chip">
                                <input type="radio" name="trainingObjective" value="Self Employment" required>
                                <span>Self Employment</span>
                            </label>
                            <label class="chip">
                                <input type="radio" name="trainingObjective" value="Wage Employment" required>
                                <span>Wage Employment</span>
                            </label>
                            <label class="chip">
                                <input type="radio" name="trainingObjective" value="Not Decided" required>
                                <span>Not Decided</span>
                            </label>
                        </div>
                    </div>

                    <div class="row">
                        <div class="form-group">
                            <label for="userPhoto">Applicant's Photo</label>
                            <input type="file" id="userPhoto" name="userPhoto" accept="image/*" required>
                        </div>
                        <div class="form-group">
                            <label for="userSignature">Applicant's Signature</label>
                            <input type="file" id="userSignature" name="userSignature" accept="image/*" required>
                        </div>
                    </div>
                </div>

                <div class="form-footer">
                    <button type="submit" id="submitBtn">
                        <span class="btn-text">Complete Registration</span>
                        <div class="btn-icon">✓</div>
                    </button>
                    <p id="statusMessage"></p>
                </div>
            </form>
        </div>
    </div>
    <script src="registration.js"></script>
</body>

</html>