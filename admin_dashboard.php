<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Training System</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="admin-dashboard-body">
    <div class="dashboard-wrapper">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <img src="images/idemi_logo.png" alt="IDEMI Logo" class="sidebar-logo">
            </div>

            <nav class="sidebar-nav">
                <button class="nav-btn active" onclick="switchTab('enquiries')">
                    <span class="icon">📋</span> Enquiries
                </button>
                <button class="nav-btn" onclick="switchTab('admissions')">
                    <span class="icon">🎓</span> Admissions
                </button>
                <button class="nav-btn" onclick="switchTab('confirmed')">
                    <span class="icon">✅</span> Confirmed
                </button>
                <button class="nav-btn" onclick="switchTab('batches')">
                    <span class="icon">📦</span> Batch Master
                </button>
                <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin'): ?>
                    <button class="nav-btn" onclick="switchTab('staff')">
                        <span class="icon">👥</span> Staff Management
                    </button>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <div class="user-profile">
                    <div class="avatar-circle">
                        <?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?>
                    </div>
                    <div class="user-info">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
                        <a href="logout.php" class="logout-link">Logout</a>
                    </div>
                    <button id="themeToggle" class="theme-btn-sidebar" title="Toggle Theme">
                        🌙
                    </button>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="main-content">
            <section id="enquiries" class="dashboard-section tab-content active">
                <div class="section-header">
                    <h2>Manage Enquiries</h2>
                    <div class="stats-cards">
                        <div class="stat-card">
                            <span class="stat-label">Total Enquiries</span>
                            <span id="totalEnquiries" class="stat-value">-</span>
                        </div>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Course</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Details</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="enquiryTableBody">
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="admissions" class="dashboard-section tab-content">
                <div class="section-header">
                    <h2>Admissions & Fee Management</h2>
                    <div class="stats-cards">
                        <a href="registration.php" class="btn-primary"
                            style="display:flex;align-items:center;gap:8px;text-decoration:none;padding:10px 20px;">
                            <span>+ Register Student</span>
                        </a>
                        <div class="stat-card">
                            <span class="stat-label">Total Admissions</span>
                            <span id="totalAdmissions" class="stat-value">-</span>
                        </div>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Enrolment-Cum-Batch No</th>
                                <th>Enquiry ID</th>
                                <th>Student Name</th>
                                <th>Admission Date</th>
                                <th>Total Fees</th>
                                <th>Paid</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="admissionTableBody">
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="confirmed" class="dashboard-section tab-content">
                <div class="section-header">
                    <h2>Confirmed Students (Paid)</h2>
                    <div class="stats-cards">
                        <div class="stat-card">
                            <span class="stat-label">Total Confirmed</span>
                            <span id="totalConfirmed" class="stat-value">-</span>
                        </div>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Enrolment No</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Join Date</th>
                                <th>Payment</th>
                                <th>Profile</th>
                            </tr>
                        </thead>
                        <tbody id="confirmedTableBody">
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="batches" class="dashboard-section tab-content">
                <div class="section-header">
                    <h2>Batch Master</h2>
                    <div class="stats-cards">
                        <button class="btn-primary" onclick="openBatchModal()">
                            <span>+ Create Batch</span>
                        </button>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table class="modern-table">
                        <thead>
                            <tr>
                                <th>Batch ID</th>
                                <th>Course</th>
                                <th>Start Date</th>
                                <th>Time Slot</th>
                                <th>Capacity</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="batchesTableBody">
                            <!-- Data will be loaded via AJAX -->
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin'): ?>
                <section id="staff" class="dashboard-section tab-content">
                    <div class="section-header">
                        <h2>Manage Staff Accounts</h2>
                        <div class="stats-cards">
                            <button class="btn-primary" onclick="openStaffModal()">
                                <span>+ Add New Staff</span>
                            </button>
                            <div class="stat-card">
                                <span class="stat-label">Total Staff</span>
                                <span id="totalStaff" class="stat-value">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="table-wrapper">
                        <table class="modern-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Username</th>
                                    <th>Role</th>
                                    <th>Created At</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody id="staffTableBody">
                                <!-- Data will be loaded via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>

    <!-- Modals (kept outside wrapper) -->
    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <h3>Update Enquiry Status</h3>
            <form id="statusForm">
                <input type="hidden" id="modalEnquiryId">
                <div class="form-group">
                    <label>Current Status</label>
                    <select id="newStatus" class="modern-select">
                        <option value="New">New</option>
                        <option value="Pending">Pending</option>
                        <option value="Admitted">Admitted</option>
                        <option value="Not Interested">Not Interested</option>
                    </select>
                </div>
                <div id="admissionFields" style="display:none;">
                    <h4 style="margin-top: 20px;">Admission Details</h4>
                    <div class="form-group">
                        <label>Course Fee</label>
                        <input type="number" id="totalFees" placeholder="Enter amount">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Details Modal (Read Only) -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <h3>Enquiry Details <small id="sourceTag"></small></h3>
            <div id="enquiryDetails" class="details-grid">
                <!-- Details will be injected here -->
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeViewModal()" class="btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <!-- Full Student Profile Modal -->
    <div id="profileModal" class="modal">
        <div class="modal-content profile-modal-content">
            <div class="modal-header">
                <h3>Student Profile</h3>
                <button type="button" onclick="closeProfileModal()" class="close-btn">&times;</button>
            </div>
            <div id="studentProfileContent" class="profile-container">
                <!-- Detailed profile will be injected here -->
            </div>
        </div>
    </div>

    <!-- Fee Payment Modal -->
    <div id="feeModal" class="modal">
        <div class="modal-content">
            <h3>Update Fee Payment</h3>
            <form id="feeForm">
                <input type="hidden" id="feeAdmissionsId">
                <div class="form-group">
                    <label>Enquiry ID</label>
                    <input type="text" id="feeEnquiryId" readonly class="readonly-input">
                </div>
                <div class="form-group">
                    <label>Student Name</label>
                    <input type="text" id="feeStudentName" readonly class="readonly-input">
                </div>
                <div class="form-group">
                    <label>Total Fees</label>
                    <input type="text" id="feeTotal" readonly class="readonly-input">
                </div>
                <div class="form-group">
                    <label>Current Paid Amount</label>
                    <input type="text" id="feePaidCurrent" readonly class="readonly-input">
                </div>
                <div class="form-group">
                    <label>New Payment (Manual Verification)</label>
                    <input type="number" id="newPayment" placeholder="Enter amount received" required min="1">
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeFeeModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Verify & Update</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add/Edit Staff Modal -->
    <div id="staffModal" class="modal">
        <div class="modal-content">
            <h3 id="staffModalTitle">Add New Staff Member</h3>
            <form id="staffForm">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" id="staffFullName" required placeholder="Enter full name">
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" id="staffUsername" required placeholder="Choose a username">
                </div>
                <div class="form-group" id="passwordGroup">
                    <label>Password</label>
                    <input type="password" id="staffPassword" required placeholder="Enter password">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select id="staffRole" class="modern-select">
                        <option value="staff" selected>Staff Member</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeStaffModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Create Account</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Batch Trainees Modal -->
    <div id="traineesModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h3>Batch Trainees <small id="batchTraineeTitle"></small></h3>
                <div style="display: flex; gap: 10px;">
                    <button class="btn-primary btn-sm" id="assignNewStudentBtn">
                        <span>+ Add Student</span>
                    </button>
                    <button type="button" onclick="closeTraineesModal()" class="close-btn">&times;</button>
                </div>
            </div>
            <div class="table-wrapper" style="margin-top: 20px; max-height: 400px; overflow-y: auto;">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Enrollment No</th>
                            <th>Student Name</th>
                            <th>Mobile</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="traineesTableBody">
                        <!-- Trainees will be injected here -->
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" onclick="closeTraineesModal()" class="btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <!-- Add Student to Batch Modal -->
    <div id="addStudentToBatchModal" class="modal">
        <div class="modal-content">
            <h3>Assign Student to Batch</h3>
            <form id="addStudentToBatchForm">
                <input type="hidden" id="assignBatchId">
                <div class="form-group">
                    <label>Select Student</label>
                    <select id="availableStudentSelect" class="modern-select" required>
                        <option value="">Loading students...</option>
                    </select>
                    <p style="font-size: 11px; color: var(--text-secondary); margin-top: 5px;">
                        Only showing 'Admitted' students from this course who aren't in this batch.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeAddStudentModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Assign to Batch</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Batch Master Modal -->
    <div id="batchModal" class="modal">
        <div class="modal-content">
            <h3 id="batchModalTitle">Create New Batch</h3>
            <form id="batchForm">
                <input type="hidden" id="batchId">
                <div class="form-group">
                    <label>Course Name</label>
                    <div id="courseSelectContainer">
                        <select id="batchCourse" class="modern-select" required
                            onchange="toggleNewCourseInput(this.value)">
                            <option value="">Select Course</option>
                            <!-- Dynamically loaded -->
                            <option value="NEW">-- Add New Course --</option>
                        </select>
                    </div>
                    <div id="newCourseInputContainer" style="display: none; margin-top: 10px;">
                        <input type="text" id="newCourseName" placeholder="Enter New Course Name" class="modern-input">
                    </div>
                </div>
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" id="batchStartDate" required>
                </div>
                <div class="form-group">
                    <label>Time Slot</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="time" id="batchStartTime" required style="flex: 1;">
                        <span>to</span>
                        <input type="time" id="batchEndTime" required style="flex: 1;">
                    </div>
                    <input type="hidden" id="batchTimeSlot">
                </div>
                <div class="form-group">
                    <label>Max Capacity</label>
                    <input type="number" id="batchCapacity" value="20" min="1" required>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="batchStatus" class="modern-select">
                        <option value="Open">Open</option>
                        <option value="Full">Full</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeBatchModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save Batch</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Follow-Up Modal -->
    <div id="followUpModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Lead Follow-Up</h3>
                <button onclick="closeFollowUpModal()" class="btn-close">&times;</button>
            </div>
            <form id="followUpForm">
                <input type="hidden" id="followUpEnquiryId">
                <input type="hidden" id="followUpType" value="enquiry">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Student Name</label>
                        <input type="text" id="followUpStudentName" readonly class="readonly-input">
                    </div>
                    <div class="form-group">
                        <label>Notes / Remarks</label>
                        <textarea id="followUpNotes" rows="4" placeholder="Enter follow-up details..."></textarea>
                    </div>
                    <div class="row">
                        <div class="form-group">
                            <label>Next Follow-Up Date</label>
                            <input type="date" id="nextFollowUpDate">
                        </div>
                        <div class="form-group">
                            <label>Update Status</label>
                            <select id="followUpStatus">
                                <option value="Pending">Still Pending</option>
                                <option value="Not Interested">Not Interested</option>
                                <option value="Admitted">Move to Admission</option>
                            </select>
                        </div>
                    </div>

                    <div class="communication-actions"
                        style="margin-top:20px; padding-top:20px; border-top:1px solid var(--border-glass);">
                        <label style="display:block; margin-bottom:10px; font-weight:600;">Send Communication
                            Alert</label>
                        <div style="display:flex; gap:10px;">
                            <button type="button" onclick="sendAlert('email')" class="btn-sm"
                                style="background:var(--primary);">📧 Send Email</button>
                            <button type="button" onclick="sendAlert('sms')" class="btn-sm"
                                style="background:#25D366;">📱 Send SMS/WA</button>
                        </div>
                        <p id="alertStatus" style="font-size:0.8rem; margin-top:5px;"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" onclick="closeFollowUpModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Save Follow-Up</button>
                </div>
            </form>
        </div>
        <script src="admin_script.js"></script>
</body>

</html>