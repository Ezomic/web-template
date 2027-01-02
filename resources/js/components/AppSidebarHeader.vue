<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import YourCorner from '@/components/YourCorner.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<!--
    On a computer the sidebar carries the icon and the name. On a phone the
    sidebar is closed, so they are here, and the breadcrumbs get a row of their
    own once there is a page to go back to.
-->
<template>
    <header class="shrink-0 border-b">
        <div
            class="flex h-14 items-center justify-between gap-3 px-4 md:h-15 md:px-6"
        >
            <div class="flex min-w-0 items-center gap-3">
                <SidebarTrigger class="-ml-1.5 text-muted-foreground" />
                <Link
                    :href="dashboard()"
                    class="flex min-w-0 items-center gap-2.5 md:hidden"
                    data-test="phone-brand"
                >
                    <AppLogo />
                </Link>
                <div v-if="breadcrumbs.length > 0" class="hidden md:block">
                    <Breadcrumbs :breadcrumbs="breadcrumbs" />
                </div>
            </div>

            <YourCorner />
        </div>

        <div
            v-if="breadcrumbs.length > 1"
            class="border-t px-4 py-2.5 md:hidden"
        >
            <Breadcrumbs :breadcrumbs="breadcrumbs" />
        </div>
    </header>
</template>
