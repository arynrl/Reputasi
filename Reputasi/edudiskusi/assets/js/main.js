/**
 * EduDiskusi - Main JavaScript
 * Global utilities, toast, theme, interactions
 */

// ============ THEME ============
function initTheme() {
  const saved = localStorage.getItem('theme');
  if (saved === 'dark' || (!saved && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    document.documentElement.classList.add('dark');
  } else {
    document.documentElement.classList.remove('dark');
  }
  updateThemeIcons();
}

function toggleTheme() {
  const isDark = document.documentElement.classList.toggle('dark');
  localStorage.setItem('theme', isDark ? 'dark' : 'light');
  updateThemeIcons();
}

function updateThemeIcons() {
  const isDark = document.documentElement.classList.contains('dark');
  const darkIcon = document.getElementById('theme-toggle-dark-icon');
  const lightIcon = document.getElementById('theme-toggle-light-icon');
  if (darkIcon) darkIcon.classList.toggle('hidden', isDark);
  if (lightIcon) lightIcon.classList.toggle('hidden', !isDark);
}

// ============ TOAST ============
window.showToast = function(message, type = 'info', duration = 3000) {
  const container = document.getElementById('toast-container');
  if (!container) return;
  
  const icons = { success: 'ph-check-circle', error: 'ph-x-circle', info: 'ph-info', warning: 'ph-warning' };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<i class="ph-bold ${icons[type] || icons.info} text-xl flex-shrink-0"></i><span>${message}</span>`;
  container.appendChild(toast);
  
  setTimeout(() => {
    toast.style.animation = 'slideInRight 0.3s ease, fadeOut 0.3s ease forwards';
    setTimeout(() => toast.remove(), 300);
  }, duration);
};

// ============ TOGGLE LIKE / BOOKMARK ============
window.toggleAction = async function(btnElement, actionType, postId) {
  const isLike = actionType === 'toggle_like';
  const activeClass = isLike ? 'text-red-500' : 'text-yellow-500';
  const iconEl = btnElement.querySelector('i');
  const counterEl = btnElement.querySelector('.counter');
  if (!iconEl || !counterEl) return;

  let count = parseInt(counterEl.textContent.replace(/\D/g, '')) || 0;
  const isActive = btnElement.classList.contains(activeClass);

  // Optimistic update
  if (isActive) {
    btnElement.classList.remove(activeClass);
    iconEl.classList.remove('ph-fill');
    counterEl.textContent = Math.max(0, count - 1);
  } else {
    btnElement.classList.add(activeClass);
    iconEl.classList.add('ph-fill');
    counterEl.textContent = count + 1;
    if (isLike) iconEl.classList.add('animate-heart');
    setTimeout(() => iconEl.classList.remove('animate-heart'), 800);
  }

  try {
    const fd = new FormData();
    fd.append('action', actionType);
    fd.append('post_id', postId);
    const res = await fetch(BASE_URL + '/api/posts.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.success) {
      // Revert
      if (isActive) {
        btnElement.classList.add(activeClass);
        iconEl.classList.add('ph-fill');
        counterEl.textContent = count;
      } else {
        btnElement.classList.remove(activeClass);
        iconEl.classList.remove('ph-fill');
        counterEl.textContent = count;
      }
      window.showToast(data.message || 'Gagal', 'error');
    }
  } catch (e) {
    window.showToast('Koneksi error', 'error');
  }
};

// ============ AUTO RESIZE TEXTAREA ============
function autoResizeTextarea(el) {
  el.style.height = 'auto';
  el.style.height = el.scrollHeight + 'px';
}

// ============ IMAGE PREVIEW ============
window.previewImages = function(input, previewContainer) {
  const container = typeof previewContainer === 'string'
    ? document.getElementById(previewContainer)
    : previewContainer;
  if (!container) return;

  const files = Array.from(input.files);
  const maxSize = 5 * 1024 * 1024; // 5MB
  const allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
  
  container.innerHTML = '';

  files.forEach((file, i) => {
    if (!allowed.includes(file.type)) {
      window.showToast(`File ${file.name} bukan gambar yang didukung`, 'error');
      return;
    }
    if (file.size > maxSize) {
      window.showToast(`File ${file.name} terlalu besar (max 5MB)`, 'error');
      return;
    }
    const reader = new FileReader();
    reader.onload = e => {
      const item = document.createElement('div');
      item.className = 'image-preview-item';
      item.innerHTML = `
        <img src="${e.target.result}" alt="Preview">
        <button type="button" class="remove-img" onclick="removePreviewImage(this, ${i})">
          <i class="ph-bold ph-x" style="font-size:10px;"></i>
        </button>`;
      container.appendChild(item);
    };
    reader.readAsDataURL(file);
  });
};

window.removePreviewImage = function(btn, index) {
  btn.closest('.image-preview-item').remove();
};

// ============ IMAGE LIGHTBOX ============
window.openLightbox = function(src) {
  let lb = document.getElementById('lightbox');
  if (!lb) {
    lb = document.createElement('div');
    lb.id = 'lightbox';
    lb.onclick = () => lb.remove();
    document.body.appendChild(lb);
  }
  lb.innerHTML = `<img src="${src}" alt="Gambar">`;
  lb.style.display = 'flex';
};

// ============ NOTIFICATIONS ============
let notifDropdownOpen = false;
window.toggleNotifDropdown = function() {
  const dd = document.getElementById('notif-dropdown');
  if (!dd) return;
  notifDropdownOpen = !notifDropdownOpen;
  dd.style.display = notifDropdownOpen ? 'block' : 'none';
  if (notifDropdownOpen) {
    markNotifsRead();
    loadNotifications();
  }
};

window.loadNotifications = async function() {
  const list = document.getElementById('notif-list');
  if (!list) return;
  try {
    list.innerHTML = '<div class="p-4 text-center text-muted" style="color:var(--color-text-muted)"><div class="spinner" style="margin:auto;border-color:rgba(255,255,255,0.2);border-top-color:var(--color-accent);"></div></div>';
    const res = await fetch(BASE_URL + '/api/notifications.php?action=get');
    const data = await res.json();
    if (data.notifications && data.notifications.length > 0) {
      list.innerHTML = data.notifications.map(n => `
        <a href="${n.post_id ? BASE_URL + '/post.php?id=' + n.post_id : BASE_URL + '/profile.php?u=' + (n.from_username||'')}" 
           class="notif-item ${n.is_read ? '' : 'unread'}">
          <img src="${n.from_avatar || 'https://ui-avatars.com/api/?name=E&background=1d9bf0&color=fff'}" 
               class="avatar avatar-sm" alt="">
          <div>
            <p style="font-size:14px;color:var(--color-text)">${n.message}</p>
            <span style="font-size:12px;color:var(--color-text-muted)">${n.time_ago}</span>
          </div>
        </a>`).join('');
    } else {
      list.innerHTML = '<div class="p-6 text-center" style="color:var(--color-text-muted)"><i class="ph ph-bell-slash" style="font-size:32px;display:block;margin:0 auto 8px"></i>Belum ada notifikasi</div>';
    }
  } catch (e) {
    list.innerHTML = '<div class="p-4 text-center" style="color:var(--color-text-muted)">Gagal memuat notifikasi</div>';
  }
};

window.markNotifsRead = async function() {
  try {
    const fd = new FormData();
    fd.append('action', 'mark_read');
    await fetch(BASE_URL + '/api/notifications.php', { method: 'POST', body: fd });
    const badge = document.getElementById('notif-badge');
    if (badge) badge.style.display = 'none';
  } catch(e) {}
};

// ============ FOLLOW / UNFOLLOW ============
window.toggleFollow = async function(btn, targetUserId) {
  const isFollowing = btn.dataset.following === '1';
  btn.disabled = true;

  try {
    const fd = new FormData();
    fd.append('action', isFollowing ? 'unfollow' : 'follow');
    fd.append('user_id', targetUserId);
    const res = await fetch(BASE_URL + '/api/follow.php', { method: 'POST', body: fd });
    const data = await res.json();
    
    if (data.success) {
      btn.dataset.following = isFollowing ? '0' : '1';
      btn.textContent = isFollowing ? 'Ikuti' : 'Mengikuti';
      btn.className = `follow-btn ${isFollowing ? 'not-following' : 'following'}`;
      // Update follower count if element exists
      const fc = document.getElementById('follower-count');
      if (fc) fc.textContent = data.follower_count;
    } else {
      window.showToast(data.message || 'Gagal', 'error');
    }
  } catch(e) {
    window.showToast('Koneksi error', 'error');
  }
  btn.disabled = false;
};

// ============ SEARCH (Live) ============
let searchTimeout;
window.initLiveSearch = function(inputEl, resultsEl) {
  if (!inputEl || !resultsEl) return;
  inputEl.addEventListener('input', () => {
    clearTimeout(searchTimeout);
    const q = inputEl.value.trim();
    if (q.length < 2) { resultsEl.style.display = 'none'; return; }
    searchTimeout = setTimeout(async () => {
      try {
        const res = await fetch(BASE_URL + `/api/search.php?q=${encodeURIComponent(q)}&type=quick`);
        const data = await res.json();
        renderSearchResults(data, resultsEl, q);
      } catch(e) {}
    }, 300);
  });
  document.addEventListener('click', e => {
    if (!inputEl.contains(e.target) && !resultsEl.contains(e.target)) {
      resultsEl.style.display = 'none';
    }
  });
};

function renderSearchResults(data, container, q) {
  if (!data.users?.length && !data.posts?.length && !data.hashtags?.length) {
    container.innerHTML = `<div style="padding:16px;text-align:center;color:var(--color-text-muted);font-size:14px">Tidak ada hasil untuk "${q}"</div>`;
    container.style.display = 'block';
    return;
  }
  let html = '';
  if (data.users?.length) {
    html += `<div style="padding:8px 12px;font-size:11px;font-weight:700;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:0.05em">Pengguna</div>`;
    data.users.forEach(u => {
      html += `<a href="${BASE_URL}/profile.php?u=${u.username}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;text-decoration:none;color:inherit;transition:background 0.15s" onmouseover="this.style.background='var(--color-surface-2)'" onmouseout="this.style.background='transparent'">
        <img src="${u.avatar_url}" class="avatar avatar-sm" alt="">
        <div>
          <div style="font-weight:600;font-size:14px;color:var(--color-text)">${u.full_name}</div>
          <div style="font-size:12px;color:var(--color-text-muted)">@${u.username}</div>
        </div></a>`;
    });
  }
  if (data.hashtags?.length) {
    html += `<div style="padding:8px 12px;font-size:11px;font-weight:700;color:var(--color-text-muted);text-transform:uppercase;letter-spacing:0.05em">Hashtag</div>`;
    data.hashtags.forEach(h => {
      html += `<a href="${BASE_URL}/search.php?q=%23${h.name}" style="display:flex;align-items:center;gap:10px;padding:10px 12px;text-decoration:none;color:inherit;transition:background 0.15s" onmouseover="this.style.background='var(--color-surface-2)'" onmouseout="this.style.background='transparent'">
        <div style="width:36px;height:36px;background:var(--color-accent-glow);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--color-accent);font-size:18px;"><i class="ph ph-hash"></i></div>
        <div><div style="font-weight:600;font-size:14px;color:var(--color-accent)">#${h.name}</div><div style="font-size:12px;color:var(--color-text-muted)">${h.post_count} postingan</div></div></a>`;
    });
  }
  if (q.length >= 2) {
    html += `<a href="${BASE_URL}/search.php?q=${encodeURIComponent(q)}" style="display:block;padding:10px 12px;text-align:center;font-size:13px;color:var(--color-accent);font-weight:600;border-top:1px solid var(--color-border);text-decoration:none">Lihat semua hasil pencarian →</a>`;
  }
  container.innerHTML = html;
  container.style.display = 'block';
}

// ============ CREATE POST WITH IMAGES ============
window.initPostForm = function(formId) {
  const form = document.getElementById(formId);
  if (!form) return;
  const textarea = form.querySelector('textarea');
  if (textarea) {
    textarea.addEventListener('input', () => autoResizeTextarea(textarea));
    textarea.addEventListener('focus', () => {
      form.querySelector('.post-form-actions')?.classList.remove('hidden');
    });
  }
};

// ============ REPORT POST ============
window.reportPost = async function(postId) {
  const reason = prompt('Alasan laporan (spam/inappropriate/misinformation/harassment/other):');
  if (!reason) return;
  try {
    const fd = new FormData();
    fd.append('action', 'report_post');
    fd.append('post_id', postId);
    fd.append('reason', reason);
    const res = await fetch(BASE_URL + '/api/reports.php', { method: 'POST', body: fd });
    const data = await res.json();
    window.showToast(data.message, data.success ? 'success' : 'error');
  } catch(e) {}
};

// ============ SHARE POST ============
window.sharePost = function(postId) {
  const url = `${BASE_URL}/post.php?id=${postId}`;
  if (navigator.share) {
    navigator.share({ title: 'EduDiskusi', url });
  } else {
    navigator.clipboard.writeText(url).then(() => {
      window.showToast('Link disalin ke clipboard!', 'success');
    });
  }
};

// ============ CLICK OUTSIDE DROPDOWN ============
document.addEventListener('click', e => {
  const notifBtn = document.getElementById('notif-btn');
  const notifDd = document.getElementById('notif-dropdown');
  if (notifDd && notifDropdownOpen && !notifBtn?.contains(e.target) && !notifDd.contains(e.target)) {
    notifDd.style.display = 'none';
    notifDropdownOpen = false;
  }
});

// ============ INIT ON DOM READY ============
document.addEventListener('DOMContentLoaded', () => {
  // Theme toggle button
  const themeBtn = document.getElementById('theme-toggle');
  if (themeBtn) themeBtn.addEventListener('click', toggleTheme);
  
  // Auto-resize textareas
  document.querySelectorAll('textarea.auto-resize').forEach(el => {
    el.addEventListener('input', () => autoResizeTextarea(el));
  });

  // Init live search in sidebar
  const sidebarSearch = document.getElementById('sidebar-search-input');
  const sidebarSearchResults = document.getElementById('sidebar-search-results');
  if (sidebarSearch && sidebarSearchResults) {
    window.initLiveSearch(sidebarSearch, sidebarSearchResults);
  }

  // Init post form
  window.initPostForm('postForm');

  // Focus post composer if focus=1 parameter is present
  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.get('focus') === '1') {
    const txt = document.getElementById('post-textarea');
    if (txt) {
      setTimeout(() => {
        txt.focus();
        window.scrollTo({top: 0, behavior: 'smooth'});
      }, 200);
    }
  }

  // Notify unread count
  loadUnreadCount();
});

async function loadUnreadCount() {
  try {
    const res = await fetch(BASE_URL + '/api/notifications.php?action=count');
    const data = await res.json();
    const badge = document.getElementById('notif-badge');
    const mobileBadge = document.getElementById('mobile-notif-badge');
    const count = data.count || 0;
    [badge, mobileBadge].forEach(el => {
      if (!el) return;
      el.textContent = count > 9 ? '9+' : count;
      el.style.display = count > 0 ? 'flex' : 'none';
    });
  } catch(e) {}
}

// Make BASE_URL available in JS (set by PHP in header)
