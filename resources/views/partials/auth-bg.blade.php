<div class="auth-bg-orbs" aria-hidden="true">
    <div class="auth-orb o1"></div>
    <div class="auth-orb o2"></div>
    <div class="auth-orb o3"></div>
    <span class="auth-spark s1"></span>
    <span class="auth-spark s2"></span>
    <span class="auth-spark s3"></span>
    <span class="auth-spark s4"></span>
</div>
<script>
    (function () {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        const root = document.documentElement;
        window.addEventListener('pointermove', (e) => {
            const container = document.querySelector('.hero-login, .auth-scene');
            if (container) {
                const rect = container.getBoundingClientRect();
                const x = (((e.clientX - rect.left) / Math.max(rect.width, 1)) * 100).toFixed(2) + '%';
                const y = (((e.clientY - rect.top) / Math.max(rect.height, 1)) * 100).toFixed(2) + '%';
                root.style.setProperty('--mx', x);
                root.style.setProperty('--my', y);
            }
        }, { passive: true });
    })();
</script>
