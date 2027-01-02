import { mount } from '@vue/test-utils';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import Login from '@/pages/auth/Login.vue';

const state = vi.hoisted(() => ({
    workflowEnabled: false,
    passkeysSupported: true,
    setLayoutProps: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    Form: {
        template: '<form><slot :errors="{}" :processing="false" /></form>',
    },
    Head: { template: '<span />' },
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
    setLayoutProps: state.setLayoutProps,
    usePage: () => ({
        props: {
            name: 'Status',
            tagline: 'See whether everything is up',
            workflow: { enabled: state.workflowEnabled },
        },
    }),
}));

vi.mock('@laravel/passkeys', () => ({
    Passkeys: { isSupported: () => state.passkeysSupported },
}));

vi.mock('@/routes/login', () => ({ store: { form: () => ({}) } }));
vi.mock('@/routes/password', () => ({ request: () => '/forgot-password' }));
vi.mock('@/routes/sso', () => ({
    redirect: () => ({ url: '/auth/sso/redirect' }),
}));

// What AuthLayout receives from the page.
function layoutProps(): Record<string, unknown> {
    return Object.assign(
        {},
        ...state.setLayoutProps.mock.calls.map(([props]) => props),
    );
}

function mountLogin() {
    return mount(Login, {
        props: { canResetPassword: true },
        global: { stubs: { PasskeyVerify: true } },
    });
}

describe('Login', () => {
    beforeEach(() => {
        state.workflowEnabled = false;
        state.passkeysSupported = true;
        state.setLayoutProps.mockClear();
    });

    it.each([false, true])(
        'says which app this is and what it is for (workflow mode: %s)',
        (workflowEnabled) => {
            state.workflowEnabled = workflowEnabled;

            mountLogin();

            expect(layoutProps()).toEqual({
                title: 'Log in to Status',
                description: 'See whether everything is up',
            });
        },
    );

    it('asks for email and password in base mode', () => {
        const wrapper = mountLogin();

        expect(wrapper.find('input[name="email"]').exists()).toBe(true);
        expect(wrapper.find('input[name="password"]').exists()).toBe(true);
        expect(wrapper.text()).not.toContain('Thijssensoftware');
    });

    it('keeps the passkey behind one link in base mode', async () => {
        const wrapper = mountLogin();
        await nextTick();

        expect(wrapper.find('passkey-verify-stub').exists()).toBe(false);

        await wrapper.get('[data-test="other-ways"]').trigger('click');

        expect(wrapper.find('passkey-verify-stub').exists()).toBe(true);
        expect(wrapper.find('[data-test="other-ways"]').exists()).toBe(false);
    });

    it('has no such link when the browser knows no passkeys', async () => {
        state.passkeysSupported = false;

        const wrapper = mountLogin();
        await nextTick();

        expect(wrapper.find('[data-test="other-ways"]').exists()).toBe(false);
    });

    // ID owns every way to log in, so the one button is all there is.
    it('offers only Thijssensoftware in workflow mode', async () => {
        state.workflowEnabled = true;

        const wrapper = mountLogin();
        await nextTick();

        expect(wrapper.find('input[name="email"]').exists()).toBe(false);
        expect(wrapper.get('a').attributes('href')).toBe('/auth/sso/redirect');
        expect(wrapper.text()).toBe('Log in with Thijssensoftware');
    });
});
