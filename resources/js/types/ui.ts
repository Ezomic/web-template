export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

/** What a colour says: good, needs a look, wrong, good to know. */
export type Signal = 'good' | 'warn' | 'bad' | 'info';
