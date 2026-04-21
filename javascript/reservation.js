// reservation.js
// NOTE: All critical validation is now inline in reservation.php.
// This file is kept as a companion but is no longer required for the form to work.
// If you include this file, it will enhance the experience without breaking anything.

document.addEventListener('DOMContentLoaded', function () {

    const cinInput   = document.getElementById('cin');
    const coutInput  = document.getElementById('cout');
    const phoneInput = document.getElementById('Phone');

    if (!cinInput || !coutInput || !phoneInput) return; // guard if elements missing

    // Auto-advance checkout minimum to 1 night after check-in
    cinInput.addEventListener('change', function () {
        const checkIn = new Date(this.value);
        checkIn.setDate(checkIn.getDate() + 1);
        coutInput.min = checkIn.toISOString().split('T')[0];
        if (coutInput.value && coutInput.value <= this.value) {
            coutInput.value = '';
        }
    });

    // Phone normalize on blur
    phoneInput.addEventListener('blur', function () {
        let phone = this.value.trim().replace(/\D/g, '');
        if (phone.startsWith('07') && phone.length === 10) phone = '254' + phone.substring(1);
        else if (phone.startsWith('7') && phone.length === 9) phone = '254' + phone;
        if (/^2547\d{8}$/.test(phone)) {
            this.value = phone;
            const hint = document.getElementById('phoneHint');
            if (hint) hint.classList.add('d-none');
        }
    });
});