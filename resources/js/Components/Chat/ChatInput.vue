<script setup>
import { ref } from 'vue';

const emit = defineEmits(['send']);
const props = defineProps({
    disabled: Boolean,
    placeholder: { 
        type: String, 
        default: 'اكتب خبراً للتحقق منه...' 
    }
});

const content = ref('');
const textareaRef = ref(null);

// دالة التحكم في الارتفاع التلقائي
const handleInput = (e) => {
    const el = e.target;
    el.style.height = 'auto'; // إعادة التعيين لحساب الارتفاع الجديد
    el.style.height = el.scrollHeight + 'px';
};

const handleSubmit = () => {
    const text = content.value.trim();
    if (!text || props.disabled) return;

    emit('send', text);
    content.value = '';
    
    // إعادة الارتفاع للحالة الافتراضية بعد الإرسال
    if (textareaRef.value) {
        textareaRef.value.style.height = 'auto'; 
    }
};

// إرسال بزر Enter (Shift+Enter لسطر جديد)
const handleKeydown = (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        handleSubmit();
    }
};
</script>

<template>
    <div class="p-4 border-t border-gray-800 bg-[#0D0D0D] shrink-0">
        <div class="max-w-3xl mx-auto relative bg-[#1A1A1A] border border-gray-700/50 rounded-2xl shadow-lg focus-within:border-indigo-500/50 transition-all duration-300">
            
            <textarea
                ref="textareaRef"
                id="main-chat-textarea"
                v-model="content"
                @input="handleInput"
                @keydown="handleKeydown"
                dir="rtl"
                :placeholder="placeholder"
                rows="1"
                :disabled="disabled"
                class="w-full bg-transparent text-white placeholder-gray-500 pl-14 pr-14 py-4 resize-none outline-none text-sm leading-relaxed max-h-36 overflow-y-auto text-right disabled:opacity-50"
                style="min-height: 56px;"
            ></textarea>

            <!-- زر الإرسال (سهم للأعلى - مطابق لتصميم DeepSeek وميزة CSV) -->
            <div class="absolute right-3 bottom-[18px]">
                <button 
                    @click="handleSubmit" 
                    :disabled="disabled || !content.trim()"
                    class="p-2 rounded-xl bg-[#4F46E5] text-white hover:bg-indigo-500 transition-colors disabled:opacity-30 disabled:cursor-not-allowed"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                    </svg>
                </button>
            </div>
        </div>
        
        <p class="text-center text-xs text-gray-600 mt-2">
            FNDS يعتمد على تحليل انتشار الخبر في المصادر الموثوقة، ولا يقرر الحقيقة المطلقة.
        </p>
    </div>
</template>