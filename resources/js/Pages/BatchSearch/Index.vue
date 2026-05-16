<script setup>
import { ref, computed, nextTick } from 'vue';
import ChatLayout from '@/Layouts/ChatLayout.vue';
import axios from 'axios';
import { Link } from '@inertiajs/vue3';

const searchText = ref('');
const isUploadingFile = ref(false);
const isSearching = ref(false);
const uploadedFile = ref(null);

const searchHistory = ref([]);

// حالة مودال التنبيهات
const showErrorModal = ref(false);
const errorMessage = ref('');
let errorTimeout = null;

const isProcessing = computed(() => isUploadingFile.value || isSearching.value);

const triggerFileInput = () => {
    if (isUploadingFile.value) return;
    document.getElementById('csv-file-input').click();
};

const handleFileChange = async (e) => {
    const file = e.target.files[0];
    if (!file) return;

    isUploadingFile.value = true;

    const formData = new FormData();
    formData.append('csv_file', file);

    try {
        const res = await axios.post(route('batch.upload'), formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        uploadedFile.value = { path: res.data.file_path, name: res.data.file_name };
    } catch (err) {
        showCustomError('فشل رفع الملف، حاول مرة أخرى');
    } finally {
        isUploadingFile.value = false;
        e.target.value = '';
    }
};

const removeFile = () => {
    uploadedFile.value = null;
};

const showCustomError = (message) => {
    errorMessage.value = message;
    showErrorModal.value = true;
    clearTimeout(errorTimeout);
    errorTimeout = setTimeout(() => {
        showErrorModal.value = false;
    }, 4000);
};

const closeErrorModal = () => {
    showErrorModal.value = false;
    clearTimeout(errorTimeout);
};

const handleSearch = async () => {
    if (!uploadedFile.value) {
        showCustomError('يرجى إرفاق ملف CSV أولاً قبل البحث');
        return;
    }
    if (!searchText.value.trim() || isSearching.value) return;

    isSearching.value = true;

    const currentSearchText = searchText.value;
    searchText.value = '';
    resetTextareaHeight();

    const newSearchItem = {
        id: Date.now(),
        searchedText: currentSearchText,
        status: 'searching',
        matchInfo: null,
        error: null
    };
    searchHistory.value.push(newSearchItem);

    try {
        const res = await axios.post(route('batch.process'), {
            file_path: uploadedFile.value.path,
            search_text: currentSearchText,
        });

        if (res.data.status === 'no_match') {
            newSearchItem.status = 'no_match';
        } else if (res.data.status === 'found_locally') {
            newSearchItem.matchInfo = {
                matched_content: res.data.matched_content,
                similarity: res.data.similarity
            };
            newSearchItem.status = 'found_locally';
        }
    } catch (err) {
        newSearchItem.status = 'failed';
        const serverError = err.response?.data?.message || 'فشل البحث، حاول مرة أخرى';
        showCustomError(serverError);
    } finally {
        isSearching.value = false;
        scrollToBottom();
    }
};

const handleKeydown = (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        handleSearch();
    }
};

const autoResize = (event) => {
    const textarea = event.target;
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
};

const resetTextareaHeight = () => {
    const textarea = document.getElementById('search-textarea');
    if (textarea) {
        textarea.style.height = 'auto';
    }
};

const scrollToBottom = () => {
    nextTick(() => {
        const container = document.getElementById('results-container');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    });
};
</script>

<template>
    <ChatLayout>
        <div class="flex flex-col h-full bg-[#0D0D0D] text-white">
            
            <!-- هيدر مع رابط العودة -->
            <header class="h-14 flex items-center justify-between px-6 border-b border-gray-800 bg-[#0D0D0D] shrink-0">
                <Link :href="route('home')" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-white transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                    &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;العودة إلى الرئيسية
                </Link>
                <div></div>
            </header>
            
            <div id="results-container" class="flex-1 overflow-y-auto px-4 pb-4">
                <div class="max-w-3xl mx-auto pt-10 space-y-8">
                    
                    <div v-if="searchHistory.length === 0" class="text-center mb-12 transition-all duration-500">
                        <h1 class="text-3xl font-bold mb-2 bg-gradient-to-l from-indigo-400 to-purple-500 bg-clip-text text-transparent">التحليل الدفعي</h1>
                        <p class="text-gray-500 text-sm">ارفع ملف CSV وابحث عن أي خبر بداخله لتحليله فوراً. أي ملف CSV مقبول طالما يحتوي على عمود نصي.</p>
                    </div>

                    <div v-for="item in searchHistory" :key="item.id" class="animate-fade-in space-y-4">
                        
                        <div class="flex justify-end">
                            <div class="bg-indigo-600/20 text-indigo-200 border border-indigo-500/30 rounded-xl px-4 py-2 max-w-md text-sm">
                                {{ item.searchedText }}
                            </div>
                        </div>

                        <div v-if="item.status === 'searching'" class="flex justify-start">
                            <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-4 max-w-md">
                                <div class="flex items-center gap-3 text-blue-400">
                                    <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                    <span class="font-medium text-xs">جارٍ البحث محلياً في الملف...</span>
                                </div>
                            </div>
                        </div>

                        <div v-if="item.status === 'no_match'" class="flex justify-start">
                            <div class="bg-yellow-900/10 border border-yellow-800/50 rounded-2xl p-4 text-center">
                                <p class="text-yellow-400 font-semibold text-sm">لم يتم العثور على خبر مشابه. جرب كلمات بحث مختلفة.</p>
                            </div>
                        </div>

                        <div v-if="item.matchInfo && item.status === 'found_locally'" class="flex justify-start">
                            <div class="bg-[#1A1A1A] border border-gray-800 rounded-2xl p-4 w-full max-w-md">
                                <div class="flex items-center gap-2 text-green-400 mb-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    <span class="font-semibold text-xs">تم العثور على تطابق ({{ item.matchInfo.similarity }}%)</span>
                                </div>
                                <div class="bg-[#0D0D0D] p-3 rounded-xl border border-gray-800/50">
                                    <p class="text-gray-300 text-xs leading-relaxed">{{ item.matchInfo.matched_content }}</p>
                                </div>
                            </div>
                        </div>

                        <div v-if="item.error" class="flex justify-start">
                            <div class="bg-red-900/10 border border-red-800/30 rounded-xl p-3 text-xs text-red-400">
                                {{ item.error }}
                            </div>
                        </div>
                        
                    </div>
                </div>
            </div>

            <!-- شريط الإدخال السفلي -->
            <div class="sticky bottom-0 bg-gradient-to-t from-[#0D0D0D] via-[#0D0D0D] to-transparent pt-4 pb-4 px-4">
                <div class="max-w-3xl mx-auto">
                    <div class="relative bg-[#1A1A1A] border border-gray-700/50 rounded-2xl shadow-lg focus-within:border-indigo-500/50 transition-all duration-300">
                        
                        <div class="absolute left-3 bottom-[18px] flex items-center gap-2">
                            <input type="file" id="csv-file-input" accept=".csv" class="hidden" @change="handleFileChange" />
                            
                            <button v-if="!uploadedFile" @click="triggerFileInput" :disabled="isUploadingFile" class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-gray-400 hover:text-white hover:bg-gray-700 transition-colors text-xs font-medium border border-gray-700 hover:border-gray-600 disabled:opacity-50">
                                <svg v-if="!isUploadingFile" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                                <svg v-else class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                <span>CSV</span>
                            </button>

                            <div v-if="uploadedFile" class="flex items-center gap-1.5 bg-indigo-600/20 text-indigo-300 border border-indigo-500/30 rounded-lg px-2.5 py-1 text-xs font-medium">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                <span class="max-w-[80px] truncate">{{ uploadedFile.name }}</span>
                                <button @click="removeFile" class="ml-1 text-indigo-400 hover:text-white">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                </button>
                            </div>
                        </div>

                        <textarea
                            id="search-textarea"
                            v-model="searchText"
                            @keydown="handleKeydown"
                            @input="autoResize"
                            dir="rtl"
                            placeholder="اكتب الخبر للبحث عنه في الملف..."
                            rows="1"
                            class="w-full bg-transparent text-white placeholder-gray-500 pl-32 pr-14 py-4 resize-none outline-none text-sm leading-relaxed max-h-36 overflow-y-auto text-right"
                        ></textarea>

                        <div class="absolute right-3 bottom-[18px]">
                            <button 
                                @click="handleSearch" 
                                :disabled="isProcessing"
                                class="p-2 rounded-xl bg-indigo-600 text-white hover:bg-indigo-500 transition-colors disabled:opacity-30 disabled:hover:bg-indigo-600"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 10.5L12 3m0 0l7.5 7.5M12 3v18" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <p class="text-center text-gray-600 text-xs mt-2">FNDS يعتمد على انتشار الخبر في المصادر الموثوقة، ولا يقرر الحقيقة المطلقة</p>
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
                        <p class="text-white font-medium mb-5 text-sm leading-relaxed">{{ errorMessage }}</p>
                        <button @click="closeErrorModal" class="px-6 py-2 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg transition-colors text-sm font-medium">
                            حسناً
                        </button>
                    </div>
                </div>
            </transition>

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