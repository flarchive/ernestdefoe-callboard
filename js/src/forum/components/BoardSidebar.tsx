import app from 'flarum/forum/app';
import IndexSidebar from 'flarum/forum/components/IndexSidebar';
import Button from 'flarum/common/components/Button';
import LinkButton from 'flarum/common/components/LinkButton';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import { t } from '../util';
import { openPostForm } from './openers';

/** Core's index sidebar, with "New post" where "Start a Discussion" sits and a link to your own posts. */
export default class BoardSidebar extends IndexSidebar {
  items(): ItemList<Mithril.Children> {
    const items = super.items();
    const canPost = app.forum.attribute('callboardCanPost');

    if (items.has('newDiscussion')) items.remove('newDiscussion');
    if (canPost || !app.session.user) {
      items.add(
        'newCallboardPost',
        <Button
          icon="fas fa-thumbtack"
          className="Button Button--primary IndexPage-newDiscussion"
          itemClassName="App-primaryControl"
          onclick={() => openPostForm()}
        >
          {t('board.new')}
        </Button>,
        100
      );
    }

    return items;
  }

  navItems(): ItemList<Mithril.Children> {
    const items = super.navItems();
    const user = app.session.user;
    if (user) {
      items.add(
        'callboardMine',
        <LinkButton href={app.route('user.callboard', { username: user.slug() })} icon="far fa-user">
          {t('board.mine')}
        </LinkButton>,
        82
      );
    }
    return items;
  }
}
