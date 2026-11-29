<!-- SIDEBAR NAVIGATION ADMIN -->
<aside id="appSidebar"
    class="w-72 bg-[#FFFBFB] border-r border-gray-100 flex flex-col justify-between py-8 px-5 fixed inset-y-0 left-0 z-50 transition-all duration-300 ease-in-out shadow-sm">

    <div>
        <!-- Brand Logo Header -->
        <a href="{{ url('/admin/dashboard') }}" id="sidebarBrandContainer"
            class="flex items-center gap-3 px-2 mb-10 overflow-hidden transition-all duration-300 hover:opacity-90">
            <img src="{{ asset('img/logo.png') }}" alt="WorkLeave"
                class="h-9 w-auto object-contain shrink-0">

            <span class="sidebar-text text-xl font-bold tracking-tight text-[#9B0010] brand-font whitespace-nowrap">
                WorkLeave.com
            </span>
        </a>

        <!-- Navigation Menu -->
        <nav class="space-y-3">
            <!-- Menu Dashboard Admin -->
            <a href="{{ url('/admin/dashboard') }}"
                class="sidebar-menu-item flex items-center gap-3.5 px-4 py-3.5 rounded-2xl
                {{ request()->is('admin/dashboard*') || request()->is('admin') ? 'bg-[#C12132] text-white shadow-md shadow-red-500/20' : 'bg-[#F4D3D4]/40 text-[#C12132] hover:bg-[#F4D3D4]/70' }}
                font-semibold text-sm transition-all duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span class="sidebar-text whitespace-nowrap">Dashboard</span>
            </a>

            <!-- Menu Kalender Cuti Admin -->
            <a href="{{ url('/admin/kalender') }}"
                class="sidebar-menu-item flex items-center gap-3.5 px-4 py-3.5 rounded-2xl
                {{ request()->is('admin/kalender*') ? 'bg-[#C12132] text-white shadow-md shadow-red-500/20' : 'bg-[#F4D3D4]/40 text-[#C12132] hover:bg-[#F4D3D4]/70' }}
                font-semibold text-sm transition-all duration-300">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 shrink-0"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
                <span class="sidebar-text whitespace-nowrap">Kalender Cuti</span>
            </a>
        </nav>
    </div>

    <!-- Sidebar Footer Toggle -->
    <div class="pt-6 border-t border-gray-100">
        <button id="sidebarToggleBtn" type="button"
            class="sidebar-menu-item w-full flex items-center gap-3.5 px-4 py-3 rounded-2xl text-[#5D5D5D] hover:text-[#C12132] hover:bg-[#FFF5F6] font-medium text-sm transition-all duration-300">
            <svg xmlns="http://www.w3.org/2000/svg"
                class="w-5 h-5 shrink-0 transition-transform duration-300"
                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
            </svg>
            <span class="sidebar-text whitespace-nowrap">Tutup Sidebar</span>
        </button>
    </div>
</aside>

<!-- SCRIPT TOGGLE SIDEBAR ADMIN (SAMA PERSIS DENGAN MITRA) -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.getElementById('appSidebar');
        const contentWrapper = document.getElementById('mainContentWrapper');
        const toggleBtn = document.getElementById('sidebarToggleBtn');

        if (!sidebar || !toggleBtn) return;

        const sidebarTexts = sidebar.querySelectorAll('.sidebar-text');
        const menuItems = sidebar.querySelectorAll('.sidebar-menu-item');
        const brandContainer = document.getElementById('sidebarBrandContainer');
        const toggleIcon = toggleBtn.querySelector('svg');

        let isCollapsed = false;

        function updateSidebar() {
            const isMobile = window.innerWidth < 768;

            if (isCollapsed) {
                sidebar.classList.remove('w-72');
                sidebar.classList.add('w-20');

                sidebarTexts.forEach(element => {
                    element.classList.add('hidden');
                });

                if (brandContainer) {
                    brandContainer.classList.add('justify-center', 'px-0');
                }

                menuItems.forEach(item => {
                    item.classList.add('justify-center', 'px-0');
                });

                if (toggleIcon) {
                    toggleIcon.classList.add('rotate-180');
                }
            } else {
                sidebar.classList.remove('w-20');
                sidebar.classList.add('w-72');

                sidebarTexts.forEach(element => {
                    element.classList.remove('hidden');
                });

                if (brandContainer) {
                    brandContainer.classList.remove('justify-center', 'px-0');
                }

                menuItems.forEach(item => {
                    item.classList.remove('justify-center', 'px-0');
                });

                if (toggleIcon) {
                    toggleIcon.classList.remove('rotate-180');
                }
            }

            // Sesuaikan margin konten utama dengan lebar sidebar
            if (contentWrapper) {
                contentWrapper.classList.remove('pl-72', 'pl-44', 'pl-20', 'pl-0');

                if (isMobile) {
                    contentWrapper.classList.add('pl-0');
                } else if (isCollapsed) {
                    contentWrapper.classList.add('pl-20');
                } else {
                    contentWrapper.classList.add('pl-72');
                }
            }
        }

        toggleBtn.addEventListener('click', function () {
            isCollapsed = !isCollapsed;
            updateSidebar();
        });

        window.addEventListener('resize', updateSidebar);
        updateSidebar();
    });
</script>
