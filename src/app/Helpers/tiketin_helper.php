<?php

/** Format a number as Rupiah. */
function rupiah($n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

/** old() without its built-in HTML escaping (views call esc() themselves, avoids double-encoding). */
function oldv(string $key, $default = null)
{
    return old($key, $default, false);
}

function user_id(): int
{
    return (int) session()->get('user_id');
}

function user_role(): string
{
    return (string) session()->get('role');
}

/** Write to activity_logs (NFR-015 audit). */
function log_activity(string $activity, string $description = '', ?int $userId = null): void
{
    db_connect()->table('activity_logs')->insert([
        'user_id'     => $userId ?? (user_id() ?: null),
        'activity'    => $activity,
        'description' => mb_substr($description, 0, 250),
        'ip_address'  => service('request')->getIPAddress(),
        'created_at'  => date('Y-m-d H:i:s'),
    ]);
}

/** Admin: any event. Organizer: only events they own. */
function can_manage_event(int $eventId): bool
{
    if (user_role() === 'admin') {
        return true;
    }
    if (user_role() !== 'organizer') {
        return false;
    }

    return db_connect()->table('events')->where('id', $eventId)->where('organizer_id', user_id())->countAllResults() > 0;
}

/** Same as can_manage_event, plus officers assigned to the event. */
function can_checkin_event(int $eventId): bool
{
    if (can_manage_event($eventId)) {
        return true;
    }
    if (user_role() !== 'officer') {
        return false;
    }

    return db_connect()->table('event_officers')->where('event_id', $eventId)->where('officer_id', user_id())->countAllResults() > 0;
}

/** Events the current staff user may see (admin: all, organizer: own, officer: assigned). */
function scoped_event_ids(): ?array
{
    $db = db_connect();
    if (user_role() === 'admin') {
        return null; // null = no restriction
    }
    $b = $db->table('events')->select('events.id');
    if (user_role() === 'organizer') {
        $b->where('organizer_id', user_id());
    } else {
        $b->join('event_officers eo', 'eo.event_id = events.id')->where('eo.officer_id', user_id());
    }

    return array_column($b->get()->getResultArray(), 'id') ?: [0];
}

/** URL prefix of the signed-in staff member's area: admin, organizer or officer. */
function area(): string
{
    return in_array(user_role(), ['admin', 'organizer', 'officer'], true) ? user_role() : 'customer';
}

function home_path(): string
{
    return user_role() === 'officer' ? '/officer/scan' : '/' . area() . '/dashboard';
}

function role_id(string $role): int
{
    return (int) (db_connect()->table('roles')->where('role_name', $role)->get()->getRow()->id ?? 0);
}

function status_badge(string $s): string
{
    $c = ['pending' => 'warning text-dark', 'paid' => 'success', 'valid' => 'success', 'used' => 'secondary', 'expired' => 'secondary',
        'cancelled' => 'danger', 'failed' => 'danger', 'rejected' => 'danger', 'success' => 'success', 'refunded' => 'info', 'published' => 'success',
        'draft' => 'warning text-dark', 'completed' => 'primary', 'archived' => 'secondary', 'active' => 'success', 'inactive' => 'secondary'][$s] ?? 'light text-dark';

    return '<span class="badge bg-' . $c . '">' . esc(ucfirst($s)) . '</span>';
}

/** Show an organizer's poster first, with local artwork for the demo events. */
function event_poster(array $event): ?string
{
    if ($event['poster']) {
        return base_url('uploads/' . rawurlencode($event['poster']));
    }

    return match ($event['slug']) {
        'tech-seminar-2027' => base_url('assets/seminar.webp'),
        'jazz-night-live'   => base_url('assets/jazz.webp'),
        default             => null,
    };
}

function category_icon(string $category): string
{
    return match ($category) {
        'Seminar & Workshop'    => 'mic',
        'Concert & Performance' => 'music-note-beamed',
        'Education'             => 'mortarboard',
        'Festival & Exhibition' => 'balloon',
        'Community'             => 'people',
        default                 => 'ticket-perforated',
    };
}
