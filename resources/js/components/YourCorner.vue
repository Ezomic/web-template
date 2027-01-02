<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AccountMenu from '@/components/AccountMenu.vue';
import PortalSwitcher from '@/components/PortalSwitcher.vue';

const page = usePage();
const workflowEnabled = computed<boolean>(
    () => page.props.workflow?.enabled ?? false,
);
</script>

<!--
    The top right of every app: the apps, then your account, and nothing after
    it. The apps come from ID, so a standalone app has only the account.
-->
<template>
    <div class="flex shrink-0 items-center gap-2">
        <PortalSwitcher v-if="workflowEnabled" />
        <AccountMenu />
    </div>
</template>
