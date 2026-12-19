import { evaluatePromotionCaps, PromotionCapLine, PromotionCapRule } from './promotionCap';

export type ScheduleMode = 'no_time_restriction' | 'fixed_date_time_window' | 'recurring';

export interface ScheduleDefinition {
    schedule_mode: ScheduleMode | string;
    timezone?: string;
    whole_day?: boolean;
    start_date?: string;
    start_time?: string;
    start_occurrence?: 'first' | 'second' | null;
    end_date?: string;
    end_time?: string;
    end_occurrence?: 'first' | 'second' | null;
    recurrence?: unknown;
}

export interface ResolvedLocalTime {
    status: 'valid' | 'missing_dst_time' | 'ambiguous_dst_time' | 'invalid_date' | 'invalid_timezone';
    error?: string;
    local_datetime?: string;
    timezone?: string;
    utc_instant?: string;
    utc_timestamp_seconds?: number;
    offset_seconds?: number;
    offset_iso?: string;
    offset_label?: string;
    occurrence?: 'first' | 'second' | null;
    is_ambiguous?: boolean;
    occurrences?: {
        first: ResolvedLocalTime;
        second: ResolvedLocalTime;
    };
}

function getLocalPartsInZone(utcMs: number, timeZone: string): {
    year: number;
    month: number;
    day: number;
    hour: number;
    minute: number;
    second: number;
    tzAbbr: string;
} {
    const dtf = new Intl.DateTimeFormat('en-GB', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
        timeZoneName: 'short',
    });
    const parts = dtf.formatToParts(new Date(utcMs));
    const map: Record<string, string> = {};
    for (const p of parts) {
        map[p.type] = p.value;
    }
    const hour = Number(map.hour) === 24 ? 0 : Number(map.hour);
    return {
        year: Number(map.year),
        month: Number(map.month),
        day: Number(map.day),
        hour,
        minute: Number(map.minute),
        second: Number(map.second),
        tzAbbr: map.timeZoneName ?? '',
    };
}

function pad2(n: number): string {
    return String(n).padStart(2, '0');
}

function formatPartsAsLocal(p: ReturnType<typeof getLocalPartsInZone>): string {
    return `${p.year}-${pad2(p.month)}-${pad2(p.day)} ${pad2(p.hour)}:${pad2(p.minute)}:${pad2(p.second)}`;
}

export function resolveLocalScheduleTime(
    date: string,
    time: string,
    timezone: string,
    occurrence: 'first' | 'second' | null = null,
): ResolvedLocalTime {
    try {
        new Intl.DateTimeFormat('en-GB', { timeZone: timezone });
    } catch {
        return { status: 'invalid_timezone', error: `Unsupported or invalid IANA timezone: ${timezone}` };
    }

    if (!/^\d{4}-\d{2}-\d{2}$/.test(date)) {
        return { status: 'invalid_date', error: `Invalid local date format: ${date}` };
    }

    const timeMatch = /^(\d{2}):(\d{2})(?::(\d{2}))?$/.exec(time);
    if (!timeMatch) {
        return { status: 'invalid_date', error: `Invalid local time format: ${time}` };
    }
    const h = Number(timeMatch[1]);
    const i = Number(timeMatch[2]);
    const s = timeMatch[3] ? Number(timeMatch[3]) : 0;
    if (h < 0 || h > 23 || i < 0 || i > 59 || s < 0 || s > 59) {
        return { status: 'invalid_date', error: `Invalid local time: ${time}` };
    }

    const [year, month, day] = date.split('-').map(Number);
    const check = new Date(Date.UTC(year, month - 1, day));
    if (check.getUTCFullYear() !== year || check.getUTCMonth() !== month - 1 || check.getUTCDate() !== day) {
        return { status: 'invalid_date', error: `Calendar date does not exist: ${date}` };
    }

    const targetLocal = `${date} ${pad2(h)}:${pad2(i)}:${pad2(s)}`;
    const naiveUtcMs = Date.UTC(year, month - 1, day, h, i, s);

    // Probe offsets from -12h to +14h around naiveUtcMs (in 1h/30m steps, plus exact +/- 1h for DST)
    const matchingInstants: number[] = [];
    for (let offsetMin = -720; offsetMin <= 840; offsetMin += 30) {
        const candidateMs = naiveUtcMs - offsetMin * 60000;
        const parts = getLocalPartsInZone(candidateMs, timezone);
        if (formatPartsAsLocal(parts) === targetLocal) {
            if (!matchingInstants.includes(candidateMs)) {
                matchingInstants.push(candidateMs);
            }
        }
    }

    matchingInstants.sort((a, b) => a - b);

    if (matchingInstants.length === 0) {
        return {
            status: 'missing_dst_time',
            error: `Local time ${targetLocal} does not exist in ${timezone} due to daylight saving transition.`,
            local_datetime: targetLocal,
            timezone,
        };
    }

    const formatResolved = (utcMs: number): ResolvedLocalTime => {
        const parts = getLocalPartsInZone(utcMs, timezone);
        const offsetSeconds = Math.round((naiveUtcMs - utcMs) / 1000);
        const sign = offsetSeconds >= 0 ? '+' : '-';
        const abs = Math.abs(offsetSeconds);
        const oh = Math.floor(abs / 3600);
        const om = Math.floor((abs % 3600) / 60);
        const offsetIso = `${sign}${pad2(oh)}:${pad2(om)}`;
        return {
            status: 'valid',
            local_datetime: targetLocal,
            timezone,
            utc_instant: new Date(utcMs).toISOString().replace('.000Z', 'Z'),
            utc_timestamp_seconds: Math.floor(utcMs / 1000),
            offset_seconds: offsetSeconds,
            offset_iso: offsetIso,
            offset_label: `${parts.tzAbbr} (UTC${offsetIso})`,
        };
    };

    if (matchingInstants.length > 1) {
        const first = formatResolved(matchingInstants[0]);
        const second = formatResolved(matchingInstants[1]);
        if (occurrence !== 'first' && occurrence !== 'second') {
            return {
                status: 'ambiguous_dst_time',
                error: `Local time ${targetLocal} occurs twice in ${timezone}. Explicit occurrence ('first' or 'second') is required.`,
                local_datetime: targetLocal,
                timezone,
                occurrences: { first, second },
            };
        }
        return {
            ...(occurrence === 'first' ? first : second),
            occurrence,
            is_ambiguous: true,
        };
    }

    return {
        ...formatResolved(matchingInstants[0]),
        occurrence: null,
        is_ambiguous: false,
    };
}

export function evaluateScheduledPromotion(
    lines: PromotionCapLine[],
    rule: PromotionCapRule & { schedule?: ScheduleDefinition; lifecycle_status?: string },
    context: {
        evaluation_instant_utc?: string;
        trusted_time_available?: boolean;
        allow_draft_preview?: boolean;
    } = {},
) {
    const trustedTimeAvailable = context.trusted_time_available ?? true;
    const evalUtc = context.evaluation_instant_utc;
    if (!trustedTimeAvailable || !evalUtc) {
        return {
            eligible: false,
            operational_eligible: false,
            reason_code: 'TRUSTED_TIME_UNAVAILABLE',
            temporal_status: 'trusted_time_unavailable',
            final_discount_pence: 0,
        };
    }

    const schedule = rule.schedule ?? { schedule_mode: 'no_time_restriction' };
    if (schedule.schedule_mode === 'recurring' || Boolean(schedule.recurrence)) {
        return {
            eligible: false,
            operational_eligible: false,
            reason_code: 'UNSUPPORTED_CAPABILITY',
            temporal_status: 'unsupported_capability',
            final_discount_pence: 0,
        };
    }

    if (schedule.schedule_mode === 'fixed_date_time_window') {
        const tz = schedule.timezone ?? 'Europe/London';
        const start = resolveLocalScheduleTime(
            schedule.start_date ?? '',
            schedule.whole_day ? '00:00' : (schedule.start_time ?? ''),
            tz,
            schedule.start_occurrence ?? null,
        );
        if (start.status !== 'valid') {
            return {
                eligible: false,
                operational_eligible: false,
                reason_code: start.status.toUpperCase(),
                temporal_status: 'invalid_schedule',
                final_discount_pence: 0,
            };
        }

        let endDate = schedule.end_date ?? '';
        if (schedule.whole_day && /^\d{4}-\d{2}-\d{2}$/.test(endDate)) {
            const [y, m, d] = endDate.split('-').map(Number);
            const next = new Date(Date.UTC(y, m - 1, d + 1));
            endDate = `${next.getUTCFullYear()}-${pad2(next.getUTCMonth() + 1)}-${pad2(next.getUTCDate())}`;
        }

        const end = resolveLocalScheduleTime(
            endDate,
            schedule.whole_day ? '00:00' : (schedule.end_time ?? ''),
            tz,
            schedule.end_occurrence ?? null,
        );
        if (end.status !== 'valid') {
            return {
                eligible: false,
                operational_eligible: false,
                reason_code: end.status.toUpperCase(),
                temporal_status: 'invalid_schedule',
                final_discount_pence: 0,
            };
        }

        const startTs = start.utc_timestamp_seconds!;
        const endTs = end.utc_timestamp_seconds!;
        if (endTs <= startTs) {
            return {
                eligible: false,
                operational_eligible: false,
                reason_code: 'INVALID_INTERVAL',
                temporal_status: 'invalid_schedule',
                final_discount_pence: 0,
            };
        }

        const evalTs = Math.floor(Date.parse(evalUtc) / 1000);
        if (evalTs < startTs) {
            return {
                eligible: false,
                operational_eligible: false,
                reason_code: 'UPCOMING',
                temporal_status: 'upcoming',
                final_discount_pence: 0,
            };
        }
        if (evalTs >= endTs) {
            return {
                eligible: false,
                operational_eligible: false,
                reason_code: 'EXPIRED',
                temporal_status: 'expired',
                final_discount_pence: 0,
            };
        }
    }

    const lifecycle = rule.lifecycle_status ?? 'published';
    const operationalAllowed = lifecycle === 'published';
    const previewAllowed = operationalAllowed || (lifecycle === 'draft' && Boolean(context.allow_draft_preview));

    if (!previewAllowed) {
        return {
            eligible: false,
            operational_eligible: false,
            reason_code: 'LIFECYCLE_BLOCKED',
            final_discount_pence: 0,
        };
    }

    const { schedule: _s, lifecycle_status: _l, ...capRule } = rule;
    const capResult = evaluatePromotionCaps(lines, capRule, context);
    return {
        ...capResult,
        operational_eligible: operationalAllowed && capResult.eligible,
    };
}
