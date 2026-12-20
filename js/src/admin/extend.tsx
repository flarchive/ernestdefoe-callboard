import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';
import extractText from 'flarum/common/utils/extractText';
import type Model from 'flarum/common/Model';
import SkillsEditor from './SkillsEditor';
import commonExtend from '../common/extend';

const t = (key: string) => app.translator.trans(`ernestdefoe-callboard.admin.${key}`);
const setting = (key: string) => `ernestdefoe-callboard.${key}`;

/** Tags for the linked discussions, keyed "t<id>" so the select keeps their order (numeric keys get re-sorted). */
function tagOptions(): Record<string, string> {
  const options: Record<string, string> = { none: extractText(t('settings.tag_none')) };
  app.store
    .all<Model>('tags')
    .filter((tag) => tag.attribute<number | null>('position') !== null && !tag.attribute<boolean>('isChild'))
    .sort((a, b) => (a.attribute<number>('position') || 0) - (b.attribute<number>('position') || 0))
    .forEach((tag) => (options[`t${tag.id()}`] = tag.attribute<string>('name')));
  return options;
}

export default [
  ...commonExtend,

  new Extend.Admin()
    .setting(() => ({ setting: setting('nav'), type: 'boolean', label: t('settings.nav') }), 200)
    .setting(() => ({ setting: setting('type_looking'), type: 'boolean', label: t('settings.type_looking') }), 189)
    .setting(() => ({ setting: setting('type_offering'), type: 'boolean', label: t('settings.type_offering') }), 188)
    .setting(() => ({ setting: setting('type_specialist'), type: 'boolean', label: t('settings.type_specialist') }), 187)
    .setting(() => ({ setting: setting('type_project'), type: 'boolean', label: t('settings.type_project') }), 186)
    .setting(
      () => ({
        setting: setting('default_days'),
        type: 'number',
        min: 0,
        max: 3650,
        label: t('settings.default_days'),
        help: t('settings.default_days_help'),
      }),
      170
    )
    .setting(
      () => ({ setting: setting('max_days'), type: 'number', min: 0, max: 3650, label: t('settings.max_days'), help: t('settings.max_days_help') }),
      160
    )
    .setting(
      () => ({
        setting: setting('max_active'),
        type: 'number',
        min: 0,
        max: 100,
        label: t('settings.max_active'),
        help: t('settings.max_active_help'),
      }),
      150
    )
    .setting(() => ({ setting: setting('posts_per_day'), type: 'number', min: 1, max: 1000, label: t('settings.posts_per_day') }), 149)
    .setting(() => ({ setting: setting('requests_per_day'), type: 'number', min: 1, max: 1000, label: t('settings.requests_per_day') }), 148)
    .setting(
      () => ({
        setting: setting('public_interest'),
        type: 'boolean',
        label: t('settings.public_interest'),
        help: t('settings.public_interest_help'),
      }),
      140
    )
    .setting(
      () => ({
        setting: setting('discussion_mode'),
        type: 'select',
        options: { click: extractText(t('settings.mode_click')), always: extractText(t('settings.mode_always')) },
        label: t('settings.discussion_mode'),
      }),
      130
    )
    .setting(
      () =>
        'flarum-tags' in (flarum.extensions || {})
          ? {
              setting: setting('discussion_tag'),
              type: 'select',
              options: tagOptions(),
              label: t('settings.discussion_tag'),
              help: t('settings.discussion_tag_help'),
            }
          : null,
      120
    )
    .customSetting(() => <SkillsEditor />, 100)
    .permission(
      () => ({ permission: 'ernestdefoe-callboard.view', icon: 'fas fa-thumbtack', label: t('permissions.view'), allowGuest: true }),
      'view',
      60
    )
    .permission(() => ({ permission: 'ernestdefoe-callboard.post', icon: 'fas fa-thumbtack', label: t('permissions.post') }), 'start', 60)
    .permission(() => ({ permission: 'ernestdefoe-callboard.request', icon: 'fas fa-hand', label: t('permissions.request') }), 'reply', 60)
    .permission(() => ({ permission: 'ernestdefoe-callboard.moderate', icon: 'fas fa-thumbtack', label: t('permissions.moderate') }), 'moderate', 60),
];
