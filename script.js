const SCRIPT_URL = 'https://script.google.com/macros/s/AKfycbxaPxXACoSwaIyt5FwlNSzmMVcwFtV3wn64GRuMOmZ-ogLaWJEpMM_vk-vCzmJt3f-N/exec';

// --- Theme Management ---
const themeBtn = document.getElementById('themeBtn');
const htmlEl = document.documentElement;
const systemPrefMedia = window.matchMedia('(prefers-color-scheme: dark)');

const setTheme = (theme, persist = true) => {
    htmlEl.setAttribute('data-theme', theme);
    themeBtn.textContent = theme === 'dark' ? '☀️' : '🌙';
    if (persist) localStorage.setItem('theme', theme);
};

// Initial Theme Detection
const savedTheme = localStorage.getItem('theme');
if (savedTheme) {
    setTheme(savedTheme, false);
} else {
    setTheme(systemPrefMedia.matches ? 'dark' : 'light', false);
}

// Toggle Theme
themeBtn.addEventListener('click', () => {
    const newTheme = htmlEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    setTheme(newTheme);
});

// Sync with system changes if no manual preference is set
systemPrefMedia.addEventListener('change', (e) => {
    if (!localStorage.getItem('theme')) {
        setTheme(e.matches ? 'dark' : 'light', false);
    }
});
// -------------------------

// Helper to convert file to Base64
const fileToBase64 = (file) => new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.readAsDataURL(file);
    reader.onload = () => resolve(reader.result);
    reader.onerror = error => reject(error);
});

// --- Dynamic Course Loading ---
async function loadEnquiryCourses() {
    const courseSelect = document.getElementById('course');
    if (!courseSelect) return;

    try {
        const response = await fetch('admin_api.php?action=getCourses');
        const result = await response.json();

        const courses = result.data || [];

        // Keep the "Select a Course" disabled option
        const firstOpt = courseSelect.options[0];
        courseSelect.innerHTML = '';
        courseSelect.appendChild(firstOpt);

        courses.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c;
            opt.textContent = c;
            courseSelect.appendChild(opt);
        });
    } catch (err) {
        console.error('Failed to load courses:', err);
    }
}

document.addEventListener('DOMContentLoaded', loadEnquiryCourses);

// --- Main Form Submission ---
document.getElementById('enquiryForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const submitBtn = document.getElementById('submitBtn');
    const statusMessage = document.getElementById('statusMessage');

    // UI Feedback
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner"></span> Processing...';
    statusMessage.textContent = '';

    try {
        const formData = new FormData(this);
        const data = {};

        formData.forEach((value, key) => {
            if (key !== 'reference') {
                data[key] = value;
            }
        });

        const references = [];
        document.querySelectorAll('input[name="reference"]:checked').forEach(cb => references.push(cb.value));
        data.reference = references.join(', ');

        const response = await fetch('submit_enquiry.php', {
            method: 'POST',
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.result === 'success') {
            statusMessage.className = 'success';
            statusMessage.innerHTML = `✅ Submitted! ID: <strong>${result.enquiryId}</strong>`;
            this.reset();
            document.querySelectorAll('.file-preview').forEach(p => p.style.display = 'none');
        } else {
            throw new Error(result.error || result.message);
        }

    } catch (error) {
        console.error('Submit Error:', error);
        statusMessage.className = 'error';
        statusMessage.textContent = '❌ Error: ' + error.message;
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalBtnText;
    }
});
