<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionSection from '@/Components/ActionSection.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({ sessions: Array });
const confirmingLogout = ref(false);
const passwordInput = ref(null);
const form = useForm({ password: '' });

const confirmLogout = () => { confirmingLogout.value = true; setTimeout(() => passwordInput.value.focus(), 250); };
const logoutOtherBrowserSessions = () => { form.delete(route('other-browser-sessions.destroy'), { preserveScroll: true, onSuccess: () => closeModal(), onError: () => passwordInput.value.focus(), onFinish: () => form.reset() }); };
const closeModal = () => { confirmingLogout.value = false; form.reset(); };
</script>

<template>
    <ActionSection>
        <template #title>
        <span class="text-white">
        جلسات المتصفح
        </span>
        </template>
        <template #description>إدارة جلساتك النشطة على المتصفحات والأجهزة الأخرى.</template>
        <template #content>
            <div class="max-w-xl text-sm text-black">إذا لزم الأمر، يمكنك تسجيل الخروج من جميع جلسات المتصفح الأخرى عبر جميع أجهزتك. بعض جلساتك الأخيرة مذكورة أدناه؛ ومع ذلك، قد لا تكون هذه القائمة شاملة. إذا شعرت أن حسابك قد تم اختراقه، فيجب عليك أيضًا تحديث كلمة المرور الخاصة بك.</div>
            <div v-if="sessions.length > 0" class="mt-5 space-y-6">
                <div v-for="(session, i) in sessions" :key="i" class="flex items-center">
                    <div>
                        <svg v-if="session.agent.is_desktop" class="w-8 h-8 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                        <svg v-else class="w-8 h-8 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                    </div>
                    <div class="flex-1 md:flex md:justify-between ms-4">
                        <div>
                            <div class="text-sm text-gray-200">{{ session.agent.platform || 'غير معروف' }} - {{ session.agent.browser || 'غير معروف' }}</div>
                            <div class="text-xs text-gray-500">{{ session.ip_address }}، <span v-if="session.is_current_device" class="text-green-400 font-semibold">هذا الجهاز</span><span v-else>آخر نشاط {{ session.last_active }}</span></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex items-center mt-5">
                <PrimaryButton @click="confirmLogout" class="bg-[#4F46E5] hover:bg-indigo-500">تسجيل الخروج من الجلسات الأخرى</PrimaryButton>
                <ActionMessage :on="form.recentlySuccessful" class="ms-3 text-green-400">تم.</ActionMessage>
            </div>
            <DialogModal :show="confirmingLogout" @close="closeModal">
                <template #title>تسجيل الخروج من الجلسات الأخرى</template>
                <template #content>
                    <p class="text-gray-400">يرجى إدخال كلمة المرور الخاصة بك لتأكيد رغبتك في تسجيل الخروج من جلسات المتصفح الأخرى عبر جميع أجهزتك.</p>
                    <div class="mt-4"><TextInput ref="passwordInput" v-model="form.password" type="password" class="mt-1 block w-3/4 bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500" placeholder="كلمة المرور" @keyup.enter="logoutOtherBrowserSessions" /><InputError :message="form.errors.password" class="mt-2" /></div>
                </template>
                <template #footer>
                    <SecondaryButton @click="closeModal" class="bg-gray-800 text-gray-300 hover:bg-gray-700">إلغاء</SecondaryButton>
                    <PrimaryButton class="ms-3 bg-[#4F46E5] hover:bg-indigo-500" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="logoutOtherBrowserSessions">تسجيل الخروج من الجلسات الأخرى</PrimaryButton>
                </template>
            </DialogModal>
        </template>
    </ActionSection>
</template>