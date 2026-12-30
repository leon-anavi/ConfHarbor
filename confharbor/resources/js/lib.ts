import { usePage } from '@inertiajs/vue3';

export interface Shared {
    base: string;
    auth: { id: number; name: string; is_admin: boolean; is_staff: boolean } | null;
    flash: { success: string | null; error: string | null };
    locale: string;
    locales: Record<string, string>;
    translations: Record<string, string>;
    errors: Record<string, string>;
}

export const shared = () => usePage().props as unknown as Shared;

/** Translate an English source string; `:name` placeholders are replaced. */
export function t(key: string, params: Record<string, string | number> = {}): string {
    let text = shared().translations[key] ?? key;
    for (const [name, value] of Object.entries(params)) {
        text = text.replaceAll(`:${name}`, String(value));
    }
    return text;
}

/** Absolute path of an application URL, honouring sub-directory installs. */
export const url = (path: string) => `${shared().base}/${path}`;

export const statusClass: Record<string, string> = {
    draft: 'bg-slate-200',
    submitted: 'bg-blue-100 text-blue-800',
    accepted: 'bg-green-100 text-green-800',
    waitlisted: 'bg-amber-100 text-amber-800',
    rejected: 'bg-red-100 text-red-800',
    withdrawn: 'bg-slate-200 line-through',
};

export const statusLabel = (status: string) =>
    ({
        draft: t('Draft'),
        submitted: t('Under review'),
        accepted: t('Accepted'),
        waitlisted: t('Waiting list'),
        rejected: t('Rejected'),
        withdrawn: t('Withdrawn'),
    })[status] ?? status;
