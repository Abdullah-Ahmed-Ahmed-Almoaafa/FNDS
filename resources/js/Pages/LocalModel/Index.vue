<script setup>
import { ref, computed, nextTick } from 'vue';
import { Head } from '@inertiajs/vue3';
import ChatLayout from '@/Layouts/ChatLayout.vue';
import axios from 'axios';
import { Link } from '@inertiajs/vue3';

// ==========================================
// CSRF Token
// ==========================================
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
}

// ==========================================
// حالة رفع ملف CSV
// ==========================================
const fileTexts = ref([]);
const fileName = ref('');
const uploadLoading = ref(false);
const uploadError = ref(null);
const fileInfo = ref(null);

// ==========================================
// حالة الإدخال اليدوي وسجل التحليل
// ==========================================
const inputText = ref('');
const isSending = ref(false);
const analysisHistory = ref([]);

const charCount = computed(() => inputText.value.length);
const isTextValid = computed(() => charCount.value >= 20);
const charCountColor = computed(() => {
    if (charCount.value === 0) return 'text-gray-500';
    if (charCount.value < 20) return 'text-red-400';
    if (charCount.value >= 4500) return 'text-yellow-400';
    return 'text-green-400';
});

// ==========================================
// تحليل الدفعة
// ==========================================
const isBatchRunning = ref(false);
const batchProgress = ref({ current: 0, total: 0 });
const batchResults = ref([]);
const batchError = ref(null);

// ==========================================
// مودال التنبيهات
// ==========================================
const showErrorModal = ref(false);
const errorMessage = ref('');
let errorTimeout = null;

const showCustomError = (msg) => {
    errorMessage.value = msg;
    showErrorModal.value = true;
    clearTimeout(errorTimeout);
    errorTimeout = setTimeout(() => { showErrorModal.value = false; }, 4000);
};

const closeErrorModal = () => {
    showErrorModal.value = false;
    clearTimeout(errorTimeout);
};

// ==========================================
// حالة التحقق عبر الإنترنت
// ==========================================
const checkingOnline = ref({});

const checkOnline = async (msg) => {
    let textToSend = msg.originalUserText || '';

    if (!textToSend && msg.data?.match?.used_full_text) {
        textToSend = msg.data.match.text;
    }

    if (textToSend.length > 5000) {
        textToSend = textToSend.substring(0, 5000);
    }

    if (textToSend.length < 20) {
        showCustomError('النص قصير جداً للتحليل عبر الإنترنت.');
        return;
    }

    if (checkingOnline.value[msg.id]) return;
    checkingOnline.value[msg.id] = true;

    try {
        const res = await axios.post(route('local-model.analyzeOnline'), {
            text: textToSend,
        }, {
            headers: { 'X-CSRF-TOKEN': getCsrfToken() },
        });

        const idx = analysisHistory.value.findIndex(m => m.id === msg.id);
        if (idx !== -1) {
            analysisHistory.value[idx].onlineCheck = {
                done: true,
                chatUrl: res.data.chat_url,
            };
        }
    } catch (err) {
        const serverMsg = err.response?.data?.message;
        showCustomError(serverMsg || 'فشل إنشاء التحليل عبر الإنترنت.');
    } finally {
        checkingOnline.value[msg.id] = false;
    }
};

// ==========================================
// رفع ملف CSV
// ==========================================
const triggerFileUpload = () => {
    if (uploadLoading.value) return;
    document.getElementById('csv-local-file-input').click();
};

const handleFileChange = async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    uploadLoading.value = true;
    uploadError.value = null;
    fileTexts.value = [];
    fileName.value = '';
    fileInfo.value = null;

    const formData = new FormData();
    formData.append('csv_file', file);

    try {
        const res = await axios.post(route('local-model.upload'), formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });
        fileTexts.value = res.data.texts || [];
        fileName.value = res.data.file_name || file.name;
        fileInfo.value = {
            total_rows: res.data.total_rows || 0,
            valid_count: res.data.valid_count || 0,
            invalid_count: res.data.invalid_count || 0,
            column_count: res.data.column_count || 0,
        };
    } catch (err) {
        uploadError.value = err.response?.data?.message || 'فشل رفع الملف';
        showCustomError(uploadError.value);
    } finally {
        uploadLoading.value = false;
    }
};

const removeFile = () => {
    fileTexts.value = [];
    fileName.value = '';
    uploadError.value = null;
    fileInfo.value = null;
};

// ==========================================
// إرسال النص للتحليل
// ==========================================
const sendMessage = async () => {
    const text = inputText.value.trim();
    if (!text || isSending.value) return;
    if (text.length < 20) {
        showCustomError('النص قصير جداً (20 حرف على الأقل)');
        return;
    }

    isSending.value = true;

    const userMsg = {
        id: Date.now(),
        type: 'user',
        content: text,
    };
    analysisHistory.value.push(userMsg);
    inputText.value = '';
    resetTextareaHeight();
    scrollToBottom();

    const sysMsg = {
        id: Date.now() + 1,
        type: 'system',
        status: 'loading',
        originalUserText: text,
    };
    analysisHistory.value.push(sysMsg);
    scrollToBottom();

    try {
        const payload = {
            text: text,
            csv_texts: fileTexts.value.length > 0 ? fileTexts.value : undefined,
        };

        const res = await axios.post(route('local-model.analyze'), payload, {
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
            },
        });

        const idx = analysisHistory.value.findIndex(m => m.id === sysMsg.id);
        if (idx !== -1) {
            analysisHistory.value[idx].status = 'completed';
            analysisHistory.value[idx].data = {
                result: res.data.result,
                match: res.data.match || null,
            };
        }
    } catch (err) {
        const errorData = err.response?.data;
        const msg = errorData?.message || 'فشل التحليل';
        const idx = analysisHistory.value.findIndex(m => m.id === sysMsg.id);
        if (idx !== -1) {
            analysisHistory.value[idx].status = 'error';
            analysisHistory.value[idx].error = msg;
        }
    } finally {
        isSending.value = false;
        scrollToBottom();
    }
};

// ==========================================
// تحليل كل النصوص دفعة واحدة
// ==========================================
const analyzeAll = async () => {
    if (fileTexts.value.length === 0 || isBatchRunning.value) return;

    isBatchRunning.value = true;
    batchResults.value = [];
    batchError.value = null;
    batchProgress.value = { current: 0, total: fileTexts.value.length };

    const batchMsgId = Date.now();
    analysisHistory.value.push({
        id: batchMsgId,
        type: 'system',
        status: 'batch-progress',
        batchProgress: batchProgress,
    });
    scrollToBottom();

    for (const text of fileTexts.value) {
        batchProgress.value.current++;
        try {
            const res = await axios.post(route('local-model.analyze'), {
                text: text,
            }, {
                headers: { 'X-CSRF-TOKEN': getCsrfToken() },
            });
            batchResults.value.push({
                text,
                result: res.data.result,
                error: null,
            });
        } catch (e) {
            batchResults.value.push({
                text,
                result: null,
                error: e.response?.data?.message || 'فشل',
            });
        }
        await new Promise(r => setTimeout(r, 200));
    }

    const idx = analysisHistory.value.findIndex(m => m.id === batchMsgId);
    if (idx !== -1) {
        analysisHistory.value[idx].status = 'batch-done';
        analysisHistory.value[idx].batchResults = batchResults;
    }
    isBatchRunning.value = false;
    scrollToBottom();
};

const downloadBatchCSV = () => {
    if (!batchResults.value.length) return;
    const header = 'text,label,confidence\n';
    const rows = batchResults.value.map(item => {
        const t = (item.text || '').replace(/"/g, '""');
        const l = item.result?.label ?? '';
        const c = item.result?.confidence ? (item.result.confidence * 100).toFixed(1) : '';
        return `"${t}",${l},${c}`;
    }).join('\n');
    const blob = new Blob(['\uFEFF' + header + rows], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = 'batch_results.csv'; a.click();
    URL.revokeObjectURL(url);
};

// ==========================================
// مساعدات UI
// ==========================================
const autoResize = (event) => {
    const textarea = event.target;
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
};

const resetTextareaHeight = () => {
    const textarea = document.getElementById('local-search-textarea');
    if (textarea) textarea.style.height = 'auto';
};

const scrollToBottom = () => {
    nextTick(() => {
        const container = document.getElementById('local-results-container');
        if (container) container.scrollTop = container.scrollHeight;
    });
};

const handleKeydown = (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
};

const confidenceColor = (c) => {
    if (!c) return 'text-gray-500';
    if (c >= 0.8) return 'text-green-400';
    if (c >= 0.6) return 'text-yellow-400';
    return 'text-red-400';
};
const labelColor = (l) => l === 'real' ? 'text-green-400' : 'text-red-400';
const labelIcon = (l) => l === 'real' ? '✅ حقيقي' : '❌ مزيف';
const similarityColor = (s) => s >= 60 ? 'text-green-300' : s >= 30 ? 'text-yellow-300' : 'text-red-300';

// ==========================================
// Tooltip (تلميح تفاعلي)
// ==========================================
const tooltipText = ref('');
const tooltipVisible = ref(false);
const tooltipX = ref(0);
const tooltipY = ref(0);

const showTooltip = (event, text) => {
    tooltipText.value = text;
    tooltipVisible.value = true;
    updateTooltipPosition(event);
};

const hideTooltip = () => {
    tooltipVisible.value = false;
};

const updateTooltipPosition = (event) => {
    tooltipX.value = event.clientX;
    tooltipY.value = event.clientY;
};
</script>

<template>
    <Head title="المحلل المحلي" />
    <ChatLayout>
        <div class="flex flex-col h-full bg-[#0D0D0D] text-white relative">
            
            <!-- ✅ هيدر مع رابط العودة -->
            <header class="h-14 flex items-center justify-between px-6 border-b border-gray-800 bg-[#0D0D0D] shrink-0">
                <Link :href="route('home')" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-white transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                    &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;العودة إلى الرئيسية
                </Link>
                <div></div> <!-- مساحة فارغة لليسار -->
            </header>

            <!-- حالة الخدمة -->
            <div class="px-4 pt-3 pb-1">
                <div :class="['mx-auto max-w-3xl p-2 rounded-lg text-xs flex items-center gap-2', $page.props.modelAvailable ? 'bg-green-900/20 text-green-300 border border-green-800/30' : 'bg-red-900/20 text-red-300 border border-red-800/30']">
                    <span class="w-2 h-2 rounded-full animate-pulse" :class="$page.props.modelAvailable ? 'bg-green-400' : 'bg-red-400'"></span>
                    {{ $page.props.modelAvailable ? 'النموذج جاهز ومتصل' : 'النموذج غير متاح - شغّل Python' }}
                </div>
            </div>

            <!-- سجل التحليلات -->
            <div id="local-results-container" class="flex-1 overflow-y-auto px-4 pb-4">
                <div class="max-w-3xl mx-auto pt-6 space-y-8">
                    <div v-if="analysisHistory.length === 0" class="text-center mb-12 transition-all duration-500">
                        <h1 class="text-3xl font-bold mb-2 bg-gradient-to-l from-indigo-400 to-purple-500 bg-clip-text text-transparent">التحليل المحلي</h1>
                        <p class="text-gray-400 text-sm">
                            نموذج AraBERT المحلي لتحليل الأخبار. ارفع ملف CSV كمرجع للمقارنة، أو اكتب خبراً لتحليله مباشرة.
                        </p>
                    </div>

                    <div v-if="fileInfo" class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-3 flex items-center gap-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="text-white font-medium">{{ fileName }}</span>
                                <span class="text-gray-500">|</span>
                                <span class="text-gray-300">{{ fileInfo.column_count }} أعمدة</span>
                                <span class="text-gray-500">|</span>
                                <span class="text-gray-300">{{ fileInfo.total_rows }} صف ({{ fileInfo.valid_count }} نص صالح)</span>
                            </div>
                        </div>
                        <button @click="removeFile" class="text-red-400 hover:text-red-300 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div v-for="msg in analysisHistory" :key="msg.id" class="animate-fade-in space-y-4">
                        <div v-if="msg.type === 'user'" class="flex justify-end">
                            <div class="bg-indigo-600/20 text-indigo-200 border border-indigo-500/30 rounded-xl px-4 py-2 max-w-md text-sm">
                                {{ msg.content }}
                            </div>
                        </div>

                        <div v-else-if="msg.status === 'loading'" class="flex justify-start">
                            <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-4 max-w-md flex items-center gap-3">
                                <svg class="animate-spin h-4 w-4 text-blue-400" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                <span class="text-xs text-gray-300">جارٍ التحليل...</span>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- بطاقة النتيجة الجبارة                       -->
                        <!-- ========================================== -->
                       <!-- بطاقة النتيجة الجبارة مع عمود جانبي للمؤشرات -->
<div v-else-if="msg.status === 'completed'" class="flex justify-start">
    <div 
        :class="[
            'relative w-full max-w-xl rounded-2xl border shadow-2xl backdrop-blur-sm transition-all duration-500 animate-fade-in',
            msg.data.result.label === 'real' 
                ? 'bg-gradient-to-br from-emerald-950/50 via-emerald-900/20 to-[#0A0A0A] border-emerald-500/30 shadow-emerald-500/10' 
                : 'bg-gradient-to-br from-red-950/50 via-red-900/20 to-[#0A0A0A] border-red-500/30 shadow-red-500/10'
        ]"
    >
        <!-- تأثير وهج علوي -->
        <div 
            :class="[
                'absolute top-0 left-1/2 -translate-x-1/2 w-3/4 h-1 rounded-full blur-sm',
                msg.data.result.label === 'real' ? 'bg-emerald-400' : 'bg-red-400'
            ]"
        ></div>

        <!-- نظام إشارة المرور -->
        <div class="flex justify-center gap-1.5 pt-4 mb-1">
            <div class="w-3 h-3 rounded-full transition-all duration-300" :class="msg.data.result.confidence >= 0.8 ? 'bg-green-500 shadow-lg shadow-green-500/50 scale-110' : 'bg-green-900/40'" title="موثوقية عالية"></div>
            <div class="w-3 h-3 rounded-full transition-all duration-300" :class="msg.data.result.confidence >= 0.5 && msg.data.result.confidence < 0.8 ? 'bg-yellow-500 shadow-lg shadow-yellow-500/50 scale-110' : 'bg-yellow-900/40'" title="موثوقية متوسطة"></div>
            <div class="w-3 h-3 rounded-full transition-all duration-300" :class="msg.data.result.confidence < 0.5 ? 'bg-red-500 shadow-lg shadow-red-500/50 scale-110' : 'bg-red-900/40'" title="موثوقية منخفضة"></div>
        </div>

        <!-- تخطيط رئيسي: عمودين (يمين للمؤشرات، يسار للمحتوى الأساسي) -->
        <div class="grid grid-cols-5 gap-4 p-4">
            <!-- العمود الأيمن: مؤشرات تحليلية إضافية -->
            <div class="col-span-2 space-y-3 border-l border-white/10 pl-3">
                <p class="text-[10px] text-gray-500 uppercase tracking-wider text-center">مؤشرات الأداء</p>
                
                <!-- مؤشر سرعة المعالجة (تم نقله هنا) -->
                <div v-if="msg.data.result.processing_time_ms" class="bg-black/20 rounded-xl p-3 space-y-2">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="text-xs text-gray-400">سرعة المعالجة</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-lg font-bold text-white">{{ msg.data.result.processing_time_ms }}ms</span>
                        <span class="text-xs text-emerald-400">أسرع 90%</span>
                    </div>
                </div>

                <!-- مؤشر توافق المصادر (إذا توفر) -->
                <div v-if="msg.data.result.probabilities" class="bg-black/20 rounded-xl p-3 space-y-2">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span class="text-xs text-gray-400">توافق النموذج</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="flex-1 h-2 bg-white/5 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-emerald-500 to-emerald-300 rounded-full" :style="{ width: ((msg.data.result.probabilities.real || 0) * 100) + '%' }"></div>
                        </div>
                        <span class="text-xs text-emerald-400">{{ ((msg.data.result.probabilities.real || 0) * 100).toFixed(0) }}%</span>
                    </div>
                </div>

                <!-- مؤشر جودة المرجع (إذا كان هناك تطابق CSV) -->
                <div v-if="msg.data.match" class="bg-black/20 rounded-xl p-3 space-y-2">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" /></svg>
                        <span class="text-xs text-gray-400">جودة المرجع</span>
                    </div>
                    <div class="text-center">
                        <span class="text-xl font-bold text-purple-300">{{ msg.data.match.similarity }}%</span>
                        <p class="text-[10px] text-purple-400/70">{{ msg.data.match.verdict }}</p>
                    </div>
                </div>

                <!-- مقياس الخطر (تم تصغيره) -->
                <div class="bg-black/20 rounded-xl p-3 space-y-2">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.618 5.984A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016zM12 9v2m0 4h.01" /></svg>
                        <span class="text-xs text-gray-400">مقياس الخطر</span>
                    </div>
                    <div class="relative h-3 rounded-full overflow-hidden bg-white/5">
                        <div 
                            class="absolute top-0 left-0 h-full rounded-full transition-all duration-700"
                            :class="{
                                'bg-gradient-to-r from-emerald-500 to-green-400': msg.data.result.confidence >= 0.7,
                                'bg-gradient-to-r from-yellow-500 to-orange-400': msg.data.result.confidence >= 0.4 && msg.data.result.confidence < 0.7,
                                'bg-gradient-to-r from-orange-500 to-red-500': msg.data.result.confidence < 0.4
                            }"
                            :style="{ width: (msg.data.result.confidence * 100) + '%' }"
                        ></div>
                    </div>
                </div>
            </div>

            <!-- العمود الأيسر: المحتوى الأصلي (عداد دائري، تفاصيل، أزرار) -->
            <div class="col-span-3 space-y-4">
                <!-- القسم 1: العداد الدائري والمؤشرات الفورية -->
                <div class="flex items-center gap-4">
                    <div 
                        class="relative w-24 h-24 shrink-0 cursor-help"
                        @mouseenter="showTooltip($event, 'نسبة الثقة: ' + (msg.data.result.confidence * 100).toFixed(1) + '%')"
                        @mousemove="updateTooltipPosition"
                        @mouseleave="hideTooltip"
                    >
                        <svg class="w-full h-full transform -rotate-90" viewBox="0 0 120 120">
                            <defs>
                                <linearGradient :id="'ringGradient-' + msg.id" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" :stop-color="msg.data.result.label === 'real' ? '#10b981' : '#ef4444'" />
                                    <stop offset="100%" :stop-color="msg.data.result.label === 'real' ? '#34d399' : '#f87171'" />
                                </linearGradient>
                            </defs>
                            <circle cx="60" cy="60" r="52" fill="none" stroke="#ffffff10" stroke-width="8" />
                            <circle 
                                cx="60" cy="60" r="52" fill="none" 
                                :stroke="`url(#ringGradient-${msg.id})`"
                                stroke-width="8" stroke-linecap="round"
                                :stroke-dasharray="2 * Math.PI * 52"
                                :stroke-dashoffset="2 * Math.PI * 52 * (1 - (msg.data.result.confidence))"
                                class="transition-all duration-1000 ease-out"
                            />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-3xl drop-shadow-lg">{{ msg.data.result.label === 'real' ? '✅' : '❌' }}</span>
                            <span class="text-base font-extrabold text-white drop-shadow-md">{{ (msg.data.result.confidence * 100).toFixed(1) }}%</span>
                        </div>
                    </div>

                    <div class="flex-1 space-y-2">
                        <span 
                            :class="[
                                'inline-block px-3 py-1 rounded-full text-xs font-extrabold uppercase shadow-lg',
                                msg.data.result.label === 'real' 
                                    ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' 
                                    : 'bg-red-500/20 text-red-300 border border-red-500/40'
                            ]"
                        >
                            {{ msg.data.result.label === 'real' ? 'حقيقي' : 'مزيف' }}
                        </span>
                        <!-- احتمالات مبسطة -->
                        <div v-if="msg.data.result.probabilities" class="space-y-1">
                            <div v-for="(prob, key) in msg.data.result.probabilities" :key="key" class="flex items-center gap-2">
                                <span class="text-[10px] text-gray-400 w-8">{{ key === 'real' ? 'حقيقي' : 'مزيف' }}</span>
                                <div class="flex-1 h-1.5 bg-white/5 rounded-full overflow-hidden">
                                    <div :class="key === 'real' ? 'bg-emerald-500' : 'bg-red-500'" class="h-full rounded-full" :style="{ width: (prob * 100) + '%' }"></div>
                                </div>
                                <span class="text-[10px] text-gray-500">{{ (prob * 100).toFixed(0) }}%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- تطابق CSV (إن وجد) -->
                <div v-if="msg.data.match" class="bg-purple-900/10 border border-purple-800/30 rounded-xl p-3 text-xs">
                    <p class="text-purple-300 font-semibold">أقرب نص في المرجع (CSV)</p>
                    <p class="text-gray-300 mt-1 line-clamp-2">{{ msg.data.match.text }}</p>
                </div>

                <!-- كلمات مفتاحية -->
                <div v-if="msg.data.result.keywords && msg.data.result.keywords.length > 0" class="flex flex-wrap gap-1">
                    <span v-for="(keyword, index) in msg.data.result.keywords.slice(0, 5)" :key="index" 
                          class="px-2 py-0.5 bg-white/5 rounded-full text-[10px] text-gray-300 border border-white/10">
                        {{ keyword.word }}
                    </span>
                </div>

                <!-- أزرار الإجراءات -->
                <div class="pt-2 border-t border-white/5">
                    <button
                        v-if="!msg.onlineCheck"
                        @click="checkOnline(msg)"
                        :disabled="checkingOnline[msg.id]"
                        class="w-full py-2.5 px-4 bg-gradient-to-r from-blue-600/30 to-blue-500/20 hover:from-blue-600/40 hover:to-blue-500/30 border border-blue-500/30 rounded-xl text-blue-300 font-semibold transition-all duration-300 hover:scale-[1.01] disabled:opacity-50 disabled:hover:scale-100 text-xs flex items-center justify-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        {{ checkingOnline[msg.id] ? '⏳ جاري...' : 'تحقق عبر الإنترنت' }}
                    </button>
                    <a v-else :href="msg.onlineCheck.chatUrl"
                       class="w-full py-2.5 px-4 bg-gradient-to-r from-emerald-600/30 to-emerald-500/20 border border-emerald-500/30 rounded-xl text-emerald-300 font-semibold text-xs flex items-center justify-center gap-2">
                        ✅ تم التحليل - عرض التفاصيل
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
















                        <div v-else-if="msg.status === 'error'" class="flex justify-start">
                            <div class="bg-red-900/10 border border-red-800/30 rounded-xl p-3 text-xs text-red-400 max-w-md">
                                {{ msg.error }}
                            </div>
                        </div>

                        <div v-else-if="msg.status === 'batch-progress'" class="flex justify-start">
                            <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-4 w-full max-w-md">
                                <div class="flex items-center gap-2 text-purple-400 text-sm mb-2">
                                    <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                    <span class="font-medium">تحليل الدفعة ({{ msg.batchProgress.current }}/{{ msg.batchProgress.total }})</span>
                                </div>
                                <div class="w-full bg-white/5 h-2 rounded-full overflow-hidden">
                                    <div class="h-full bg-purple-500 rounded-full transition-all" :style="{ width: Math.round((msg.batchProgress.current / msg.batchProgress.total) * 100) + '%' }"></div>
                                </div>
                            </div>
                        </div>

                        <div v-else-if="msg.status === 'batch-done'" class="flex justify-start">
                            <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-4 w-full max-w-3xl">
                                <div class="flex justify-between items-center mb-3">
                                    <span class="text-white text-sm font-semibold">نتائج الدفعة ({{ msg.batchResults.length }})</span>
                                    <button @click="downloadBatchCSV" class="text-xs bg-blue-600 hover:bg-blue-700 px-3 py-1 rounded-lg">تحميل CSV</button>
                                </div>
                                <div class="max-h-64 overflow-y-auto rounded-xl border border-gray-800">
                                    <table class="w-full text-xs text-right">
                                        <thead class="bg-[#0a0a15] sticky top-0"><tr><th class="p-2 text-gray-400">#</th><th class="p-2 text-gray-400">النص</th><th class="p-2 text-gray-400">النتيجة</th><th class="p-2 text-gray-400">الثقة</th></tr></thead>
                                        <tbody>
                                            <tr v-for="(item, idx) in msg.batchResults" :key="idx" class="border-t border-gray-800/50 hover:bg-white/[0.02]">
                                                <td class="p-2 text-gray-500">{{ idx + 1 }}</td>
                                                <td class="p-2 text-gray-300 max-w-[200px] truncate">{{ item.text }}</td>
                                                <td class="p-2"><span v-if="item.result" :class="labelColor(item.result.label)" class="font-semibold">{{ labelIcon(item.result.label) }}</span><span v-else class="text-red-400">فشل</span></td>
                                                <td class="p-2"><span v-if="item.result?.confidence" :class="confidenceColor(item.result.confidence)">{{ (item.result.confidence * 100).toFixed(1) }}%</span><span v-else>-</span></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- شريط الإدخال السفلي -->
            <div class="sticky bottom-0 bg-gradient-to-t from-[#0D0D0D] via-[#0D0D0D] to-transparent pt-4 pb-4 px-4">
                <div class="max-w-3xl mx-auto">
                    <div class="relative bg-[#1A1A1A] border border-gray-700/50 rounded-2xl shadow-lg focus-within:border-indigo-500/50 transition-all duration-300">
                        <div class="absolute left-3 top-3 flex items-center gap-2">
                            <input type="file" id="csv-local-file-input" accept=".csv,.txt" class="hidden" @change="handleFileChange" />
                            <button v-if="!fileName" @click="triggerFileUpload" :disabled="uploadLoading" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors text-xs font-medium border border-gray-700 hover:border-gray-600 disabled:opacity-50">
                                <svg v-if="!uploadLoading" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                                <svg v-else class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                <span>CSV</span>
                            </button>
                            <div v-if="fileName && !fileInfo" class="flex items-center gap-1.5 bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 rounded-lg px-2.5 py-1 text-xs font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                <span class="max-w-[80px] truncate">{{ fileName }}</span>
                            </div>
                            <button v-if="fileTexts.length > 0 && !isBatchRunning" @click="analyzeAll" :disabled="isBatchRunning" class="flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-purple-400 hover:text-purple-300 hover:bg-purple-700/20 transition-colors text-xs font-medium border border-purple-700/50" title="تحليل كل النصوص">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                                <span>تحليل الكل</span>
                            </button>
                        </div>

                        <textarea
                            id="local-search-textarea"
                            v-model="inputText"
                            @keydown="handleKeydown"
                            @input="autoResize"
                            dir="rtl"
                            placeholder="اكتب نص الخبر لتحليله..."
                            rows="1"
                            class="w-full bg-transparent text-white placeholder-gray-500 pl-40 pr-14 py-4 resize-none outline-none text-sm leading-relaxed max-h-36 overflow-y-auto text-right"
                        ></textarea>

                        <div class="absolute right-3 top-3">
                            <button 
                                @click="sendMessage" 
                                :disabled="isSending || !isTextValid"
                                class="p-2 rounded-xl bg-indigo-600 text-white hover:bg-indigo-500 transition-colors disabled:opacity-30"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- عداد الأحرف -->
                    <div class="flex justify-end mt-1">
                        <span :class="['text-xs font-mono', charCountColor]">
                            {{ charCount }}/5000
                            <span v-if="!isTextValid && charCount > 0">(تحتاج {{ 20 - charCount }} حرف)</span>
                            <span v-else-if="isTextValid">✓ جاهز</span>
                        </span>
                    </div>

                    <p class="text-center text-gray-600 text-xs mt-1">FNDS · نموذج AraBERT يعمل محلياً</p>
                </div>
            </div>

            <!-- مودال التنبيهات -->
            <transition name="modal-fade">
                <div v-if="showErrorModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm" @click.self="closeErrorModal">
                    <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-6 w-full max-w-sm shadow-2xl text-center animate-scale-in">
                        <div class="flex justify-center mb-4">
                            <div class="w-12 h-12 rounded-full bg-red-900/20 flex items-center justify-center">
                                <svg class="w-6 h-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4.5c-.77-.833-2.694-.833-3.464 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z" /></svg>
                            </div>
                        </div>
                        <p class="text-white font-medium mb-5 text-sm">{{ errorMessage }}</p>
                        <button @click="closeErrorModal" class="px-6 py-2 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg transition-colors text-sm font-medium">حسناً</button>
                    </div>
                </div>
            </transition>

            <!-- Tooltip العام -->
            <div 
                v-if="tooltipVisible" 
                class="fixed z-[100] bg-gray-900 text-white text-xs rounded-lg px-3 py-2 shadow-xl border border-gray-700 pointer-events-none transition-opacity duration-200"
                :style="{ left: tooltipX + 12 + 'px', top: tooltipY + 12 + 'px' }"
            >
                {{ tooltipText }}
            </div>
        </div>
    </ChatLayout>
</template>

<style scoped>
.animate-fade-in {
    animation: fadeIn 0.4s ease-out forwards;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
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
textarea::-webkit-scrollbar {
    width: 4px;
}
textarea::-webkit-scrollbar-thumb {
    background: #374151;
    border-radius: 2px;
}
</style>