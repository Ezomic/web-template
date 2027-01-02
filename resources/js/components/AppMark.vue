<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<!--
    The app's icon: its mark on a tile in its own colour. The tile uses `brand`
    rather than `primary`, because `primary` is lifted in dark mode and the
    favicon and the tile in the app switcher are not.
-->
<template>
    <span
        aria-hidden="true"
        :class="
            cn(
                'flex size-7 shrink-0 items-center justify-center rounded-md bg-brand text-brand-foreground',
                props.class,
            )
        "
    >
        <AppLogoIcon class="size-[62%] fill-current" />
    </span>
</template>
