import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import LinkButton from 'flarum/common/components/LinkButton';
import UserPage from 'flarum/forum/components/UserPage';
import IndexSidebar from 'flarum/forum/components/IndexSidebar';
import { t } from './util';

export { default as extend } from './extend';

/*
 * forum.js is loaded on every page, so it only wires things up: the sidebar
 * link, the profile tab and the notification settings. The board, the post
 * page and the windows are one chunk fetched when opened.
 */
app.initializers.add('ernestdefoe-callboard', () => {
  extend(IndexSidebar.prototype, 'navItems', function (items) {
    if (!app.forum.attribute('callboardCanView') || !app.forum.attribute('callboardNav')) return;
    items.add(
      'callboard',
      <LinkButton href={app.route('callboard')} icon="fas fa-thumbtack">
        {t('nav')}
      </LinkButton>,
      83
    );
  });

  extend(UserPage.prototype, 'navItems', function (items) {
    if (!this.user || !app.forum.attribute('callboardCanView')) return;
    const count = this.user.attribute<number | undefined>('callboardPostCount');
    // Hidden for a member with no posts (the count comes with the profile), except on your own.
    if (count === 0 && app.session.user !== this.user) return;
    items.add(
      'callboard',
      <LinkButton href={app.route('user.callboard', { username: this.user.slug() })} icon="fas fa-thumbtack">
        {t('profile.nav')} {count ? <span className="Button-badge">{count}</span> : null}
      </LinkButton>,
      84
    );
  });

  extend('flarum/forum/components/NotificationGrid', 'notificationTypes', (items) => {
    items.add('callboardInterest', { name: 'callboardInterest', icon: 'fas fa-hand', label: t('notifications.interest_setting') });
    items.add('callboardAnswered', { name: 'callboardAnswered', icon: 'fas fa-handshake', label: t('notifications.answered_setting') });
    items.add('callboardExpiring', { name: 'callboardExpiring', icon: 'far fa-clock', label: t('notifications.expiring_setting') });
  });
});
