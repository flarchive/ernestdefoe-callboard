import app from 'flarum/forum/app';
import UserPage, { type IUserPageAttrs } from 'flarum/forum/components/UserPage';
import Button from 'flarum/common/components/Button';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import type Mithril from 'mithril';
import type User from 'flarum/common/models/User';
import NoteCard from './NoteCard';
import { openPostForm } from './openers';
import type { CallboardPost } from '../../common/models';
import { t, bridges } from '../util';

/**
 * Profile → Callboard: the member's posts, active ones first, then the ones
 * that ended; and, with Garage, other members' posts whose team build they joined.
 */
export default class UserCallboardPage extends UserPage {
  active!: CallboardPost[] | null;
  ended!: CallboardPost[];
  joined!: CallboardPost[];
  shownFor!: string | undefined;

  oninit(vnode: Mithril.Vnode<IUserPageAttrs, this>) {
    super.oninit(vnode);
    this.active = null;
    this.ended = [];
    this.joined = [];
    this.loadUser(m.route.param('username'));
  }

  show(user: User) {
    super.show(user);
    if (this.shownFor === user.id()) return;
    this.shownFor = user.id();

    const query = (filter: Record<string, string>) =>
      app.store.find<CallboardPost[]>('callboard-posts', { filter, sort: '-createdAt', page: { limit: 48, total: 0 } });
    const name = user.username();

    Promise.all([
      query({ author: name, state: 'active' }),
      query({ author: name, state: 'ended' }),
      bridges().garage ? query({ team: name }) : Promise.resolve([] as CallboardPost[]),
    ]).then(
      ([active, ended, joined]) => {
        this.active = active;
        this.ended = ended;
        this.joined = joined;
        m.redraw();
      },
      () => {
        // app.request already showed the alert: show the empty page rather than a spinner.
        this.active = [];
        m.redraw();
      }
    );
  }

  content() {
    if (!this.active) return <LoadingIndicator display="block" />;

    const own = app.session.user === this.user;
    const section = (title: string, posts: CallboardPost[]) =>
      posts.length ? (
        <section className="CallboardUserPage-section">
          <h2 className="CallboardUserPage-heading">{t(title)}</h2>
          <div className="CallboardNotes">
            {posts.map((post) => (
              <NoteCard key={post.id()} post={post} />
            ))}
          </div>
        </section>
      ) : null;

    return (
      <div className="CallboardUserPage">
        {own && app.forum.attribute('callboardCanPost') ? (
          <Button className="Button Button--primary CallboardUserPage-add" icon="fas fa-thumbtack" onclick={() => openPostForm()}>
            {t('board.new')}
          </Button>
        ) : null}
        {this.active.length || this.ended.length || this.joined.length ? null : (
          <p className="CallboardEmpty">{own ? t('profile.empty_own') : t('profile.empty')}</p>
        )}
        {section('profile.active', this.active)}
        {section('profile.joined', this.joined)}
        {section('profile.ended', this.ended)}
      </div>
    );
  }
}
