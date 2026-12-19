/* DocHelp - client side helpers (server side validation is always the final authority) */
document.addEventListener('DOMContentLoaded', () => {

    /* Mobile menu */
    const toggle = document.querySelector('.nav-toggle');
    const links = document.getElementById('navLinks');
    if (toggle && links) {
        toggle.addEventListener('click', () => {
            const open = links.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open);
        });
    }

    /* Confirm before delete */
    document.querySelectorAll('form[data-confirm]').forEach(f => {
        f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
    });

    /* Success messages fade away */
    document.querySelectorAll('.alert-success').forEach(a => setTimeout(() => {
        a.style.transition = 'opacity .5s'; a.style.opacity = '0';
        setTimeout(() => a.remove(), 500);
    }, 4500));

    /* ---------- Inline validation helper ---------- */
    const setError = (input, msg) => {
        clearError(input);
        input.classList.add('invalid');
        const p = document.createElement('div');
        p.className = 'field-error';
        p.textContent = msg;
        input.insertAdjacentElement('afterend', p);
    };
    const clearError = input => {
        input.classList.remove('invalid');
        const n = input.nextElementSibling;
        if (n && n.classList.contains('field-error')) n.remove();
    };
    const validateForm = (form, rules) => {
        let ok = true;
        Object.entries(rules).forEach(([name, check]) => {
            const input = form.elements[name];
            if (!input) return;
            clearError(input);
            const msg = check(input.value.trim(), form);
            if (msg) { setError(input, msg); ok = false; }
            input.addEventListener('input', () => clearError(input), { once: true });
        });
        return ok;
    };
    const attach = (id, rules) => {
        const form = document.getElementById(id);
        if (form) form.addEventListener('submit', e => { if (!validateForm(form, rules)) e.preventDefault(); });
    };

    /* Register */
    attach('registerForm', {
        username: v => !v ? 'Username must be filled.' : !/^[A-Za-z]+$/.test(v) ? 'Username must only contain letters.' : '',
        email: v => !v ? 'Email must be filled.' : !/^[^@\s]+@gmail\.com$/i.test(v) ? 'Email must end with @gmail.com.' : '',
        phone: v => !v ? 'Phone number must be filled.' : !/^[0-9]{10,13}$/.test(v) ? 'Phone must be numbers only, 10 - 13 characters.' : '',
        password: v => !v ? 'Password must be filled.' : v.length < 8 ? 'Password must be at least 8 characters.' : '',
        confirm_password: (v, f) => v !== f.elements.password.value ? 'Confirm password must match the password.' : ''
    });

    /* Payment */
    attach('paymentForm', {
        amount: v => !v ? 'Transfer amount must be filled.' : isNaN(v) || Number(v) <= 0 ? 'Transfer amount must be a positive number.' : '',
        proof: (v, f) => {
            const file = f.elements.proof.files[0];
            if (!file) return 'Payment proof must be uploaded.';
            if (!/\.(jpg|png)$/i.test(file.name)) return 'Payment proof must be a .jpg or .png file.';
            if (file.size > 2 * 1024 * 1024) return 'Payment proof must be 2 MB or smaller.';
            return '';
        }
    });

    /* Manage doctors */
    attach('doctorForm', {
        doctor_name: v => !v ? 'Doctor name must be filled.' : '',
        price_rate: v => !v ? 'Service fee must be filled.' : isNaN(v) ? 'Service fee must be numeric.' : ''
    });

    /* Payment proof preview */
    const proof = document.getElementById('proof');
    const preview = document.getElementById('proofPreview');
    if (proof && preview) {
        proof.addEventListener('change', () => {
            const f = proof.files[0];
            if (f && /^image\/(jpeg|png)$/.test(f.type)) { preview.src = URL.createObjectURL(f); preview.hidden = false; }
            else preview.hidden = true;
        });
    }

    /* Doctor schedule: a day's time inputs are only active when its checkbox is ticked */
    document.querySelectorAll('.day-toggle').forEach(cb => {
        cb.addEventListener('change', () => {
            cb.closest('tr').querySelectorAll('input[type=time]').forEach(t => { t.disabled = !cb.checked; });
        });
    });

    /* Booking: submit the slot form on Enter, keep date >= today */
    const date = document.getElementById('date');
    if (date && date.min) {
        const form = date.closest('form');
        if (form) form.addEventListener('submit', e => {
            clearError(date);
            if (date.value && date.value < date.min) { e.preventDefault(); setError(date, 'Date appointment must be today or a future date.'); }
            const doc = form.elements.doctor_id;
            if (doc && !doc.value) { e.preventDefault(); setError(doc, 'Please select a doctor.'); }
        });
    }
});
