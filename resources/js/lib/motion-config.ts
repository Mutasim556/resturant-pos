export const motionDurations = {
    fast: 0.12,
    hover: 0.18,
    standard: 0.24,
    navigation: 0.28,
    page: 0.32,
    themeReveal: 650,
} as const;

export const motionEasings = {
    primary: [0.22, 1, 0.36, 1] as const,
    standard: [0.4, 0, 0.2, 1] as const,
} as const;

export const motionSprings = {
    sidebar: {
        type: 'spring' as const,
        stiffness: 350,
        damping: 30,
        mass: 0.8,
    },
} as const;
