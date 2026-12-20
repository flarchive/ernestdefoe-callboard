/*
 * The one lazy chunk: every page and window. One entry on purpose: two chunks
 * sharing a module would make webpack emit a shared chunk under a numbered name.
 */
export { default as BoardPage } from './BoardPage';
export { default as PostPage } from './PostPage';
export { default as UserCallboardPage } from './UserCallboardPage';
