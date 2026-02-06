let allEnquiries = [];
let allAdmissions = [];
let allConfirmed = [];
let allStaff = [];

// --- Theme Management ---
const htmlEl = document.documentElement;
const savedTheme = localStorage.getItem('theme') || 'dark';
htmlEl.setAttribute('data-theme', savedTheme);

document.addEventListener('DOMContentLoaded', () => {
    // Theme Toggle Logic
    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.textContent = (savedTheme === 'dark') ? '🌙' : '☀️';
        themeBtn.addEventListener('click', () => {
            const current = htmlEl.getAttribute('data-theme');
            const newTheme = (current === 'dark') ? 'light' : 'dark';
            htmlEl.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            themeBtn.textContent = (newTheme === 'dark') ? '🌙' : '☀️';
        });
    }

    loadEnquiries();
    loadAdmissions();
    loadConfirmedStudents();
    loadStaff(); // Load staff if the section exists

    const statusForm = document.getElementById('statusForm');
    const statusSelect = document.getElementById('newStatus');
    const admissionFields = document.getElementById('admissionFields');
    const feeForm = document.getElementById('feeForm');
    const staffForm = document.getElementById('staffForm');

    if (statusSelect) {
        statusSelect.addEventListener('change', (e) => {
            admissionFields.style.display = (e.target.value === 'Admitted') ? 'block' : 'none';
        });
    }

    if (statusForm) {
        statusForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('modalEnquiryId').value;
            const status = statusSelect.value;
            const totalFees = document.getElementById('totalFees').value;
            const fullData = statusForm.dataset.fullData ? JSON.parse(statusForm.dataset.fullData) : null;
            try {
                const response = await fetch('admin_api.php?action=updateStatus', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, status, totalFees, fullData })
                });
                const result = await response.json();
                if (result.success) {
                    closeModal();
                    loadEnquiries();
                    loadAdmissions();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (err) {
                console.error('Update failed:', err);
            }
        });
    }

    if (feeForm) {
        feeForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('feeAdmissionsId').value;
            const paymentAmount = document.getElementById('newPayment').value;
            try {
                const response = await fetch('admin_api.php?action=updateFeeStatus', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id, paymentAmount })
                });
                const result = await response.json();
                if (result.success) {
                    closeFeeModal();
                    loadAdmissions();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (err) {
                console.error('Payment update failed:', err);
            }
        });
    }

    if (staffForm) {
        staffForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const full_name = document.getElementById('staffFullName').value;
            const username = document.getElementById('staffUsername').value;
            const password = document.getElementById('staffPassword').value;
            const role = document.getElementById('staffRole').value;
            try {
                const response = await fetch('admin_api.php?action=createStaff', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ full_name, username, password, role })
                });
                const result = await response.json();
                if (result.success) {
                    closeStaffModal();
                    loadStaff();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (err) {
                console.error('Staff creation failed:', err);
            }
        });
    }

    // Batch Form Listener
    const batchForm = document.getElementById('batchForm');
    if (batchForm) {
        batchForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const batchId = document.getElementById('batchId').value;
            let course_name = document.getElementById('batchCourse').value;
            if (course_name === 'NEW') {
                course_name = document.getElementById('newCourseName').value;
            }
            const start_date = document.getElementById('batchStartDate').value;
            const max_trainees = document.getElementById('batchCapacity').value;
            const status = document.getElementById('batchStatus').value;

            // Handle Time Slot Combination
            const startTime = document.getElementById('batchStartTime').value;
            const endTime = document.getElementById('batchEndTime').value;

            if (!startTime || !endTime) {
                alert('Please select both Start and End times.');
                return;
            }

            const formatTime = (timeStr) => {
                const [hour, minute] = timeStr.split(':');
                const h = parseInt(hour);
                const ampm = h >= 12 ? 'PM' : 'AM';
                const h12 = h % 12 || 12;
                return `${h12}:${minute} ${ampm}`;
            };

            const time_slot = `${formatTime(startTime)} - ${formatTime(endTime)}`;

            const action = batchId ? 'updateBatch' : 'createBatch';
            const payload = { batch_id: batchId, course_name, start_date, time_slot, max_trainees, status };

            try {
                const response = await fetch(`admin_api.php?action=${action}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (result.success) {
                    closeBatchModal();
                    loadBatches();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (err) {
                console.error('Batch save failed:', err);
            }
        });
    }
    const followUpForm = document.getElementById('followUpForm');
    if (followUpForm) {
        followUpForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const enquiry_id = document.getElementById('followUpEnquiryId').value;
            const follow_up_notes = document.getElementById('followUpNotes').value;
            const next_follow_up_date = document.getElementById('nextFollowUpDate').value;
            const status = document.getElementById('followUpStatus').value;

            try {
                const response = await fetch('admin_api.php?action=updateFollowUp', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        enquiry_id,
                        follow_up_notes,
                        next_follow_up_date,
                        status,
                        type: document.getElementById('followUpType').value,
                        student_data: window.currentFollowUpData
                    })
                });
                const result = await response.json();
                if (result.success) {
                    closeFollowUpModal();
                    if (document.getElementById('followUpType').value === 'admission') {
                        loadAdmissions();
                    } else {
                        loadEnquiries();
                    }
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (err) {
                console.error('Follow-up save failed:', err);
            }
        });
    }
});

// Load Data based on tab
window.switchTab = function (tabId) {
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach(l => l.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
    if (event && event.currentTarget) event.currentTarget.classList.add('active');

    if (tabId === 'enquiries') loadEnquiries();
    if (tabId === 'admissions') loadAdmissions();
    if (tabId === 'confirmed') loadConfirmedStudents();
    if (tabId === 'enquiries') loadEnquiries();
    if (tabId === 'admissions') loadAdmissions();
    if (tabId === 'confirmed') loadConfirmedStudents();
    if (tabId === 'staff') loadStaff();
    if (tabId === 'batches') loadBatches();
};

async function loadStaff() {
    try {
        const response = await fetch('admin_api.php?action=getStaff');
        const result = await response.json();

        if (!result.success) {
            console.error('API Error:', result.error);
            return;
        }

        const data = result.data || [];
        allStaff = data;
        const tbody = document.getElementById('staffTableBody');
        const countSpan = document.getElementById('totalStaff');

        if (countSpan) countSpan.textContent = data.length;
        if (tbody) {
            tbody.innerHTML = '';
            data.forEach((staff) => {
                const row = `
                    <tr>
                        <td>${staff.full_name}</td>
                        <td>${staff.username}</td>
                        <td><span class="status-badge status-${staff.role}">${staff.role.toUpperCase()}</span></td>
                        <td>${formatDate(staff.created_at)}</td>
                        <td>
                            <button onclick="deleteStaff(${staff.id})" class="btn-sm btn-delete" style="background:#ff4d4d">Delete</button>
                        </td>
                    </tr>
                `;
                tbody.insertAdjacentHTML('beforeend', row);
            });
        }
    } catch (err) {
        console.error('Failed to load staff:', err);
    }
}

async function deleteStaff(id) {
    if (!confirm('Are you sure you want to delete this staff member?')) return;
    try {
        const response = await fetch('admin_api.php?action=deleteStaff', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        const result = await response.json();
        if (result.success) {
            loadStaff();
        } else {
            alert('Error: ' + result.error);
        }
    } catch (err) {
        console.error('Deletion failed:', err);
    }
}

window.openStaffModal = () => {
    document.getElementById('staffForm').reset();
    document.getElementById('staffModal').style.display = 'flex';
};

window.closeStaffModal = () => {
    document.getElementById('staffModal').style.display = 'none';
};

// ... keep existing helper functions ...

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    try {
        const date = new Date(dateString);
        if (isNaN(date.getTime())) return dateString; // Return original if invalid

        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    } catch (e) {
        return dateString;
    }
}

// Convert Google Drive view links to direct image links
function getDirectImageUrl(url) {
    if (!url) return '';
    if (url.includes('drive.google.com')) {
        const idMatch = url.match(/\/d\/([^\/]+)/) || url.match(/[?&]id=([^&]+)/);
        if (idMatch && idMatch[1]) {
            return `https://docs.google.com/uc?export=view&id=${idMatch[1]}`;
        }
    }
    return url;
}

async function loadEnquiries() {
    try {
        const response = await fetch('admin_api.php?action=getEnquiries');
        const result = await response.json();

        if (!result.success) {
            console.error('API Error:', result.error);
            return;
        }

        const data = result.data || [];

        // Sort: Local entries usually have 'E-' prefix, Google has 'GS-'. 
        // We'll sort by submission date descending.
        data.sort((a, b) => {
            const dateA = new Date(a.submission_date);
            const dateB = new Date(b.submission_date);
            const timeA = isNaN(dateA.getTime()) ? 0 : dateA.getTime();
            const timeB = isNaN(dateB.getTime()) ? 0 : dateB.getTime();
            return timeB - timeA;
        });

        allEnquiries = data; // Store globally for lookups

        const tbody = document.getElementById('enquiryTableBody');
        const countSpan = document.getElementById('totalEnquiries');

        countSpan.textContent = data.length;
        tbody.innerHTML = '';

        data.forEach((enq, index) => {
            const isSynced = enq.is_google || enq.exists_in_google;
            let sourceLabel = "";

            if (isSynced) {
                sourceLabel = '<span class="source-label google">Google Sheets</span>';
            } else {
                sourceLabel = '<span class="source-label local">Local Backup</span>';
            }

            if (enq.is_direct_registration == 1) {
                sourceLabel += ' <span class="source-label direct">Direct Reg</span>';
            }

            // Format the date for display
            const displayDate = formatDate(enq.submission_date);

            const detailsBtn = `
                <div class="action-buttons">
                    <button onclick="openViewModal(${index})" class="btn-sm btn-view" title="View full details">🔍 Details</button>
                    <button onclick="openFollowUpModal(${index}, 'enquiry')" class="btn-sm btn-fup" title="Follow up alert">📢 F-Up</button>
                </div>`;
            const updateBtn = `<button onclick="openStatusModal(${index})" class="btn-sm btn-status" title="Update status">⚙️ Update</button>`;

            const row = `
                <tr>
                    <td>${enq.enquiry_id} ${sourceLabel}</td>
                    <td>${enq.full_name}</td>
                    <td>${enq.course}</td>
                    <td>${displayDate}</td>
                    <td><span class="status-badge status-${enq.status.toLowerCase().replace(' ', '-')}">${enq.status}</span></td>
                    <td>${detailsBtn}</td>
                    <td>${updateBtn}</td>
                </tr>
            `;
            tbody.insertAdjacentHTML('beforeend', row);
        });
    } catch (err) {
        console.error('Failed to load enquiries:', err);
    }
}

async function loadAdmissions() {
    try {
        const response = await fetch('admin_api.php?action=getAdmissions');
        const result = await response.json();

        if (!result.success) {
            console.error('API Error:', result.error);
            return;
        }

        const data = result.data || [];
        allAdmissions = data;

        const tbody = document.getElementById('admissionTableBody');
        const countSpan = document.getElementById('totalAdmissions');

        countSpan.textContent = data.length;
        tbody.innerHTML = '';

        data.forEach((adm, index) => {
            const balance = adm.total_fees - adm.paid_fees;
            const batchInfo = adm.batch_id ? `STU-${adm.enrolment_no.split('-').pop()} / B-${adm.batch_id}` : adm.enrolment_no;

            const row = `
                <tr>
                    <td>${batchInfo}</td>
                    <td>${adm.enquiry_id}</td>
                    <td>${adm.student_name}</td>
                    <td>${formatDate(adm.admission_date)}</td>
                    <td>₹${adm.total_fees}</td>
                    <td>₹${adm.paid_fees}</td>
                    <td style="color: ${balance > 0 ? 'red' : 'green'}">₹${balance}</td>
                    <td><span class="status-badge status-${adm.fee_status.toLowerCase()}">${adm.fee_status}</span></td>
                    <td>
                        <div class="action-buttons">
                            <button onclick="openFollowUpModal(${index}, 'admission')" class="btn-sm btn-fup" title="Follow-up Alert">📢 F-Up</button>
                            <button onclick="printAdmission('${adm.enrolment_no}')" class="btn-sm btn-print" title="Print Admission Form">🖨️ Print</button>
                            <button onclick="openFeeModal(${index})" class="btn-sm btn-fee" title="Manage Fees">💳 Fee</button>
                            <button onclick="window.location.href='registration.php?enquiry_id=${adm.enquiry_id}'" class="btn-sm btn-reg" title="Complete Registration" ${adm.is_registered == 1 ? 'disabled style="opacity:0.4; cursor:not-allowed;"' : ''}>📝 Reg</button>
                        </div>
                    </td>
                </tr>
            `;
            tbody.insertAdjacentHTML('beforeend', row);
        });
    } catch (err) {
        console.error('Failed to load admissions:', err);
    }
}

function openStatusModal(index) {
    const enq = allEnquiries[index];
    document.getElementById('modalEnquiryId').value = enq.enquiry_id;
    document.getElementById('newStatus').value = enq.status;

    // Store full data on the form if it's a new promotion from Google
    if (enq.is_google) {
        document.getElementById('statusForm').dataset.fullData = JSON.stringify(enq);
    } else {
        delete document.getElementById('statusForm').dataset.fullData;
    }

    document.getElementById('admissionFields').style.display = (enq.status === 'Admitted') ? 'block' : 'none';
    document.getElementById('statusModal').style.display = 'flex';
}

function openViewModal(index) {
    const enq = allEnquiries[index];
    const detailsContainer = document.getElementById('enquiryDetails');
    const sourceTag = document.getElementById('sourceTag');

    if (enq.exists_in_google) {
        sourceTag.innerHTML = '(Local Database + Google Sheets)';
        sourceTag.style.color = '#0078d4'; // Use a distinct color or keep primary
    } else {
        sourceTag.innerHTML = enq.is_google ? '(Google Sheets Record)' : '(Local Database)';
        sourceTag.style.color = enq.is_google ? '#107c10' : 'var(--primary)';
    }

    // List of keys we handle specially or want to skip displaying in the automated loop
    const standardKeys = ['enquiry_id', 'full_name', 'email', 'phone', 'phone_home', 'course', 'qualification', 'category', 'address', 'reference', 'submission_date', 'status', 'is_google', 'photo_path', 'signature_path', 'photo', 'signature', 'id', 'created_at', 'timestamp'];

    let detailsHtml = '';

    // Convert to direct links if they are from Google Drive
    const photoUrl = getDirectImageUrl(enq.photo_path);
    const signUrl = getDirectImageUrl(enq.signature_path);

    // Add Photo and Signature at the top if available
    if (photoUrl || signUrl) {
        detailsHtml += `<div class="modal-media">`;
        if (photoUrl) {
            detailsHtml += `
                <div class="media-box">
                    <span>Applicant Photo</span>
                    <img src="${photoUrl}" alt="Photo" onclick="window.open('${enq.photo_path}')" onerror="this.src='https://via.placeholder.com/150?text=No+Photo'">
                </div>`;
        }
        if (signUrl) {
            detailsHtml += `
                <div class="media-box">
                    <span>Signature</span>
                    <img src="${signUrl}" alt="Signature" onclick="window.open('${enq.signature_path}')" onerror="this.src='https://via.placeholder.com/150?text=No+Sign'">
                </div>`;
        }
        detailsHtml += `</div>`;
    }

    detailsHtml += `
        <div class="detail-item"><strong>ID:</strong> ${enq.enquiry_id}</div>
        <div class="detail-item"><strong>Name:</strong> ${enq.full_name}</div>
        <div class="detail-item"><strong>Email:</strong> ${enq.email || 'N/A'}</div>
        <div class="detail-item"><strong>Mobile:</strong> ${enq.phone || 'N/A'}</div>
        <div class="detail-item"><strong>Home/Alt Phone:</strong> ${enq.phone_home || 'N/A'}</div>
        <div class="detail-item"><strong>Course:</strong> ${enq.course}</div>
        <div class="detail-item"><strong>Preferred Timing:</strong> ${enq.preferred_timing || 'N/A'}</div>
        <div class="detail-item"><strong>Qualification:</strong> ${enq.qualification || 'N/A'}</div>
        <div class="detail-item"><strong>Category:</strong> ${enq.category || 'N/A'}</div>
        <div class="detail-item"><strong>Address:</strong> ${enq.address || 'N/A'}</div>
        <div class="detail-item"><strong>Reference:</strong> ${enq.reference || 'N/A'}</div>
        <div class="detail-item"><strong>Date:</strong> ${formatDate(enq.submission_date)}</div>
        <div class="detail-item"><strong>Status:</strong> ${enq.status}</div>
    `;

    // Dynamically add any other fields found in the object (for "Show All" requirement)
    Object.keys(enq).forEach(key => {
        if (!standardKeys.includes(key) && enq[key] && typeof enq[key] !== 'object') {
            const label = key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            detailsHtml += `<div class="detail-item"><strong>${label}:</strong> ${enq[key]}</div>`;
        }
    });

    detailsContainer.innerHTML = detailsHtml;

    document.getElementById('viewModal').style.display = 'flex';
}

async function loadConfirmedStudents() {
    try {
        const response = await fetch('admin_api.php?action=getConfirmedStudents');
        const result = await response.json();

        if (!result.success) {
            console.error('API Error:', result.error);
            return;
        }

        const data = result.data || [];
        allConfirmed = data;

        const tbody = document.getElementById('confirmedTableBody');
        const countSpan = document.getElementById('totalConfirmed');

        countSpan.textContent = data.length;
        tbody.innerHTML = '';

        data.forEach((stu, index) => {
            const row = `
                <tr>
                    <td>${stu.enrolment_no}</td>
                    <td>${stu.student_name}</td>
                    <td>${stu.course}</td>
                    <td>${formatDate(stu.admission_date)}</td>
                    <td><span class="status-badge status-admitted">Fully Paid</span></td>
                    <td>
                        <div class="action-buttons">
                            <button onclick="printAdmission('${stu.enrolment_no}')" class="btn-sm btn-print" style="background:#555">Print</button>
                            <button onclick="openConfirmedProfile(${index})" class="btn-sm btn-view">Full Profile</button>
                        </div>
                    </td>
                </tr>
            `;
            tbody.insertAdjacentHTML('beforeend', row);
        });
    } catch (err) {
        console.error('Failed to load confirmed students:', err);
    }
}

function openConfirmedProfile(index) {
    const stu = allConfirmed[index];
    const content = document.getElementById('studentProfileContent');

    const photoUrl = getDirectImageUrl(stu.photo_path);
    const signUrl = getDirectImageUrl(stu.signature_path);

    let html = `
        <div class="profile-header">
            <div class="profile-photo-container">
                <img src="${photoUrl}" alt="Photo" class="profile-photo-large" onerror="this.src='https://via.placeholder.com/150?text=No+Photo'">
            </div>
            <div class="profile-main-info">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <h2>${stu.student_name}</h2>
                    <button onclick="printAdmission('${stu.enrolment_no}')" class="btn-sm" style="background:#555; padding: 6px 12px;">Print Admission</button>
                </div>
                <p class="profile-enrollment">${stu.enrolment_no}</p>
                <div class="profile-badges">
                    <span class="status-badge status-admitted">Confirmed</span>
                    <span class="status-badge status-new">${stu.course}</span>
                </div>
            </div>
        </div>

        <div class="profile-grid">
            <div class="profile-section">
                <h4><span class="icon">👤</span> Personal Information</h4>
                <div class="profile-details">
                    <div class="detail-row"><strong>Full Name:</strong> <span>${stu.surname || ''} ${stu.first_name || ''} ${stu.middle_name || ''}</span></div>
                    <div class="detail-row"><strong>Father's Name:</strong> <span>${stu.father_name || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Mother's Name:</strong> <span>${stu.mother_name || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Date of Birth:</strong> <span>${stu.dob || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Gender:</strong> <span>${stu.gender || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Category:</strong> <span>${stu.category || 'N/A'}</span></div>
                </div>
            </div>

            <div class="profile-section">
                <h4><span class="icon">📞</span> Contact Details</h4>
                <div class="profile-details">
                    <div class="detail-row"><strong>Mobile:</strong> <span>${stu.phone || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Alt Phone:</strong> <span>${stu.phone_home || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Email:</strong> <span>${stu.email || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Address:</strong> <span>${stu.address || 'N/A'}</span></div>
                </div>
            </div>

            <div class="profile-section">
                <h4><span class="icon">📚</span> Training Details</h4>
                <div class="profile-details">
                    <div class="detail-row"><strong>Course:</strong> <span>${stu.course}</span></div>
                    <div class="detail-row"><strong>Enquiry ID:</strong> <span>${stu.enquiry_id}</span></div>
                    <div class="detail-row"><strong>Admission Date:</strong> <span>${formatDate(stu.admission_date)}</span></div>
                    <div class="detail-row"><strong>Preferred Timing:</strong> <span>${stu.preferred_timing || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Identity Doc:</strong> <span>${stu.identity_doc || 'N/A'}</span></div>
                    <div class="detail-row"><strong>Training Objective:</strong> <span>${stu.training_objective || 'N/A'}</span></div>
                </div>
            </div>

            <div class="profile-section">
                <h4><span class="icon">💰</span> Fee Summary</h4>
                <div class="profile-details">
                    <div class="detail-row"><strong>Total Fees:</strong> <span>₹${stu.total_fees}</span></div>
                    <div class="detail-row"><strong>Paid:</strong> <span>₹${stu.paid_fees}</span></div>
                    <div class="detail-row"><strong>Status:</strong> <span class="status-badge status-admitted">Paid</span></div>
                </div>
            </div>
            
            <div class="profile-section full-width">
                <h4><span class="icon">✍️</span> Signature</h4>
                <div class="profile-signature-container">
                    <img src="${signUrl}" alt="Signature" class="profile-signature-large" onerror="this.src='https://via.placeholder.com/150?text=No+Sign'">
                </div>
            </div>
        </div>
    `;

    content.innerHTML = html;
    document.getElementById('profileModal').style.display = 'flex';
}

function closeProfileModal() {
    document.getElementById('profileModal').style.display = 'none';
}

function openFeeModal(index) {
    const adm = allAdmissions[index];
    document.getElementById('feeAdmissionsId').value = adm.id;
    document.getElementById('feeEnquiryId').value = adm.enquiry_id;
    document.getElementById('feeStudentName').value = adm.student_name;
    document.getElementById('feeTotal').value = '₹' + adm.total_fees;
    document.getElementById('feePaidCurrent').value = '₹' + adm.paid_fees;
    document.getElementById('newPayment').value = '';
    document.getElementById('feeModal').style.display = 'flex';
}

function closeModal() {
    document.getElementById('statusModal').style.display = 'none';
}

function closeViewModal() {
    document.getElementById('viewModal').style.display = 'none';
}

function printEnquiry(id) {
    const printWindow = window.open(`print_enquiry.php?id=${id}`, '_blank');
    if (printWindow) printWindow.focus();
}

function printAdmission(enrollmentNo) {
    const printWindow = window.open(`print_admission.php?enrollment_no=${enrollmentNo}`, '_blank');
    if (printWindow) printWindow.focus();
}

function closeFeeModal() { document.getElementById('feeModal').style.display = 'none'; }

function toggleNewCourseInput(val) {
    const container = document.getElementById('newCourseInputContainer');
    const input = document.getElementById('newCourseName');
    if (val === 'NEW') {
        container.style.display = 'block';
        input.required = true;
    } else {
        container.style.display = 'none';
        input.required = false;
        input.value = '';
    }
}

async function loadCourseDropdown(selectId, selectedValue = '') {
    const select = document.getElementById(selectId);
    if (!select) return;

    try {
        const response = await fetch('admin_api.php?action=getCourses');
        const result = await response.json();

        if (!result.success) {
            console.error('API Error:', result.error);
            return;
        }

        const courses = result.data || [];

        // Preserve "Select" and "Add New" options
        const firstOpt = select.options[0]; // Select Course
        const lastOpt = select.querySelector('option[value="NEW"]');

        select.innerHTML = '';
        select.appendChild(firstOpt);

        courses.forEach(course => {
            const opt = document.createElement('option');
            opt.value = course;
            opt.textContent = course;
            if (course === selectedValue) opt.selected = true;
            select.appendChild(opt);
        });

        if (lastOpt) select.appendChild(lastOpt);
    } catch (err) {
        console.error('Failed to load courses:', err);
    }
}

// --- Batch Master Functions ---
async function loadBatches() {
    try {
        const response = await fetch('admin_api.php?action=getBatches');
        const result = await response.json();

        if (!result.success) {
            console.error('API Error:', result.error);
            return;
        }

        const data = result.data || [];
        const tbody = document.getElementById('batchesTableBody');

        if (tbody) {
            tbody.innerHTML = '';
            data.forEach((batch) => {
                const row = `
                    <tr>
                        <td>#${batch.batch_id}</td>
                        <td>${batch.course_name}</td>
                        <td>${formatDate(batch.start_date)}</td>
                        <td>${batch.time_slot}</td>
                        <td>${batch.total_enrolled} / ${batch.max_trainees}</td>
                        <td><span class="status-badge status-${batch.status.toLowerCase()}">${batch.status}</span></td>
                        <td>
                            <div class="action-buttons">
                                <button onclick="viewBatchStudents(${batch.batch_id}, '${batch.course_name}')" class="btn-sm btn-view">View</button>
                                <button onclick='editBatch(${JSON.stringify(batch)})' class="btn-sm">Edit</button>
                                <button onclick="deleteBatch(${batch.batch_id})" class="btn-sm btn-delete" style="background:#ff4d4d">Delete</button>
                            </div>
                        </td>
                    </tr>
                `;
                tbody.insertAdjacentHTML('beforeend', row);
            });
        }
    } catch (err) {
        console.error('Failed to load batches:', err);
    }
}

async function openBatchModal() {
    document.getElementById('batchForm').reset();
    document.getElementById('batchId').value = '';
    document.getElementById('batchModalTitle').textContent = 'Create New Batch';
    toggleNewCourseInput('');
    await loadCourseDropdown('batchCourse');
    document.getElementById('batchModal').style.display = 'flex';
}

async function editBatch(batch) {
    document.getElementById('batchId').value = batch.batch_id;
    await loadCourseDropdown('batchCourse', batch.course_name);
    toggleNewCourseInput(batch.course_name); // Ensure it's hidden or shown correctly, though edit usually uses existing

    document.getElementById('batchStartDate').value = batch.start_date;
    document.getElementById('batchCapacity').value = batch.max_trainees;
    document.getElementById('batchStatus').value = batch.status;

    // Parse Time Slot (e.g., "10:00 AM - 12:00 PM")
    if (batch.time_slot && batch.time_slot.includes(' - ')) {
        const [startPart, endPart] = batch.time_slot.split(' - ');

        const convertTo24 = (time12h) => {
            const [time, modifier] = time12h.split(' ');
            let [hours, minutes] = time.split(':');
            if (hours === '12') hours = '00';
            if (modifier === 'PM') hours = parseInt(hours, 10) + 12;
            return `${hours}:${minutes}`;
        };

        try {
            document.getElementById('batchStartTime').value = convertTo24(startPart);
            document.getElementById('batchEndTime').value = convertTo24(endPart);
        } catch (e) {
            console.warn('Time parse error:', e);
        }
    }

    document.getElementById('batchModalTitle').textContent = 'Edit Batch';
    document.getElementById('batchModal').style.display = 'flex';
}

function closeBatchModal() {
    document.getElementById('batchModal').style.display = 'none';
}

async function deleteBatch(id) {
    if (!confirm('Are you sure you want to delete this batch?')) return;
    try {
        const response = await fetch('admin_api.php?action=deleteBatch', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ batch_id: id })
        });
        const result = await response.json();
        if (result.success) {
            loadBatches();
        } else {
            alert('Error: ' + result.error);
        }
    } catch (err) {
        console.error('Batch deletion failed:', err);
    }
}

async function viewBatchStudents(batchId, courseName) {
    const title = document.getElementById('batchTraineeTitle');
    const tbody = document.getElementById('traineesTableBody');
    const addBtn = document.getElementById('assignNewStudentBtn');

    title.textContent = `(Batch #${batchId} - ${courseName})`;
    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">Loading...</td></tr>';
    document.getElementById('traineesModal').style.display = 'flex';

    // Set up the Add button
    addBtn.onclick = () => openAddStudentModal(batchId, courseName);

    try {
        const response = await fetch(`admin_api.php?action=getStudentsByBatch&batch_id=${batchId}`);
        const result = await response.json();

        if (!result.success) {
            tbody.innerHTML = `<tr><td colspan="4" style="text-align:center;color:red;">Error: ${result.error}</td></tr>`;
            return;
        }

        const trainees = result.data || [];

        tbody.innerHTML = '';
        if (trainees.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;">No students assigned to this batch yet.</td></tr>';
            return;
        }

        trainees.forEach(t => {
            const row = `
                <tr>
                    <td>${t.enrollment_no || 'N/A'}</td>
                    <td>${t.full_name}</td>
                    <td>${t.phone}</td>
                    <td>
                        <button onclick="removeStudentFromBatch('${t.enquiry_id}', ${batchId}, '${courseName}')" class="btn-sm btn-delete" style="background:#ff4d4d; padding: 4px 8px; font-size: 11px;">Remove</button>
                    </td>
                </tr>
            `;
            tbody.insertAdjacentHTML('beforeend', row);
        });
    } catch (err) {
        console.error('Failed to load trainees:', err);
        tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;color:red;">Error loading student list.</td></tr>';
    }
}

async function openAddStudentModal(batchId, courseName) {
    const modal = document.getElementById('addStudentToBatchModal');
    const select = document.getElementById('availableStudentSelect');
    document.getElementById('assignBatchId').value = batchId;

    select.innerHTML = '<option value="">Loading students...</option>';
    modal.style.display = 'flex';

    try {
        const response = await fetch(`admin_api.php?action=getUnassignedStudents&course=${encodeURIComponent(courseName)}&batch_id=${batchId}`);
        const result = await response.json();

        if (!result.success) {
            select.innerHTML = `<option value="">Error: ${result.error}</option>`;
            return;
        }

        const students = result.data || [];

        select.innerHTML = '<option value="">Select a student</option>';
        if (students.length === 0) {
            select.innerHTML = '<option value="">No unassigned students found for this course</option>';
            return;
        }

        students.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.enquiry_id;
            opt.textContent = `${s.full_name} (${s.enrollment_no || 'No Enroll No'})`;
            select.appendChild(opt);
        });
    } catch (err) {
        console.error('Failed to load unassigned students:', err);
        select.innerHTML = '<option value="">Error loading students</option>';
    }
}

function closeAddStudentModal() {
    document.getElementById('addStudentToBatchModal').style.display = 'none';
}

async function removeStudentFromBatch(enquiryId, batchId, courseName) {
    if (!confirm('Are you sure you want to remove this student from the batch?')) return;

    try {
        const response = await fetch('admin_api.php?action=removeStudentFromBatch', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ enquiry_id: enquiryId, batch_id: batchId })
        });
        const result = await response.json();
        if (result.success) {
            viewBatchStudents(batchId, courseName);
            loadBatches(); // Refresh count in main table
        } else {
            alert('Error: ' + result.error);
        }
    } catch (err) {
        console.error('Removal failed:', err);
    }
}

// Global script listener for assignment form
document.addEventListener('DOMContentLoaded', () => {
    const addForm = document.getElementById('addStudentToBatchForm');
    if (addForm) {
        addForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const enquiry_id = document.getElementById('availableStudentSelect').value;
            const batch_id = document.getElementById('assignBatchId').value;

            if (!enquiry_id) return;

            try {
                const response = await fetch('admin_api.php?action=assignStudentToBatch', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ enquiry_id, batch_id })
                });
                const result = await response.json();
                if (result.success) {
                    closeAddStudentModal();
                    // We need to refresh the trainees list. 
                    // Since we don't have courseName easily here, we find it from the title
                    const titleText = document.getElementById('batchTraineeTitle').textContent;
                    const courseName = titleText.split(' - ')[1].replace(')', '');
                    viewBatchStudents(batch_id, courseName);
                    loadBatches();
                } else {
                    alert('Error: ' + result.error);
                }
            } catch (err) {
                console.error('Assignment failed:', err);
            }
        });
    }
});

function closeTraineesModal() {
    document.getElementById('traineesModal').style.display = 'none';
}
window.openFollowUpModal = (index, type) => {
    const data = (type === 'admission') ? allAdmissions[index] : allEnquiries[index];
    document.getElementById('followUpEnquiryId').value = (type === 'admission') ? data.id : data.enquiry_id;
    document.getElementById('followUpType').value = type;
    document.getElementById('followUpStudentName').value = (type === 'admission') ? data.student_name : data.full_name;
    document.getElementById('followUpNotes').value = data.follow_up_notes || '';
    document.getElementById('nextFollowUpDate').value = data.next_follow_up_date || '';

    // Store full data for promotion/alerts
    window.currentFollowUpData = data;

    const statusSelect = document.getElementById('followUpStatus');
    if (type === 'admission') {
        statusSelect.closest('.form-group').style.display = 'none';
    } else {
        statusSelect.closest('.form-group').style.display = 'block';
        statusSelect.value = data.status;
    }

    document.getElementById('alertStatus').textContent = '';
    document.getElementById('followUpModal').style.display = 'flex';
};

window.closeFollowUpModal = () => {
    document.getElementById('followUpModal').style.display = 'none';
};

window.sendAlert = async (type) => {
    const enquiry_id = document.getElementById('followUpEnquiryId').value;
    const statusEl = document.getElementById('alertStatus');
    statusEl.textContent = `Attempting to send ${type}...`;
    statusEl.style.color = 'var(--text-primary)';

    try {
        const is_admission = document.getElementById('followUpType').value === 'admission';
        const student_data = window.currentFollowUpData;

        const response = await fetch('admin_api.php?action=sendFollowUpAlert', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ enquiry_id, type, is_admission, student_data })
        });
        const result = await response.json();
        if (result && result.success) {
            statusEl.textContent = `✅ ${result.message || 'Operation Successful'}`;
            statusEl.style.color = '#25D366';
        } else {
            const errorMsg = (result && result.error) ? result.error : 'Unknown Error (Check Backend)';
            statusEl.textContent = `❌ ${errorMsg}`;
            statusEl.style.color = '#ff4d4d';
        }
    } catch (err) {
        statusEl.textContent = `❌ Network Error`;
        statusEl.style.color = '#ff4d4d';
    }
};
