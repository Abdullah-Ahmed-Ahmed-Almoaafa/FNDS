<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import ActionMessage from '@/Components/ActionMessage.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    user: Object,
});

const form = useForm({
    _method: 'PUT',
    name: props.user.name,
    email: props.user.email,
    photo: null,
});

const verificationLinkSent = ref(false);
const photoPreview = ref(null);
const photoInput = ref(null);

const updateProfileInformation = () => {
    if (photoInput.value) {
        form.photo = photoInput.value.files[0];
    }

    form.post(route('user-profile-information.update'), {
        errorBag: 'updateProfileInformation',
        preserveScroll: true,
        onSuccess: () => clearPhotoFileInput(),
    });
};

const sendEmailVerification = () => {
    verificationLinkSent.value = true;
};

const selectNewPhoto = () => {
    photoInput.value.click();
};

const updatePhotoPreview = () => {
    const photo = photoInput.value.files[0];
    if (! photo) return;
    const reader = new FileReader();
    reader.onload = (e) => {
        photoPreview.value = e.target.result;
    };
    reader.readAsDataURL(photo);
};

const deletePhoto = () => {
    router.delete(route('current-user-photo.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            photoPreview.value = null;
            clearPhotoFileInput();
        },
    });
};

const clearPhotoFileInput = () => {
    if (photoInput.value?.value) {
        photoInput.value.value = '';
    }
};
</script>

<template>
    <FormSection @submitted="updateProfileInformation">
<template #title>
            <span class="text-white">معلومات الملف الشخصي</span>
        </template>
                
                <template #description>تحديث اسم حسابك وبريدك الإلكتروني.</template>

        <template #form>
            <!-- الصورة -->
            <div v-if="$page.props.jetstream.managesProfilePhotos" class="col-span-6 sm:col-span-4">
                <div v-show="!photoPreview">
                    <img :src="user.profile_photo_url" :alt="user.name" class="rounded-full h-20 w-20 object-cover">
                </div>
                <div v-show="photoPreview" class="block rounded-full w-20 h-20 bg-cover bg-no-repeat bg-center" :style="'background-image: url(\'' + photoPreview + '\');'" />
                <PrimaryButton type="button" class="mt-2 me-2 bg-[#4F46E5] hover:bg-indigo-500" @click.prevent="selectNewPhoto">صورة جديدة</PrimaryButton>
                <SecondaryButton v-if="user.profile_photo_path" type="button" class="mt-2 bg-gray-800 text-gray-300 hover:bg-gray-700 hover:text-white" @click.prevent="deletePhoto">حذف الصورة</SecondaryButton>
                <input ref="photoInput" type="file" class="hidden" accept="image/*" @change="updatePhotoPreview">
                <InputError :message="form.errors.photo" class="mt-2" />
            </div>

            <!-- الاسم -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="name" value="الاسم" class="text-black" />
                <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500 focus:border-[#4F46E5] focus:ring-[#4F46E5]" autocomplete="name" />
                <InputError :message="form.errors.name" class="mt-2" />
            </div>

            <!-- البريد -->
            <div class="col-span-6 sm:col-span-4">
                <InputLabel for="email" value="البريد الإلكتروني" class="text-black" />
                <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500 focus:border-[#4F46E5] focus:ring-[#4F46E5]" autocomplete="username" />
                <InputError :message="form.errors.email" class="mt-2" />
                <div v-if="$page.props.jetstream.hasEmailVerification && user.email_verified_at === null">
                    <p class="text-sm mt-2 text-gray-400">
                        بريدك الإلكتروني غير مؤكد.
                        <Link :href="route('verification.send')" method="post" as="button" class="underline text-sm text-[#4F46E5] hover:text-indigo-400" @click.prevent="sendEmailVerification">انقر هنا لإعادة إرسال بريد التأكيد.</Link>
                    </p>
                    <div v-if="verificationLinkSent" class="mt-2 font-medium text-sm text-green-400">تم إرسال رابط تأكيد جديد إلى بريدك الإلكتروني.</div>
                </div>
            </div>
        </template>

        <template #actions>
            <ActionMessage :on="form.recentlySuccessful" class="me-3 text-green-400">تم الحفظ.</ActionMessage>
            <PrimaryButton class="bg-[#4F46E5] hover:bg-indigo-500" :class="{ 'opacity-25': form.processing }" :disabled="form.processing">حفظ</PrimaryButton>
        </template>
    </FormSection>
</template>