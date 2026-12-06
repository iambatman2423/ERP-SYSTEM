function initErpScripts() {
    if (window.__erpScriptsInitialized) return;
    window.__erpScriptsInitialized = true;

    // 1. Count-Up Animation
    const countUpElements = document.querySelectorAll('.count-up');
    
    countUpElements.forEach(el => {
        const targetStr = el.getAttribute('data-target');
        if (!targetStr) return;
        
        // Remove formatting characters if any, like commas
        const target = parseInt(targetStr.replace(/,/g, ''), 10);
        if (isNaN(target)) return;
        
        const duration = 1500; // ms
        const steps = 60;
        const stepTime = Math.abs(Math.floor(duration / steps));
        const increment = target / steps;
        
        let current = 0;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
                el.innerText = target.toLocaleString();
                clearInterval(timer);
            } else {
                el.innerText = Math.floor(current).toLocaleString();
            }
        }, stepTime);
    });

    // 2. Ripple Button Effect
    const buttons = document.querySelectorAll('.btn-primary, .btn-secondary, .submit-btn');
    
    buttons.forEach(btn => {
        btn.classList.add('ripple-btn');
        
        btn.addEventListener('click', function(e) {
            const x = e.clientX - e.target.getBoundingClientRect().left;
            const y = e.clientY - e.target.getBoundingClientRect().top;
            
            const ripple = document.createElement('span');
            ripple.classList.add('ripple-effect');
            ripple.style.left = `${x}px`;
            ripple.style.top = `${y}px`;
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    // 3. Mobile Off-Canvas Sidebar Drawer
    const sidebar = document.querySelector('.app-sidebar');
    const topBar = document.querySelector('.top-bar');
    if (sidebar) {
        let backdrop = document.querySelector('.mobile-sidebar-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'mobile-sidebar-backdrop';
            document.body.appendChild(backdrop);
        }

        function setSidebarOpen(open) {
            if (open) {
                sidebar.classList.add('mobile-open');
                backdrop.classList.add('active');
                document.body.style.overflow = 'hidden';
            } else {
                sidebar.classList.remove('mobile-open');
                backdrop.classList.remove('active');
                document.body.style.overflow = '';
            }
        }

        const sidebarBrand = sidebar.querySelector('.sidebar-brand');
        if (sidebarBrand && !sidebarBrand.querySelector('.mobile-sidebar-close')) {
            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'mobile-sidebar-close';
            closeBtn.setAttribute('aria-label', 'Close menu');
            closeBtn.innerHTML = '&times;';
            sidebarBrand.appendChild(closeBtn);
            closeBtn.addEventListener('click', () => setSidebarOpen(false));
        }

        if (topBar && !topBar.querySelector('.mobile-menu-btn')) {
            const menuBtn = document.createElement('button');
            menuBtn.type = 'button';
            menuBtn.className = 'mobile-menu-btn';
            menuBtn.setAttribute('aria-label', 'Open navigation menu');
            menuBtn.innerHTML = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
                <span>Menu</span>
            `;
            topBar.insertBefore(menuBtn, topBar.firstChild);
            menuBtn.addEventListener('click', () => {
                setSidebarOpen(!sidebar.classList.contains('mobile-open'));
            });
        }

        backdrop.addEventListener('click', () => setSidebarOpen(false));

        sidebar.querySelectorAll('.sidebar-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 1024) {
                    setSidebarOpen(false);
                }
            });
        });

        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
                setSidebarOpen(false);
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 1024 && sidebar.classList.contains('mobile-open')) {
                setSidebarOpen(false);
            }
        });
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initErpScripts);
} else {
    initErpScripts();
}
