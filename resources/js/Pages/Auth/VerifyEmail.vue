<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    status: String,
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <Head title="تأكيد البريد الإلكتروني" />

    <AuthenticationCard>
        <template #logo>
            <AuthenticationCardLogo />
        </template>

        <div class="mb-4 text-sm text-gray-400">
            قبل المتابعة، هل يمكنك تأكيد بريدك الإلكتروني بالضغط على الرابط الذي أرسلناه لك للتو؟ إذا لم تستلم البريد الإلكتروني، سنرسل لك واحدًا آخر بكل سرور.
        </div>

        <div v-if="verificationLinkSent" class="mb-4 font-medium text-sm text-green-400">
            تم إرسال رابط تأكيد جديد إلى عنوان البريد الإلكتروني الذي قدمته في إعدادات ملفك الشخصي.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between">
                <PrimaryButton
                    class="bg-[#4F46E5] hover:bg-indigo-500 focus:bg-indigo-500 active:bg-indigo-600"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    إعادة إرسال بريد التأكيد
                </PrimaryButton>

                <div>
                    <Link
                        :href="route('profile.show')"
                        class="text-sm text-[#4F46E5] hover:underline"
                    >
                        تعديل الملف الشخصي
                    </Link>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="ms-2 text-sm text-[#4F46E5] hover:underline"
                    >
                        تسجيل الخروج
                    </Link>
                </div>
            </div>
        </form>
    </AuthenticationCard>
</template>