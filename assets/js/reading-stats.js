// ============================================
// FILE: assets/js/reading-stats.js
// Reading Statistics & Auto-Save - FULLY WORKING
// ============================================

class ReadingStatsTracker {
    constructor(bookId, rendition) {
        this.bookId = bookId;
        this.rendition = rendition;
        this.apiBase = '../api';

        // Timer properties
        this.startTime = null;
        this.elapsedTime = 0; // dalam milidetik
        this.timerInterval = null;
        this.isReading = false;

        // Progress properties
        this.currentProgress = 0;
        this.currentCFI = null;
        this.lastSaveTime = Date.now();

        // Auto-save interval (2 menit)
        this.autoSaveInterval = 120000; // 120 seconds

        this.init();
    }

    init() {
        this.startTimer();
        this.trackProgress();
        this.setupVisibilityListener();
        this.setupBeforeUnload();
        this.setupAutoSave();

        console.log('ReadingStatsTracker initialized for book:', this.bookId);
    }

    // ============================================
    // TIMER TRACKING
    // ============================================
    startTimer() {
        if (this.isReading) return; // Sudah jalan

        this.isReading = true;
        this.startTime = Date.now();
        console.log('⏱️ Reading timer started');

        // Update timer display setiap detik
        this.timerInterval = setInterval(() => {
            this.updateTimerDisplay();
        }, 1000);
    }

    stopTimer() {
        if (!this.isReading) return;

        this.isReading = false;

        if (this.startTime) {
            const sessionTime = Date.now() - this.startTime;
            this.elapsedTime += sessionTime;
            console.log('⏹️ Reading timer stopped. Session:', this.formatTime(sessionTime));
        }

        if (this.timerInterval) {
            clearInterval(this.timerInterval);
            this.timerInterval = null;
        }
    }

    pauseTimer() {
        this.stopTimer();
        console.log('⏸️ Timer paused');
    }

    resumeTimer() {
        this.startTimer();
        console.log('▶️ Timer resumed');
    }

    updateTimerDisplay() {
        const display = document.getElementById('reading-time-display');
        if (!display) return;

        const currentSession = this.startTime ? Date.now() - this.startTime : 0;
        const totalTime = this.elapsedTime + currentSession;

        display.textContent = `⏱️ Waktu baca: ${this.formatTime(totalTime)}`;
    }

    formatTime(milliseconds) {
        const totalSeconds = Math.floor(milliseconds / 1000);
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        if (hours > 0) {
            return `${hours}j ${minutes}m`;
        } else if (minutes > 0) {
            return `${minutes}m ${seconds}s`;
        } else {
            return `${seconds}s`;
        }
    }

    // ============================================
    // PROGRESS TRACKING
    // ============================================
    trackProgress() {
        if (!this.rendition) {
            console.warn('Rendition not available for progress tracking');
            return;
        }

        this.rendition.on('relocated', (location) => {
            this.currentCFI = location.start.cfi;

            // Hitung progress percentage
            const book = this.rendition.book;
            if (book.locations && book.locations.total > 0) {
                const currentLocation = book.locations.locationFromCfi(this.currentCFI);
                this.currentProgress = (currentLocation / book.locations.total) * 100;

                console.log(`📖 Progress: ${this.currentProgress.toFixed(2)}%`);
            }
        });
    }

    // ============================================
    // AUTO-SAVE
    // ============================================
    setupAutoSave() {
        // Auto-save setiap 2 menit
        setInterval(() => {
            if (this.isReading && this.currentCFI) {
                console.log('💾 Auto-saving reading stats...');
                this.saveStats();
            }
        }, this.autoSaveInterval);

        console.log('✅ Auto-save enabled (every 2 minutes)');
    }

    async saveStats() {
        const totalMinutes = Math.floor(this.elapsedTime / 60000); // Convert ms to minutes

        // Tambahkan waktu sesi saat ini jika sedang membaca
        let currentSessionMinutes = 0;
        if (this.isReading && this.startTime) {
            const currentSessionMs = Date.now() - this.startTime;
            currentSessionMinutes = Math.floor(currentSessionMs / 60000);
        }

        const totalMinutesToSave = totalMinutes + currentSessionMinutes;

        // Hitung selisih waktu sejak save terakhir
        const timeSinceLastSave = Date.now() - this.lastSaveTime;
        const minutesSinceLastSave = Math.floor(timeSinceLastSave / 60000);

        if (minutesSinceLastSave === 0 && this.currentProgress === 0) {
            console.log('⏭️ Nothing to save (no time elapsed)');
            return;
        }

        try {
            const response = await fetch(`${this.apiBase}/update-reading-stats.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    book_id: this.bookId,
                    last_location_cfi: this.currentCFI,
                    progress_percentage: this.currentProgress,
                    reading_time_minutes: minutesSinceLastSave // Hanya kirim delta
                })
            });

            const result = await response.json();

            if (result.success) {
                console.log('✅ Reading stats saved:', result.data);
                this.lastSaveTime = Date.now(); // Update last save time

                // Show subtle notification
                this.showSaveIndicator();
            } else {
                console.error('❌ Failed to save stats:', result.message);
            }
        } catch (error) {
            console.error('❌ Error saving stats:', error);
        }
    }

    showSaveIndicator() {
        const indicator = document.createElement('div');
        indicator.textContent = '✓ Disimpan';
        indicator.style.cssText = `
            position: fixed;
            top: 80px;
            right: 20px;
            background: #10b981;
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.9rem;
            z-index: 9999;
            opacity: 0;
            transition: opacity 0.3s;
        `;

        document.body.appendChild(indicator);

        // Fade in
        setTimeout(() => indicator.style.opacity = '1', 10);

        // Fade out and remove
        setTimeout(() => {
            indicator.style.opacity = '0';
            setTimeout(() => indicator.remove(), 300);
        }, 2000);
    }

    // ============================================
    // LIFECYCLE HANDLERS
    // ============================================
    setupVisibilityListener() {
        // Pause timer saat tab di-hide, resume saat kembali
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                console.log('👁️ Tab hidden - pausing & saving');
                this.pauseTimer();
                this.saveStats();
            } else {
                console.log('👁️ Tab visible - resuming');
                this.resumeTimer();
            }
        });
    }

    setupBeforeUnload() {
        // Save stats sebelum page ditutup
        window.addEventListener('beforeunload', () => {
            console.log('💾 Page unloading - saving stats');
            this.stopTimer();
            this.saveStats();
        });

        // Untuk SPA atau navigation events
        window.addEventListener('pagehide', () => {
            console.log('💾 Page hiding - saving stats');
            this.stopTimer();
            this.saveStats();
        });
    }

    // ============================================
    // MANUAL CONTROLS
    // ============================================
    manualSave() {
        console.log('💾 Manual save triggered');
        this.saveStats();
        this.showNotification('Statistik berhasil disimpan!', 'success');
    }

    resetSession() {
        if (confirm('Reset timer sesi ini? (Data di server tidak akan dihapus)')) {
            this.elapsedTime = 0;
            this.startTime = Date.now();
            this.updateTimerDisplay();
            this.showNotification('Timer di-reset', 'info');
            console.log('🔄 Session timer reset');
        }
    }

    // ============================================
    // HELPER
    // ============================================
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

// ============================================
// GLOBAL STATS FUNCTIONS
// ============================================
async function fetchUserReadingStats() {
    try {
        const response = await fetch('../api/get-user-stats.php');
        const result = await response.json();

        if (result.success) {
            return result.data;
        } else {
            console.error('Failed to fetch user stats:', result.message);
            return null;
        }
    } catch (error) {
        console.error('Error fetching stats:', error);
        return null;
    }
}

// EXPORT
window.ReadingStatsTracker = ReadingStatsTracker;
window.fetchUserReadingStats = fetchUserReadingStats;