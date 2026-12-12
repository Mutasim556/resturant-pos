interface AuthSphereProps {
    size: number;
    className?: string;
}

export function AuthSphere({ size, className = '' }: AuthSphereProps) {
    return (
        <div
            aria-hidden="true"
            className={`pointer-events-none select-none rounded-full ${className}`}
            style={{
                width: size,
                height: size,
                background:
                    'radial-gradient(circle at 30% 28%, #93c5fd 0%, #3b82f6 28%, #1d4ed8 62%, #091e4a 100%)',
                boxShadow: '0 24px 48px -12px rgba(4, 15, 42, 0.55), inset -8px -10px 24px rgba(5, 18, 52, 0.65)',
            }}
        >
            <svg viewBox="0 0 100 100" className="h-full w-full opacity-25">
                <ellipse cx="50" cy="50" rx="48" ry="18" fill="none" stroke="#bfdbfe" strokeWidth="0.8" />
                <ellipse cx="50" cy="50" rx="18" ry="48" fill="none" stroke="#bfdbfe" strokeWidth="0.8" />
                <ellipse cx="50" cy="50" rx="34" ry="48" fill="none" stroke="#93c5fd" strokeWidth="0.6" />
            </svg>
        </div>
    );
}
