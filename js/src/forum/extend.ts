import Extend from 'flarum/common/extenders';
import commonExtend from '../common/extend';
import { AnsweredNotification, ExpiringNotification, InterestNotification } from './notifications';
import { loadStyles } from './styles';

/** The board's components are one lazy chunk; its styles load beside it, so nothing shows unstyled. */
const page = (name: 'BoardPage' | 'PostPage' | 'UserCallboardPage') => () =>
  Promise.all([import('./components'), loadStyles()]).then(([chunk]) => ({ default: chunk[name] }));

export default [
  ...commonExtend,

  new Extend.Routes()
    .add('callboard', '/callboard', page('BoardPage'))
    .add('callboard.post', '/callboard/:id', page('PostPage'))
    .add('user.callboard', '/u/:username/callboard', page('UserCallboardPage')),

  new Extend.Notification()
    .add('callboardInterest', InterestNotification)
    .add('callboardAnswered', AnsweredNotification)
    .add('callboardExpiring', ExpiringNotification),
];
