import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import extractText from 'flarum/common/utils/extractText';
import type { CallboardSkill } from '../../common/models';
import { t } from '../util';

interface SkillInputAttrs extends ComponentAttrs {
  value: string[];
  onchange: (value: string[]) => void;
  max: number;
  placeholder?: string;
  id?: string;
}

/**
 * Skill chips with an autocomplete: the skills in use that start with what was
 * typed (most used first), plus Dossier's names when Dossier is on. Enter or a
 * comma adds what was typed. Picked on pointerdown, so the tap that picks isn't
 * lost to the field's blur (iOS); the list sits under the field (top: 100%).
 */
export default class SkillInput extends Component<SkillInputAttrs> {
  typed = '';
  found: string[] = [];
  open = false;
  timer?: ReturnType<typeof setTimeout>;
  ticket = 0;

  view() {
    const value = this.attrs.value;

    return (
      <div className="CallboardSkillInput FormControl">
        {value.map((name) => this.chip(name))}
        {value.length >= this.attrs.max ? null : this.field()}
        {this.open && this.found.length ? this.list() : null}
      </div>
    );
  }

  chip(name: string) {
    return (
      <span className="CallboardSkillInput-chip">
        {name}
        <button
          type="button"
          className="CallboardSkillInput-remove"
          aria-label={extractText(t('skills.remove', { name }))}
          onclick={() => this.remove(name)}
        >
          <Icon name="fas fa-xmark" />
        </button>
      </span>
    );
  }

  field() {
    return (
      <input
        id={this.attrs.id}
        className="CallboardSkillInput-field"
        value={this.typed}
        placeholder={this.attrs.value.length ? '' : this.attrs.placeholder || extractText(t('skills.placeholder'))}
        autocapitalize="off"
        autocomplete="off"
        aria-autocomplete="list"
        oninput={(e: InputEvent) => this.type((e.target as HTMLInputElement).value)}
        onkeydown={(e: KeyboardEvent) => this.key(e)}
        onblur={() => {
          this.open = false;
        }}
      />
    );
  }

  /** Picked on pointerdown, so the tap that picks isn't lost to the field's blur (iOS). */
  list() {
    return (
      <ul className="CallboardSkillInput-list" role="listbox">
        {this.found.map((name) => (
          <li
            role="option"
            onpointerdown={(e: PointerEvent) => {
              e.preventDefault();
              this.add(name);
            }}
          >
            {name}
          </li>
        ))}
      </ul>
    );
  }

  key(e: KeyboardEvent) {
    const field = e.target as HTMLInputElement;
    if (e.key === 'Enter' || e.key === ',') {
      e.preventDefault();
      const typed = field.value;
      // Cleared at once, not at the next redraw: a fast typist's next letters land in an empty field.
      field.value = '';
      this.add(typed);
    } else if (e.key === 'Backspace' && !field.value && this.attrs.value.length) {
      this.remove(this.attrs.value[this.attrs.value.length - 1]);
    }
  }

  type(text: string) {
    this.typed = text;
    if (text.includes(',')) {
      text.split(',').forEach((part) => this.add(part));
      return;
    }
    clearTimeout(this.timer);
    const q = text.trim();
    if (!q) {
      this.open = false;
      return;
    }
    this.timer = setTimeout(() => this.search(q), 250);
  }

  search(q: string) {
    const ticket = ++this.ticket;
    app.store.find<CallboardSkill[]>('callboard-skills', { filter: { q }, page: { limit: 8 } }).then(
      (skills) => {
        if (ticket !== this.ticket) return;
        const extra = (skills.payload?.meta?.suggestions as string[] | undefined) || [];
        const taken = new Set(this.attrs.value.map((n) => n.toLowerCase()));
        const names = [...skills.map((s) => s.name()), ...extra].filter(
          (n, i, all) => !taken.has(n.toLowerCase()) && all.findIndex((x) => x.toLowerCase() === n.toLowerCase()) === i
        );
        this.found = names.slice(0, 8);
        this.open = true;
        m.redraw();
      },
      () => {
        // app.request already showed the alert: no suggestions, the field still takes typing.
        this.open = false;
        m.redraw();
      }
    );
  }

  add(name: string) {
    const clean = name.replace(/\s+/g, ' ').trim().slice(0, 40);
    this.typed = '';
    this.open = false;
    if (!clean || this.attrs.value.some((n) => n.toLowerCase() === clean.toLowerCase()) || this.attrs.value.length >= this.attrs.max) return;
    this.attrs.onchange([...this.attrs.value, clean]);
  }

  remove(name: string) {
    this.attrs.onchange(this.attrs.value.filter((n) => n !== name));
  }
}
