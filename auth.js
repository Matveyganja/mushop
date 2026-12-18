async function handleLogin(e) {
    e.preventDefault();
    const form = e.target;
    const email = form.email.value.trim();
    const password = form.password.value;
    const alertEl = document.getElementById('auth-alert');

    try {
        const res = await fetch('api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
        });
        const data = await res.json();

        if (data.success) {
            window.location.href = data.user.role === 'admin' ? 'admin/' : 'index.php';
        } else {
            alertEl.className = 'alert alert-error';
            alertEl.textContent = data.error;
            alertEl.style.display = 'block';
        }
    } catch (err) {
        alertEl.className = 'alert alert-error';
        alertEl.textContent = 'Ошибка сети. Попробуйте ещё раз.';
        alertEl.style.display = 'block';
    }
}

async function handleRegister(e) {
    e.preventDefault();
    const form = e.target;
    const username = form.username.value.trim();
    const email = form.email.value.trim();
    const password = form.password.value;
    const confirmPassword = form.confirm_password.value;
    const alertEl = document.getElementById('auth-alert');

    if (password !== confirmPassword) {
        alertEl.className = 'alert alert-error';
        alertEl.textContent = 'Пароли не совпадают';
        alertEl.style.display = 'block';
        return;
    }

    if (password.length < 6) {
        alertEl.className = 'alert alert-error';
        alertEl.textContent = 'Пароль должен быть не менее 6 символов';
        alertEl.style.display = 'block';
        return;
    }

    try {
        const res = await fetch('api/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `username=${encodeURIComponent(username)}&email=${encodeURIComponent(email)}&password=${encodeURIComponent(password)}`
        });
        const data = await res.json();

        if (data.success) {
            window.location.href = 'index.php';
        } else {
            alertEl.className = 'alert alert-error';
            alertEl.textContent = data.error;
            alertEl.style.display = 'block';
        }
    } catch (err) {
        alertEl.className = 'alert alert-error';
        alertEl.textContent = 'Ошибка сети. Попробуйте ещё раз.';
        alertEl.style.display = 'block';
    }
}
