// System Status Alpine Component
document.addEventListener('alpine:init', () => {
    Alpine.data('systemStatus', () => ({
        status: 'operational',
        progress: 0,
        lastCheckTime: 'unos segundos',
        lastCheckDate: null,
        isVerifying: false,
        timeUpdateInterval: null,
        backendResult: null,

        get statusColor() {
            const colors = {
                operational: '#22c55e',
                verifying: '#7C3AED',
                inconsistency: '#eab308',
                connection_error: '#ef4444',
                verification_error: '#ef4444'
            };
            return colors[this.status] || '#9ca3af';
        },

        formatTimeAgo(date) {
            if (!date) return 'unos segundos';
            const now = new Date();
            const diff = Math.floor((now - date) / 1000);

            if (diff < 60) return 'unos segundos';
            if (diff < 3600) return `${Math.floor(diff / 60)} minutos`;
            if (diff < 86400) return `${Math.floor(diff / 3600)} horas`;
            return `${Math.floor(diff / 86400)} días`;
        },

        saveLastCheckDate() {
            this.lastCheckDate = new Date();
            this.lastCheckTime = 'unos segundos';
        },

        async checkStatus() {
            try {
                const response = await fetch('/admin/api/system/status');
                const data = await response.json();

                if (data.status === 'operational') {
                    this.status = 'operational';
                } else if (data.status === 'connection_error') {
                    this.status = 'connection_error';
                } else if (data.status === 'verification_error') {
                    this.status = 'verification_error';
                } else {
                    this.status = 'inconsistency';
                }
                this.saveLastCheckDate();
            } catch (error) {
                this.status = 'connection_error';
            }
        },

        async verifySystem() {
            this.status = 'verifying';
            this.isVerifying = true;
            this.progress = 0;
            this.backendResult = null;

            const interval = setInterval(() => {
                if (this.progress < 100) {
                    this.progress += 2;
                } else {
                    clearInterval(interval);
                    this.isVerifying = false;
                    this.checkStatus();
                }
            }, 50);

            try {
                const response = await fetch('/admin/api/system/verify', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    }
                });
                const data = await response.json();
                this.backendResult = data;
            } catch (error) {
                this.backendResult = { error: true };
            }
        },

        init() {
            this.checkStatus();
        },

        destroy() {
            if (this.timeUpdateInterval) {
                clearInterval(this.timeUpdateInterval);
            }
        }
    }));
});
