import app from 'flarum/forum/app';
import type { CallboardPost } from '../../common/models';
import PostFormModal from './PostFormModal';

/** The post form (a guest is asked to log in first). */
export function openPostForm(post?: CallboardPost) {
  if (!app.session.user) {
    app.modal.show(() => import('flarum/forum/components/LogInModal'));
    return;
  }
  app.modal.show(PostFormModal, { post });
}
