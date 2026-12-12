import { useEffect, useRef, useState } from 'react';

interface AnimatedNumberProps {
    value: number;
    duration?: number;
    format?: 'integer' | 'gbp' | 'percent';
    className?: string;
}

export function AnimatedNumber({
    value,
    duration = 650,
    format = 'integer',
    className = '',
}: AnimatedNumberProps) {
    const [display, setDisplay] = useState(value);
    const prevRef = useRef(value);

    useEffect(() => {
        const from = prevRef.current;
        if (from === value) return;

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) {
            setDisplay(value);
            prevRef.current = value;
            return;
        }

        let raf = 0;
        const start = performance.now();
        const tick = (now: number) => {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            setDisplay(from + (value - from) * eased);
            if (t < 1) {
                raf = requestAnimationFrame(tick);
            } else {
                prevRef.current = value;
            }
        };
        raf = requestAnimationFrame(tick);
        return () => cancelAnimationFrame(raf);
    }, [value, duration]);

    const formatted = (() => {
        if (format === 'gbp') {
            return new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(
                Math.round(display) / 100,
            );
        }
        if (format === 'percent') {
            return `${Math.round(display)}%`;
        }
        return Math.round(display).toLocaleString('en-GB');
    })();

    return <span className={`tabular-nums ${className}`}>{formatted}</span>;
}
