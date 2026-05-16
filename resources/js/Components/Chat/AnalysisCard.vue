<script setup>
import { computed } from 'vue';

const props = defineProps({
    analysis: Object
});

const verdict = computed(() => props.analysis.verdict);
const sourcesSummary = computed(() => props.analysis.sources_summary);
const sources = computed(() => props.analysis.sources || []);

// تحديد لون الشريط بناءً على الحالة
const statusColorClass = computed(() => {
    switch(verdict.value.color) {
        case 'green': return 'bg-green-500';
        case 'red': return 'bg-red-500';
        case 'yellow': return 'bg-yellow-500';
        case 'orange': return 'bg-orange-500';
        default: return 'bg-gray-500';
    }
});

// نسبة الثقة كـ عرض مئوي للشريط
const confidenceWidth = computed(() => `${verdict.value.confidence * 100}%`);

// دالة مساعدة للتحقق مما إذا كان هناك طلب إجراء من المستخدم (إعادة صياغة أو تقصير)
const hasActionRequired = computed(() => {
    return ['shorten_text', 'rephrase'].includes(verdict.value.action);
});
</script>

<template>
    <div class="w-full max-w-2xl bg-[#1A1A1A] border border-gray-800 rounded-2xl rounded-bl-sm shadow-xl overflow-hidden text-white">
        
        <div class="p-5 border-b border-gray-800">

            <div v-if="hasActionRequired" class="p-5 border-b border-gray-800 bg-yellow-900/20 mb-4 rounded-lg">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-yellow-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-yellow-300">
                            {{ verdict.action === 'rephrase' ? 'تنبيه: محاولة بحث بديلة' : 'لم أتمكن من التحقق بدقة' }}
                        </p>
                        <p class="text-xs text-yellow-200/70 mt-1">{{ verdict.action_message }}</p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <div :class="[
                        'w-10 h-10 rounded-full flex items-center justify-center',
                        verdict.color === 'green'
                            ? 'bg-green-900/30 text-green-400'
                            : verdict.color === 'red'
                            ? 'bg-red-900/30 text-red-400'
                            : 'bg-yellow-900/30 text-yellow-400'
                    ]">
                        <svg v-if="verdict.color === 'green'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <svg v-else-if="verdict.color === 'red'" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        <svg v-else class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold">{{ verdict.status }}</h3>
                        <p class="text-xs text-gray-500">نتيجة التحليل</p>
                    </div>
                </div>
                
                <div class="text-left" v-if="!hasActionRequired">
                    <p class="text-3xl font-bold">{{ Math.round(verdict.confidence * 100) }}%</p>
                    <p class="text-xs text-gray-500">نسبة الثقة</p>
                </div>
            </div>

            <div class="w-full bg-gray-800 rounded-full h-2" v-if="!hasActionRequired">
                <div :class="['h-2 rounded-full transition-all duration-500', statusColorClass]" :style="{ width: confidenceWidth }"></div>
            </div>
        </div>

        <div class="p-5 border-b border-gray-800">
            <div class="flex items-center gap-4 mb-4 text-sm text-gray-400">
                <span><strong class="text-white">{{ sourcesSummary.total }}</strong> مصادر</span>
                <span class="text-green-400">{{ sourcesSummary.supporting }} داعمة</span>
                <span v-if="sourcesSummary.contradicting > 0" class="text-red-400">{{ sourcesSummary.contradicting }} متناقضة</span>
                <span class="mr-auto text-xs">{{ analysis.processing?.time_ms }}ms</span>
            </div>

            <div class="space-y-3 max-h-60 overflow-y-auto pr-2">
                <a 
                    v-for="src in sources" 
                    :key="src.id" 
                    :href="src.url" 
                    target="_blank"
                    class="flex items-start gap-3 p-3 bg-[#0D0D0D] rounded-lg hover:bg-gray-900 transition-colors group"
                >
                    <div class="w-8 h-8 rounded bg-gray-800 flex items-center justify-center shrink-0 text-xs font-bold text-gray-400 group-hover:text-white">
                        {{ src.name ? src.name.charAt(0) : 'S' }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm text-gray-200 group-hover:text-white truncate">{{ src.title }}</p>
                        <p class="text-xs text-gray-600 mt-1 line-clamp-2">{{ src.snippet }}</p>
                        <div class="flex items-center gap-2 mt-2">
                            <span class="text-xs bg-gray-800 text-gray-400 px-2 py-0.5 rounded">{{ src.name }}</span>
                            <span v-if="src.time_ago" class="text-xs text-gray-600">{{ src.time_ago }}</span>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-gray-600 group-hover:text-white shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                    </svg>
                </a>
            </div>
        </div>

        <div v-if="analysis.reason" class="px-5 py-4 border-b border-gray-800 bg-indigo-900/10">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-indigo-400 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                </svg>
                <div class="text-sm text-indigo-200 leading-relaxed">
                    <span class="font-bold text-indigo-300 block mb-1">تحليل الذكاء الاصطناعي:</span>
                    <p class="text-indigo-100/80 whitespace-normal">{{ analysis.reason }}</p>
                </div>
            </div>
        </div>

        <div class="px-5 py-3 bg-[#111] text-xs text-gray-600">
            {{ analysis.disclaimer }}
        </div>
    </div>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

::-webkit-scrollbar {
    width: 4px;
}
::-webkit-scrollbar-track {
    background: transparent;
}
::-webkit-scrollbar-thumb {
    background: #374151;
    border-radius: 2px;
}
::-webkit-scrollbar-thumb:hover {
    background: #4B5563;
}
</style>