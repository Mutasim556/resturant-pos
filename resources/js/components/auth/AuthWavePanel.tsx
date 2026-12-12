import { useEffect, useRef } from 'react';

interface AuthWavePanelProps {
    side: 'left' | 'right';
}

function easeInOutCubic(t: number): number {
    return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
}

function buildWavePath(p: number): string {
    // p = 0 -> left curved panel; p = 1 -> right mirrored curved panel
    // Sweeps across the 1000x640 viewBox with sinusoidal organic bow
    const sweep = Math.sin(p * Math.PI);
    if (p < 0.5) {
        const xBase = 470 + p * 680;
        const bow = 90 + sweep * 140;
        return `M 0 0 L ${xBase} 0 C ${xBase + bow} 190, ${xBase - bow * 0.4} 430, ${xBase - 40} 640 L 0 640 Z`;
    }
    const q = 1 - p;
    const xBase = 530 - q * 680;
    const bow = 90 + sweep * 140;
    return `M 1000 0 L ${xBase} 0 C ${xBase - bow} 190, ${xBase + bow * 0.4} 430, ${xBase + 40} 640 L 1000 640 Z`;
}

export function AuthWavePanel({ side }: AuthWavePanelProps) {
    const pathRef = useRef<SVGPathElement | null>(null);
    const progressRef = useRef<number>(side === 'left' ? 0 : 1);

    useEffect(() => {
        const target = side === 'left' ? 0 : 1;
        const start = progressRef.current;
        if (start === target) {
            if (pathRef.current) {
                pathRef.current.setAttribute('d', buildWavePath(target));
            }
            return;
        }

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) {
            progressRef.current = target;
            pathRef.current?.setAttribute('d', buildWavePath(target));
            return;
        }

        let rafId = 0;
        const duration = 800;
        const startTime = performance.now();

        const tick = (now: number) => {
            const elapsed = Math.min(1, (now - startTime) / duration);
            const eased = easeInOutCubic(elapsed);
            const current = start + (target - start) * eased;
            progressRef.current = current;
            pathRef.current?.setAttribute('d', buildWavePath(current));

            if (elapsed < 1) {
                rafId = requestAnimationFrame(tick);
            }
        };

        rafId = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(rafId);
    }, [side]);

    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 1000 640"
            preserveAspectRatio="none"
            className="pointer-events-none absolute inset-0 hidden h-full w-full md:block"
        >
            <defs>
                <linearGradient id="authWaveGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stopColor="#2859A5" />
                    <stop offset="50%" stopColor="#194A96" />
                    <stop offset="100%" stopColor="#0B2C63" />
                </linearGradient>
            </defs>
            <path
                ref={pathRef}
                d={buildWavePath(side === 'left' ? 0 : 1)}
                fill="url(#authWaveGrad)"
            />
        </svg>
    );
}
