import { motion, useReducedMotion } from 'motion/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type EntityCardVariant =
    | 'sage'
    | 'emerald'
    | 'blue'
    | 'violet'
    | 'amber'
    | 'coral'
    | 'rose'
    | 'teal';

export interface EntityCardPalette {
    surface: string;
    border: string;
    selectedBorder: string;
    headerGradient: string;
    iconBg: string;
    iconFg: string;
    primaryText: string;
    secondaryText: string;
    primaryAction: string;
    secondaryAction: string;
    badgeBg: string;
    badgeText: string;
    shadow: string;
}

export const ENTITY_CARD_PALETTES: Record<EntityCardVariant, EntityCardPalette> = {
    sage: {
        surface: 'bg-[#F7FAEF] dark:bg-[#19271C]',
        border: 'border-[#D7E5C4] dark:border-[#34452D]',
        selectedBorder: 'border-[#9AB875] ring-2 ring-[#9AB875]/35 dark:border-[#829B63] dark:ring-[#829B63]/35',
        headerGradient: 'bg-gradient-to-br from-[#E5F0D2] to-[#BAD68D] dark:from-[#263D24] dark:to-[#405C32]',
        iconBg: 'bg-[#A5C87B] dark:bg-[#698653]',
        iconFg: 'text-[#24432B] dark:text-[#F0F6E5]',
        primaryText: 'text-[#203324] dark:text-[#EFF3E9]',
        secondaryText: 'text-[#68785D] dark:text-[#A5B69C]',
        primaryAction: 'bg-[#24432B] text-white hover:bg-[#1b3421] dark:bg-[#CADFA4] dark:text-[#203324] dark:hover:bg-[#b8d38a]',
        secondaryAction: 'bg-[#F1F5E8] text-[#203324] border-[#D7E5C4] hover:bg-[#E5F0D2] dark:bg-[#293326] dark:text-[#EFF3E9] dark:border-[#34452D]',
        badgeBg: 'bg-[#E8F0D9] dark:bg-[#344B31]',
        badgeText: 'text-[#354735] dark:text-[#CADFA4]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(74,107,49,0.28)] hover:shadow-[0_18px_36px_-12px_rgba(74,107,49,0.38)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
    emerald: {
        surface: 'bg-[#F2FBF7] dark:bg-[#132620]',
        border: 'border-[#BCEAD5] dark:border-[#244C3E]',
        selectedBorder: 'border-[#10B981] ring-2 ring-[#10B981]/30 dark:border-[#34D399] dark:ring-[#34D399]/30',
        headerGradient: 'bg-gradient-to-br from-[#D1FAE5] to-[#86D7B5] dark:from-[#143D32] dark:to-[#205C47]',
        iconBg: 'bg-[#6BC9A3] dark:bg-[#297057]',
        iconFg: 'text-[#064E3B] dark:text-[#B9F6D9]',
        primaryText: 'text-[#064E3B] dark:text-[#E6F9F0]',
        secondaryText: 'text-[#2B6B56] dark:text-[#8CCBB2]',
        primaryAction: 'bg-[#065F46] text-white hover:bg-[#054d39] dark:bg-[#6EE7B7] dark:text-[#064E3B]',
        secondaryAction: 'bg-[#E6F7EF] text-[#064E3B] border-[#BCEAD5] dark:bg-[#1D3B31] dark:text-[#E6F9F0] dark:border-[#244C3E]',
        badgeBg: 'bg-[#D1FAE5] dark:bg-[#1F4A3B]',
        badgeText: 'text-[#065F46] dark:text-[#A7F3D0]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(16,185,129,0.25)] hover:shadow-[0_18px_36px_-12px_rgba(16,185,129,0.36)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
    blue: {
        surface: 'bg-[#F4F8FF] dark:bg-[#141F33]',
        border: 'border-[#C7DBFC] dark:border-[#263C63]',
        selectedBorder: 'border-[#3B82F6] ring-2 ring-[#3B82F6]/30 dark:border-[#60A5FA] dark:ring-[#60A5FA]/30',
        headerGradient: 'bg-gradient-to-br from-[#DBEAFE] to-[#93C5FD] dark:from-[#172C4B] dark:to-[#1E3F6E]',
        iconBg: 'bg-[#7BB3FA] dark:bg-[#295491]',
        iconFg: 'text-[#1E3A8A] dark:text-[#DBEAFE]',
        primaryText: 'text-[#1E3A8A] dark:text-[#EBF3FF]',
        secondaryText: 'text-[#44639E] dark:text-[#9AB7E8]',
        primaryAction: 'bg-[#1D4ED8] text-white hover:bg-[#1e40af] dark:bg-[#93C5FD] dark:text-[#1E3A8A]',
        secondaryAction: 'bg-[#EBF2FE] text-[#1E3A8A] border-[#C7DBFC] dark:bg-[#1C2C49] dark:text-[#EBF3FF] dark:border-[#263C63]',
        badgeBg: 'bg-[#DBEAFE] dark:bg-[#1F375E]',
        badgeText: 'text-[#1E40AF] dark:text-[#BFDBFE]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(59,130,246,0.25)] hover:shadow-[0_18px_36px_-12px_rgba(59,130,246,0.36)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
    violet: {
        surface: 'bg-[#F8F5FF] dark:bg-[#1F1833]',
        border: 'border-[#DDD4FC] dark:border-[#3A2B63]',
        selectedBorder: 'border-[#8B5CF6] ring-2 ring-[#8B5CF6]/30 dark:border-[#A78BFA] dark:ring-[#A78BFA]/30',
        headerGradient: 'bg-gradient-to-br from-[#EDE9FE] to-[#C4B5FD] dark:from-[#2C1F4D] dark:to-[#432E73]',
        iconBg: 'bg-[#B19DFA] dark:bg-[#573D93]',
        iconFg: 'text-[#4C1D95] dark:text-[#EDE9FE]',
        primaryText: 'text-[#4C1D95] dark:text-[#F3EFFF]',
        secondaryText: 'text-[#6D48AD] dark:text-[#BAA8EB]',
        primaryAction: 'bg-[#6D28D9] text-white hover:bg-[#5b21b6] dark:bg-[#C4B5FD] dark:text-[#4C1D95]',
        secondaryAction: 'bg-[#F2EEFE] text-[#4C1D95] border-[#DDD4FC] dark:bg-[#2B2147] dark:text-[#F3EFFF] dark:border-[#3A2B63]',
        badgeBg: 'bg-[#EDE9FE] dark:bg-[#382761]',
        badgeText: 'text-[#5B21B6] dark:text-[#DDD6FE]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(139,92,246,0.25)] hover:shadow-[0_18px_36px_-12px_rgba(139,92,246,0.36)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
    amber: {
        surface: 'bg-[#FFFBF0] dark:bg-[#292214]',
        border: 'border-[#F3DFAA] dark:border-[#524322]',
        selectedBorder: 'border-[#D97706] ring-2 ring-[#D97706]/30 dark:border-[#FBBF24] dark:ring-[#FBBF24]/30',
        headerGradient: 'bg-gradient-to-br from-[#FEF3C7] to-[#F5D477] dark:from-[#493B18] dark:to-[#675321]',
        iconBg: 'bg-[#EFC45B] dark:bg-[#7A6228]',
        iconFg: 'text-[#713F12] dark:text-[#FCE7A4]',
        primaryText: 'text-[#713F12] dark:text-[#FEF3C7]',
        secondaryText: 'text-[#8F5B23] dark:text-[#DFC684]',
        primaryAction: 'bg-[#B45309] text-white hover:bg-[#92400e] dark:bg-[#FDE68A] dark:text-[#713F12]',
        secondaryAction: 'bg-[#FEF6DC] text-[#713F12] border-[#F3DFAA] dark:bg-[#3A301B] dark:text-[#FEF3C7] dark:border-[#524322]',
        badgeBg: 'bg-[#FEF3C7] dark:bg-[#4F3F1B]',
        badgeText: 'text-[#92400E] dark:text-[#FDE68A]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(217,119,6,0.25)] hover:shadow-[0_18px_36px_-12px_rgba(217,119,6,0.36)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
    coral: {
        surface: 'bg-[#FFF6F2] dark:bg-[#2B1C18]',
        border: 'border-[#F4CEC1] dark:border-[#57362D]',
        selectedBorder: 'border-[#EA580C] ring-2 ring-[#EA580C]/30 dark:border-[#FB923C] dark:ring-[#FB923C]/30',
        headerGradient: 'bg-gradient-to-br from-[#FFE4D6] to-[#F2AC96] dark:from-[#492D25] dark:to-[#694034]',
        iconBg: 'bg-[#EBA18B] dark:bg-[#7D4D3F]',
        iconFg: 'text-[#7C2D12] dark:text-[#FFD4C2]',
        primaryText: 'text-[#7C2D12] dark:text-[#FFE8DF]',
        secondaryText: 'text-[#9E4C31] dark:text-[#E0AD9B]',
        primaryAction: 'bg-[#C2410C] text-white hover:bg-[#9a3412] dark:bg-[#FDBA74] dark:text-[#7C2D12]',
        secondaryAction: 'bg-[#FFEBE3] text-[#7C2D12] border-[#F4CEC1] dark:bg-[#3D2720] dark:text-[#FFE8DF] dark:border-[#57362D]',
        badgeBg: 'bg-[#FFE4D6] dark:bg-[#523228]',
        badgeText: 'text-[#9A3412] dark:text-[#FED7AA]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(234,88,12,0.25)] hover:shadow-[0_18px_36px_-12px_rgba(234,88,12,0.36)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
    rose: {
        surface: 'bg-[#FFF5F6] dark:bg-[#2B171D]',
        border: 'border-[#F8CCD2] dark:border-[#592936]',
        selectedBorder: 'border-[#E11D48] ring-2 ring-[#E11D48]/30 dark:border-[#FB7185] dark:ring-[#FB7185]/30',
        headerGradient: 'bg-gradient-to-br from-[#FFE4E6] to-[#FDA4AF] dark:from-[#4A1D29] dark:to-[#6E2A3C]',
        iconBg: 'bg-[#F98B9A] dark:bg-[#87344A]',
        iconFg: 'text-[#881337] dark:text-[#FFE4E6]',
        primaryText: 'text-[#881337] dark:text-[#FFE8EC]',
        secondaryText: 'text-[#A63554] dark:text-[#E0A3B2]',
        primaryAction: 'bg-[#BE123C] text-white hover:bg-[#9f1239] dark:bg-[#FDA4AF] dark:text-[#881337]',
        secondaryAction: 'bg-[#FFEBEF] text-[#881337] border-[#F8CCD2] dark:bg-[#3D2028] dark:text-[#FFE8EC] dark:border-[#592936]',
        badgeBg: 'bg-[#FFE4E6] dark:bg-[#54222F]',
        badgeText: 'text-[#9F1239] dark:text-[#FECDD3]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(225,29,72,0.25)] hover:shadow-[0_18px_36px_-12px_rgba(225,29,72,0.36)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
    teal: {
        surface: 'bg-[#F2FBFB] dark:bg-[#132626]',
        border: 'border-[#BCE7E5] dark:border-[#244C4A]',
        selectedBorder: 'border-[#0D9488] ring-2 ring-[#0D9488]/30 dark:border-[#2DD4BF] dark:ring-[#2DD4BF]/30',
        headerGradient: 'bg-gradient-to-br from-[#CCFBF1] to-[#7ADAD2] dark:from-[#133D3B] dark:to-[#1D5C58]',
        iconBg: 'bg-[#5CC7BE] dark:bg-[#276E6A]',
        iconFg: 'text-[#134E4A] dark:text-[#CCFBF1]',
        primaryText: 'text-[#134E4A] dark:text-[#E6FAF8]',
        secondaryText: 'text-[#2D6E6A] dark:text-[#8EC9C5]',
        primaryAction: 'bg-[#0F766E] text-white hover:bg-[#115e59] dark:bg-[#5EEAD4] dark:text-[#134E4A]',
        secondaryAction: 'bg-[#E6F8F6] text-[#134E4A] border-[#BCE7E5] dark:bg-[#1D3B39] dark:text-[#E6FAF8] dark:border-[#244C4A]',
        badgeBg: 'bg-[#CCFBF1] dark:bg-[#1C4A47]',
        badgeText: 'text-[#115E59] dark:text-[#99F6E4]',
        shadow: 'shadow-[0_10px_28px_-12px_rgba(13,148,136,0.25)] hover:shadow-[0_18px_36px_-12px_rgba(13,148,136,0.36)] dark:shadow-[0_12px_28px_-12px_rgba(0,0,0,0.55)]',
    },
};

interface AnimatedEntityCardProps {
    variant: EntityCardVariant;
    selected?: boolean;
    index?: number;
    children: ReactNode;
    className?: string;
}

export function AnimatedEntityCard({
    variant,
    selected = false,
    index = 0,
    children,
    className,
}: AnimatedEntityCardProps) {
    const prefersReducedMotion = useReducedMotion();
    const palette = ENTITY_CARD_PALETTES[variant];

    return (
        <motion.article
            layout={!prefersReducedMotion}
            initial={
                prefersReducedMotion
                    ? false
                    : { opacity: 0, y: 14, scale: 0.97 }
            }
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={
                prefersReducedMotion
                    ? undefined
                    : { opacity: 0, y: 8, scale: 0.96 }
            }
            transition={{
                duration: prefersReducedMotion ? 0 : 0.4,
                delay: prefersReducedMotion ? 0 : Math.min(index * 0.06, 0.4),
                ease: [0.22, 1, 0.36, 1],
            }}
            whileHover={
                prefersReducedMotion
                    ? undefined
                    : { y: -4, scale: 1.01 }
            }
            className={cn(
                'group relative flex flex-col justify-between overflow-hidden rounded-[22px] border transition-[border-color,box-shadow] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]',
                palette.surface,
                selected ? palette.selectedBorder : palette.border,
                palette.shadow,
                className,
            )}
        >
            {children}
        </motion.article>
    );
}
