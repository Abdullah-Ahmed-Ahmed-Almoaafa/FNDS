<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('user-password.update'), {
        errorBag: 'updatePassword',
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) { form.reset('password', 'password_confirmation'); passwordInput.value.focus(); }
            if (form.errors.current_password) { form.reset('current_password'); currentPasswordInput.value.focus(); }
        },
    });
};
</script>

<template>
    <FormSection @submitted="updatePassword">
        <template #title>
        <span class="text-white">
        تحديث كلمة المرور
        </span>
        </template>
        <template #description>تأكد من استخدام كلمة مرور طويلة ومعقدة لضمان أمان حسابك.</template>

        <template #form>
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="current_password" value="كلمة المرور الحالية" كلمة المرور الحالية
 />
                <TextInput id="current_password" ref="currentPasswordInput" v-model="form.current_password" type="password" class="mt-1 block w-full bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500 focus:border-[#4F46E5] focus:ring-[#4F46E5]" autocomplete="current-password" />
                <InputError :message="form.errors.current_password" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="password" value="كلمة المرور الجديدة" كلمة المرور الحالية
 />
                <TextInput id="password" ref="passwordInput" v-model="form.password" type="password" class="mt-1 block w-full bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500 focus:border-[#4F46E5] focus:ring-[#4F46E5]" autocomplete="new-password" />
                <InputError :message="form.errors.password" class="mt-2" />
            </div>
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="password_confirmation" value="تأكيد كلمة المرور" كلمة المرور الحالية
 />
                <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" class="mt-1 block w-full bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500 focus:border-[#4F46E5] focus:ring-[#4F46E5]" autocomplete="new-password" />
                <InputError :message="form.errors.password_confirmation" class="mt-2" />
            </div>
        </template>

        <template #actions>
            <ActionMessage :on="form.recentlySuccessful" class="me-3 text-green-400">تم الحفظ.</ActionMessage>
            <PrimaryButton class="bg-[#4F46E5] hover:bg-indigo-500" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">حفظ</PrimaryButton>
        </template>
    </FormSection>
</template>