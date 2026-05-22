<?php
$pageTitle = 'Daftar - EduDiskusi';
require_once __DIR__ . '/includes/header.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL);
    exit;
}
?>

<div class="min-h-screen flex items-center justify-center p-4 py-10">
    <div class="w-full max-w-md bg-surface p-8 rounded-3xl shadow-soft border border-soft animate-fade-in relative overflow-hidden glass">
        
        <!-- Decoration -->
        <div class="absolute -top-10 -left-10 w-40 h-40 bg-accent opacity-10 rounded-full blur-2xl"></div>
        <div class="absolute -bottom-10 -right-10 w-40 h-40 bg-green-500 opacity-10 rounded-full blur-2xl"></div>

        <div class="text-center mb-8 relative z-10">
            <div class="w-16 h-16 bg-accent rounded-2xl flex items-center justify-center text-white mx-auto mb-4 shadow-lg transform -rotate-3">
                <i class="ph-bold ph-graduation-cap text-4xl"></i>
            </div>
            <h1 class="text-2xl font-bold tracking-tight">Buat Akun Baru</h1>
            <p class="text-muted mt-2 text-sm">Bergabung dengan komunitas pelajar Indonesia.</p>
        </div>

        <form id="registerForm" class="space-y-4 relative z-10">
            <input type="hidden" name="action" value="register">
            
            <div>
                <label class="block text-sm font-medium mb-1 ml-1">Nama Lengkap</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted group-focus-within:text-accent transition-colors">
                        <i class="ph ph-user text-xl"></i>
                    </div>
                    <input type="text" name="full_name" required class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full pl-11 p-3 outline-none transition-all" placeholder="John Doe">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1 ml-1">Username</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted group-focus-within:text-accent transition-colors">
                        <i class="ph ph-at text-xl"></i>
                    </div>
                    <input type="text" name="username" required pattern="^[a-zA-Z0-9_]{4,20}$" title="4-20 huruf, angka, atau underscore" class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full pl-11 p-3 outline-none transition-all" placeholder="johndoe123">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1 ml-1">Email</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted group-focus-within:text-accent transition-colors">
                        <i class="ph ph-envelope-simple text-xl"></i>
                    </div>
                    <input type="email" name="email" required class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full pl-11 p-3 outline-none transition-all" placeholder="nama@email.com">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1 ml-1">Jenjang Pendidikan</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted group-focus-within:text-accent transition-colors">
                        <i class="ph ph-books text-xl"></i>
                    </div>
                    <select name="jenjang" required class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full pl-11 p-3 outline-none transition-all appearance-none">
                        <option value="Umum">Umum</option>
                        <option value="SD">SD</option>
                        <option value="SMP">SMP</option>
                        <option value="SMA">SMA</option>
                        <option value="Kuliah">Kuliah</option>
                        <option value="Guru">Guru</option>
                    </select>
                    <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none text-muted">
                        <i class="ph ph-caret-down text-sm"></i>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1 ml-1">Password</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-muted group-focus-within:text-accent transition-colors">
                        <i class="ph ph-lock-key text-xl"></i>
                    </div>
                    <input type="password" id="reg_password" name="password" minlength="6" required class="bg-primary border border-soft text-sm rounded-xl focus:ring-accent focus:border-accent block w-full pl-11 pr-11 p-3 outline-none transition-all" placeholder="Min. 6 karakter">
                    <button type="button" onclick="togglePassword('reg_password', 'toggleRegIcon')" class="absolute inset-y-0 right-0 flex items-center pr-4 text-muted hover:text-primary transition-colors">
                        <i id="toggleRegIcon" class="ph ph-eye text-xl"></i>
                    </button>
                </div>
            </div>

            <button type="submit" id="btnRegister" class="w-full text-white bg-accent hover:bg-accent-hover font-semibold rounded-xl text-sm px-5 py-3.5 mt-2 text-center transition-all active:scale-[0.98] shadow-soft">
                Daftar Sekarang
            </button>
        </form>

        <p class="text-sm text-center text-muted mt-6 relative z-10">
            Sudah punya akun? <a href="<?= BASE_URL ?>/login.php" class="text-accent font-semibold hover:underline">Masuk disini</a>
        </p>
    </div>
</div>

<script>
function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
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

document.getElementById('registerForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btnRegister');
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
            setTimeout(() => window.location.href = result.redirect, 1000);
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
