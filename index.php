<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Enquiry Form</title>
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
                    <h1>Training Enquiry</h1>
                    <p>Unlock your potential with IDEMI MSME Technology Center</p>
                </div>
            </header>


            <form id="enquiryForm">
                <!-- Section 1: Basic Information -->
                <div class="form-section active" id="section1">
                    <h2 class="section-title"><span class="step-num">01</span> Personal Details</h2>

                    <div class="form-group">
                        <label for="date">Enquiry Date</label>
                        <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" name="fullName" placeholder="John Doe" minlength="2"
                            maxlength="50" required>
                    </div>

                    <div class="form-group">
                        <label for="qualification">Educational Qualification</label>
                        <input type="text" id="qualification" name="qualification" placeholder="B.E. Computer Science"
                            maxlength="100" required>
                    </div>

                    <div class="form-group">
                        <label for="address">Permanent Address</label>
                        <textarea id="address" name="address" rows="2" placeholder="Street, City, State, ZIP"
                            maxlength="300" required></textarea>
                    </div>


                    <div class="form-group">
                        <label>Category</label>
                        <div class="modern-chips">
                            <label class="chip chip-sc">
                                <input type="radio" name="category" value="SC" required>
                                <span>SC</span>
                            </label>
                            <label class="chip chip-st">
                                <input type="radio" name="category" value="ST" required>
                                <span>ST</span>
                            </label>
                            <label class="chip chip-nt">
                                <input type="radio" name="category" value="NT" required>
                                <span>NT</span>
                            </label>
                            <label class="chip chip-obc">
                                <input type="radio" name="category" value="OBC" required>
                                <span>OBC</span>
                            </label>
                            <label class="chip chip-gen">
                                <input type="radio" name="category" value="General" required>
                                <span>General</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Contact Details -->
                <div class="form-section" id="section2">
                    <h2 class="section-title"><span class="step-num">02</span> Contact Information</h2>
                    <div class="row">
                        <div class="form-group">
                            <label for="phoneMobile">Mobile Number</label>
                            <input type="tel" id="phoneMobile" name="phoneMobile" placeholder="10-digit number"
                                pattern="[0-9]{10}" maxlength="10" required>
                        </div>
                        <div class="form-group">
                            <label for="phoneHome">Home / Alt Number</label>
                            <input type="tel" id="phoneHome" name="phoneHome" placeholder="Landline or alt"
                                pattern="[0-9]{10,12}" maxlength="12">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="email">E-mail Address</label>
                        <input type="email" id="email" name="email" placeholder="email@example.com" maxlength="100"
                            required>
                    </div>
                </div>

                <!-- Section 3: Course & Reference -->
                <div class="form-section" id="section3">
                    <h2 class="section-title"><span class="step-num">03</span> Preferences</h2>
                    <div class="form-group">
                        <label for="course">Interested Course</label>
                        <select id="course" name="course" class="modern-select" required
                            style="width:100%; padding:12px; border-radius:12px; background:var(--bg-input); color:var(--text-primary); border:1px solid var(--border-glass);">
                            <option value="" disabled selected>Select a Course</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="preferredTiming">Preferred Batch Timing</label>
                        <select id="preferredTiming" name="preferredTiming" class="modern-select" required
                            style="width:100%; padding:12px; border-radius:12px; background:var(--bg-input); color:var(--text-primary); border:1px solid var(--border-glass);">
                            <option value="" disabled selected>Select Preferred Timing</option>
                            <option value="08:00 AM - 10:00 AM">08:00 AM - 10:00 AM</option>
                            <option value="10:00 AM - 12:00 PM">10:00 AM - 12:00 PM</option>
                            <option value="12:00 PM - 02:00 PM">12:00 PM - 02:00 PM</option>
                            <option value="02:00 PM - 04:00 PM">02:00 PM - 04:00 PM</option>
                            <option value="04:00 PM - 06:00 PM">04:00 PM - 06:00 PM</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>How did you hear about us?</label>
                        <div class="modern-chips">
                            <label class="chip chip-friend">
                                <input type="checkbox" name="reference" value="Student friend">
                                <span>Friend</span>
                            </label>
                            <label class="chip chip-news">
                                <input type="checkbox" name="reference" value="Newspaper Adv.">
                                <span>Newspaper</span>
                            </label>
                            <label class="chip chip-other">
                                <input type="checkbox" name="reference" value="Other">
                                <span>Other</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-footer">
                    <button type="submit" id="submitBtn">
                        <span class="btn-text">Submit Enquiry</span>
                        <div class="btn-icon">→</div>
                    </button>
                    <p id="statusMessage"></p>
                </div>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>