import app from 'flarum/forum/app';
import Model from 'flarum/common/Model';
import extractText from 'flarum/common/utils/extractText';
import type { CallboardPost } from '../common/models';

export const t = (key: string, params: Record<string, unknown> = {}) => app.translator.trans(`ernestdefoe-callboard.forum.${key}`, params);

export const TYPE_ICONS: Record<string, string> = {
  looking: 'fas fa-people-group',
  offering: 'fas fa-hand-holding-heart',
  specialist: 'fas fa-user-gear',
  project: 'fas fa-lightbulb',
};

/** The note colours the server allows (Post::COLORS). */
export function colors(): string[] {
  return app.forum.attribute<string[]>('callboardColors') || [];
}

/** The types members may post on this forum, in order (the admin switches types off). */
export function enabledTypes(): string[] {
  return app.forum.attribute<string[]>('callboardTypes') || [];
}

/** A post's page: from a model or from a notification's plain data. */
export function postUrl(post: CallboardPost | { id: number | string; slug?: string | null }): string {
  const id = post instanceof Model ? post.id() : post.id;
  const slug = post instanceof Model ? post.slug() : post.slug;
  return app.route('callboard.post', { id: slug ? `${id}-${slug}` : id });
}

/** "ends in 3 days" for a post that ends within a week; null otherwise. */
export function endsSoon(post: CallboardPost): string | null {
  const end = post.expiresAt();
  if (!end || !post.active()) return null;
  const days = Math.ceil((end.getTime() - Date.now()) / 86400000);
  return days <= 7 ? extractText(t('note.ends_in', { count: Math.max(days, 0) })) : null;
}

export interface Bridges {
  messages: boolean;
  garage: boolean;
  corkboard: boolean;
}

export function bridges(): Bridges {
  return app.forum.attribute<Bridges>('callboardBridges') || { messages: false, garage: false, corkboard: false };
}
