import { Check } from 'lucide-react';

export function FloatingToast({
    open,
    message,
    onUndo,
    onClose,
}: {
    open: boolean;
    message: string;
    onUndo?: () => void;
    onClose?: () => void;
}) {
    if (!open) return null;

    return (
        <div className="fixed bottom-6 left-1/2 z-50 flex -translate-x-1/2 items-center gap-3 rounded-full bg-[#1C3523] px-4 py-2.5 text-sm text-[#F8F5EB] shadow-xl transition-all duration-300 dark:bg-[#10271B]">
            <span className="flex h-6 w-6 items-center justify-center rounded-full bg-[#CADFA4] text-[#20301D]">
                <Check className="h-3.5 w-3.5" />
            </span>
            <span className="font-medium">{message}</span>
            {onUndo && (
                <button
                    type="button"
                    onClick={onUndo}
                    className="rounded-full bg-white/15 px-3 py-1 text-xs font-semibold hover:bg-white/25"
                >
                    Undo
                </button>
            )}
            {onClose && (
                <button
                    type="button"
                    onClick={onClose}
                    aria-label="Dismiss"
                    className="ml-1 text-xs text-[#9DB09B] hover:text-white"
                >
                    ✕
                </button>
            )}
        </div>
    );
}
