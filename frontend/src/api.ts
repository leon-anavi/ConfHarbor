// Client of the ConfHarbor public API. Reuse it to build a custom website.

declare global {
    interface Window {
        CONFHARBOR_SITE?: { apiBase?: string; event?: string };
    }
}

export const config = { apiBase: 'api/v1', event: '', ...window.CONFHARBOR_SITE };

export interface Named { id: number; name: string }
export interface Track extends Named { color: string }
export interface EventInfo {
    slug: string;
    name: string;
    description: string | null;
    venue: string | null;
    timezone: string;
    starts_on: string;
    ends_on: string;
    schedule_published: boolean;
    cfp_open: boolean;
}
export interface EventDetail extends EventInfo { tracks: Track[]; rooms: Named[]; session_types: Named[] }
export interface Talk {
    id: number;
    title: string;
    abstract: string;
    description: string | null;
    language: string | null;
    track: Track | null;
    type: Named | null;
    speakers: Named[];
    room: Named | null;
    starts_at: string | null;
    ends_at: string | null;
    slides: boolean;
}
export interface Slot { id: number; title: string; starts_at: string; ends_at: string; room: Named | null; talk: Talk | null }
export interface Speaker extends Named {
    affiliation: string | null;
    website: string | null;
    bio: string | null;
    talks: { id: number; title: string }[];
}

export async function get<T>(path: string): Promise<T> {
    const response = await fetch(`${config.apiBase}/${path}`, { headers: { Accept: 'application/json' } });
    if (!response.ok) {
        throw new Error(response.status === 404 ? 'Not found.' : 'The programme could not be loaded.');
    }
    return (await response.json()).data as T;
}
