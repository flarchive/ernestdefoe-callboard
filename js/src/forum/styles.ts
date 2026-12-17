let loading: Promise<void> | null = null;

/**
 * Callboard's page styles: part of the board's chunk, added once beside the
 * first board page or window that opens (never part of forum.css).
 */
export function loadStyles() {
  return (loading ??= import('./generated/pagesCss').then(({ default: css }) => {
    if (document.getElementById('callboard-styles')) return;
    const style = document.createElement('style');
    style.id = 'callboard-styles';
    style.textContent = css;
    document.head.appendChild(style);
  }));
}
