<script setup>
import Modal from './Modal.vue';

const emit = defineEmits(['close']);

defineProps({ show: Boolean, maxWidth: String, closeable: Boolean });

const close = () => emit('close');
</script>

<template>
    <Modal :show="show" :max-width="maxWidth" :closeable="closeable" @close="close">
        <div class="bg-[#1A1A1A] px-6 py-4 border-b border-gray-700">
            <div class="text-lg font-medium text-gray-100">
                <slot name="title" />
            </div>

            <div class="mt-4 text-sm text-gray-400">
                <slot name="content" />
            </div>
        </div>

        <div class="bg-[#111827] px-6 py-4 flex justify-end">
            <slot name="footer" />
        </div>
    </Modal>
</template>