<script setup lang="ts">
import { Form, Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { Passkeys } from '@laravel/passkeys';
import { computed, onMounted, ref, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { redirect as ssoRedirect } from '@/routes/sso';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const page = usePage();
const workflowEnabled = computed<boolean>(
    () => page.props.workflow?.enabled ?? false,
);

watchEffect(() => {
    setLayoutProps({
        title: `Log in to ${page.props.name}`,
        description: page.props.tagline,
    });
});

// The one other way is a passkey, and only in base mode: in workflow mode ID
// owns every way to log in, so there is nothing to offer here. Checked after
// mounting, because the server cannot know what the browser supports.
const hasOtherWays = ref(false);
const showOtherWays = ref(false);

onMounted(() => {
    hasOtherWays.value = Passkeys.isSupported();
});
</script>

<template>
    <Head title="Log in" />

    <div
        v-if="status"
        role="status"
        class="text-center text-sm font-medium text-good"
    >
        {{ status }}
    </div>

    <Button v-if="workflowEnabled" class="w-full" as-child>
        <a :href="ssoRedirect().url">Log in with Thijssensoftware</a>
    </Button>

    <template v-else>
        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="email@example.com"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">Password</Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-sm"
                            :tabindex="5"
                        >
                            Forgot your password?
                        </TextLink>
                    </div>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Password"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>Remember me</span>
                    </Label>
                </div>

                <Button
                    type="submit"
                    class="mt-4 w-full"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    Log in
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Don't have an account?
                <TextLink :href="'/register'" :tabindex="5">Sign up</TextLink>
            </div>
        </Form>

        <div v-if="hasOtherWays" class="text-center">
            <button
                v-if="!showOtherWays"
                type="button"
                class="rounded-sm text-sm text-muted-foreground underline-offset-4 outline-none hover:text-foreground hover:underline focus-visible:ring-2 focus-visible:ring-ring"
                data-test="other-ways"
                @click="showOtherWays = true"
            >
                Other ways to log in
            </button>
            <PasskeyVerify v-else :separator="null" />
        </div>
    </template>
</template>
