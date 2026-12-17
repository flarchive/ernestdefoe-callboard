import Model from 'flarum/common/Model';
import type User from 'flarum/common/models/User';

export interface CallboardSkillTag {
  name: string;
  slug: string;
}

export interface CallboardDiscussionLink {
  id: number;
  slug: string;
  commentCount: number;
  lastPostedAt: string | null;
}

export interface CallboardGarageCard {
  id: number;
  slug: string;
  title: string;
  stage: string;
  published: boolean;
}

export type CallboardState = 'open' | 'discussing' | 'filled' | 'closed' | 'expired';

/** A collaboration call on the board. */
export class CallboardPost extends Model {
  title() {
    return Model.attribute<string>('title').call(this);
  }
  slug() {
    return Model.attribute<string>('slug').call(this);
  }
  summary() {
    return Model.attribute<string>('summary').call(this);
  }
  details() {
    return Model.attribute<string | null>('details').call(this);
  }
  type() {
    return Model.attribute<string>('type').call(this);
  }
  compensation() {
    return Model.attribute<'paid' | 'volunteer' | null>('compensation').call(this);
  }
  color() {
    return Model.attribute<string>('color').call(this);
  }
  skills() {
    return Model.attribute<CallboardSkillTag[] | undefined>('skills').call(this) || [];
  }
  status() {
    return Model.attribute<'open' | 'discussing' | 'filled' | 'closed'>('status').call(this);
  }
  state() {
    return Model.attribute<CallboardState>('state').call(this);
  }
  expiresAt() {
    return Model.attribute<Date | null, string | null>('expiresAt', Model.transformDate).call(this);
  }
  interestCount() {
    return Model.attribute<number>('interestCount').call(this);
  }
  isHidden() {
    return Model.attribute<boolean>('isHidden').call(this);
  }
  createdAt() {
    return Model.attribute<Date | null, string | null>('createdAt', Model.transformDate).call(this);
  }
  discussion() {
    return Model.attribute<CallboardDiscussionLink | null>('discussion').call(this);
  }
  garage() {
    return Model.attribute<CallboardGarageCard | null>('garage').call(this);
  }
  viewerInterest() {
    return Model.attribute<{ id: number; status: string } | null>('viewerInterest').call(this);
  }
  canEdit() {
    return Model.attribute<boolean>('canEdit').call(this);
  }
  canDelete() {
    return Model.attribute<boolean>('canDelete').call(this);
  }
  canHide() {
    return Model.attribute<boolean>('canHide').call(this);
  }
  canRequest() {
    return Model.attribute<boolean>('canRequest').call(this);
  }
  canStartDiscussion() {
    return Model.attribute<boolean>('canStartDiscussion').call(this);
  }
  user(): User | null {
    return Model.hasOne<User>('user').call(this) || null;
  }
  active() {
    const state = this.state();
    return state === 'open' || state === 'discussing';
  }
}

/** "I'm interested": a member's request to collaborate on a post. */
export class CallboardInterest extends Model {
  message() {
    return Model.attribute<string | null | undefined>('message').call(this);
  }
  skill() {
    return Model.attribute<string | null>('skill').call(this);
  }
  status() {
    return Model.attribute<'pending' | 'accepted' | 'declined'>('status').call(this);
  }
  team() {
    return Model.attribute<'pending' | 'accepted' | null | undefined>('team').call(this);
  }
  createdAt() {
    return Model.attribute<Date | null, string | null>('createdAt', Model.transformDate).call(this);
  }
  canAnswer() {
    return Model.attribute<boolean>('canAnswer').call(this);
  }
  canDelete() {
    return Model.attribute<boolean>('canDelete').call(this);
  }
  user(): User | null {
    return Model.hasOne<User>('user').call(this) || null;
  }
  post(): CallboardPost | null {
    return Model.hasOne<CallboardPost>('post').call(this) || null;
  }
}

export class CallboardSkill extends Model {
  name() {
    return Model.attribute<string>('name').call(this);
  }
  slug() {
    return Model.attribute<string>('slug').call(this);
  }
  useCount() {
    return Model.attribute<number>('useCount').call(this);
  }
}
