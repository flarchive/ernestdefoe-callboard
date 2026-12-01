import app from 'flarum/forum/app';
import Notification from 'flarum/forum/components/Notification';
import type User from 'flarum/common/models/User';
import { CallboardPost } from '../common/models';
import { t, postUrl } from './util';

interface PostData {
  post?: number;
  slug?: string;
  title?: string;
  skill?: string | null;
  status?: string;
}

const from = (n: Notification['attrs']['notification']) => (n.fromUser() ? (n.fromUser() as User).displayName() : '');
const link = (data: PostData) => (data.post ? postUrl({ id: data.post, slug: data.slug }) : app.route('callboard'));

/** Someone is interested in the reader's post. */
export class InterestNotification extends Notification {
  icon() {
    return 'fas fa-hand';
  }
  href() {
    return link(this.attrs.notification.content<PostData>() || {}) + '?requests=1';
  }
  content() {
    const n = this.attrs.notification;
    return t('notifications.interest', { username: from(n), title: n.content<PostData>()?.title });
  }
  excerpt() {
    return this.attrs.notification.content<PostData>()?.skill || null;
  }
}

/** The author accepted or declined the reader's request. */
export class AnsweredNotification extends Notification {
  icon() {
    return this.attrs.notification.content<PostData>()?.status === 'accepted' ? 'fas fa-handshake' : 'fas fa-hand';
  }
  href() {
    return link(this.attrs.notification.content<PostData>() || {});
  }
  content() {
    const n = this.attrs.notification;
    const data = n.content<PostData>() || {};
    return t(data.status === 'accepted' ? 'notifications.accepted' : 'notifications.declined', { username: from(n), title: data.title });
  }
  excerpt() {
    return null;
  }
}

/** The reader's post ends in a few days. */
export class ExpiringNotification extends Notification {
  icon() {
    return 'far fa-clock';
  }
  href() {
    const post = this.attrs.notification.subject();
    return post instanceof CallboardPost ? postUrl(post) : app.route('callboard');
  }
  content() {
    const post = this.attrs.notification.subject();
    return t('notifications.expiring', { title: post instanceof CallboardPost ? post.title() : '' });
  }
  excerpt() {
    return null;
  }
}
