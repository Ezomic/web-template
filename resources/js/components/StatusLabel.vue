<script setup lang="ts">
import type { Signal } from '@/types';

defineProps<{
    signal: Signal;
    label: string;
}>();

const classes: Record<Signal, string> = {
    good: 'bg-good-soft text-good',
    warn: 'bg-warn-soft text-warn',
    bad: 'bg-bad-soft text-bad',
    info: 'bg-info-soft text-info',
};
</script>

<!--
    Good, needs a look, wrong, good to know. The colours mean the same in every
    app and always come with a word, which is why `label` is required.
-->
<template>
    <span
        class="inline-flex h-[22px] max-w-full shrink-0 items-center gap-1.5 rounded-full px-2 text-xs font-medium"
        :class="classes[signal]"
        :data-signal="signal"
    >
        <span
            aria-hidden="true"
            class="size-1.5 shrink-0 rounded-full bg-current"
        />
        <span class="truncate">{{ label }}</span>
    </span>
</template>
