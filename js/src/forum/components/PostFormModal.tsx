import app from 'flarum/forum/app';
import FormModal, { type IFormModalAttrs } from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';
import Select from 'flarum/common/components/Select';
import extractText from 'flarum/common/utils/extractText';
import Stream from 'flarum/common/utils/Stream';
import type RequestError from 'flarum/common/utils/RequestError';
import type Mithril from 'mithril';
import SkillInput from './SkillInput';
import type { CallboardPost } from '../../common/models';
import { t, postUrl, enabledTypes, colors } from '../util';

interface Attrs extends IFormModalAttrs {
  post?: CallboardPost;
}

const PRESETS = [14, 30, 60, 90];

/**
 * Write or edit a post. Fields are read from the form when it is sent, so a
 * phone's autocorrect still holding the last word can't drop it. A new post
 * goes to its page; an edit closes the window.
 */
export default class PostFormModal extends FormModal<Attrs> {
  title_!: Stream<string>;
  summary!: Stream<string>;
  details!: Stream<string>;
  type!: Stream<string>;
  pay!: Stream<string>;
  ends!: Stream<string>;
  color!: Stream<string>;
  skills!: string[];
  discussion!: Stream<boolean>;

  oninit(vnode: Mithril.Vnode<Attrs, this>) {
    super.oninit(vnode);
    const post = this.attrs.post;
    this.title_ = Stream(post?.title() || '');
    this.summary = Stream(post?.summary() || '');
    this.details = Stream(post?.details() || '');
    this.type = Stream(post?.type() || enabledTypes()[0] || 'looking');
    this.pay = Stream(post?.compensation() || '');
    this.ends = Stream(post ? 'keep' : String(app.forum.attribute<number>('callboardDefaultDays')));
    this.color = Stream(post?.color() || '');
    this.skills = post ? post.skills().map((s) => s.name) : [];
    this.discussion = Stream(true);
  }

  className() {
    return 'CallboardFormModal Modal--medium';
  }

  title() {
    return this.attrs.post ? t('form.edit_title') : t('form.new_title');
  }

  endOptions(): Record<string, string> {
    const max = app.forum.attribute<number>('callboardMaxDays');
    const options: Record<string, string> = {};
    const post = this.attrs.post;
    if (post)
      options.keep = extractText(post.expiresAt() ? t('form.ends_keep', { date: dayjs(post.expiresAt()!).format('LL') }) : t('form.ends_keep_none'));
    PRESETS.filter((d) => !max || d <= max).forEach((d) => (options[String(d)] = extractText(t('form.ends_days', { count: d }))));
    if (max && !PRESETS.includes(max)) options[String(max)] = extractText(t('form.ends_days', { count: max }));
    if (!max) options['0'] = extractText(t('form.ends_never'));
    const fallback = String(app.forum.attribute<number>('callboardDefaultDays'));
    if (!post && !(fallback in options))
      options[fallback] = extractText(fallback === '0' ? t('form.ends_never') : t('form.ends_days', { count: Number(fallback) }));
    return options;
  }

  /** A labelled field; `extra` sits at the label's right (a counter). */
  field(id: string, label: string, control: Mithril.Children, extra?: Mithril.Children) {
    return (
      <div className="Form-group">
        <label for={id}>
          {t(`form.${label}`)} {extra}
        </label>
        {control}
      </div>
    );
  }

  content() {
    return (
      <div className="Modal-body">
        <div className="Form">
          {this.textFields()}
          {this.choiceFields()}
          {this.field(
            'cb-details',
            'details',
            <textarea
              id="cb-details"
              className="FormControl"
              rows={6}
              maxlength="5000"
              placeholder={extractText(t('form.details_placeholder'))}
              bidi={this.details}
            />
          )}
          <div className="CallboardFormModal-row">
            {this.field('cb-ends', 'ends', <Select id="cb-ends" value={this.ends()} options={this.endOptions()} onchange={this.ends} />)}
            {this.swatches()}
          </div>
          {this.discussionChoice()}
          <div className="Form-group">
            <Button type="submit" className="Button Button--primary Button--block" loading={this.loading}>
              {this.attrs.post ? t('form.save') : t('form.submit')}
            </Button>
          </div>
        </div>
      </div>
    );
  }

  /** Title and summary (read from the form when it is sent). */
  textFields() {
    return [
      this.field('cb-title', 'title', <input id="cb-title" className="FormControl" maxlength="120" bidi={this.title_} />),
      this.field(
        'cb-summary',
        'summary',
        <textarea id="cb-summary" className="FormControl" rows={2} maxlength="280" bidi={this.summary} />,
        <span className="CallboardFormModal-count">{this.summary().length} / 280</span>
      ),
    ];
  }

  /** Type, paid or volunteer, and skills. */
  choiceFields() {
    const types = Object.fromEntries(enabledTypes().map((type) => [type, extractText(t(`type.${type}`))]));
    const pays = {
      '': extractText(t('form.pay_none')),
      paid: extractText(t('compensation.paid')),
      volunteer: extractText(t('compensation.volunteer')),
    };

    return [
      <div className="CallboardFormModal-row">
        {this.field('cb-type', 'type', <Select id="cb-type" value={this.type()} options={types} onchange={this.type} />)}
        {this.field('cb-pay', 'pay', <Select id="cb-pay" value={this.pay()} options={pays} onchange={this.pay} />)}
      </div>,
      this.field(
        'cb-skills',
        'skills',
        <SkillInput id="cb-skills" value={this.skills} max={8} onchange={(skills: string[]) => (this.skills = skills)} />,
        <span className="CallboardFormModal-count">{this.skills.length} / 8</span>
      ),
    ];
  }

  swatches() {
    return (
      <div className="Form-group">
        <label>{t('form.color')}</label>
        <div className="CallboardSwatches" role="radiogroup" aria-label={extractText(t('form.color'))}>
          {colors().map((c) => (
            <button
              type="button"
              role="radio"
              aria-checked={this.color() === c ? 'true' : 'false'}
              aria-label={extractText(t(`colors.${c}`))}
              className={`CallboardSwatch CallboardNote--${c}` + (this.color() === c ? ' active' : '')}
              onclick={() => this.color(c)}
            />
          ))}
        </div>
      </div>
    );
  }

  discussionChoice() {
    if (this.attrs.post) return null;
    if (app.forum.attribute('callboardDiscussionMode') === 'always') return <p className="helpText">{t('form.discussion_always')}</p>;
    if (!app.forum.attribute('canStartDiscussion') || !app.forum.attribute('callboardDiscussionReady')) return null;
    return (
      <div className="Form-group">
        <label className="checkbox">
          <input type="checkbox" checked={this.discussion()} onchange={(e: Event) => this.discussion((e.target as HTMLInputElement).checked)} />
          {t('form.discussion')}
        </label>
      </div>
    );
  }

  onsubmit(e: SubmitEvent) {
    e.preventDefault();
    // Read from the form itself: a phone's keyboard may still hold the last word it is correcting.
    const form = e.target as HTMLFormElement;
    const value = (id: string) => (form.querySelector(`#${id}`) as HTMLInputElement | null)?.value ?? '';
    const typedSkill = (form.querySelector('.CallboardSkillInput-field') as HTMLInputElement | null)?.value.trim();
    const skills = typedSkill ? [...this.skills, typedSkill] : this.skills;

    const data: Record<string, unknown> = {
      title: value('cb-title'),
      summary: value('cb-summary'),
      details: value('cb-details') || null,
      type: this.type(),
      compensation: this.pay() || null,
      skills,
      color: this.color() || null,
    };
    if (this.ends() !== 'keep') data.endsIn = Number(this.ends());
    if (
      !this.attrs.post &&
      this.discussion() &&
      app.forum.attribute('callboardDiscussionMode') !== 'always' &&
      app.forum.attribute('canStartDiscussion') &&
      app.forum.attribute('callboardDiscussionReady')
    )
      data.startDiscussion = true;

    this.loading = true;
    this.alertAttrs = null;
    const record = this.attrs.post || app.store.createRecord<CallboardPost>('callboard-posts');

    record.save(data).then(
      (saved) => {
        if (this.attrs.post) {
          this.hide();
          return;
        }
        // Going to the new page: close at once (hide() waits for its fade, which a page change cuts short).
        app.modal.close();
        m.route.set(postUrl((saved as CallboardPost) || record));
      },
      (error: RequestError) => {
        this.loading = false;
        this.onerror(error);
      }
    );
  }
}
