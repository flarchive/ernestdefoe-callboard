import app from 'flarum/forum/app';
import FormModal, { type IFormModalAttrs } from 'flarum/common/components/FormModal';
import Button from 'flarum/common/components/Button';
import Select from 'flarum/common/components/Select';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import type Model from 'flarum/common/Model';
import type Mithril from 'mithril';
import type RequestError from 'flarum/common/utils/RequestError';
import type { CallboardPost } from '../../common/models';
import { t } from '../util';

interface Attrs extends IFormModalAttrs {
  post: CallboardPost;
}

/**
 * "Turn into a Garage team build": a draft build made through Garage's own API
 * (its rules apply: who may create, how many builds), linked to the post, and
 * the author taken to it to add photos and publish. Team invites wait for that:
 * Garage takes them only for published builds.
 */
export default class GarageModal extends FormModal<Attrs> {
  categories: Model[] | null = null;
  category = '';

  oninit(vnode: Mithril.Vnode<Attrs, this>) {
    super.oninit(vnode);
    app.store.find<Model[]>('garage-categories').then(
      (list) => {
        this.categories = [...list].sort((a, b) => (a.attribute<number>('position') || 0) - (b.attribute<number>('position') || 0));
        this.category = this.categories[0]?.id() || '';
        m.redraw();
      },
      () => {
        // app.request already showed the alert: an empty list instead of a spinner.
        this.categories = [];
        m.redraw();
      }
    );
  }

  className() {
    return 'CallboardGarageModal Modal--small';
  }

  title() {
    return t('garage.title');
  }

  content() {
    if (!this.categories) return <LoadingIndicator />;

    const options = Object.fromEntries(this.categories.map((c) => [`c${c.id()}`, c.attribute<string>('name')]));

    return (
      <div className="Modal-body">
        <div className="Form">
          <p className="helpText">{t('garage.intro')}</p>
          <div className="Form-group">
            <label for="cb-category">{t('garage.category')}</label>
            <Select id="cb-category" value={`c${this.category}`} options={options} onchange={(v: string) => (this.category = v.slice(1))} />
          </div>
          <div className="Form-group">
            <Button type="submit" className="Button Button--primary Button--block" loading={this.loading} disabled={!this.category}>
              {t('garage.create')}
            </Button>
          </div>
        </div>
      </div>
    );
  }

  async onsubmit(e: SubmitEvent) {
    e.preventDefault();
    const post = this.attrs.post;
    const category = app.store.getById('garage-categories', this.category)!;
    this.loading = true;
    this.alertAttrs = null;

    try {
      const draft = app.store.createRecord<Model>('garage-builds');
      const build =
        ((await draft.save({
          title: post.title(),
          tagline: post.summary().slice(0, 160),
          published: false,
          relationships: { category },
        })) as Model) || draft;
      await post.save({ garageBuild: Number(build.id()) });
      // Going to the build: close at once (hide() waits for its fade, which a page change cuts short).
      app.modal.close();
      m.route.set(app.route('garage.build', { id: `${build.id()}-${build.attribute('slug')}` }));
    } catch (error) {
      this.loading = false;
      this.onerror(error as RequestError);
    }
  }
}
