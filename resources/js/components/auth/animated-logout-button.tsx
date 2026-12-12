import { useState } from 'react';
import './logout-animation.css';

export type LogoutState = 'IDLE' | 'ANIMATING' | 'SUBMITTING' | 'COMPLETED' | 'FAILED';

interface AnimatedLogoutButtonProps {
    onLogout: () => Promise<void> | void;
    demoOnly?: boolean;
    className?: string;
}

export function AnimatedLogoutButton({
    onLogout,
    demoOnly = false,
    className = '',
}: AnimatedLogoutButtonProps) {
    const [state, setState] = useState<LogoutState>('IDLE');

    const handleActivate = () => {
        if (state !== 'IDLE' && state !== 'FAILED') return;

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) {
            setState('SUBMITTING');
            Promise.resolve(onLogout()).finally(() => {
                if (demoOnly) setState('IDLE');
            });
            return;
        }

        setState('ANIMATING');
        window.setTimeout(() => {
            setState('SUBMITTING');
            Promise.resolve(onLogout())
                .then(() => {
                    if (demoOnly) setState('IDLE');
                })
                .catch(() => {
                    setState('FAILED');
                });
        }, 1150);
    };

    const isAnimating = state === 'ANIMATING';
    const isBusy = state === 'ANIMATING' || state === 'SUBMITTING';

    return (
        <div className={`relative inline-block overflow-visible ${isAnimating ? 'logout-animating' : ''} ${className}`}>
            <button
                type="button"
                disabled={isBusy}
                aria-busy={isBusy}
                data-test="logout-button"
                onClick={handleActivate}
                className="logout-btn-body group relative flex h-[38px] w-[172px] items-center justify-between overflow-visible rounded-[8px] border border-[#141420] bg-[#202033] px-3.5 text-xs font-semibold text-white shadow-sm transition-transform duration-100 hover:bg-[#282840] active:scale-[0.98] disabled:opacity-90 dark:border-[#171725] dark:bg-[#F7F7FA] dark:text-[#202033] dark:hover:bg-[#ECECF2]"
            >
                <span className="select-none">Log Out</span>

                <svg
                    aria-hidden="true"
                    viewBox="0 0 80 42"
                    className="pointer-events-none h-8 w-16 overflow-visible"
                >
                    {/* Doorway interior */}
                    <rect x="46" y="4" width="22" height="34" rx="2" fill="#121224" stroke="#4540AD" strokeWidth="1.5" />

                    {/* Moving Door Panel */}
                    <g className="logout-door-leaf">
                        <rect x="46" y="4" width="22" height="34" rx="2" fill="#625BE8" stroke="#4540AD" strokeWidth="1.5" />
                        <line x1="49" y1="7" x2="49" y2="35" stroke="#A9A4FF" strokeWidth="1" opacity="0.5" />
                        <circle cx="51" cy="21" r="1.8" fill="#D3D0FF" />
                    </g>

                    {/* Impact lines */}
                    <g className="logout-impact" opacity="0">
                        <line x1="42" y1="12" x2="36" y2="9" stroke="#A9A4FF" strokeWidth="1.5" strokeLinecap="round" />
                        <line x1="41" y1="21" x2="34" y2="21" stroke="#A9A4FF" strokeWidth="1.5" strokeLinecap="round" />
                        <line x1="42" y1="30" x2="36" y2="33" stroke="#A9A4FF" strokeWidth="1.5" strokeLinecap="round" />
                    </g>

                    {/* Walking Character */}
                    <g className="logout-char-group">
                        <circle cx="18" cy="10" r="4" fill="#7770EF" />
                        <path d="M18 14 L18 25" stroke="#7770EF" strokeWidth="3" strokeLinecap="round" />
                        <path d="M18 16 L24 22" stroke="#625BD6" strokeWidth="2.4" strokeLinecap="round" className="logout-arm" />
                        <path d="M18 25 L14 35" stroke="#625BD6" strokeWidth="2.6" strokeLinecap="round" className="logout-leg-l" />
                        <path d="M18 25 L22 35" stroke="#7770EF" strokeWidth="2.6" strokeLinecap="round" className="logout-leg-r" />
                    </g>

                    {/* Falling Character */}
                    <g className="logout-fall-group" opacity="0">
                        <circle cx="18" cy="10" r="4" fill="#7770EF" />
                        <path d="M18 14 L18 25" stroke="#7770EF" strokeWidth="3" strokeLinecap="round" />
                        <path d="M18 16 L24 20" stroke="#625BD6" strokeWidth="2.4" strokeLinecap="round" />
                        <path d="M18 25 L13 34" stroke="#625BD6" strokeWidth="2.6" strokeLinecap="round" />
                        <path d="M18 25 L23 34" stroke="#7770EF" strokeWidth="2.6" strokeLinecap="round" />
                    </g>
                </svg>
            </button>
        </div>
    );
}
