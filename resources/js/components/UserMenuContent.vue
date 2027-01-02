<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { LogOut, Monitor, Moon, Settings, Sun } from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { DropdownMenuRadioItem } from 'reka-ui';
import {
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { useAppearance } from '@/composables/useAppearance';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { Appearance, User } from '@/types';

defineProps<{
    user: User;
}>();

const { appearance, updateAppearance } = useAppearance();

const appearances: { value: Appearance; label: string; icon: LucideIcon }[] = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
];

const itemClass = 'h-9 w-full cursor-pointer gap-2.5 px-2.5';

function handleLogout(): void {
    router.flushAll();
}
</script>

<template>
    <DropdownMenuLabel class="px-2.5 py-2 font-normal">
        <p class="truncate text-sm font-medium" :title="user.name">
            {{ user.name }}
        </p>
        <p class="truncate text-xs text-muted-foreground" :title="user.email">
            {{ user.email }}
        </p>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <!-- Side by side rather than in a submenu, which closes under your finger.
         The menu stays open, so you see what you chose. -->
    <DropdownMenuRadioGroup
        :model-value="appearance"
        aria-label="Light, dark or system"
        class="grid grid-cols-3 gap-1 py-1"
        @update:model-value="(value) => updateAppearance(value as Appearance)"
    >
        <DropdownMenuRadioItem
            v-for="{ value, label, icon } in appearances"
            :key="value"
            :value="value"
            class="flex cursor-pointer flex-col items-center gap-1 rounded-md py-2 text-xs text-muted-foreground outline-none select-none focus:bg-accent focus:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring data-[state=checked]:bg-accent data-[state=checked]:font-medium data-[state=checked]:text-accent-foreground"
            @select.prevent
        >
            <component :is="icon" class="size-4" />
            {{ label }}
        </DropdownMenuRadioItem>
    </DropdownMenuRadioGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem as-child>
        <Link :class="itemClass" :href="edit()" prefetch>
            <Settings class="size-4 text-muted-foreground" />
            Settings
        </Link>
    </DropdownMenuItem>
    <DropdownMenuItem as-child>
        <Link
            :class="itemClass"
            :href="logout()"
            as="button"
            data-test="logout-button"
            @click="handleLogout"
        >
            <LogOut class="size-4 text-muted-foreground" />
            Log out
        </Link>
    </DropdownMenuItem>
</template>
