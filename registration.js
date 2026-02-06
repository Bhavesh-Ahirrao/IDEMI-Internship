document.addEventListener('DOMContentLoaded', () => {
    const registrationForm = document.getElementById('registrationForm');
    const submitBtn = document.getElementById('submitBtn');
    const originalBtnText = submitBtn.innerHTML;
    const statusMessage = document.getElementById('statusMessage');

    // Theme logic
    const themeBtn = document.getElementById('themeBtn');
    const body = document.body;

    // Check saved theme
    const savedTheme = localStorage.getItem('theme') || 'dark';
    body.setAttribute('data-theme', savedTheme);

    themeBtn.addEventListener('click', () => {
        const currentTheme = body.getAttribute('data-theme');
        const newTheme = currentTheme === 'light' ? 'dark' : 'light';
        body.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
    });

    // --- Batch Selection Logic ---
    const courseInput = document.getElementById('course');
    const batchSelect = document.getElementById('batchId');
    const batchStatusMsg = document.getElementById('batchStatusMsg');

    async function fetchBatches(courseName) {
        if (!courseName) return;

        batchSelect.innerHTML = '<option value="" disabled selected>Loading batches...</option>';
        batchStatusMsg.textContent = '';

        try {
            const response = await fetch(`admin_api.php?action=getAvailableBatches&course=${encodeURIComponent(courseName)}`);
            const result = await response.json();
            const batches = result.data || [];

            batchSelect.innerHTML = '<option value="" disabled selected>Select a Batch</option>';

            if (!Array.isArray(batches) || batches.length === 0) {
                batchStatusMsg.textContent = '❌ No open batches found for this course. Please contact administrator.';
                return;
            }

            batches.forEach(batch => {
                const opt = document.createElement('option');
                opt.value = batch.batch_id;
                // Format date for better display
                const date = new Date(batch.start_date).toLocaleDateString();
                opt.textContent = `${date} | ${batch.time_slot} (${batch.total_enrolled}/${batch.max_trainees} enrolled)`;
                batchSelect.appendChild(opt);
            });
            batchStatusMsg.textContent = `✅ ${batches.length} batch(es) available.`;
        } catch (error) {
            console.error('Batch fetch error:', error);
            batchStatusMsg.textContent = '❌ Error loading batches.';
        }
    }

    async function fetchCourses() {
        try {
            const response = await fetch('admin_api.php?action=getCourses');
            const result = await response.json();
            const courses = result.data || [];

            const selectedVal = courseInput.value;

            if (courseInput.tagName === 'SELECT') {
                courseInput.innerHTML = '<option value="" disabled>Select a Course</option>';
                courses.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    if (c === selectedVal) opt.selected = true;
                    courseInput.appendChild(opt);
                });
            }

            if (selectedVal) fetchBatches(selectedVal);
        } catch (error) {
            console.error('Course fetch error:', error);
        }
    }

    // Initial fetch
    if (courseInput) {
        fetchCourses();
    }

    // Listen for changes if course is a dropdown
    if (courseInput) {
        courseInput.addEventListener('change', (e) => {
            fetchBatches(e.target.value);
        });
    }

    // --- End Batch Logic ---

    registrationForm.addEventListener('submit', async function (e) {
        e.preventDefault();

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading-spinner"></span> Processing...';
        statusMessage.textContent = '';

        try {
            const formData = new FormData(this);
            const data = {};

            // Collect standard fields
            formData.forEach((value, key) => {
                if (!(value instanceof File)) {
                    data[key] = value;
                }
            });

            // Handle Files
            const photoFile = document.getElementById('userPhoto').files[0];
            const signFile = document.getElementById('userSignature').files[0];

            if (photoFile) data.photo = await fileToBase64(photoFile);
            if (signFile) data.signature = await fileToBase64(signFile);

            // Add Sheet Info
            data.sheetType = "Registration";

            const response = await fetch('submit_registration.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                statusMessage.className = 'success';
                statusMessage.innerHTML = `✅ Registration Completed Successfully!`;
                this.reset();
                setTimeout(() => {
                    window.location.href = 'admin_dashboard.php';
                }, 2000);
            } else {
                throw new Error(result.error || 'Server error occurred');
            }

        } catch (error) {
            console.error('Registration Error:', error);
            statusMessage.className = 'error';
            statusMessage.textContent = '❌ Error: ' + error.message;
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    });

    async function fileToBase64(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = () => resolve(reader.result);
            reader.onerror = error => reject(error);
        });
    }
});
