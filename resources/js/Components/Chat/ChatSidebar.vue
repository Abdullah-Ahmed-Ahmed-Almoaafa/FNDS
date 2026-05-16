<script setup>
import { ref, computed, nextTick } from 'vue';
import { router, usePage, Link } from '@inertiajs/vue3';

const page = usePage();
const isLoading = ref(false);
const isUserMenuOpen = ref(false);

const chats = computed(() => page.props.sidebarChats?.data || page.props.sidebarChats || []);

// ✅ حالة تعديل العنوان
const editingChatId = ref(null);
const editingTitle = ref('');

// ✅ حالة مودال الحذف الأنيق
const showDeleteModal = ref(false);
const chatToDelete = ref(null);

const createNewChat = async () => {
    isLoading.value = true;
    try {
        await router.post(route('chats.store'));
    } catch (error) {
        console.error('Error creating chat:', error);
    } finally {
        isLoading.value = false;
    }
};

// ✅ فتح مودال الحذف بدلاً من confirm()
const confirmDelete = (chat, event) => {
    event.stopPropagation();
    chatToDelete.value = chat;
    showDeleteModal.value = true;
};

const deleteChat = async () => {
    if (!chatToDelete.value) return;
    
    try {
        await axios.delete(route('chats.delete', chatToDelete.value.id));
        router.reload({ only: ['sidebarChats'] });

        if (page.props.chat?.data?.id === chatToDelete.value.id || page.props.chat?.id === chatToDelete.value.id) {
            router.visit(route('chats.index'));
        }
    } catch (error) {
        console.error('Error deleting chat:', error);
    } finally {
        showDeleteModal.value = false;
        chatToDelete.value = null;
    }
};

// ✅ دوال تعديل العنوان
const startEditTitle = (chat, event) => {
    event.stopPropagation();
    editingChatId.value = chat.id;
    editingTitle.value = chat.title || '';
    nextTick(() => {
        const input = document.getElementById(`chat-input-${chat.id}`);
        if (input) input.focus();
    });
};

const saveChatTitle = async (chatId) => {
    const newTitle = editingTitle.value.trim();
    editingChatId.value = null; // إغلاق حقل التعديل فوراً
    
    if (!newTitle) return;

    try {
        await axios.put(route('chats.update', chatId), { title: newTitle });
        router.reload({ only: ['sidebarChats', 'chat'] });
    } catch (error) {
        console.error('Error updating title:', error);
    }
};
</script>

<template>
    <div class="flex flex-col h-full">
        <!-- Header -->
        <div class="p-3">
            <button 
                @click="createNewChat"
                :disabled="isLoading"
                class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-[#4F46E5] hover:bg-indigo-500 text-white rounded-lg transition-colors text-sm font-medium"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                محادثة جديدة
            </button>
        </div>

        <!-- قائمة المحادثات -->
        <div class="flex-1 overflow-y-auto px-2 space-y-0.5">
            <div 
                v-for="chat in chats" 
                :key="chat.id"
                @click="editingChatId !== chat.id && router.visit(route('chats.show', chat.id))"
                :class="[
                    'group flex items-center justify-between p-2.5 rounded-md cursor-pointer transition-colors',
                    (page.props.chat?.data?.id === chat.id || page.props.chat?.id === chat.id) ? 'bg-gray-700/50' : 'hover:bg-gray-800/50'
                ]"
            >
                <div class="flex-1 min-w-0 ml-2">
                    <input 
                        v-if="editingChatId === chat.id"
                        :id="`chat-input-${chat.id}`"
                        v-model="editingTitle" 
                        @keydown.enter="saveChatTitle(chat.id)" 
                        @blur="saveChatTitle(chat.id)"
                        class="bg-gray-800 text-sm text-gray-200 w-full p-1 rounded outline-none border border-indigo-500"
                        @click.stop
                    />
                    <p v-else class="text-sm text-gray-300 truncate">
                        {{ chat.title || 'محادثة جديدة' }}
                    </p>
                </div>

                <div class="flex items-center opacity-0 group-hover:opacity-100 transition-opacity shrink-0">
                    <button 
                        @click="startEditTitle(chat, $event)"
                        class="p-1 text-gray-500 hover:text-indigo-400 transition-colors"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                    </button>

                    <button 
                        @click="confirmDelete(chat, $event)"
                        class="p-1 text-gray-500 hover:text-red-400 transition-colors"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-if="chats.length === 0" class="text-center text-gray-600 mt-10 text-xs px-4">
                لا توجد محادثات سابقة.
            </div>
        </div>

        <!-- Footer -->
        <div class="p-2 border-t border-gray-800">
            <div class="relative">
                <button 
                    @click="isUserMenuOpen = !isUserMenuOpen"
                    class="w-full flex items-center gap-3 p-2 rounded-lg hover:bg-gray-800/50 transition-colors"
                >
                    <div class="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center text-xs font-bold shrink-0">
                        {{ page.props.auth.user.name.charAt(0) }}
                    </div>
                    <div class="flex-1 min-w-0 text-left">
                        <p class="text-sm font-medium text-gray-300 truncate">{{ page.props.auth.user.name }}</p>
                    </div>
                    <svg class="w-4 h-4 text-gray-500 transition-transform" :class="{'rotate-180': isUserMenuOpen}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <transition name="dropdown">
                    <div v-if="isUserMenuOpen" class="absolute bottom-full left-0 w-full mb-1 bg-[#1A1A1A] border border-gray-700 rounded-lg shadow-xl overflow-hidden z-50">
                        <Link :href="route('profile.show')" class="block w-full px-4 py-2.5 text-sm text-gray-300 hover:bg-gray-800/50 text-left">
                            إدارة الحساب
                        </Link>
                        <Link :href="route('logout')" method="post" as="button" class="block w-full px-4 py-2.5 text-sm text-red-400 hover:bg-gray-800/50 text-left">
                            تسجيل الخروج
                        </Link>
                    </div>
                </transition>
            </div>
        </div>

        <!-- ✅ مودال تأكيد الحذف الأنيق -->
        <transition name="modal-fade">
            <div v-if="showDeleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm" @click.self="showDeleteModal = false">
                <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-6 w-full max-w-sm shadow-2xl text-center animate-scale-in">
                    <div class="flex justify-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-red-900/20 flex items-center justify-center">
                            <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4.5c-.77-.833-2.694-.833-3.464 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z" /></svg>
                        </div>
                    </div>
                    <h3 class="text-white font-semibold mb-2">حذف المحادثة</h3>
                    <p class="text-gray-400 text-sm mb-6">هل أنت متأكد من حذف هذه المحادثة؟ لا يمكن التراجع عن هذا الإجراء.</p>
                    <div class="flex gap-3 justify-center">
                        <button 
                            @click="showDeleteModal = false"
                            class="px-5 py-2 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg transition-colors text-sm font-medium"
                        >
                            إلغاء
                        </button>
                        <button 
                            @click="deleteChat"
                            class="px-5 py-2 bg-red-600 hover:bg-red-500 text-white rounded-lg transition-colors text-sm font-medium"
                        >
                            نعم، احذف
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.dropdown-enter-active, .dropdown-leave-active {
    transition: all 0.2s ease;
}
.dropdown-enter-from, .dropdown-leave-to {
    opacity: 0;
    transform: translateY(10px);
}

.animate-scale-in {
    animation: scaleIn 0.3s ease-out forwards;
}

@keyframes scaleIn {
    from { transform: scale(0.9); opacity: 0; }
    to { transform: scale(1); opacity: 1; }
}

.modal-fade-enter-active, .modal-fade-leave-active {
    transition: opacity 0.3s ease;
}
.modal-fade-enter-from, .modal-fade-leave-to {
    opacity: 0;
}
</style>