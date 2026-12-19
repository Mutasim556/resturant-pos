import { evaluatePromotionCaps, PromotionCapLine, PromotionCapRule } from './promotionCap';
import { resolveLocalScheduleTime } from './promotionSchedule';

export interface RecurringWindow {
    window_id?: string;
    start_time: string;
    end_time: string;
    ends_following_day?: boolean;
}

export interface RecurringScheduleDefinition {
    schedule_mode: 'daily' | 'selected_weekdays' | 'holiday_only' | string;
    timezone?: string;
    weekdays?: number[];
    all_day?: boolean;
    windows?: RecurringWindow[];
    effective_start_date?: string | null;
    effective_end_date?: string | null;
    missing_time_policy?: 'skip' | 'block';
    repeated_time_policy?: 'first' | 'second' | null;
    blackout_dates?: string[];
    special_overrides?: Record<string, { no_occurrence?: boolean; all_day?: boolean; windows?: RecurringWindow[] }>;
    holiday_calendar?: {
        calendar_version?: string;
        coverage_start: string;
        coverage_end: string;
        dates?: string[];
        ranges?: Array<{ start: string; end: string }>;
    } | null;
}

function addDays(dateStr: string, days: number): string {
    const [y, m, d] = dateStr.split('-').map(Number);
    const dt = new Date(Date.UTC(y, m - 1, d + days));
    return `${dt.getUTCFullYear()}-${String(dt.getUTCMonth() + 1).padStart(2, '0')}-${String(dt.getUTCDate()).padStart(2, '0')}`;
}

function getLocalDateInZone(utcMs: number, timeZone: string): string {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
    }).formatToParts(new Date(utcMs));
    const map: Record<string, string> = {};
    for (const p of parts) map[p.type] = p.value;
    return `${map.year}-${map.month}-${map.day}`;
}

function getIsoWeekday(dateStr: string): number {
    const [y, m, d] = dateStr.split('-').map(Number);
    const day = new Date(Date.UTC(y, m - 1, d)).getUTCDay();
    return day === 0 ? 7 : day;
}

export function evaluateRecurringPromotion(
    lines: PromotionCapLine[],
    rule: PromotionCapRule & { schedule?: RecurringScheduleDefinition; lifecycle_status?: string },
    context: {
        evaluation_instant_utc?: string;
        trusted_time_available?: boolean;
        allow_draft_preview?: boolean;
    } = {},
) {
    const trustedTimeAvailable = context.trusted_time_available ?? true;
    const evalUtc = context.evaluation_instant_utc;
    if (!trustedTimeAvailable || !evalUtc) {
        return { eligible: false, operational_eligible: false, reason_code: 'TRUSTED_TIME_UNAVAILABLE', final_discount_pence: 0 };
    }

    const schedule = rule.schedule;
    if (!schedule || !['daily', 'selected_weekdays', 'holiday_only'].includes(schedule.schedule_mode)) {
        return { eligible: false, operational_eligible: false, reason_code: 'INVALID_SCHEDULE', final_discount_pence: 0 };
    }

    if (schedule.schedule_mode === 'selected_weekdays' && (!schedule.weekdays || schedule.weekdays.length === 0)) {
        return { eligible: false, operational_eligible: false, reason_code: 'INVALID_SCHEDULE', final_discount_pence: 0 };
    }

    const tz = schedule.timezone ?? 'Europe/London';
    const evalMs = Date.parse(evalUtc);
    const evalTs = Math.floor(evalMs / 1000);
    const todayLocal = getLocalDateInZone(evalMs, tz);
    const yesterdayLocal = addDays(todayLocal, -1);

    if ((schedule.blackout_dates ?? []).includes(todayLocal)) {
        return { eligible: false, operational_eligible: false, reason_code: 'BLACKOUT_DATE', final_discount_pence: 0 };
    }

    let effStartTs: number | null = null;
    if (schedule.effective_start_date) {
        const res = resolveLocalScheduleTime(schedule.effective_start_date, '00:00', tz, 'first');
        if (res.status === 'valid') effStartTs = res.utc_timestamp_seconds!;
    }
    let effEndTs: number | null = null;
    if (schedule.effective_end_date) {
        const res = resolveLocalScheduleTime(addDays(schedule.effective_end_date, 1), '00:00', tz, 'first');
        if (res.status === 'valid') effEndTs = res.utc_timestamp_seconds!;
    }

    const matching: Array<{ start_ts: number; end_ts: number }> = [];
    for (const anchorDate of [yesterdayLocal, todayLocal]) {
        const override = schedule.special_overrides?.[anchorDate];
        let windows: RecurringWindow[] = [];
        let allDay = false;

        if (override) {
            if (override.no_occurrence) continue;
            windows = override.windows ?? [];
            allDay = Boolean(override.all_day);
        } else {
            if (schedule.schedule_mode === 'selected_weekdays') {
                if (!(schedule.weekdays ?? []).includes(getIsoWeekday(anchorDate))) continue;
            } else if (schedule.schedule_mode === 'holiday_only') {
                const cal = schedule.holiday_calendar;
                if (!cal || anchorDate < cal.coverage_start || anchorDate > cal.coverage_end) {
                    return { eligible: false, operational_eligible: false, reason_code: 'CALENDAR_COVERAGE_UNAVAILABLE', final_discount_pence: 0 };
                }
                const inDates = (cal.dates ?? []).includes(anchorDate);
                const inRanges = (cal.ranges ?? []).some((r) => anchorDate >= r.start && anchorDate <= r.end);
                if (!inDates && !inRanges) continue;
            }
            allDay = Boolean(schedule.all_day);
            windows = schedule.windows ?? [];
        }

        if (allDay) {
            windows = [{ window_id: 'all_day', start_time: '00:00', end_time: '00:00', ends_following_day: true }];
        }

        for (const w of windows) {
            const endDate = w.ends_following_day ? addDays(anchorDate, 1) : anchorDate;
            const sRes = resolveLocalScheduleTime(anchorDate, w.start_time, tz, schedule.repeated_time_policy ?? null);
            const eRes = resolveLocalScheduleTime(endDate, w.end_time, tz, schedule.repeated_time_policy ?? null);

            if (sRes.status !== 'valid' || eRes.status !== 'valid') {
                const reason = sRes.status !== 'valid' ? sRes.status : eRes.status;
                if ((schedule.missing_time_policy ?? 'skip') === 'skip' && reason === 'missing_dst_time') {
                    continue;
                }
                return { eligible: false, operational_eligible: false, reason_code: reason.toUpperCase(), final_discount_pence: 0 };
            }

            let sTs = sRes.utc_timestamp_seconds!;
            let eTs = eRes.utc_timestamp_seconds!;
            if (effStartTs !== null) sTs = Math.max(sTs, effStartTs);
            if (effEndTs !== null) eTs = Math.min(eTs, effEndTs);

            if (eTs > sTs && evalTs >= sTs && evalTs < eTs) {
                matching.push({ start_ts: sTs, end_ts: eTs });
            }
        }
    }

    if (matching.length === 0) {
        return { eligible: false, operational_eligible: false, reason_code: 'OUTSIDE_RECURRENCE', final_discount_pence: 0 };
    }

    const lifecycle = rule.lifecycle_status ?? 'published';
    const operationalAllowed = lifecycle === 'published';
    const previewAllowed = operationalAllowed || (lifecycle === 'draft' && Boolean(context.allow_draft_preview));
    if (!previewAllowed) {
        return { eligible: false, operational_eligible: false, reason_code: 'LIFECYCLE_BLOCKED', final_discount_pence: 0 };
    }

    const { schedule: _s, lifecycle_status: _l, ...capRule } = rule;
    const capResult = evaluatePromotionCaps(lines, capRule, context);
    return {
        ...capResult,
        operational_eligible: operationalAllowed && capResult.eligible,
    };
}
