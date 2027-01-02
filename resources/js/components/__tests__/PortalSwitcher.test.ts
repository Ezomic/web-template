import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import PortalSwitcher from '@/components/PortalSwitcher.vue';
import type { PortalApp, PortalCategory } from '@/types';

const state = vi.hoisted(() => ({ props: {} as Record<string, unknown> }));

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: state.props }),
}));

function app(name: string, extra: Partial<PortalApp> = {}): PortalApp {
    const slug = name.toLowerCase();

    return {
        slug,
        name,
        initials: name[0],
        accent: null,
        launch_url: `https://${slug}.example.com`,
        current: false,
        ...extra,
    };
}

function share(
    portalApps: PortalApp[],
    portalCategories: PortalCategory[] = [],
    portalAvailable = true,
): void {
    state.props = { portalApps, portalCategories, portalAvailable };
}

// The list opens in a portal, so it is read from the document.
async function openSwitcher(): Promise<HTMLElement> {
    const wrapper = mount(PortalSwitcher, { attachTo: document.body });

    await wrapper.get('button[aria-label="Apps"]').trigger('click');

    return vi.waitFor(() => {
        const panel = document.querySelector<HTMLElement>(
            '[data-test="portal-switcher"]',
        );
        expect(panel).not.toBeNull();

        return panel!;
    });
}

async function search(panel: HTMLElement, term: string): Promise<void> {
    const input = panel.querySelector('input')!;

    input.value = term;
    input.dispatchEvent(new Event('input'));
    await nextTick();
}

const names = (panel: HTMLElement) =>
    [...panel.querySelectorAll('section a, section [aria-current]')].map(
        (element) => element.textContent?.trim(),
    );

describe('PortalSwitcher', () => {
    beforeEach(() => {
        vi.stubGlobal('matchMedia', () => ({ matches: false }));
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

    it('lists the apps and marks where you are', async () => {
        share([app('Status', { current: true }), app('Tracker')]);

        const panel = await openSwitcher();

        expect(names(panel)).toEqual(['Status', 'Tracker']);
        expect(panel.querySelector('[aria-current="page"]')?.tagName).toBe(
            'DIV',
        );
        expect(panel.querySelector('a')?.getAttribute('href')).toBe(
            'https://tracker.example.com',
        );
    });

    it('finds an app by part of its name', async () => {
        share([app('Status', { current: true }), app('Tracker'), app('Kiln')]);

        const panel = await openSwitcher();
        await search(panel, ' TRACK');

        expect(names(panel)).toEqual(['Tracker']);

        await search(panel, 'nothing');

        expect(panel.textContent).toContain('No app with that name.');
    });

    it('says so when this is your only app', async () => {
        share([app('Status', { current: true })]);

        const panel = await openSwitcher();

        expect(panel.textContent).toContain('You have no other apps.');
        expect(panel.querySelector('input')).toBeNull();
    });

    it('says so when the apps could not be loaded', async () => {
        share([], [], false);

        const panel = await openSwitcher();

        expect(panel.textContent).toContain('Your apps could not be loaded.');
        expect(panel.textContent).not.toContain('You have no other apps.');
    });

    it('puts apps in development last', async () => {
        share(
            [
                app('Newbie', { launch_url: 'https://newbie.dev.example.com' }),
                app('Tracker'),
            ],
            [{ category: 'Money', apps: [app('Ledger')] }],
        );

        const panel = await openSwitcher();

        expect(
            [...panel.querySelectorAll('h3')].map((h) => h.textContent?.trim()),
        ).toEqual(['Live', 'Money', 'In development']);
    });
});
