<?php
$pageTitle = 'Pesan - EduDiskusi';
require_once __DIR__ . '/includes/header.php';
requireLogin();

$user = currentUser();
$open_chat_user_id = isset($_GET['u']) ? (int)$_GET['u'] : 0;

$chat_user = null;
if ($open_chat_user_id) {
    $stmt = $pdo->prepare("SELECT id, username, full_name, avatar, is_verified FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$open_chat_user_id]);
    $chat_user = $stmt->fetch();
}
?>

<div class="max-w-7xl mx-auto flex">
    
    <?php require_once __DIR__ . '/includes/sidebar_left.php'; ?>

    <!-- Main Message Center -->
    <main class="flex-1 min-w-0 pb-20 md:pb-0 flex h-screen" style="height: 100vh;">
        
        <!-- Conversations List Panel -->
        <div id="conversations-panel" class="w-full md:w-80 border-r border-soft flex flex-col h-full bg-primary/40">
            <header class="p-4 border-b border-soft flex justify-between items-center bg-primary/85 sticky top-0 z-15">
                <h1 class="text-xl font-bold">Kotak Pesan</h1>
                <div class="w-8 h-8 rounded-full bg-surface border border-soft flex items-center justify-center text-accent" title="Pesan Baru">
                    <i class="ph ph-note-pencil text-lg"></i>
                </div>
            </header>
            
            <!-- List -->
            <div id="conversations-list" class="flex-1 overflow-y-auto divide-y divide-soft">
                <!-- Loaded via JS -->
                <div class="p-8 text-center text-muted">
                    <div class="spinner mx-auto mb-2"></div>
                    <span class="text-sm">Memuat obrolan...</span>
                </div>
            </div>
        </div>

        <!-- Active Chat Panel -->
        <div id="chat-panel" class="hidden md:flex flex-1 flex-col h-full bg-surface/20">
            <?php if ($chat_user || $open_chat_user_id): ?>
                <!-- Header Chat User -->
                <header class="px-6 py-4 border-b border-soft flex items-center gap-3 bg-primary/95 sticky top-0 z-15">
                    <button onclick="backToConversations()" class="md:hidden p-2 hover:bg-surface rounded-full text-muted transition-colors">
                        <i class="ph ph-arrow-left text-lg"></i>
                    </button>
                    <img id="chat-header-avatar" src="<?= avatarUrl($chat_user['avatar'] ?? null, $chat_user['username'] ?? 'Chat') ?>" class="w-10 h-10 rounded-full border border-soft object-cover bg-surface" alt="">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1">
                            <span id="chat-header-name" class="font-bold text-primary truncate"><?= htmlspecialchars($chat_user['full_name'] ?? 'Penerima') ?></span>
                            <?php if(!empty($chat_user['is_verified'])): ?>
                                <i class="ph-fill ph-seal-check text-accent text-sm"></i>
                            <?php endif; ?>
                        </div>
                        <span id="chat-header-username" class="text-xs text-muted">@<?= htmlspecialchars($chat_user['username'] ?? '') ?></span>
                    </div>
                </header>

                <!-- Messages Log Box -->
                <div id="chat-messages-box" class="flex-1 overflow-y-auto p-4 md:p-6 space-y-4">
                    <!-- Messages will be loaded dynamically via JS -->
                </div>

                <!-- Input Footer -->
                <footer class="p-4 border-t border-soft bg-surface">
                    <form id="sendMessageForm" class="flex gap-3 items-center">
                        <input type="hidden" name="action" value="send_message">
                        <input type="hidden" name="receiver_id" id="chat-receiver-id" value="<?= $open_chat_user_id ?>">
                        <input type="text" name="content" id="message-input" autocomplete="off" required 
                               placeholder="Kirim pesan baru..." 
                               class="flex-1 bg-primary border border-soft text-sm rounded-full px-5 py-3 outline-none focus:ring-accent focus:border-accent transition-all text-primary">
                        <button type="submit" class="bg-accent hover:bg-accent-hover text-white rounded-full w-11 h-11 flex items-center justify-center transition-all shadow-soft flex-shrink-0">
                            <i class="ph-bold ph-paper-plane-right text-lg"></i>
                        </button>
                    </form>
                </footer>
            <?php else: ?>
                <!-- Empty State -->
                <div class="flex-1 flex flex-col items-center justify-center p-12 text-muted">
                    <div class="w-20 h-20 bg-surface rounded-full flex items-center justify-center mb-4 border border-soft shadow-sm">
                        <i class="ph ph-chat-centered-dots text-4xl text-accent"></i>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-1">Mulai Obrolan</h3>
                    <p class="text-sm text-center max-w-sm">Pilih obrolan dari panel kiri atau kunjungi profil pengguna lain untuk mengirim pesan langsung!</p>
                </div>
            <?php endif; ?>
        </div>

    </main>

</div>

<style>
/* Direct Message bubbles styling */
.message-bubble {
    display: flex;
    flex-direction: column;
    max-width: 70%;
    padding: 10px 16px;
    border-radius: 20px;
    font-size: 14px;
    line-height: 1.5;
    word-break: break-word;
}
.message-me {
    align-self: flex-end;
    background: var(--color-accent);
    color: white;
    border-bottom-right-radius: 4px;
}
.message-other {
    align-self: flex-start;
    background: var(--color-surface-2);
    color: var(--color-text);
    border-bottom-left-radius: 4px;
}
.unread-badge {
    background: var(--color-danger, #ef4444);
    color: white;
    border-radius: 9999px;
    font-size: 10px;
    font-weight: 700;
    min-width: 18px;
    height: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 4px;
}
</style>

<script>
let currentChatUserId = <?= $open_chat_user_id ?>;
let pollInterval;

document.addEventListener('DOMContentLoaded', () => {
    loadConversations();
    
    if (currentChatUserId > 0) {
        openChat(currentChatUserId);
    }
});

async function loadConversations() {
    try {
        const res = await fetch('api/messages.php?action=get_conversations');
        const data = await res.json();
        
        if (data.success && data.conversations) {
            const list = document.getElementById('conversations-list');
            if (data.conversations.length === 0) {
                list.innerHTML = `
                    <div class="p-12 text-center text-muted">
                        <i class="ph ph-chat-centered text-3xl mb-2"></i>
                        <p class="text-xs">Belum ada obrolan aktif</p>
                    </div>`;
                return;
            }
            
            list.innerHTML = data.conversations.map(c => `
                <div onclick="openChat(${c.id})" class="p-4 hover:bg-surface/50 transition-colors flex items-center gap-3 cursor-pointer ${c.id === currentChatUserId ? 'bg-surface/30 border-l-4 border-accent pl-3' : ''}">
                    <img src="${c.avatar_url}" class="w-11 h-11 rounded-full border border-soft object-cover flex-shrink-0 bg-surface" alt="">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-primary truncate text-sm">${c.full_name}</span>
                            <span class="text-[10px] text-muted">${c.time_ago}</span>
                        </div>
                        <div class="flex items-center justify-between mt-1">
                            <p class="text-xs text-muted truncate pr-2">${c.last_message || 'Mulai berkirim pesan...'}</p>
                            ${c.unread_count > 0 ? `<span class="unread-badge flex-shrink-0">${c.unread_count}</span>` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
        }
    } catch(e) {}
}

async function openChat(userId) {
    currentChatUserId = userId;
    
    // UI adjustments for Mobile (Conversations list hides, chat opens)
    if (window.innerWidth < 768) {
        document.getElementById('conversations-panel').classList.add('hidden');
        document.getElementById('chat-panel').classList.remove('hidden');
        document.getElementById('chat-panel').classList.add('flex');
    } else {
        document.getElementById('chat-panel').classList.remove('hidden');
        document.getElementById('chat-panel').classList.add('flex');
    }
    
    // Highlight selected conversation in panel list
    loadConversations();
    
    // Setup message receiver ID
    const recInput = document.getElementById('chat-receiver-id');
    if (recInput) recInput.value = userId;

    await loadMessages(userId);
    
    // Auto-scroll messages to bottom
    const box = document.getElementById('chat-messages-box');
    if (box) box.scrollTop = box.scrollHeight;
    
    // Start Polling messages every 3 seconds
    clearInterval(pollInterval);
    pollInterval = setInterval(() => {
        loadMessages(userId, false);
    }, 3000);
}

async function loadMessages(userId, shouldScroll = true) {
    try {
        const res = await fetch(`api/messages.php?action=get_messages&user_id=${userId}`);
        const data = await res.json();
        
        if (data.success && data.messages) {
            const box = document.getElementById('chat-messages-box');
            if (!box) return;
            
            // Check if details header needs updating dynamically
            if (data.messages.length > 0 && !document.getElementById('chat-header-name')) {
                // Trigger reload for clean structure if opening a completely new DM
                window.location.href = `messages.php?u=${userId}`;
                return;
            }
            
            const wasAtBottom = box.scrollHeight - box.clientHeight <= box.scrollTop + 100;

            box.innerHTML = data.messages.map(m => `
                <div class="flex flex-col ${m.is_me ? 'items-end' : 'items-start'}">
                    <div class="message-bubble ${m.is_me ? 'message-me' : 'message-other'}">
                        ${m.content}
                    </div>
                    <span class="text-[10px] text-muted mt-1 px-1.5">${m.time_ago}</span>
                </div>
            `).join('');

            if (shouldScroll || wasAtBottom) {
                box.scrollTop = box.scrollHeight;
            }
        }
    } catch(e) {}
}

function backToConversations() {
    document.getElementById('chat-panel').classList.add('hidden');
    document.getElementById('conversations-panel').classList.remove('hidden');
    clearInterval(pollInterval);
    loadConversations();
}

// Send Message Handler
document.addEventListener('submit', async e => {
    if (e.target && e.target.id === 'sendMessageForm') {
        e.preventDefault();
        const form = e.target;
        const input = document.getElementById('message-input');
        const content = input.value.trim();
        
        if (!content) return;
        
        input.value = ''; // clear input optimistically
        
        try {
            const formData = new FormData(form);
            formData.append('receiver_id', currentChatUserId);
            
            const response = await fetch('api/messages.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            if (result.success) {
                // Append message to box instantly
                const box = document.getElementById('chat-messages-box');
                const msg = result.message;
                const div = document.createElement('div');
                div.className = 'flex flex-col items-end';
                div.innerHTML = `
                    <div class="message-bubble message-me">
                        ${msg.content}
                    </div>
                    <span class="text-[10px] text-muted mt-1 px-1.5">${msg.time_ago}</span>
                `;
                box.appendChild(div);
                box.scrollTop = box.scrollHeight;
                
                // Refresh sidebar last message
                loadConversations();
            } else {
                window.showToast(result.message, 'error');
            }
        } catch (error) {
            window.showToast('Terjadi kesalahan jaringan', 'error');
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
