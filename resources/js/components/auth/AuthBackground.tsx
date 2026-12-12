export function AuthBackground() {
    return (
        <div
            aria-hidden="true"
            className="pointer-events-none fixed inset-0 overflow-hidden"
            style={{
                background:
                    'linear-gradient(135deg, #2859A5 0%, #194A96 38%, #0B2C63 75%, #092551 100%)',
            }}
        >
            <div className="absolute -top-32 -left-32 h-[420px] w-[420px] rounded-full bg-blue-300/10 blur-3xl" />
            <div className="absolute -bottom-40 -right-24 h-[520px] w-[520px] rounded-full bg-indigo-400/10 blur-3xl" />
            <div className="absolute top-1/4 right-12 h-64 w-64 rounded-full border border-white/5 bg-white/[0.02]" />
        </div>
    );
}
