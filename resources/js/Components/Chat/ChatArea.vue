<script setup>
import { ref, watch, nextTick, onMounted } from 'vue';
import MessageBubble from './MessageBubble.vue';

const props = defineProps({
    messages: Array
});

const chatContainer = ref(null);

// دالة التمرير للأسفل
const scrollToBottom = async () => {
    await nextTick();
    if (chatContainer.value) {
        chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
    }
};

// التمرير عند تحميل الصفحة
onMounted(scrollToBottom);

// التمرير التلقائي عند إضافة رسائل جديدة أو تحديث حالتها (مثل ظهور نتيجة التحليل)
watch(() => props.messages, scrollToBottom, { deep: true });
</script>

<template>
    <div ref="chatContainer" id="chat-messages-container" class="flex-1 overflow-y-auto p-6 space-y-6 scroll-smooth">
        
        <!-- رسالة الترحيب في بداية المحادثة -->
        <div v-if="messages.length === 0" class="flex flex-col items-center justify-center h-full text-center">
            <div class="w-16 h-16 rounded-full bg-[#1A1A1A] flex items-center justify-center mb-4 border border-gray-800">
                <svg class="w-8 h-8 text-[#4F46E5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
            </div>
            <h3 class="text-xl text-gray-300 mb-2">بدء محادثة</h3>
            <p class="text-gray-600 max-w-sm">قم بإدخال أي خبر تريد التحقق من صحته، وسأقوم بتحليله فوراً.</p>
        </div>

        <!-- عرض الرسائل -->
        <MessageBubble 
            v-for="msg in messages" 
            :key="msg.id" 
            :message="msg" 
        />

    </div>
</template>