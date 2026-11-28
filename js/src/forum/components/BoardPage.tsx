import app from 'flarum/forum/app';
import type Mithril from 'mithril';
import Page, { type IPageAttrs } from 'flarum/common/components/Page';
import PageStructure from 'flarum/forum/components/PageStructure';
import Button from 'flarum/common/components/Button';
import Icon from 'flarum/common/components/Icon';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import extractText from 'flarum/common/utils/extractText';
import BoardSidebar from './BoardSidebar';
import NoteCard from './NoteCard';
import FiltersModal from './FiltersModal';
import { TypeChips, FilterControls, DEFAULTS, SORTS, changed, type BoardFilters } from './Filters';
import type { CallboardPost } from '../../common/models';
import { t, enabledTypes } from '../util';

/**
 * /callboard: the notes, newest first, active posts only unless asked. Filters
 * live in the address (replaced, not pushed, so typing doesn't rebuild the page),
 * so a filtered board can be shared.
 */
export default class BoardPage extends Page {
  posts!: CallboardPost[];
  filters!: BoardFilters;
  loading!: boolean;
  loadingMore!: boolean;
  more!: boolean;
  /** The latest list request: an older one that answers late is dropped. */
  ticket!: object;
  typing!: ReturnType<typeof setTimeout>;

  oninit(vnode: Mithril.Vnode<IPageAttrs, this>) {
    super.oninit(vnode);
    app.setTitle(extractText(t('board.title')));
    app.setTitleCount(0);

    const param = (key: string): string => m.route.param(key) || '';
    this.filters = {
      q: param('q'),
      type: enabledTypes().includes(param('type')) ? param('type') : '',
      pay: ['paid', 'volunteer'].includes(param('pay')) ? param('pay') : '',
      skills: param('skills') ? param('skills').split(',').filter(Boolean).slice(0, 8) : [],
      state: param('state') || DEFAULTS.state,
      sort: SORTS[param('sort')] ? param('sort') : DEFAULTS.sort,
    };
    this.posts = [];
    this.refresh();
  }

  query(offset = 0) {
    const f = this.filters;
    const filter: Record<string, string> = { state: f.state };
    if (f.type) filter.type = f.type;
    if (f.pay) filter.compensation = f.pay;
    if (f.skills.length) filter.skill = f.skills.join(',');
    if (f.q.trim()) filter.q = f.q.trim();
    if (m.route.param('author')) filter.author = m.route.param('author');

    return { filter, sort: SORTS[f.sort], page: { offset, limit: 24, total: 0 } };
  }

  refresh() {
    this.loading = true;
    this.posts = [];
    const ticket = (this.ticket = {});

    return app.store.find<CallboardPost[]>('callboard-posts', this.query()).then((posts) => {
      if (ticket !== this.ticket) return;
      this.posts = posts;
      this.more = !!posts.payload?.links?.next;
      this.loading = false;
      m.redraw();
    }, this.failed.bind(this));
  }

  /** A list request failed: app.request already showed the alert; stop the spinners. */
  failed() {
    this.loading = false;
    this.loadingMore = false;
    m.redraw();
  }

  loadMore() {
    this.loadingMore = true;
    app.store.find<CallboardPost[]>('callboard-posts', this.query(this.posts.length)).then((posts) => {
      this.posts = [...this.posts, ...posts];
      this.more = !!posts.payload?.links?.next;
      this.loadingMore = false;
      m.redraw();
    }, this.failed.bind(this));
  }

  /** Change a filter: the address follows, the notes reload. */
  set(changes: Partial<BoardFilters>) {
    Object.assign(this.filters, changes);
    const f = this.filters;
    const params: Record<string, string> = {};
    if (f.q) params.q = f.q;
    if (f.type) params.type = f.type;
    if (f.pay) params.pay = f.pay;
    if (f.skills.length) params.skills = f.skills.join(',');
    if (f.state !== DEFAULTS.state) params.state = f.state;
    if (f.sort !== DEFAULTS.sort) params.sort = f.sort;
    if (m.route.param('author')) params.author = m.route.param('author');
    window.history.replaceState(window.history.state, '', app.route('callboard', params));

    clearTimeout(this.typing);
    if ('q' in changes) this.typing = setTimeout(() => this.refresh(), 350);
    else this.refresh();
  }

  view() {
    return (
      <PageStructure className="CallboardPage" hero={() => this.hero()} sidebar={() => <BoardSidebar />}>
        {this.toolbar()}
        {this.grid()}
      </PageStructure>
    );
  }

  hero() {
    return (
      <header className="Hero CallboardHero">
        <div className="container">
          <div className="containerNarrow">
            <h1 className="Hero-title">
              <Icon name="fas fa-thumbtack" /> {t('board.title')}
            </h1>
            <div className="Hero-subtitle">{t('board.subtitle')}</div>
          </div>
        </div>
      </header>
    );
  }

  toolbar() {
    const set = (changes: Partial<BoardFilters>) => this.set(changes);
    const count = changed(this.filters);

    return (
      <div className="CallboardToolbar">
        <div className="CallboardToolbar-row">
          <input
            className="FormControl CallboardToolbar-search"
            type="search"
            value={this.filters.q}
            placeholder={extractText(t('filters.search'))}
            aria-label={extractText(t('filters.search'))}
            oninput={(e: InputEvent) => set({ q: (e.target as HTMLInputElement).value })}
          />
          <Button
            className="Button CallboardToolbar-filtersButton"
            icon="fas fa-sliders"
            onclick={() => app.modal.show(FiltersModal, { filters: this.filters, set })}
          >
            {t('filters.button')} {count ? <span className="Button-badge">{count}</span> : null}
          </Button>
          <TypeChips filters={this.filters} set={set} />
        </div>
        <div className="CallboardToolbar-selects">
          <FilterControls filters={this.filters} set={set} />
        </div>
      </div>
    );
  }

  grid() {
    if (this.loading) return <LoadingIndicator />;

    if (!this.posts.length) {
      return (
        <div className="CallboardEmpty">
          <Icon name="fas fa-thumbtack" />
          <p>{changed(this.filters) || this.filters.type || this.filters.q ? t('board.empty_filtered') : t('board.empty')}</p>
        </div>
      );
    }

    return [
      <div className="CallboardNotes">
        {this.posts.map((post) => (
          <NoteCard key={post.id()} post={post} />
        ))}
      </div>,
      this.more ? (
        <div className="CallboardMore">
          <Button className="Button" loading={this.loadingMore} onclick={() => this.loadMore()}>
            {t('board.more')}
          </Button>
        </div>
      ) : null,
    ];
  }
}
