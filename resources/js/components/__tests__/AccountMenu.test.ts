import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import AccountMenu from '@/components/AccountMenu.vue';

const state = vi.hoisted(() => ({
    user: null as Record<string, unknown> | null,
    updateAppearance: vi.fn(),
    flushAll: vi.fn(),
}));

vi.mock('@inertiajs/vue3', () => ({
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
    router: { flushAll: state.flushAll },
    usePage: () => ({ props: { auth: { user: state.user } } }),
}));
vi.mock('@/routes', () => ({ logout: () => '/logout' }));
vi.mock('@/routes/profile', () => ({ edit: () => '/settings/profile' }));
vi.mock('@/composables/useAppearance', async () => {
    const { ref } = await import('vue');

    return {
        useAppearance: () => ({
            appearance: ref('system'),
            updateAppearance: state.updateAppearance,
        }),
    };
});

async function key(element: Element, name: string): Promise<void> {
    element.dispatchEvent(
        new KeyboardEvent('keydown', { key: name, bubbles: true }),
    );
    await nextTick();
    await nextTick();
}

const menu = () => document.querySelector<HTMLElement>('[role="menu"]')!;

async function openMenu() {
    const wrapper = mount(AccountMenu, { attachTo: document.body });

    await key(wrapper.get('button').element, 'Enter');

    return wrapper;
}

describe('AccountMenu', () => {
    beforeEach(() => {
        state.user = { name: 'Sam de Novak', email: 'sam@example.com' };
        state.updateAppearance.mockClear();
        state.flushAll.mockClear();
        vi.stubGlobal(
            'ResizeObserver',
            class {
                observe() {}
                unobserve() {}
                disconnect() {}
            },
        );
    });

    afterEach(() => {
        document.body.innerHTML = '';
        vi.unstubAllGlobals();
    });

    it('shows your initials, and your name and the choices when open', async () => {
        const wrapper = await openMenu();

        expect(wrapper.get('button').text()).toBe('SN');
        expect(menu().textContent).toContain('Sam de Novak');
        expect(menu().textContent).toContain('sam@example.com');
        expect(
            [...menu().querySelectorAll('[role="menuitem"]')].map((item) =>
                item.textContent?.trim(),
            ),
        ).toEqual(['Settings', 'Log out']);
    });

    it('switches between light, dark and system', async () => {
        await openMenu();

        const options = [
            ...document.querySelectorAll<HTMLElement>('[role="menuitemradio"]'),
        ];
        expect(options.map((option) => option.textContent?.trim())).toEqual([
            'Light',
            'Dark',
            'System',
        ]);
        expect(options[2].getAttribute('aria-checked')).toBe('true');

        options[1].click();
        await nextTick();

        expect(state.updateAppearance).toHaveBeenCalledWith('dark');
        // Still open, so you see what you chose.
        expect(menu()).not.toBeNull();
    });

    it('forgets cached pages when you log out', async () => {
        await openMenu();

        document
            .querySelector<HTMLElement>('[data-test="logout-button"]')!
            .click();

        expect(state.flushAll).toHaveBeenCalled();
    });

    it('is not there when nobody is logged in', () => {
        state.user = null;

        expect(mount(AccountMenu).find('button').exists()).toBe(false);
    });
});
