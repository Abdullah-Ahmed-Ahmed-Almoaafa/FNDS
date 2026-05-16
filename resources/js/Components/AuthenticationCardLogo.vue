<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <Link :href="route('home')">
        <img
            src="/images/fnds-logo.png"
            alt="FNDS"
            class="h-20 w-auto mx-auto"
        />
    </Link>
</template>