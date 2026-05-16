<script setup>
import { ref, computed } from 'vue';
import ChatLayout from '@/Layouts/ChatLayout.vue';
import ChatArea from '@/Components/Chat/ChatArea.vue';
import ChatInput from '@/Components/Chat/ChatInput.vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    chat: Object
});

const chatData = computed(() => props.chat?.data ?? props.chat);
const messages = ref(chatData.value?.messages || []);
const isSending = ref(false);

const isEditingTitle = ref(false);
const editableTitle = ref('');

const startEditTitle = () => {
    editableTitle.value = chatData.value?.title || '';
    isEditingTitle.value = true;
};

const saveTitle = async () => {
    isEditingTitle.value = false;
    const newTitle = editableTitle.value.trim();
    if (!newTitle || newTitle === chatData.value?.title) return;

    try {
        await axios.put(route('chats.update', chatData.value.id), { title: newTitle });
        router.reload({ only: ['chat', 'sidebarChats'] });
    } catch (error) {
        console.error('Error updating title:', error);
    }
};

const sendMessage = async (content) => {
    if (isSending.value) return;
    isSending.value = true;

    try {
        const tempMessage = {
            id: 'temp_' + Date.now(),
            type: 'user',
            content: content,
            analysis_status: 'pending',
            is_analyzable: true,
            is_analyzed: false,
            is_processing: false,
        };
        messages.value.push(tempMessage);

        const response = await axios.post(route('messages.store', { chat: chatData.value.id }), {
            content: content
        });

        const realMessage = response.data.data ?? response.data;

        const index = messages.value.findIndex(m => m.id === tempMessage.id);
        if (index !== -1) {
            messages.value[index] = realMessage;
        }

        // ✅ تحديث الـ Sidebar والـ Header فوراً لإظهار العنوان الجديد
        router.reload({ only: ['chat', 'sidebarChats'] });

        startPolling(realMessage.id);

    } catch (error) {
        console.error('Error sending message:', error);
        messages.value = messages.value.filter(m => !String(m.id).startsWith('temp_'));
    } finally {
        isSending.value = false;
    }
};

const startPolling = (messageId) => {
    let attempts = 0;
    const maxAttempts = 40;

    const pollInterval = setInterval(async () => {
        attempts++;
        if (attempts >= maxAttempts) {
            clearInterval(pollInterval);
            const index = messages.value.findIndex(m => m.id === messageId);
            if (index !== -1) messages.value[index].analysis_status = 'failed';
            return;
        }

        try {
            const response = await axios.get(route('analysis.show', messageId));
            const result = response.data;

            const index = messages.value.findIndex(m => m.id === messageId);
            if (index !== -1) {
                if (result.status === 'completed') {
                    messages.value[index].analysis_status = 'completed';
                    messages.value[index].is_analyzed = true;
                    messages.value[index].is_processing = false;
                    messages.value[index].analysis = result.data ?? result;
                    clearInterval(pollInterval);
                    router.reload({ only: ['sidebarChats'] });
                } else if (result.status === 'failed') {
                    messages.value[index].analysis_status = 'failed';
                    messages.value[index].is_processing = false;
                    clearInterval(pollInterval);
                } else {
                    messages.value[index].is_processing = result.status === 'processing';
                }
            }
        } catch (error) {
            if (error.response?.status === 404) clearInterval(pollInterval);
        }
    }, 1500);
};
</script>

<template>
    <ChatLayout>
        <div class="flex-1 flex flex-col h-full bg-[#0D0D0D]">
            
            <!-- Header -->
            <header class="h-14 flex items-center justify-between px-6 border-b border-gray-800 bg-[#0D0D0D] shrink-0">
                <!-- رابط العودة إلى الرئيسية (أقصى اليمين) -->
                <Link :href="route('home')" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-white transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                   &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;العودة إلى الرئيسية
                </Link>

                <!-- عنوان المحادثة (أقصى اليسار) -->
                <div v-if="isEditingTitle" class="flex-1 mr-4">
                    <input 
                        v-model="editableTitle" 
                        @blur="saveTitle" 
                        @keydown.enter="saveTitle"
                        class="bg-transparent text-base font-semibold text-gray-200 outline-none border-b border-indigo-500 w-full py-1"
                        autofocus
                    />
                </div>
                <div v-else class="flex items-center gap-2 group cursor-pointer" @click="startEditTitle">
                    <h2 class="text-base font-semibold text-gray-200 truncate">
                        {{ chatData?.title || 'محادثة جديدة' }}
                    </h2>
                    <svg class="w-4 h-4 text-gray-600 opacity-0 group-hover:opacity-100 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </div>
            </header>

            <ChatArea :messages="messages" />

            <ChatInput 
                @send="sendMessage" 
                :disabled="isSending" 
                placeholder="أدخل الخبر هنا للتحقق من مصداقيته..." 
            />

        </div>
    </ChatLayout>
</template>