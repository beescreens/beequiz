export default function quizSession({
    code = '',
    isOwner = false,
    newOwnerToken = '',
}) {
    return {
        code,
        isOwner,
        newOwnerToken,
        tokenInput: '',
        pollTimer: null,
        connection: null,
        onStateChange: null,

        init() {
            if (!this.code) {
                return;
            }

            const storageKey = `owner-${this.code}`;

            if (this.newOwnerToken) {
                localStorage.setItem(storageKey, this.newOwnerToken);
            } else if (!this.isOwner) {
                const savedToken = localStorage.getItem(storageKey);

                if (savedToken) {
                    this.$wire.claimOwnership(savedToken);
                }
            }

            if (window.Echo) {
                window.Echo.channel(`quiz.${this.code}`).listen(
                    '.quiz.updated',
                    () => this.$wire.refreshSession(),
                );

                this.connection =
                    window.Echo.connector?.pusher?.connection ?? null;

                if (this.connection) {
                    this.onStateChange = ({ current }) => {
                        if (current === 'connected') {
                            this.stopPolling();
                        } else {
                            this.startPolling();
                        }
                    };

                    this.connection.bind('state_change', this.onStateChange);

                    if (this.connection.state !== 'connected') {
                        this.startPolling();
                    }

                    return;
                }
            }

            this.startPolling();
        },

        async submitOwnerToken() {
            const token = this.tokenInput.trim();

            if (!this.code || !token) {
                return;
            }

            const verified = await this.$wire.claimOwnership(token);

            if (verified) {
                localStorage.setItem(`owner-${this.code}`, token);
                this.isOwner = true;
                this.tokenInput = '';
            }
        },

        startPolling() {
            if (this.pollTimer !== null) {
                return;
            }

            this.pollTimer = window.setInterval(() => {
                if (!document.hidden) {
                    this.$wire.refreshSession();
                }
            }, 3000);
        },

        stopPolling() {
            if (this.pollTimer === null) {
                return;
            }

            window.clearInterval(this.pollTimer);
            this.pollTimer = null;
        },

        destroy() {
            this.stopPolling();

            if (this.connection && this.onStateChange) {
                this.connection.unbind('state_change', this.onStateChange);
            }

            if (this.code && window.Echo) {
                window.Echo.leaveChannel(`quiz.${this.code}`);
            }
        },
    };
}
