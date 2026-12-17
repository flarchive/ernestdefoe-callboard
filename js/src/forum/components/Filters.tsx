import type Mithril from 'mithril';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Select from 'flarum/common/components/Select';
import Button from 'flarum/common/components/Button';
import extractText from 'flarum/common/utils/extractText';
import SkillInput from './SkillInput';
import { t, enabledTypes } from '../util';

export interface BoardFilters {
  q: string;
  type: string;
  pay: string;
  skills: string[];
  state: string;
  sort: string;
}

export const DEFAULTS: BoardFilters = { q: '', type: '', pay: '', skills: [], state: 'active', sort: 'newest' };

export const SORTS: Record<string, string> = { newest: '-createdAt', ending: 'ending', interest: '-interestCount', activity: '-lastActivityAt' };

const STATES = ['active', 'open', 'discussing', 'filled', 'closed', 'expired', 'ended'];

interface Attrs extends ComponentAttrs {
  filters: BoardFilters;
  set: (changes: Partial<BoardFilters>) => void;
}

/** Type chips: one row that scrolls sideways on a phone. */
export class TypeChips extends Component<Attrs> {
  view() {
    const chip = (type: string) => (
      <button
        type="button"
        className={'CallboardChip' + (this.attrs.filters.type === type ? ' active' : '')}
        aria-pressed={this.attrs.filters.type === type ? 'true' : 'false'}
        onclick={() => this.attrs.set({ type })}
      >
        {type ? t(`type_short.${type}`) : t('filters.all')}
      </button>
    );
    return <div className="CallboardChips">{['', ...enabledTypes()].map(chip)}</div>;
  }
}

/** The selects: in the toolbar on a desktop, in the Filters window on a phone. */
export class FilterControls extends Component<Attrs & { stacked?: boolean }> {
  view() {
    const f = this.attrs.filters;
    const set = this.attrs.set;
    const label = (key: string, control: Mithril.Children) =>
      this.attrs.stacked ? (
        <div className="Form-group">
          <label>{t(`filters.${key}`)}</label>
          {control}
        </div>
      ) : (
        control
      );
    const options = (keys: string[], prefix: string) => Object.fromEntries(keys.map((k) => [k, extractText(t(`${prefix}.${k}`))]));

    return [
      label(
        'skills',
        <SkillInput
          value={f.skills}
          max={8}
          placeholder={extractText(t('filters.skills_placeholder'))}
          onchange={(skills: string[]) => set({ skills })}
        />
      ),
      label(
        'pay',
        <Select
          value={f.pay}
          options={{ '': extractText(t(this.attrs.stacked ? 'filters.any' : 'filters.any_pay')), ...options(['paid', 'volunteer'], 'compensation') }}
          onchange={(pay: string) => set({ pay })}
        />
      ),
      label('state', <Select value={f.state} options={options(STATES, 'filters.states')} onchange={(state: string) => set({ state })} />),
      label('sort', <Select value={f.sort} options={options(Object.keys(SORTS), 'filters.sorts')} onchange={(sort: string) => set({ sort })} />),
    ];
  }
}

/** How many filters differ from the board's defaults (the Filters button's count). */
export function changed(f: BoardFilters): number {
  return (f.pay ? 1 : 0) + (f.skills.length ? 1 : 0) + (f.state !== DEFAULTS.state ? 1 : 0) + (f.sort !== DEFAULTS.sort ? 1 : 0);
}

export function clearButton(set: Attrs['set']) {
  return (
    <Button className="Button" onclick={() => set({ pay: '', skills: [], state: DEFAULTS.state, sort: DEFAULTS.sort })}>
      {t('filters.clear')}
    </Button>
  );
}
