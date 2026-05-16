<script setup>
import ChatSidebar from '@/Components/Chat/ChatSidebar.vue';
import { ref, onMounted, onUnmounted } from 'vue';

const isSidebarOpen = ref(false);
const isMobile = ref(false);

const checkScreenSize = () => {
    isMobile.value = window.innerWidth < 1024;
    if (isMobile.value) {
        isSidebarOpen.value = false;
    }
};

onMounted(() => {
    checkScreenSize();
    window.addEventListener('resize', checkScreenSize);
});

onUnmounted(() => {
    window.removeEventListener('resize', checkScreenSize);
});

const toggleSidebar = () => {
    isSidebarOpen.value = !isSidebarOpen.value;
};
</script>

<template>
    <!-- ✅ حاوية رئيسية بدون RTL، مع تحديد اتجاه LTR صريح لمنع انعكاس الجهات -->
    <div class="flex h-screen bg-[#0D0D0D] text-white overflow-hidden" dir="ltr">
        
        <!-- خلفية معتمة للهاتف فقط -->
        <div 
            v-if="isMobile && isSidebarOpen" 
            @click="isSidebarOpen = false"
            class="fixed inset-0 bg-black bg-opacity-60 z-30 transition-opacity"
        ></div>

        <!-- ✅ حاوية الـ Sidebar في الجهة اليسرى -->
        <div 
            :class="[
                isMobile ? 'fixed inset-y-0 left-0 z-40' : 'flex-shrink-0 relative',
                isSidebarOpen ? 'w-72' : 'w-0'
            ]"
            class="transition-all duration-300 ease-in-out overflow-hidden"
        >
            <div class="w-72 h-full bg-[#171717] border-r border-gray-800 flex flex-col">
                <ChatSidebar />
            </div>
        </div>

        <!-- منطقة المحتوى الرئيسية -->
        <main class="flex-1 flex flex-col overflow-hidden relative">
            <!-- زر فتح/إغلاق الـ Sidebar في الجهة اليسرى -->
            <button 
                @click="toggleSidebar"
                class="absolute top-2 left-4 z-10 p-2 bg-[#1A1A1A] border border-gray-800 rounded-lg shadow-lg hover:bg-gray-800 transition-colors"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            <slot />
        </main>
    </div>
</template>