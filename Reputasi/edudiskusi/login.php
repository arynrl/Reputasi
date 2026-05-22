<?php

$pageTitle = 'Login - EduDiskusi';

require_once __DIR__ . '/includes/header.php';

// Jika sudah login
if (isLoggedIn()) {

    echo '
    <script>
        window.location.href = "index.php";
    </script>
    ';

    exit;
}

?>

<div class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-surface p-8 rounded-3xl shadow-soft border border-soft animate-fade-in relative overflow-hidden glass">

        <!-- Decoration -->
        <div class="absolute -top-10 -right-10 w-40 h-40 bg-accent opacity-10 rounded-full blur-2xl"></div>

        <div class="absolute -bottom-10 -left-10 w-40 h-40 bg-blue-500 opacity-10 rounded-full blur-2xl"></div>

        <!-- Header -->
        <div class="text-center mb-8 relative z-10">

            <div class="w-16 h-16 bg-accent rounded-2xl flex items-center justify-center text-white mx-auto mb-4 shadow-lg transform rotate-3">
                <i class="ph-bold ph-graduation-cap text-4xl"></i>
            </div>

            <h1 class="text-2xl font-bold tracking-tight">
                Selamat Datang Kembali
            </h1>

            <p class="text-muted mt-2 text-sm">
                Masuk untuk melanjutkan diskusi belajarmu.
            </p>

        </div>

        <!-- Form -->
        <form id="loginForm" class="space-y-5 relative z-10">

            <input type="hidden" name="action" value="login">

            <!-- Email -->
            <div>

                <label class="block text-sm font-medium mb-1.5 ml-1">
                    Email
                </label>

                <div class="relative group">

                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted">
                        <i class="ph ph-envelope-simple text-xl"></i>
                    </div>

                    <input
                        type="email"
                        name="email"
                        required
                        class="bg-primary border border-soft text-sm rounded-xl block w-full pl-11 p-3.5 outline-none"
                        placeholder="nama@email.com"
                    >

                </div>

            </div>

            <!-- Password -->
            <div>

                <label class="block text-sm font-medium mb-1.5 ml-1">
                    Password
                </label>

                <div class="relative group">

                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted">
                        <i class="ph ph-lock-key text-xl"></i>
                    </div>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        class="bg-primary border border-soft text-sm rounded-xl block w-full pl-11 pr-11 p-3.5 outline-none"
                        placeholder="••••••••"
                    >

                    <button
                        type="button"
                        onclick="togglePassword()"
                        class="absolute inset-y-0 right-0 flex items-center pr-4 text-muted"
                    >
                        <i id="toggleIcon" class="ph ph-eye text-xl"></i>
                    </button>

                </div>

            </div>

            <!-- Remember -->
            <div class="flex items-center justify-between text-sm">

                <label class="flex items-center gap-2 cursor-pointer">

                    <input
                        type="checkbox"
                        class="w-4 h-4 rounded border-soft text-accent"
                    >

                    <span class="text-muted">
                        Ingat saya
                    </span>

                </label>

                <a href="#" class="text-accent hover:underline font-medium">
                    Lupa Password?
                </a>

            </div>

            <!-- Button -->
            <button
                type="submit"
                id="btnSubmit"
                class="w-full text-white bg-accent hover:bg-accent-hover font-semibold rounded-xl text-sm px-5 py-3.5 text-center transition-all"
            >

                <span>
                    Masuk Sekarang
                </span>

            </button>

        </form>

        <!-- Register -->
        <p class="text-sm text-center text-muted mt-8 relative z-10">

            Belum punya akun?

            <a href="register.php"
               class="text-accent font-semibold hover:underline">

                Daftar disini

            </a>

        </p>

    </div>

</div>

<script>

function togglePassword()
{
    const input = document.getElementById('password');
    const icon = document.getElementById('toggleIcon');

    if (input.type === 'password') {

        input.type = 'text';

        icon.classList.remove('ph-eye');
        icon.classList.add('ph-eye-slash');

    } else {

        input.type = 'password';

        icon.classList.remove('ph-eye-slash');
        icon.classList.add('ph-eye');
    }
}

// LOGIN FORM
document.getElementById('loginForm').addEventListener('submit', async function(e)
{
    e.preventDefault();

    const btn = document.getElementById('btnSubmit');

    const originalText = btn.innerHTML;

    btn.innerHTML = '<i class="ph ph-spinner animate-spin text-xl inline-block align-middle mr-2"></i> Memproses...';

    btn.disabled = true;

    try {

        const formData = new FormData(this);

        const response = await fetch('api/auth.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (result.success) {

            window.showToast(result.message, 'success');

            setTimeout(() => {
                window.location.href = result.redirect;
            }, 1000);

        } else {

            window.showToast(result.message, 'error');

            btn.innerHTML = originalText;

            btn.disabled = false;
        }

    } catch (error) {

        window.showToast('Terjadi kesalahan jaringan', 'error');

        btn.innerHTML = originalText;

        btn.disabled = false;
    }
});

</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>