import Extend from 'flarum/common/extenders';
import { CallboardInterest, CallboardPost, CallboardSkill } from './models';

/** Callboard's models, shared by the forum and the admin. */
export default [
  new Extend.Store().add('callboard-posts', CallboardPost).add('callboard-interests', CallboardInterest).add('callboard-skills', CallboardSkill),
];
