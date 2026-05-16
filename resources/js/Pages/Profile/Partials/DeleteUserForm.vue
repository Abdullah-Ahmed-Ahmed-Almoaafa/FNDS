<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionSection from '@/Components/ActionSection.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import InputError from '@/Components/InputError.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({ password: '' });

const confirmUserDeletion = () => { confirmingUserDeletion.value = true; setTimeout(() => passwordInput.value.focus(), 250); };
const deleteUser = () => { form.delete(route('current-user.destroy'), { preserveScroll: true, onSuccess: () => closeModal(), onError: () => passwordInput.value.focus(), onFinish: () => form.reset() }); };
const closeModal = () => { confirmingUserDeletion.value = false; form.reset(); };
</script>

<template>
    <ActionSection>
        <template #title>
        <span class="text-white">
        حذف الحساب
        </span>
        </template>
        <template #description>حذف حسابك نهائياً.</template>
        <template #content>
            <div class="max-w-xl text-sm text-black">بمجرد حذف حسابك، سيتم حذف جميع موارده وبياناته بشكل دائم. قبل حذف حسابك، يرجى تنزيل أي بيانات أو معلومات ترغب في الاحتفاظ بها.</div>
            <div class="mt-5"><DangerButton @click="confirmUserDeletion" class="bg-red-600 hover:bg-red-500">حذف الحساب</DangerButton></div>

            <DialogModal :show="confirmingUserDeletion" @close="closeModal">
                <template #title>حذف الحساب</template>
                <template #content>
                    <p class="text-gray-400">هل أنت متأكد أنك تريد حذف حسابك؟ يرجى إدخال كلمة المرور الخاصة بك لتأكيد رغبتك في حذف حسابك بشكل دائم.</p>
                    <div class="mt-4">
                        <TextInput ref="passwordInput" v-model="form.password" type="password" class="mt-1 block w-3/4 bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500" placeholder="كلمة المرور" @keyup.enter="deleteUser" />
                        <InputError :message="form.errors.password" class="mt-2" />
                    </div>
                </template>
                <template #footer>
                    <SecondaryButton @click="closeModal" class="bg-gray-800 text-gray-300 hover:bg-gray-700">إلغاء</SecondaryButton>
                    <DangerButton class="ms-3 bg-red-600 hover:bg-red-500" :class="{ 'opacity-25': form.processing }" :disabled="form.processing" @click="deleteUser">حذف الحساب</DangerButton>
                </template>
            </DialogModal>
        </template>
    </ActionSection>
</template>