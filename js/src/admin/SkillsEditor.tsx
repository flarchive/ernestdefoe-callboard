import app from 'flarum/admin/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Mithril from 'mithril';
import Button from 'flarum/common/components/Button';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import extractText from 'flarum/common/utils/extractText';
import type { CallboardSkill } from '../common/models';

const t = (key: string, params: Record<string, unknown> = {}) => app.translator.trans(`ernestdefoe-callboard.admin.skills.${key}`, params);

/**
 * The skills members have used, most used first. Renaming a skill into a name
 * another skill has merges the two; deleting one takes it off every post.
 */
export default class SkillsEditor extends Component {
  skills: CallboardSkill[] | null = null;
  editing: string | null = null;
  name = '';

  oninit(vnode: Mithril.Vnode<ComponentAttrs, this>) {
    super.oninit(vnode);
    this.load();
  }

  load() {
    app.store.find<CallboardSkill[]>('callboard-skills', { sort: '-useCount', page: { limit: 100, total: 0 } }).then(
      (skills) => {
        this.skills = skills;
        m.redraw();
      },
      () => {
        // app.request already showed the alert: an empty list instead of a spinner.
        this.skills = [];
        m.redraw();
      }
    );
  }

  view() {
    return (
      <div className="Form-group CallboardSkillsEditor">
        <label>{t('title')}</label>
        <p className="helpText">{t('help')}</p>
        {this.skills === null ? <LoadingIndicator size="small" /> : this.list(this.skills)}
      </div>
    );
  }

  list(skills: CallboardSkill[]) {
    if (!skills.length) return <p className="helpText">{t('empty')}</p>;
    return (
      <ul className="CallboardSkillsEditor-list">
        {skills.map((skill) => (
          <li>
            {this.editing === skill.id() ? (
              <input
                className="FormControl"
                value={this.name}
                oninput={(e: InputEvent) => (this.name = (e.target as HTMLInputElement).value)}
                aria-label={extractText(t('rename'))}
              />
            ) : (
              <span className="CallboardSkillsEditor-name">
                {skill.name()} <small>{t('uses', { count: skill.useCount() })}</small>
              </span>
            )}
            {this.editing === skill.id() ? (
              <Button className="Button Button--primary Button--small" onclick={() => this.rename(skill)}>
                {t('save')}
              </Button>
            ) : (
              <Button className="Button Button--small" onclick={() => this.edit(skill)}>
                {t('rename')}
              </Button>
            )}
            <Button className="Button Button--small Button--danger" onclick={() => this.remove(skill)}>
              {t('delete')}
            </Button>
          </li>
        ))}
      </ul>
    );
  }

  edit(skill: CallboardSkill) {
    this.editing = skill.id()!;
    this.name = skill.name();
  }

  rename(skill: CallboardSkill) {
    skill.save({ name: this.name }).then(
      () => {
        this.editing = null;
        this.load();
      },
      () => {
        /* app.request already showed the alert */
      }
    );
  }

  remove(skill: CallboardSkill) {
    if (!confirm(extractText(t('delete_confirm', { name: skill.name() })))) return;
    skill.delete().then(
      () => this.load(),
      () => {
        /* app.request already showed the alert */
      }
    );
  }
}
