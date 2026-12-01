import app from 'flarum/forum/app';
import type Mithril from 'mithril';
import Page, { type IPageAttrs } from 'flarum/common/components/Page';
import Button from 'flarum/common/components/Button';
import Link from 'flarum/common/components/Link';
import Icon from 'flarum/common/components/Icon';
import Avatar from 'flarum/common/components/Avatar';
import Select from 'flarum/common/components/Select';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import username from 'flarum/common/helpers/username';
import humanTime from 'flarum/common/helpers/humanTime';
import extractText from 'flarum/common/utils/extractText';
import type Model from 'flarum/common/Model';
import type Discussion from 'flarum/common/models/Discussion';
import DiscussionControls from 'flarum/forum/utils/DiscussionControls';
import plainText from './text';
import Requests, { privateNote, messageControl } from './Requests';
import InterestModal from './InterestModal';
import GarageModal from './GarageModal';
import { statePill, payTag, typeLabel } from './NoteCard';
import { openPostForm } from './openers';
import type { CallboardInterest, CallboardPost } from '../../common/models';
import { t, bridges } from '../util';

/**
 * /callboard/:id: one post. The main column is the note and its details, the
 * linked discussion and the Garage build it became; the side column is what the
 * viewer can do: say they're interested (or see their request), and for the
 * author, the status, the end date, the requests and the next steps.
 */
export default class PostPage extends Page {
  post!: CallboardPost | null;
  interests!: CallboardInterest[] | null;
  busy!: string | null;
  /** The linked discussion, loaded for Corkboard's control (author only). */
  discussionModel: Discussion | null = null;

  oninit(vnode: Mithril.Vnode<IPageAttrs, this>) {
    super.oninit(vnode);
    this.post = null;
    this.interests = null;
    this.busy = null;

    const id = String(m.route.param('id')).split('-')[0];
    app.store.find<CallboardPost>('callboard-posts', id).then(
      (post) => {
        this.post = post;
        app.setTitle(post.title());
        this.loadInterests();
        this.loadDiscussion();
        m.redraw();
      },
      () => {
        /* app.request already showed the error page */
      }
    );
  }

  /**
   * The linked discussion's model, for the author with Corkboard on: Corkboard's "Add to a
   * board" control is asked of it, and the step shows only when Corkboard offers one.
   */
  loadDiscussion() {
    const d = this.post!.discussion();
    if (!d || !this.post!.canEdit() || !bridges().corkboard) return;
    app.store.find<Discussion>('discussions', String(d.id)).then(
      (discussion) => {
        this.discussionModel = discussion;
        m.redraw();
      },
      () => {
        /* app.request already showed the alert */
      }
    );
  }

  /** Corkboard's own "Add to a board" control on the linked discussion, when it offers one. */
  boardControl(): (() => void) | null {
    if (!this.discussionModel) return null;
    const controls = DiscussionControls.userControls(this.discussionModel, this);
    const item = controls.has('corkboard') ? (controls.get('corkboard') as Mithril.Vnode<{ onclick?: () => void }>) : null;

    return item?.attrs?.onclick || null;
  }

  /** The requests: the author and moderators always, everyone else only when the list is public. */
  loadInterests() {
    const post = this.post!;
    const sees = post.canEdit() || app.forum.attribute('callboardCanModerate') || app.forum.attribute('callboardPublicInterest');
    if (!sees || !post.interestCount()) {
      this.interests = [];
      return;
    }
    app.store.find<CallboardInterest[]>('callboard-interests', { filter: { post: post.id()! }, page: { limit: 50, total: 0 } }).then(
      (list) => {
        this.interests = list;
        m.redraw();
      },
      () => {
        // app.request already showed the alert: an empty list instead of a spinner.
        this.interests = [];
        m.redraw();
      }
    );
  }

  refresh() {
    app.store.find<CallboardPost>('callboard-posts', this.post!.id()!).then(
      () => {
        this.loadInterests();
        m.redraw();
      },
      () => {
        /* app.request already showed the alert */
      }
    );
  }

  view() {
    const post = this.post;
    if (!post) return <div className="CallboardPostPage container">{<LoadingIndicator />}</div>;

    return (
      <div className="CallboardPostPage container">
        <nav className="CallboardPostPage-back">
          <Link href={app.route('callboard')}>
            <Icon name="fas fa-arrow-left" /> {t('post.back')}
          </Link>
        </nav>
        <div className="CallboardPostPage-grid">
          <main className="CallboardPostPage-main">
            {this.note(post)}
            {post.details() ? <section className="CallboardPostPage-details">{plainText(post.details())}</section> : null}
            {this.discussionCard(post)}
            {this.garageCard(post)}
          </main>
          <aside className="CallboardPostPage-side">
            {this.interestBox(post)}
            {post.canEdit() ? this.authorBox(post) : null}
            {this.requestsBox(post)}
            {post.canEdit() ? this.nextSteps(post) : null}
          </aside>
        </div>
      </div>
    );
  }

  note(post: CallboardPost) {
    const user = post.user();
    const end = post.expiresAt();

    return (
      <header className={`CallboardPostPage-note CallboardNote--${post.color()}`}>
        <div className="CallboardNote-top">
          {typeLabel(post.type())}
          {payTag(post)}
          {statePill(post.state())}
          {post.isHidden() ? <span className="CallboardState CallboardState--hidden">{t('state.hidden')}</span> : null}
        </div>
        <h1 className="CallboardPostPage-title">{post.title()}</h1>
        <p className="CallboardPostPage-summary">{post.summary()}</p>
        <div className="CallboardNote-meta">
          {user ? (
            <Link href={app.route.user(user)} className="CallboardPostPage-author">
              <Avatar user={user} /> {username(user)}
            </Link>
          ) : (
            username(user)
          )}
          <span>{humanTime(post.createdAt()!)}</span>
          {end && post.active() ? <span>{t('post.ends', { date: dayjs(end).format('LL') })}</span> : null}
          {end && post.state() === 'expired' ? <span>{t('post.ended', { date: dayjs(end).format('LL') })}</span> : null}
        </div>
        {post.skills().length ? (
          <ul className="CallboardSkills">
            {post.skills().map((s) => (
              <li>
                <Link href={app.route('callboard', { skills: s.name })}>{s.name}</Link>
              </li>
            ))}
          </ul>
        ) : null}
      </header>
    );
  }

  discussionCard(post: CallboardPost) {
    const d = post.discussion();
    if (!d) return null;
    return (
      <Link className="CallboardLinkCard" href={app.route('discussion', { id: `${d.id}-${d.slug}` })}>
        <Icon name="far fa-comments" />
        <span className="CallboardLinkCard-text">
          <strong>{t('post.discussion')}</strong>
          <small>{t('post.replies', { count: Math.max(d.commentCount - 1, 0) })}</small>
        </span>
        <Icon name="fas fa-chevron-right" />
      </Link>
    );
  }

  garageCard(post: CallboardPost) {
    const g = post.garage();
    if (!g) return null;
    return (
      <Link className="CallboardLinkCard CallboardLinkCard--garage" href={app.route('garage.build', { id: `${g.id}-${g.slug}` })}>
        <Icon name="fas fa-warehouse" />
        <span className="CallboardLinkCard-text">
          <strong>{t('post.garage', { title: g.title })}</strong>
          <small>{g.published ? t('post.garage_published') : t('post.garage_draft')}</small>
        </span>
        <Icon name="fas fa-chevron-right" />
      </Link>
    );
  }

  /** The viewer's side: their request and what they can do with it, or the button to send one. */
  interestBox(post: CallboardPost) {
    if (post.canEdit()) return null;
    const mine = post.viewerInterest();

    return (
      <div className="CallboardBox">
        {mine ? this.myRequest(post, mine) : this.requestButton(post)}
        <p className="CallboardBox-count">{t('note.interested', { count: post.interestCount() })}</p>
      </div>
    );
  }

  myRequest(post: CallboardPost, mine: { id: number; status: string }) {
    const author = post.user();
    const message = mine.status === 'accepted' && author ? messageControl(author, this) : null;

    return [
      <p className={`CallboardMine CallboardMine--${mine.status}`}>{t(`post.mine.${mine.status}`)}</p>,
      message ? (
        <Button className="Button Button--block" icon="fas fa-envelope" onclick={message}>
          {t('post.message_author')}
        </Button>
      ) : null,
      mine.status === 'pending' ? (
        <Button className="Button Button--block" loading={this.busy === 'withdraw'} onclick={() => this.withdraw(mine.id)}>
          {t('post.withdraw')}
        </Button>
      ) : null,
    ];
  }

  requestButton(post: CallboardPost) {
    // A guest is asked to log in first.
    if (!app.session.user || post.canRequest()) {
      const open = () =>
        app.session.user
          ? app.modal.show(InterestModal, { post, onsent: () => this.refresh() })
          : app.modal.show(() => import('flarum/forum/components/LogInModal'));
      return (
        <Button className="Button Button--primary Button--block" icon="fas fa-hand" onclick={open}>
          {t('post.interested')}
        </Button>
      );
    }

    return <p className="CallboardBox-empty">{post.active() ? t('post.cannot_request') : t('post.not_open')}</p>;
  }

  authorBox(post: CallboardPost) {
    const statuses = Object.fromEntries(['open', 'discussing', 'filled', 'closed'].map((s) => [s, extractText(t(`state.${s}`))]));
    const days = app.forum.attribute<number>('callboardDefaultDays');

    return (
      <div className="CallboardBox">
        <h2 className="CallboardBox-title">{t('post.yours')}</h2>
        <div className="Form-group">
          <label for="cb-status">{t('post.status')}</label>
          <Select id="cb-status" value={post.status()} options={statuses} onchange={(status: string) => this.save({ status }, 'status')} />
        </div>
        <div className="CallboardBox-buttons">
          {/* Renewing is for a post that is running or ran out; a filled or closed one reopens with the status. */}
          {post.active() || post.state() === 'expired' ? (
            <Button className="Button" icon="fas fa-rotate" loading={this.busy === 'renew'} onclick={() => this.save({ endsIn: days }, 'renew')}>
              {t('post.renew')}
            </Button>
          ) : null}
          <Button className="Button" icon="fas fa-pencil" onclick={() => openPostForm(post)}>
            {t('post.edit')}
          </Button>
          {post.canHide() ? (
            <Button
              className="Button"
              icon={post.isHidden() ? 'far fa-eye' : 'far fa-eye-slash'}
              onclick={() => this.save({ isHidden: !post.isHidden() }, 'hide')}
            >
              {post.isHidden() ? t('post.unhide') : t('post.hide')}
            </Button>
          ) : null}
          {post.canDelete() ? (
            <Button className="Button Button--danger" icon="far fa-trash-can" onclick={() => this.remove()}>
              {t('post.delete')}
            </Button>
          ) : null}
        </div>
      </div>
    );
  }

  requestsBox(post: CallboardPost) {
    const author = post.canEdit() || app.forum.attribute('callboardCanModerate');
    if (!author && !app.forum.attribute('callboardPublicInterest')) return null;
    if (!author && !post.interestCount()) return null;

    return (
      <div className="CallboardBox" id="requests">
        <h2 className="CallboardBox-title">{author ? t('requests.title_author') : t('requests.title_public')}</h2>
        <Requests post={post} interests={this.interests} onchange={() => this.refresh()} />
        {author ? privateNote() : null}
      </div>
    );
  }

  nextSteps(post: CallboardPost) {
    const b = bridges();
    const d = post.discussion();
    const g = post.garage();
    const accepted = (this.interests || []).filter((i) => i.status() === 'accepted' && !i.team());
    const steps = [];

    if (!d && post.canStartDiscussion()) {
      steps.push(
        <Button
          className="Button Button--link"
          icon="far fa-comments"
          loading={this.busy === 'discussion'}
          onclick={() => this.save({ startDiscussion: true }, 'discussion')}
        >
          {t('steps.discussion')}
        </Button>
      );
    }
    const board = this.boardControl();
    if (board) {
      steps.push(
        <Button className="Button Button--link" icon="fas fa-table-columns" onclick={board}>
          {t('steps.corkboard')}
        </Button>
      );
    }
    if (b.garage && !g && app.forum.attribute('garageCanCreate')) {
      steps.push(
        <Button className="Button Button--link" icon="fas fa-warehouse" onclick={() => app.modal.show(GarageModal, { post })}>
          {t('steps.garage')}
        </Button>
      );
    }
    if (g && g.published && accepted.length) {
      steps.push(
        <Button className="Button Button--link" icon="fas fa-user-plus" loading={this.busy === 'invite'} onclick={() => this.invite(g.id, accepted)}>
          {t('steps.invite', { count: accepted.length })}
        </Button>
      );
    }
    if (!steps.length) return null;

    return (
      <div className="CallboardBox">
        <h2 className="CallboardBox-title">{t('steps.title')}</h2>
        <div className="CallboardSteps">{steps}</div>
        {g && !g.published && accepted.length ? <p className="helpText">{t('steps.invite_after_publish')}</p> : null}
      </div>
    );
  }

  save(data: Record<string, unknown>, busy: string) {
    this.busy = busy;
    this.post!.save(data)
      .then(() => this.refresh())
      .catch(() => {
        /* app.request already showed the alert */
      })
      .finally(() => {
        this.busy = null;
        m.redraw();
      });
  }

  withdraw(id: number) {
    // A stored record (pushed, so it exists): delete() sends nothing for a record never saved.
    const interest =
      app.store.getById<CallboardInterest>('callboard-interests', String(id)) ||
      app.store.pushObject<CallboardInterest>({ type: 'callboard-interests', id: String(id), attributes: {} })!;
    this.busy = 'withdraw';
    interest
      .delete()
      .then(() => this.refresh())
      .catch(() => {
        /* app.request already showed the alert */
      })
      .finally(() => {
        this.busy = null;
        m.redraw();
      });
  }

  remove() {
    if (!confirm(extractText(t('post.delete_confirm')))) return;
    this.post!.delete().then(
      () => m.route.set(app.route('callboard')),
      () => {
        /* app.request already showed the alert */
      }
    );
  }

  /**
   * The accepted members become pending invites to the build's team, through Garage's own API
   * (its limits and its invite notification apply), one at a time so a refusal names who.
   */
  async invite(buildId: number, accepted: CallboardInterest[]) {
    const build =
      app.store.getById<Model>('garage-builds', String(buildId)) ||
      app.store.pushObject<Model>({ type: 'garage-builds', id: String(buildId), attributes: {} })!;
    this.busy = 'invite';
    for (const interest of accepted) {
      const role = interest.skill();
      try {
        await app.store.createRecord<Model>('garage-members').save({ role: role || null, relationships: { user: interest.user(), build } });
      } catch {
        /* app.request already showed Garage's reason for this member */
      }
    }
    this.busy = null;
    this.refresh();
  }
}
