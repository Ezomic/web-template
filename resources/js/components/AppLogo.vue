<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppMark from '@/components/AppMark.vue';

const page = usePage();
const name = computed<string>(() => page.props.name);
</script>

<template>
    <AppMark />
    <span
        class="min-w-0 flex-1 truncate text-left text-base font-semibold text-foreground"
        :title="name"
        >{{ name }}</span
    >
</template>
