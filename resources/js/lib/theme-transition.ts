import { flushSync } from 'react-dom';
import { motionDurations } from './motion-config';

export function triggerThemeCircularReveal(
    applyTheme: () => void,
    triggerEl?: HTMLElement | null,
): void {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const doc = document as Document & {
        startViewTransition?: (cb: () => void) => { ready: Promise<void>; finished: Promise<void> };
    };

    if (reduced || typeof doc.startViewTransition !== 'function') {
        applyTheme();
        return;
    }

    const rect = triggerEl?.getBoundingClientRect();
    const x = rect ? rect.left + rect.width / 2 : window.innerWidth / 2;
    const y = rect ? rect.top + rect.height / 2 : 32;
    const endRadius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y),
    );

    document.documentElement.setAttribute('data-theme-transition', 'true');

    const transition = doc.startViewTransition(() => {
        flushSync(() => {
            applyTheme();
        });
    });

    transition.ready
        .then(() => {
            document.documentElement.animate(
                {
                    clipPath: [
                        `circle(0px at ${x}px ${y}px)`,
                        `circle(${endRadius}px at ${x}px ${y}px)`,
                    ],
                },
                {
                    duration: motionDurations.themeReveal,
                    easing: 'cubic-bezier(0.65, 0, 0.35, 1)',
                    pseudoElement: '::view-transition-new(root)',
                },
            );
        })
        .catch(() => {
            // Fallback already committed via applyTheme
        });

    transition.finished.finally(() => {
        document.documentElement.removeAttribute('data-theme-transition');
    });
}
