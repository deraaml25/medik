<div class="ambient-spotlight" aria-hidden="true"></div>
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
            const vx = ((e.clientX / Math.max(window.innerWidth, 1)) * 100).toFixed(2) + '%';
            const vy = ((e.clientY / Math.max(window.innerHeight, 1)) * 100).toFixed(2) + '%';
            root.style.setProperty('--mx', vx);
            root.style.setProperty('--my', vy);
        }, { passive: true });
    })();
</script>
