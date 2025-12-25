// ============================================
// FILE: assets/js/highlight.js
// Highlight Manager - FULLY WORKING VERSION
// ============================================

class HighlightManager {
    constructor(bookId, rendition) {
        this.bookId = bookId;
        this.rendition = rendition;
        this.apiBase = '../api';
        this.highlights = [];
        this.currentColor = 'yellow';
        this.colorMap = {
            'yellow': '#fef08a',
            'blue': '#bfdbfe',
            'green': '#bbf7d0',
            'pink': '#fbcfe8'
        };

        this.init();
    }

    init() {
        this.loadHighlights();
        this.setupTextSelection();
        this.createColorPicker();
    }

    // ============================================
    // LOAD HIGHLIGHTS & RENDER
    // ============================================
    async loadHighlights() {
        try {
            const response = await fetch(`${this.apiBase}/get-highlights.php?book_id=${this.bookId}`);
            const result = await response.json();

            if (result.success) {
                this.highlights = result.data;
                this.renderHighlightList();
                this.applyHighlightsToBook();
                console.log('Highlights loaded:', result.count);
            } else {
                console.error('Failed to load highlights:', result.message);
            }
        } catch (error) {
            console.error('Error loading highlights:', error);
        }
    }

    // ============================================
    // APPLY HIGHLIGHTS TO BOOK
    // ============================================
    applyHighlightsToBook() {
        if (!this.rendition) return;

        // Clear existing highlights first
        this.rendition.annotations.remove();

        // Apply each highlight
        this.highlights.forEach(highlight => {
            try {
                this.rendition.annotations.highlight(
                    highlight.cfi_range,
                    {},
                    (e) => {
                        this.showHighlightDetail(highlight);
                    },
                    '',
                    {
                        'fill': this.colorMap[highlight.color] || this.colorMap.yellow,
                        'fill-opacity': '0.5',
                        'mix-blend-mode': 'multiply'
                    }
                );
            } catch (error) {
                console.error('Error applying highlight:', error);
            }
        });
    }

    // ============================================
    // SETUP TEXT SELECTION
    // ============================================
    setupTextSelection() {
        if (!this.rendition) return;

        this.rendition.on('selected', (cfiRange, contents) => {
            const selectedText = contents.window.getSelection().toString().trim();

            if (selectedText.length > 0) {
                this.showHighlightPopup(cfiRange, selectedText, contents);
            }
        });
    }

    // ============================================
    // SHOW HIGHLIGHT POPUP
    // ============================================
    showHighlightPopup(cfiRange, selectedText, contents) {
        // Remove existing popup
        const existingPopup = document.getElementById('highlight-popup');
        if (existingPopup) {
            existingPopup.remove();
        }

        // Create popup
        const popup = document.createElement('div');
        popup.id = 'highlight-popup';
        popup.style.cssText = `
            position: fixed;
            bottom: 80px;
            left: 50%;
            transform: translateX(-50%);
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            z-index: 10000;
            display: flex;
            gap: 8px;
            align-items: center;
        `;

        // Add color buttons
        Object.keys(this.colorMap).forEach(colorName => {
            const btn = document.createElement('button');
            btn.className = 'color-btn';
            btn.style.cssText = `
                width: 40px;
                height: 40px;
                border-radius: 50%;
                border: 3px solid ${colorName === this.currentColor ? '#333' : 'transparent'};
                background: ${this.colorMap[colorName]};
                cursor: pointer;
                transition: all 0.2s;
            `;

            btn.addEventListener('mouseenter', () => {
                btn.style.transform = 'scale(1.15)';
            });

            btn.addEventListener('mouseleave', () => {
                btn.style.transform = 'scale(1)';
            });

            btn.addEventListener('click', () => {
                this.currentColor = colorName;
                popup.remove();
                this.promptAndSaveHighlight(cfiRange, selectedText);
            });

            popup.appendChild(btn);
        });

        // Add close button
        const closeBtn = document.createElement('button');
        closeBtn.textContent = '✕';
        closeBtn.style.cssText = `
            background: #ef4444;
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2rem;
        `;
        closeBtn.addEventListener('click', () => popup.remove());
        popup.appendChild(closeBtn);

        document.body.appendChild(popup);

        // Auto-remove after 10 seconds
        setTimeout(() => {
            if (popup.parentNode) {
                popup.remove();
            }
        }, 10000);
    }

    // ============================================
    // PROMPT AND SAVE HIGHLIGHT
    // ============================================
    async promptAndSaveHighlight(cfiRange, selectedText) {
        const note = prompt('Tambahkan catatan (opsional):', '');
        if (note === null) return; // User cancelled

        await this.saveHighlight(cfiRange, selectedText, note, this.currentColor);
    }

    // ============================================
    // SAVE HIGHLIGHT
    // ============================================
    async saveHighlight(cfiRange, highlightText, note = '', color = 'yellow') {
        try {
            const response = await fetch(`${this.apiBase}/save-highlight.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    book_id: this.bookId,
                    cfi_range: cfiRange,
                    highlight_text: highlightText,
                    note: note || null,
                    color: color
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Highlight berhasil disimpan!', 'success');
                await this.loadHighlights(); // Reload and reapply
                return result.data;
            } else {
                this.showNotification(result.message, 'error');
                return null;
            }
        } catch (error) {
            console.error('Error saving highlight:', error);
            this.showNotification('Gagal menyimpan highlight', 'error');
            return null;
        }
    }

    // ============================================
    // UPDATE HIGHLIGHT
    // ============================================
    async updateHighlight(highlightId, note, color) {
        try {
            const response = await fetch(`${this.apiBase}/update-highlight.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    highlight_id: highlightId,
                    note: note,
                    color: color
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Highlight diupdate!', 'success');
                await this.loadHighlights();
            } else {
                this.showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Error updating highlight:', error);
            this.showNotification('Gagal update highlight', 'error');
        }
    }

    // ============================================
    // DELETE HIGHLIGHT
    // ============================================
    async deleteHighlight(highlightId) {
        if (!confirm('Hapus highlight ini?')) return;

        try {
            const response = await fetch(`${this.apiBase}/delete-highlight.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    highlight_id: highlightId
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Highlight dihapus!', 'success');
                await this.loadHighlights();
            } else {
                this.showNotification(result.message, 'error');
            }
        } catch (error) {
            console.error('Error deleting highlight:', error);
            this.showNotification('Gagal menghapus highlight', 'error');
        }
    }

    // ============================================
    // SHOW HIGHLIGHT DETAIL
    // ============================================
    showHighlightDetail(highlight) {
        const modal = document.createElement('div');
        modal.className = 'highlight-modal';
        modal.innerHTML = `
            <div style="background:white; padding:30px; border-radius:12px; max-width:500px; width:90%;">
                <h3 style="margin-top:0; color:#1f2937;">📝 Highlight</h3>
                <div style="padding:15px; background:#f9fafb; border-radius:8px; border-left:4px solid ${this.colorMap[highlight.color]}; margin-bottom:15px;">
                    <p style="margin:0; font-style:italic; color:#374151;">"${highlight.highlight_text}"</p>
                </div>
                ${highlight.note ? `
                    <div style="padding:15px; background:#fef3c7; border-radius:8px; margin-bottom:15px;">
                        <strong style="color:#92400e;">Catatan:</strong>
                        <p style="margin:5px 0 0 0; color:#92400e;">${highlight.note}</p>
                    </div>
                ` : ''}
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <button onclick="highlightManager.jumpToHighlight('${highlight.cfi_range}')" 
                            style="background:#3b82f6; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer;">
                        Lompat ke sini
                    </button>
                    <button onclick="highlightManager.editHighlightNote(${highlight.id}, '${highlight.note ? highlight.note.replace(/'/g, "\\'") : ''}')" 
                            style="background:#10b981; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer;">
                        Edit Catatan
                    </button>
                    <button onclick="highlightManager.deleteHighlight(${highlight.id})" 
                            style="background:#ef4444; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer;">
                        Hapus
                    </button>
                    <button onclick="this.closest('.highlight-modal').remove()" 
                            style="background:#6b7280; color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer;">
                        Tutup
                    </button>
                </div>
            </div>
        `;

        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });

        document.body.appendChild(modal);
    }

    // ============================================
    // JUMP TO HIGHLIGHT
    // ============================================
    jumpToHighlight(cfiRange) {
        if (!this.rendition) return;

        try {
            this.rendition.display(cfiRange);

            // Close modal
            const modal = document.querySelector('.highlight-modal');
            if (modal) modal.remove();

            // Close sidebar
            const sidebar = document.getElementById('highlight-sidebar');
            if (sidebar) sidebar.classList.remove('active');

            this.showNotification('Melompat ke highlight', 'info');
        } catch (error) {
            console.error('Error jumping to highlight:', error);
        }
    }

    // ============================================
    // EDIT HIGHLIGHT NOTE
    // ============================================
    editHighlightNote(highlightId, currentNote) {
        const newNote = prompt('Edit catatan:', currentNote);
        if (newNote === null) return;

        this.updateHighlight(highlightId, newNote, null);

        // Close modal
        const modal = document.querySelector('.highlight-modal');
        if (modal) modal.remove();
    }

    // ============================================
    // RENDER HIGHLIGHT LIST
    // ============================================
    renderHighlightList() {
        const container = document.getElementById('highlight-list');
        if (!container) {
            console.warn('Highlight list container not found');
            return;
        }

        container.innerHTML = '';

        if (this.highlights.length === 0) {
            container.innerHTML = '<li class="empty-state">Belum ada highlight</li>';
            return;
        }

        this.highlights.forEach(highlight => {
            const li = document.createElement('li');
            li.className = 'highlight-item';
            li.style.borderLeftColor = this.colorMap[highlight.color];
            li.innerHTML = `
                <div onclick="highlightManager.showHighlightDetail(${JSON.stringify(highlight).replace(/"/g, '&quot;')})" style="cursor:pointer; width:100%;">
                    <div class="highlight-text">"${this.truncate(highlight.highlight_text, 80)}"</div>
                    ${highlight.note ? `<div class="highlight-note">${this.truncate(highlight.note, 100)}</div>` : ''}
                    <div class="highlight-meta">${this.formatDate(highlight.created_at)}</div>
                </div>
            `;
            container.appendChild(li);
        });
    }

    // ============================================
    // CREATE COLOR PICKER
    // ============================================
    createColorPicker() {
        const pickerContainer = document.getElementById('highlight-color-picker');
        if (!pickerContainer) return;

        pickerContainer.innerHTML = '';

        Object.keys(this.colorMap).forEach(colorName => {
            const option = document.createElement('div');
            option.className = 'color-option';
            option.style.cssText = `
                width: 40px;
                height: 40px;
                border-radius: 50%;
                background: ${this.colorMap[colorName]};
                cursor: pointer;
                border: 3px solid ${colorName === this.currentColor ? '#1f2937' : 'transparent'};
            `;

            option.addEventListener('click', () => {
                this.currentColor = colorName;
                this.createColorPicker(); // Re-render
            });

            pickerContainer.appendChild(option);
        });
    }

    // ============================================
    // HELPER FUNCTIONS
    // ============================================
    truncate(text, maxLength) {
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength) + '...';
    }

    formatDate(dateString) {
        const date = new Date(dateString);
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
        `;

        notifContainer.appendChild(notif);

        setTimeout(() => notif.remove(), 3000);
    }
}

// EXPORT
window.HighlightManager = HighlightManager;