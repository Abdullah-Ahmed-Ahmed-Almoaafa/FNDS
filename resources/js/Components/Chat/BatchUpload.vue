<script setup>
import { ref } from 'vue';
import axios from 'axios';

const emit = defineEmits(['close']);

const isUploading = ref(false);
const batchStatus = ref(null);
const selectedFile = ref(null);
const error = ref(null);
const progressPercent = ref(0);

// دالة رفع الملف
const handleFileUpload = async (event) => {
    const file = event.target.files[0];
    if (!file) return;

    // التحقق من الامتداد
    if (!file.name.endsWith('.csv')) {
        error.value = 'يرجى اختيار ملف CSV فقط';
        return;
    }

    selectedFile.value = file;
    error.value = null;
    isUploading.value = true;

    const formData = new FormData();
    formData.append('csv_file', file);

    try {
        const response = await axios.post(route('batch.upload'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });

        // بدء مراقبة حالة الدُفعة
        startPolling(response.data.batch_id);
    } catch (e) {
        error.value = e.response?.data?.message || 'فشل رفع الملف';
        isUploading.value = false;
    }
};

// مراقبة تقدم الدُفعة
const startPolling = (batchId) => {
    const interval = setInterval(async () => {
        try {
            const response = await axios.get(route('batch.status', batchId));
            batchStatus.value = response.data;

            // حساب النسبة المئوية
            if (response.data.total_rows > 0) {
                progressPercent.value = Math.round(
                    (response.data.processed_rows / response.data.total_rows) * 100
                );
            }

            // توقف عند الاكتمال أو الفشل
            if (['completed', 'failed'].includes(response.data.status)) {
                clearInterval(interval);
                isUploading.value = false;
            }
        } catch (e) {
            clearInterval(interval);
            error.value = 'فشل مراقبة حالة التحليل';
            isUploading.value = false;
        }
    }, 2000); // كل ثانيتين
};

// إعادة تعيين
const reset = () => {
    selectedFile.value = null;
    batchStatus.value = null;
    error.value = null;
    isUploading.value = false;
    progressPercent.value = 0;
};
</script>

<template>
    <div class="p-6 border border-gray-800 rounded-xl bg-[#1A1A1A]">
        <!-- العنوان -->
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-white">تحليل دفعة (CSV)</h3>
            <button @click="reset(); emit('close')" class="text-gray-500 hover:text-gray-300">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- مرحلة رفع الملف -->
        <div v-if="!isUploading && !batchStatus" class="space-y-4">
            <label class="block w-full cursor-pointer">
                <div class="border-2 border-dashed border-gray-700 rounded-lg p-8 text-center hover:border-[#4F46E5] transition-colors">
                    <svg class="w-10 h-10 text-gray-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <p class="text-gray-400">اسحب وأفلت ملف CSV هنا</p>
                    <p class="text-gray-600 text-sm mt-1">أو انقر للاختيار</p>
                    <p class="text-gray-700 text-xs mt-2">يجب أن يحتوي الملف على عمود `content`</p>
                </div>
                <input type="file" accept=".csv" class="hidden" @change="handleFileUpload" />
            </label>

            <div v-if="error" class="bg-red-900/20 text-red-400 p-3 rounded-lg text-sm">
                {{ error }}
            </div>
        </div>

        <!-- مرحلة التحميل -->
        <div v-if="isUploading" class="space-y-4">
            <div class="flex items-center gap-3">
                <svg class="animate-spin h-5 w-5 text-[#4F46E5]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span class="text-gray-300">{{ selectedFile?.name }}</span>
            </div>

            <!-- شريط التقدم -->
            <div class="w-full bg-gray-800 rounded-full h-2">
                <div
                    class="bg-[#4F46E5] h-2 rounded-full transition-all duration-500"
                    :style="{ width: progressPercent + '%' }"
                ></div>
            </div>

            <div class="flex justify-between text-sm text-gray-500">
                <span>{{ progressPercent }}%</span>
                <span v-if="batchStatus">
                    {{ batchStatus.processed_rows }} / {{ batchStatus.total_rows }}
                </span>
            </div>

            <div v-if="error" class="bg-red-900/20 text-red-400 p-3 rounded-lg text-sm">
                {{ error }}
            </div>
        </div>

        <!-- مرحلة الاكتمال -->
        <div v-if="batchStatus?.status === 'completed'" class="space-y-4">
            <div class="flex items-center gap-2 text-green-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="font-semibold">تم التحليل بنجاح!</span>
            </div>

            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="bg-[#0D0D0D] p-3 rounded-lg">
                    <p class="text-2xl font-bold text-white">{{ batchStatus.total_rows }}</p>
                    <p class="text-xs text-gray-500">إجمالي</p>
                </div>
                <div class="bg-[#0D0D0D] p-3 rounded-lg">
                    <p class="text-2xl font-bold text-green-400">{{ batchStatus.success_rows }}</p>
                    <p class="text-xs text-gray-500">ناجح</p>
                </div>
                <div class="bg-[#0D0D0D] p-3 rounded-lg">
                    <p class="text-2xl font-bold text-red-400">{{ batchStatus.failed_rows }}</p>
                    <p class="text-xs text-gray-500">فاشل</p>
                </div>
            </div>

            <a
                v-if="batchStatus.results_summary?.chat_url"
                :href="batchStatus.results_summary.chat_url"
                class="block w-full text-center bg-[#4F46E5] hover:bg-indigo-500 text-white py-3 rounded-lg transition-colors font-medium"
            >
                عرض النتائج التفصيلية
            </a>

            <button
                @click="reset"
                class="block w-full text-center bg-gray-800 hover:bg-gray-700 text-gray-300 py-3 rounded-lg transition-colors"
            >
                تحليل ملف آخر
            </button>
        </div>

        <!-- مرحلة الفشل -->
        <div v-if="batchStatus?.status === 'failed'" class="space-y-4">
            <div class="flex items-center gap-2 text-red-400">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="font-semibold">فشل التحليل</span>
            </div>
            <button
                @click="reset"
                class="block w-full text-center bg-gray-800 hover:bg-gray-700 text-gray-300 py-3 rounded-lg transition-colors"
            >
                حاول مرة أخرى
            </button>
        </div>
    </div>
</template>