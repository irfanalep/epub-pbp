// ============================================
// FILE: assets/js/bookmark.js
// Bookmark Manager - FULLY WORKING VERSION
// ============================================

class BookmarkManager {
    constructor(bookId, rendition) {
        this.bookId = bookId;
        this.rendition = rendition;
        this.apiBase = '../api';
        this.bookmarks = [];

        this.init();
    }

    init() {
        this.loadBookmarks();
        this.setupEventListeners();
    }

    // ============================================
    // LOAD BOOKMARKS
    // ============================================
    async loadBookmarks() {
        try {
            const response = await fetch(`${this.apiBase}/get-bookmarks.php?book_id=${this.bookId}`);
            const result = await response.json();

            if (result.success) {
                this.bookmarks = result.data;
                this.renderBookmarkList();
                console.log('Bookmarks loaded:', result.count);
            } else {
                console.error('Failed to load bookmarks:', result.message);
            }
        } catch (error) {
            console.error('Error loading bookmarks:', error);
        }
    }

    // ============================================
    // SAVE BOOKMARK
    // ============================================
    async saveBookmark(cfiRange, label = 'Bookmark', chapterName = '') {
        if (!cfiRange) {
            this.showNotification('CFI range tidak valid', 'error');
            return;
        }

        try {
            const response = await fetch(`${this.apiBase}/save-bookmark.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    book_id: this.bookId,
                    cfi_range: cfiRange,
                    label: label,
                    chapter_name: chapterName
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Bookmark berhasil disimpan!', 'success');
                await this.loadBookmarks(); // Reload list
                return result.data;
            } else {
                this.showNotification(result.message, 'error');
                return null;
            }
        } catch (error) {
            console.error('Error saving bookmark:', error);
            this.showNotification('Gagal menyimpan bookmark', 'error');
            return null;
        }
    }

    // ============================================
    // DELETE BOOKMARK
    // ============================================
    async deleteBookmark(bookmarkId) {
        if (!confirm('Hapus bookmark ini?')) return;

        try {
            const response = await fetch(`${this.apiBase}/delete-bookmark.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    bookmark_id: bookmarkId
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Bookmark dihapus!', 'success');
                await this.loadBookmarks(); // Reload list
            } else {
                this.showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting bookmark:', error);
            this.showNotification('Gagal menghapus bookmark', 'error');
        }
    }

    // ============================================
    // JUMP TO BOOKMARK
    // ============================================
    jumpToBookmark(cfiRange) {
        if (!this.rendition) {
            console.error('Rendition not available');
            return;
        }

        try {
            this.rendition.display(cfiRange);
            this.showNotification('Melompat ke bookmark', 'info');

            // Close sidebar if open
            const sidebar = document.getElementById('bookmark-sidebar');
            if (sidebar) {
                sidebar.classList.remove('active');
            }
        } catch (error) {
            console.error('Error jumping to bookmark:', error);
            this.showNotification('Gagal melompat ke bookmark', 'error');
        }
    }

    // ============================================
    // RENDER BOOKMARK LIST
    // ============================================
    renderBookmarkList() {
        const container = document.getElementById('bookmark-list');
        if (!container) {
            console.warn('Bookmark list container not found');
            return;
        }

        container.innerHTML = '';

        if (this.bookmarks.length === 0) {
            container.innerHTML = '<li class="empty-state">Belum ada bookmark</li>';
            return;
        }

        this.bookmarks.forEach(bookmark => {
            const li = document.createElement('li');
            li.className = 'bookmark-item';
            li.innerHTML = `
                <div class="bookmark-content" onclick="bookmarkManager.jumpToBookmark('${bookmark.cfi_range}')">
                    <div class="bookmark-label">${bookmark.label}</div>
                    <div class="bookmark-meta">
                        ${bookmark.chapter_name ? bookmark.chapter_name + ' • ' : ''}
                        ${this.formatDate(bookmark.created_at)}
                    </div>
                </div>
                <button class="btn-delete-bookmark" onclick="bookmarkManager.deleteBookmark(${bookmark.id})">
                    🗑️
                </button>
            `;
            container.appendChild(li);
        });
    }

    // ============================================
    // SETUP EVENT LISTENERS
    // ============================================
    setupEventListeners() {
        // Button Add Bookmark
        const btnAddBookmark = document.getElementById('btn-add-bookmark');
        if (btnAddBookmark) {
            btnAddBookmark.addEventListener('click', () => {
                this.addCurrentLocationBookmark();
            });
        }

        // Keyboard Shortcut: Ctrl+B
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'b') {
                e.preventDefault();
                this.addCurrentLocationBookmark();
            }
        });
    }

    // ============================================
    // ADD BOOKMARK AT CURRENT LOCATION
    // ============================================
    async addCurrentLocationBookmark() {
        if (!this.rendition) {
            console.error('Rendition not available');
            return;
        }

        try {
            const location = this.rendition.currentLocation();
            if (!location || !location.start || !location.start.cfi) {
                this.showNotification('Posisi tidak valid', 'error');
                return;
            }

            const cfi = location.start.cfi;

            // Get chapter name if available
            let chapterName = '';
            const navItem = this.rendition.book.navigation.get(cfi);
            if (navItem) {
                chapterName = navItem.label;
            }

            // Prompt for label
            const label = prompt('Label untuk bookmark:', chapterName || 'Halaman Penting');
            if (label === null) return; // User cancelled

            await this.saveBookmark(cfi, label || 'Bookmark', chapterName);

        } catch (error) {
            console.error('Error adding bookmark:', error);
            this.showNotification('Gagal menambah bookmark', 'error');
        }
    }

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;

        // Jika kurang dari 24 jam
        if (diff < 86400000) {
            const hours = Math.floor(diff / 3600000);
            if (hours < 1) {
                const minutes = Math.floor(diff / 60000);
                return `${minutes} menit lalu`;
            }
            return `${hours} jam lalu`;
        }

        // Jika kurang dari 7 hari
        if (diff < 604800000) {
            const days = Math.floor(diff / 86400000);
            return `${days} hari lalu`;
        }

        // Format normal
        return date.toLocaleDateString('id-ID', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    showNotification(message, type = 'info') {
        let notifContainer = document.getElementById('notification-container');

        if (!notifContainer) {
            notifContainer = document.createElement('div');
            notifContainer.id = 'notification-container';
            notifContainer.style.cssText = `
                position: fixed; 
                top: 80px; 
                right: 20px; 
                z-index: 9999;
            `;
            document.body.appendChild(notifContainer);
        }

        const notif = document.createElement('div');
        notif.className = 'notification';
        notif.textContent = message;
        notif.style.cssText = `
            background: ${type === 'success' ? '#10b981' : type === 'error' ? '#ef4444' : '#3b82f6'};
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            animation: slideIn 0.3s ease-out;
        `;

        notifContainer.appendChild(notif);

        setTimeout(() => {
            notif.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => notif.remove(), 300);
        }, 3000);
    }
}

// EXPORT
window.BookmarkManager = BookmarkManager;