<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ActionSection from '@/Components/ActionSection.vue';
import ConfirmationModal from '@/Components/ConfirmationModal.vue';
import DangerButton from '@/Components/DangerButton.vue';
import DialogModal from '@/Components/DialogModal.vue';
import FormSection from '@/Components/FormSection.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import SectionBorder from '@/Components/SectionBorder.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    tokens: Array,
    availablePermissions: Array,
    defaultPermissions: Array,
});

const createApiTokenForm = useForm({
    name: '',
    permissions: props.defaultPermissions,
});

const updateApiTokenForm = useForm({
    permissions: [],
});

const deleteApiTokenForm = useForm({});

const displayingToken = ref(false);
const managingPermissionsFor = ref(null);
const apiTokenBeingDeleted = ref(null);

const createApiToken = () => {
    createApiTokenForm.post(route('api-tokens.store'), {
        preserveScroll: true,
        onSuccess: () => {
            displayingToken.value = true;
            createApiTokenForm.reset();
        },
    });
};

const manageApiTokenPermissions = (token) => {
    updateApiTokenForm.permissions = token.abilities;
    managingPermissionsFor.value = token;
};

const updateApiToken = () => {
    updateApiTokenForm.put(route('api-tokens.update', managingPermissionsFor.value), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (managingPermissionsFor.value = null),
    });
};

const confirmApiTokenDeletion = (token) => {
    apiTokenBeingDeleted.value = token;
};

const deleteApiToken = () => {
    deleteApiTokenForm.delete(route('api-tokens.destroy', apiTokenBeingDeleted.value), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (apiTokenBeingDeleted.value = null),
    });
};
</script>

<template>
    <div>
        <!-- إنشاء رمز API جديد -->
        <FormSection @submitted="createApiToken">
            <template #title>إنشاء رمز API</template>
            <template #description>تسمح رموز API لخدمات الطرف الثالث بالمصادقة مع تطبيقنا نيابة عنك.</template>

            <template #form>
                <div class="col-span-6 sm:col-span-4">
                    <InputLabel for="name" value="الاسم" class="text-gray-300" />
                    <TextInput
                        id="name"
                        v-model="createApiTokenForm.name"
                        type="text"
                        class="mt-1 block w-full bg-[#0D0D0D] border-gray-700 text-white placeholder-gray-500 focus:border-[#4F46E5] focus:ring-[#4F46E5]"
                        autofocus
                    />
                    <InputError :message="createApiTokenForm.errors.name" class="mt-2" />
                </div>

                <div v-if="availablePermissions.length > 0" class="col-span-6">
                    <InputLabel for="permissions" value="الصلاحيات" class="text-gray-300" />
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                        <div v-for="permission in availablePermissions" :key="permission">
                            <label class="flex items-center text-gray-300">
                                <input
                                    :value="permission"
                                    v-model="createApiTokenForm.permissions"
                                    type="checkbox"
                                    class="rounded bg-[#0D0D0D] border-gray-700 text-[#4F46E5] shadow-sm focus:ring-[#4F46E5]"
                                />
                                <span class="ms-2 text-sm">{{ permission }}</span>
                            </label>
                        </div>
                    </div>
                </div>
            </template>

            <template #actions>
                <PrimaryButton class="bg-[#4F46E5] hover:bg-indigo-500" :class="{ 'opacity-25': createApiTokenForm.processing }" :disabled="createApiTokenForm.processing">
                    إنشاء
                </PrimaryButton>
            </template>
        </FormSection>

        <div v-if="tokens.length > 0">
            <SectionBorder />
        </div>

        <!-- إدارة رموز API -->
        <div v-if="tokens.length > 0" class="mt-10 sm:mt-0">
            <ActionSection>
                <template #title>إدارة رموز API</template>
                <template #description>يمكنك حذف أي رمز موجود إذا لم تعد بحاجة إليه.</template>

                <template #content>
                    <div class="space-y-6">
                        <div v-for="token in tokens" :key="token.id" class="flex items-center justify-between bg-[#0D0D0D] p-4 rounded-lg border border-gray-800">
                            <div class="break-all">
                                <div class="text-white font-medium">{{ token.name }}</div>
                                <div class="text-gray-500 text-xs mt-1">آخر استخدام: {{ token.last_used_ago ?? 'لم يستخدم بعد' }}</div>
                            </div>

                            <div class="flex items-center space-x-2 space-x-reverse">
                                <button
                                    v-if="availablePermissions.length > 0"
                                    @click="manageApiTokenPermissions(token)"
                                    class="text-[#4F46E5] hover:text-indigo-400 text-sm underline"
                                >
                                    الصلاحيات
                                </button>

                                <button
                                    @click="confirmApiTokenDeletion(token)"
                                    class="text-red-500 hover:text-red-400 text-sm ms-4"
                                >
                                    حذف
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </ActionSection>
        </div>

        <!-- مودال عرض الرمز -->
        <DialogModal :show="displayingToken" @close="displayingToken = false">
            <template #title>رمز API</template>
            <template #content>
                <div class="text-gray-400">
                    يرجى نسخ رمز API الجديد الخاص بك. من أجل أمانك، لن يتم عرضه مرة أخرى.
                </div>

                <div class="mt-4 bg-gray-800 px-4 py-2 rounded font-mono text-sm text-gray-200 break-all">
                    {{ createApiTokenForm.recentlySuccessfulToken }}
                </div>
            </template>
            <template #footer>
                <SecondaryButton @click="displayingToken = false" class="bg-gray-800 text-gray-300 hover:bg-gray-700">
                    إغلاق
                </SecondaryButton>
            </template>
        </DialogModal>

        <!-- مودال إدارة الصلاحيات -->
        <DialogModal :show="managingPermissionsFor != null" @close="managingPermissionsFor = null">
            <template #title>صلاحيات الرمز</template>
            <template #content>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-for="permission in availablePermissions" :key="permission">
                        <label class="flex items-center text-gray-300">
                            <input
                                :value="permission"
                                v-model="updateApiTokenForm.permissions"
                                type="checkbox"
                                class="rounded bg-[#0D0D0D] border-gray-700 text-[#4F46E5] shadow-sm focus:ring-[#4F46E5]"
                            />
                            <span class="ms-2 text-sm">{{ permission }}</span>
                        </label>
                    </div>
                </div>
            </template>
            <template #footer>
                <SecondaryButton @click="managingPermissionsFor = null" class="bg-gray-800 text-gray-300 hover:bg-gray-700">
                    إلغاء
                </SecondaryButton>
                <PrimaryButton class="ms-3 bg-[#4F46E5] hover:bg-indigo-500" :class="{ 'opacity-25': updateApiTokenForm.processing }" :disabled="updateApiTokenForm.processing" @click="updateApiToken">
                    حفظ
                </PrimaryButton>
            </template>
        </DialogModal>

        <!-- مودال تأكيد الحذف -->
        <ConfirmationModal :show="apiTokenBeingDeleted != null" @close="apiTokenBeingDeleted = null">
            <template #title>حذف رمز API</template>
            <template #content>
                <p class="text-gray-400">هل أنت متأكد من رغبتك في حذف رمز API هذا؟</p>
            </template>
            <template #footer>
                <SecondaryButton @click="apiTokenBeingDeleted = null" class="bg-gray-800 text-gray-300 hover:bg-gray-700">
                    إلغاء
                </SecondaryButton>
                <DangerButton class="ms-3 bg-red-600 hover:bg-red-500" :class="{ 'opacity-25': deleteApiTokenForm.processing }" :disabled="deleteApiTokenForm.processing" @click="deleteApiToken">
                    حذف
                </DangerButton>
            </template>
        </ConfirmationModal>
    </div>
</template>