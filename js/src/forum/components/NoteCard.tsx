import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Link from 'flarum/common/components/Link';
import Icon from 'flarum/common/components/Icon';
import Avatar from 'flarum/common/components/Avatar';
import username from 'flarum/common/helpers/username';
import humanTime from 'flarum/common/helpers/humanTime';
import type { CallboardPost } from '../../common/models';
import { t, postUrl, endsSoon, TYPE_ICONS } from '../util';

export function statePill(state: string) {
  return <span className={`CallboardState CallboardState--${state}`}>{t(`state.${state}`)}</span>;
}

export function payTag(post: CallboardPost) {
  const pay = post.compensation();
  return pay ? <span className="CallboardPay">{t(`compensation.${pay}`)}</span> : null;
}

export function typeLabel(type: string) {
  return (
    <span className="CallboardType">
      <Icon name={TYPE_ICONS[type] || 'fas fa-thumbtack'} /> {t(`type.${type}`)}
    </span>
  );
}

interface NoteCardAttrs extends ComponentAttrs {
  post: CallboardPost;
}

/**
 * A post as a sticky note on the board. The tilt comes from the id, never at
 * random, so a redraw doesn't make the board jitter (and it's off on phones
 * and for reduced motion, in the styles).
 */
export default class NoteCard extends Component<NoteCardAttrs> {
  view() {
    const post = this.attrs.post;
    const user = post.user();
    const skills = post.skills();
    const shown = skills.slice(0, 4);
    const tilt = ((Number(post.id()) * 37) % 5) - 2;
    const ends = endsSoon(post);
    const garage = post.garage();

    return (
      <Link href={postUrl(post)} className={`CallboardNote CallboardNote--${post.color()}`} style={{ '--cb-tilt': `${tilt * 0.3}deg` }}>
        <div className="CallboardNote-top">
          {typeLabel(post.type())}
          {payTag(post)}
        </div>
        <h3 className="CallboardNote-title">{post.title()}</h3>
        <p className="CallboardNote-summary">{post.summary()}</p>
        {shown.length ? (
          <ul className="CallboardSkills">
            {shown.map((s) => (
              <li>{s.name}</li>
            ))}
            {skills.length > shown.length ? <li>+{skills.length - shown.length}</li> : null}
          </ul>
        ) : null}
        <div className="CallboardNote-meta">
          <Avatar user={user} className="CallboardNote-avatar" />
          <span className="CallboardNote-author">{username(user)}</span>
          <span className="CallboardNote-date">{humanTime(post.createdAt()!)}</span>
          {ends ? <span className="CallboardNote-ends">{ends}</span> : null}
        </div>
        <div className="CallboardNote-foot">
          {statePill(post.state())}
          {garage ? (
            <span className="CallboardNote-garage">
              <Icon name="fas fa-warehouse" /> {t('note.garage')}
            </span>
          ) : null}
          {post.interestCount() ? (
            <span className="CallboardNote-interest">
              <Icon name="fas fa-hand" /> {t('note.interested', { count: post.interestCount() })}
            </span>
          ) : null}
        </div>
      </Link>
    );
  }
}
