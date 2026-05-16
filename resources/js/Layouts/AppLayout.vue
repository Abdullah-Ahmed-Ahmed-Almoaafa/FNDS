<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';

defineProps({
    title: String,
});

const showingNavigationDropdown = ref(false);

const switchToTeam = (team) => {
    router.put(route('current-team.update'), {
        team_id: team.id,
    }, {
        preserveState: false,
    });
};

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="bg-[#0D0D0D] text-gray-300" dir="rtl">
        <Head :title="title" />

        <Banner />

        <div class="min-h-screen flex flex-col">
            <!-- شريط التنقل العلوي -->
            <nav class="bg-[#1A1A1A] border-b border-gray-800 sticky top-0 z-50">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between h-16">
                        <!-- الجانب الأيمن (الشعار + الروابط) -->
                        <div class="flex items-center">
                            <!-- الشعار -->
                            <Link :href="route('dashboard')" class="flex-shrink-0">
                                <ApplicationMark class="block h-9 w-auto" />
                            </Link>

                            <!-- روابط التنقل (لائحة أفقية) -->
                            <div class="hidden sm:flex sm:space-x-8 sm:ms-5">
                                <NavLink
                                    :href="route('chats.index')"
                                    :active="route().current('chats.index')"
                                    class="text-grey hover:text-white border-transparent hover:border-gray-500"
                                >
                                    المحادثات
                                </NavLink>

                                <!-- رابط المحلل المحلي (مضاف) -->
                                <NavLink
                                    :href="route('local-model.index')"
                                    :active="route().current('local-model.*')"
                                    class="text-grey hover:text-white border-transparent hover:border-gray-500"
                                >
                                     المحلل المحلي
                                </NavLink>
                            </div>
                        </div>

                        <!-- الجانب الأيسر (القوائم المنسدلة) -->
                        <div class="hidden sm:flex sm:items-center sm:space-x-4">
                            <!-- قائمة المستخدم -->
                            <div class="relative">
                                <Dropdown align="left" width="48">
                                    <template #trigger>
                                        <button v-if="$page.props.jetstream.managesProfilePhotos" class="flex text-sm border-2 border-transparent rounded-full focus:outline-none focus:border-[#4F46E5] transition">
                                            <img class="size-8 rounded-full object-cover" :src="$page.props.auth.user.profile_photo_url" :alt="$page.props.auth.user.name">
                                        </button>

                                        <span v-else class="inline-flex rounded-md">
                                            <button class="flex items-center text-sm text-gray-300 hover:text-white px-3 py-2 rounded-lg hover:bg-gray-800 transition">
                                                {{ $page.props.auth.user.name }}
                                                <svg class="me-2 -ms-0.5 size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>
                                    <template #content>
                                        <div class="bg-[#1A1A1A] border border-gray-700 rounded-lg shadow-xl">
                                            <div class="px-4 py-2 text-xs text-gray-500">إدارة الحساب</div>
                                            <DropdownLink :href="route('profile.show')">الملف الشخصي</DropdownLink>
                                            <DropdownLink v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')">رموز API</DropdownLink>
                                            <div class="border-t border-gray-700" />
                                            <form @submit.prevent="logout">
                                                <DropdownLink as="button">تسجيل الخروج</DropdownLink>
                                            </form>
                                        </div>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- زر الهامبرغر للموبايل -->
                        <div class="flex items-center sm:hidden">
                            <button @click="showingNavigationDropdown = !showingNavigationDropdown"
                                class="p-2 text-gray-400 hover:text-white hover:bg-gray-800 rounded-lg transition">
                                <svg class="size-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path :class="{'hidden': showingNavigationDropdown, 'block': !showingNavigationDropdown}" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                    <path :class="{'hidden': !showingNavigationDropdown, 'block': showingNavigationDropdown}" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- القائمة المنسدلة للموبايل -->
                <div :class="{'block': showingNavigationDropdown, 'hidden': !showingNavigationDropdown}" class="sm:hidden bg-[#1A1A1A] border-b border-gray-800">
                    <div class="pt-2 pb-3 space-y-1">
                        <ResponsiveNavLink :href="route('chats.index')" :active="route().current('chats.index')">المحادثات</ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('local-model.index')" :active="route().current('local-model.*')">🧠 المحلل المحلي</ResponsiveNavLink>
                    </div>

                    <div class="pt-4 pb-1 border-t border-gray-700">
                        <div class="flex items-center px-4">
                            <div v-if="$page.props.jetstream.managesProfilePhotos" class="shrink-0 ms-3">
                                <img class="size-10 rounded-full object-cover" :src="$page.props.auth.user.profile_photo_url" :alt="$page.props.auth.user.name">
                            </div>
                            <div>
                                <div class="font-medium text-white">{{ $page.props.auth.user.name }}</div>
                                <div class="text-sm text-gray-400">{{ $page.props.auth.user.email }}</div>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.show')" :active="route().current('profile.show')">الملف الشخصي</ResponsiveNavLink>
                            <ResponsiveNavLink v-if="$page.props.jetstream.hasApiFeatures" :href="route('api-tokens.index')" :active="route().current('api-tokens.index')">رموز API</ResponsiveNavLink>
                            <form @submit.prevent="logout">
                                <ResponsiveNavLink as="button">تسجيل الخروج</ResponsiveNavLink>
                            </form>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- ترويسة الصفحة -->
            <header v-if="$slots.header" class="bg-[#1A1A1A] shadow-sm border-b border-gray-800">
                <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- محتوى الصفحة -->
            <main class="flex-1">
                <slot />
            </main>
        </div>
    </div>
</template>