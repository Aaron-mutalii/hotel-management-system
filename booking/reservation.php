<?php
include '../config.php';
session_start();

// Ensure user is logged in, but let them change the contact email for the booking
$session_mail = $_SESSION['usermail'] ?? "";
if (!$session_mail) {
    header("location: ../index.php");
    exit();
}

$selected_room = isset($_GET['room']) ? trim($_GET['room']) : "";
$today = date('Y-m-d');

$error_msg = $_SESSION['error'] ?? '';
unset($_SESSION['error']);

// Full Country List
$countries = ["Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Antigua and Barbuda", "Argentina", "Armenia", "Australia", "Austria", "Azerbaijan", "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bhutan", "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brazil", "Brunei", "Bulgaria", "Burkina Faso", "Burundi", "Cabo Verde", "Cambodia", "Cameroon", "Canada", "Central African Republic", "Chad", "Chile", "China", "Colombia", "Comoros", "Congo", "Costa Rica", "Croatia", "Cuba", "Cyprus", "Czech Republic", "Denmark", "Djibouti", "Dominica", "Dominican Republic", "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini", "Ethiopia", "Fiji", "Finland", "France", "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Greece", "Grenada", "Guatemala", "Guinea", "Guinea-Bissau", "Guyana", "Haiti", "Holy See", "Honduras", "Hungary", "Iceland", "India", "Indonesia", "Iran", "Iraq", "Ireland", "Israel", "Italy", "Jamaica", "Japan", "Jordan", "Kazakhstan", "Kenya", "Kiribati", "Kuwait", "Kyrgyzstan", "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg", "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Marshall Islands", "Mauritania", "Mauritius", "Mexico", "Micronesia", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar", "Namibia", "Nauru", "Nepal", "Netherlands", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Korea", "North Macedonia", "Norway", "Oman", "Pakistan", "Palau", "Palestine State", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Poland", "Portugal", "Qatar", "Romania", "Russia", "Rwanda", "Saint Kitts and Nevis", "Saint Lucia", "Saint Vincent and the Grenadines", "Samoa", "San Marino", "Sao Tome and Principe", "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Solomon Islands", "Somalia", "South Africa", "South Korea", "South Sudan", "Spain", "Sri Lanka", "Sudan", "Suriname", "Sweden", "Switzerland", "Syria", "Tajikistan", "Tanzania", "Thailand", "Timor-Leste", "Togo", "Tonga", "Trinidad and Tobago", "Tunisia", "Turkey", "Turkmenistan", "Tuvalu", "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States", "Uruguay", "Uzbekistan", "Vanuatu", "Venezuela", "Vietnam", "Yemen", "Zambia", "Zimbabwe"];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make Your Reservation - HarunaSpace Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .form-section { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .reservation-container { padding: 40px 0; }
    </style>
</head>
<body>

    <nav class="navbar navbar-light bg-light shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="../home.php"><strong>HARUNASPACE HOTEL</strong></a>
            <a href="../home.php" class="btn btn-outline-primary">← Back</a>
        </div>
    </nav>

    <div class="reservation-container">
        <div class="container">
            <div class="form-wrapper mx-auto" style="max-width: 900px;">
                <h2 class="text-center mb-4"><i class="fas fa-calendar-alt text-primary"></i> Complete Your Reservation</h2>

                <?php if ($error_msg): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($error_msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form action="process_booking.php" method="POST" id="reservationForm">
                    <div class="form-section">
                        <h4><i class="fas fa-user-circle text-primary me-2"></i>Guest Details</h4>
                        <hr>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Full Name *</label>
                                <input type="text" name="Name" class="form-control" placeholder="Enter your name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Contact Email *</label>
                                <input type="email" name="Email" id="Email" class="form-control" value="<?= htmlspecialchars($session_mail) ?>" placeholder="Enter email for booking" required>
                                <small class="text-muted">You can change this email for the booking confirmation.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Country *</label>
                                <select name="Country" class="form-select">
                                    <?php foreach ($countries as $country): ?>
                                        <option value="<?= $country ?>" <?= ($country == "Kenya") ? "selected" : "" ?>><?= $country ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">M-Pesa Phone Number *</label>
                                <input type="tel" name="Phone" id="Phone" class="form-control" placeholder="07XXXXXXXX" required>
                                <small id="phoneHint" class="text-danger d-none">Please enter a valid Kenyan phone number.</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h4><i class="fas fa-bed text-primary me-2"></i>Stay & Dining</h4>
                        <hr>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Room Type *</label>
                                <select name="RoomType" class="form-select" required>
                                    <option value="Superior Room" <?= $selected_room == 'Superior Room' ? 'selected' : '' ?>>Superior Room</option>
                                    <option value="Deluxe Room" <?= $selected_room == 'Deluxe Room' ? 'selected' : '' ?>>Deluxe Room</option>
                                    <option value="Single Room" <?= $selected_room == 'Single Room' ? 'selected' : '' ?>>Single Room</option>
                                    <option value="Guest House" <?= $selected_room == 'Guest House' ? 'selected' : '' ?>>Guest House</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Meal Plan *</label>
                                <select name="Meal" class="form-select" required>
                                    <option value="Room only">Room only</option>
                                    <option value="Breakfast">Breakfast Included</option>
                                    <option value="Half Board">Half Board (Breakfast & Dinner)</option>
                                    <option value="Full Board">Full Board (All Meals)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Check-In *</label>
                                <input type="date" name="cin" id="cin" class="form-control" min="<?= $today ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Check-Out *</label>
                                <input type="date" name="cout" id="cout" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Bed Type</label>
                                <select name="Bed" class="form-select">
                                    <option value="Single">Single</option>
                                    <option value="Double">Double</option>
                                    <option value="Triple">Triple</option>
                                </select>
                            </div>
                            <input type="hidden" name="NoofRoom" value="1">
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <button type="submit" name="guestdetailsubmit" id="reserveBtn" class="btn btn-success btn-lg px-5 shadow">
                            Proceed to Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Automatic check-out date update
        document.getElementById('cin').addEventListener('change', function() {
            let cin = new Date(this.value);
            cin.setDate(cin.getDate() + 1);
            let minCout = cin.toISOString().split('T')[0];
            document.getElementById('cout').min = minCout;
            if (document.getElementById('cout').value < minCout) {
                document.getElementById('cout').value = minCout;
            }
        });

        // Form Submission & Validation
        document.getElementById('reservationForm').addEventListener('submit', function(e) {
            const phoneField = document.getElementById('Phone');
            let phone = phoneField.value.replace(/\D/g, ''); // Keep only digits

            if (phone.length < 9) {
                document.getElementById('phoneHint').classList.remove('d-none');
                phoneField.focus();
                e.preventDefault();
                return;
            }

            // Standardize phone for M-Pesa (254 format)
            if (phone.startsWith('0')) phone = '254' + phone.substring(1);
            else if (phone.length === 9) phone = '254' + phone;

            phoneField.value = phone;

            // Visual feedback
            const btn = document.getElementById('reserveBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Redirecting to Payment...';
        });
    </script>
</body>
</html>