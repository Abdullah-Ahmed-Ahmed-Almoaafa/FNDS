<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    status: String,
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="نسيت كلمة المرور" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <!-- رابط العودة إلى تسجيل الدخول -->
        <div class="mb-4 text-start">
            <Link :href="route('login')" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-white transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
                العودة إلى تسجيل الدخول
            </Link>
        </div>

        <div class="mb-4 text-sm text-gray-400">
            نسيت كلمة المرور؟ لا مشكلة. فقط أخبرنا بعنوان بريدك الإلكتروني وسنرسل لك رابط إعادة تعيين كلمة المرور لتتمكن من اختيار كلمة مرور جديدة.
        </div>

        <div v-if="status" class="mb-4 font-medium text-sm text-green-400">
            {{ status }}
        </div>

        <form @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="البريد الإلكتروني" class="text-gray-300" />
                <TextInput
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="mt-1 block w-full bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500 focus:border-[#4F46E5] focus:ring-[#4F46E5]"
                    required
                    autofocus
                    autocomplete="username"
                />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="flex items-center justify-end mt-4">
                <PrimaryButton
                    class="bg-[#4F46E5] hover:bg-indigo-500 focus:bg-indigo-500 active:bg-indigo-600"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    إرسال رابط إعادة التعيين
                </PrimaryButton>
            </div>
        </form>
    </AuthenticationCard>
</template>