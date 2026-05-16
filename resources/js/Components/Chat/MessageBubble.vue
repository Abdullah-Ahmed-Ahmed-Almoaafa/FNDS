<script setup>
import AnalysisCard from './AnalysisCard.vue';

defineProps({
    message: Object
});
</script>

<template>
    <div class="flex flex-col gap-4">
        <!-- فقاعة الرسالة (دائماً على اليمين لأن المستخدم هو من يرسل) -->
        <div class="flex justify-end">
            <div class="max-w-[80%] lg:max-w-[60%] bg-[#4F46E5] text-white px-5 py-3 rounded-2xl rounded-br-sm shadow-md">
                <p class="whitespace-pre-wrap text-sm leading-relaxed">{{ message.content }}</p>
            </div>
        </div>

        <!-- مؤشر التحميل أثناء التحليل (يعمل مع pending و processing) -->
        <div v-if="message.is_analyzable || message.is_processing" class="flex justify-start">
            <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl rounded-bl-sm p-4 shadow-md flex items-center gap-3 text-gray-400">
                <svg class="animate-spin h-5 w-5 text-[#4F46E5]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span class="text-sm">{{ message.is_processing ? 'جاري البحث في المصادر...' : 'في انتظار التحليل...' }}</span>
            </div>
        </div>

        <!-- رسالة الخطأ -->
        <div v-if="message.analysis_status === 'failed'" class="flex justify-start">
            <div class="bg-red-900/20 border border-red-800/50 rounded-2xl rounded-bl-sm p-4 text-red-300 max-w-md">
                <p class="text-sm font-medium mb-1">فشل التحليل</p>
                <p class="text-xs opacity-80">{{ message.error || 'حدث خطأ غير متوقع أثناء معالجة الخبر.' }}</p>
            </div>
        </div>

        <!-- بطاقة نتيجة التحليل -->
        <div v-if="message.is_analyzed && message.analysis" class="flex justify-start">
            <AnalysisCard :analysis="message.analysis" />
        </div>
    </div>
</template>