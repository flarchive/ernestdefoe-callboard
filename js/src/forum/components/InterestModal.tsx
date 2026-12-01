import app from 'flarum/forum/app';
import FormModal, { type IFormModalAttrs } from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';
import Select from 'flarum/common/components/Select';
import extractText from 'flarum/common/utils/extractText';
import type RequestError from 'flarum/common/utils/RequestError';
import type { CallboardInterest, CallboardPost } from '../../common/models';
import { t } from '../util';

interface Attrs extends IFormModalAttrs {
  post: CallboardPost;
  onsent: (interest: CallboardInterest) => void;
}

/** "I'm interested": which of the post's skills you bring, and a short note only the author reads. */
export default class InterestModal extends FormModal<Attrs> {
  skill = '';

  className() {
    return 'CallboardInterestModal Modal--small';
  }

  title() {
    return t('interest.title');
  }

  content() {
    const skills = this.attrs.post.skills();
    const options: Record<string, string> = { '': extractText(t('interest.skill_none')) };
    skills.forEach((s, i) => (options[`s${i}`] = s.name));

    return (
      <div className="Modal-body">
        <div className="Form">
          <p className="helpText">{t('interest.intro', { title: this.attrs.post.title() })}</p>
          {skills.length ? (
            <div className="Form-group">
              <label for="cb-skill">{t('interest.skill')}</label>
              <Select id="cb-skill" value={this.skill} options={options} onchange={(v: string) => (this.skill = v)} />
            </div>
          ) : null}
          <div className="Form-group">
            <label for="cb-message">{t('interest.message')}</label>
            <textarea
              id="cb-message"
              className="FormControl"
              rows={4}
              maxlength="1000"
              placeholder={extractText(t('interest.message_placeholder'))}
            />
          </div>
          <p className="helpText CallboardPrivate">
            <i className="fas fa-lock" aria-hidden="true" /> {t('interest.private')}
          </p>
          <div className="Form-group">
            <Button type="submit" className="Button Button--primary Button--block" loading={this.loading}>
              {t('interest.send')}
            </Button>
          </div>
        </div>
      </div>
    );
  }

  onsubmit(e: SubmitEvent) {
    e.preventDefault();
    const form = e.target as HTMLFormElement;
    const message = (form.querySelector('#cb-message') as HTMLTextAreaElement).value;
    const index = this.skill ? Number(this.skill.slice(1)) : -1;
    const skill = index >= 0 ? this.attrs.post.skills()[index]?.name : null;

    this.loading = true;
    this.alertAttrs = null;
    app.store
      .createRecord<CallboardInterest>('callboard-interests')
      .save({ message: message || null, skill: skill || null, relationships: { post: this.attrs.post } })
      .then(
        (interest) => {
          this.attrs.onsent(interest as CallboardInterest);
          this.hide();
        },
        (error: RequestError) => {
          this.loading = false;
          this.onerror(error);
        }
      );
  }
}
