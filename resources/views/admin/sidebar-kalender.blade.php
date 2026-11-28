<!-- SIDEBAR NAVIGATION ADMIN KALENDER -->
<aside id="appSidebar" class="w-44 bg-[#FFFBFB] flex flex-col justify-between py-8 px-4 fixed inset-y-0 left-0 z-50 transition-all duration-300">
    <div>
        <!-- Brand Logo Header -->
        <div class="flex items-center gap-2 px-2 mb-10">
            <img src="{{ asset('img/logo.png') }}" alt="WorkLeave" class="h-8 w-auto object-contain shrink-0">
            <span class="text-lg font-bold tracking-tight text-[#9B0010] brand-font whitespace-nowrap">WorkLeave</span>
        </div>

        <!-- Navigation Menu -->
        <nav class="space-y-2">
            <a href="{{ url('/admin/dashboard') }}"
               class="flex items-center gap-2.5 px-3 py-3 rounded-2xl {{ request()->is('admin/dashboard*') ? 'bg-[#C12132] text-white shadow-md shadow-red-500/20' : 'bg-[#F4D3D4]/40 text-[#C12132] hover:bg-[#F4D3D4]/70' }} font-semibold text-xs transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                </svg>
                <span class="whitespace-nowrap">Dashboard</span>
            </a>

            <a href="{{ url('/admin/kalender') }}"
               class="flex items-center gap-2.5 px-3 py-3 rounded-2xl {{ request()->is('admin/kalender*') ? 'bg-[#C12132] text-white shadow-md shadow-red-500/20' : 'bg-[#F4D3D4]/40 text-[#C12132] hover:bg-[#F4D3D4]/70' }} font-semibold text-xs transition-all">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
                <span class="whitespace-nowrap">Kalender</span>
            </a>
        </nav>
    </div>
</aside>
