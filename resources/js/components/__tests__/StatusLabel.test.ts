import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import StatusLabel from '@/components/StatusLabel.vue';

describe('StatusLabel', () => {
    it.each(['good', 'warn', 'bad', 'info'] as const)(
        'shows %s in its own colour, with the word',
        (signal) => {
            const wrapper = mount(StatusLabel, {
                props: { signal, label: 'Some word' },
            });

            expect(wrapper.text()).toBe('Some word');
            expect(wrapper.classes()).toContain(`text-${signal}`);
            expect(wrapper.classes()).toContain(`bg-${signal}-soft`);
        },
    );
});
