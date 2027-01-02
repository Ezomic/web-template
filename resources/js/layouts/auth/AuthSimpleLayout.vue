<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppMark from '@/components/AppMark.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage();
const name = computed<string>(() => page.props.name);
</script>

<template>
    <main
        class="flex min-h-svh flex-col items-center justify-center bg-background p-6"
    >
        <div class="flex w-full max-w-[340px] flex-col gap-6">
            <div class="flex flex-col items-center gap-6">
                <Link
                    :href="home()"
                    :aria-label="name"
                    class="rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background"
                >
                    <AppMark class="size-14 rounded-xl" />
                </Link>
                <div class="w-full space-y-1 text-center">
                    <h1
                        class="line-clamp-2 text-2xl leading-tight font-semibold tracking-[-0.3px] break-words"
                    >
                        {{ title }}
                    </h1>
                    <p v-if="description" class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
            </div>
            <slot />
        </div>
    </main>
</template>
