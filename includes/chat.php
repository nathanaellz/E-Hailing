<?php
/**
 * In-app chat — shared by the passenger, driver and admin portals.
 *
 *  - Ride chat:    passenger <-> driver, one conversation per ride (needs a driver on the ride).
 *  - Support chat: passenger <-> Crab Support, one ongoing conversation per passenger;
 *                  any admin can reply. Admins can mark it resolved; a new passenger
 *                  message re-opens it.
 *
 * Both sides can always reply — there's no limit on the number of messages.
 * Each message is capped at CHAT_MAX_LENGTH characters to keep the inbox readable.
 *
 * Who is "me" is passed in as a role + id: ['role' => 'passenger'|'driver'|'admin', 'id' => int].
 */

const CHAT_MAX_LENGTH = 2000;

require_once __DIR__ . '/booking.php';    // trips, fares and vouchers (the assistant reads them)
require_once __DIR__ . '/chat_bot.php';   // Crab Assistant, the automatic reply in support chats

/* ---------------------------------------------------------------------------
 * Finding / creating conversations (with access checks)
 * ------------------------------------------------------------------------- */

/** Base query: a conversation with the people involved (names + photos) and its ride. */
function chat_select_sql(): string
{
    return "
        SELECT c.*,
               p.name AS passenger_name, p.profile_photo AS passenger_photo, p.phone AS passenger_phone, p.email AS passenger_email,
               d.name AS driver_name, d.profile_photo AS driver_photo, d.vehicle_model, d.vehicle_color, d.plate_no,
               r.pickup_address, r.dropoff_address, r.status AS ride_status, r.requested_at AS ride_requested_at
        FROM chat_conversations c
        JOIN passengers p ON p.id = c.passenger_id
        LEFT JOIN drivers d ON d.id = c.driver_id
        LEFT JOIN rides r ON r.id = c.ride_id";
}

/** Can this user see/post in this conversation? */
function chat_can_access(array $conv, array $me): bool
{
    switch ($me['role']) {
        case 'passenger': return (int)$conv['passenger_id'] === (int)$me['id'];
        case 'driver':    return $conv['type'] === 'ride' && (int)$conv['driver_id'] === (int)$me['id'];
        case 'admin':     return $conv['type'] === 'support';
    }
    return false;
}

/** Load a conversation the user is allowed to see, or null. */
function chat_find(int $id, array $me): ?array
{
    $s = db()->prepare(chat_select_sql() . ' WHERE c.id = ?');
    $s->execute([$id]);
    $c = $s->fetch();
    return $c && chat_can_access($c, $me) ? $c : null;
}

/**
 * Open (or create) the chat for a ride. Only the ride's passenger or its assigned driver may.
 * Returns null if the ride has no driver yet or belongs to someone else.
 */
function chat_for_ride(int $rideId, array $me): ?array
{
    $s = db()->prepare('SELECT id, passenger_id, driver_id FROM rides WHERE id = ?');
    $s->execute([$rideId]);
    $ride = $s->fetch();
    if (!$ride || !$ride['driver_id']) return null;
    $mine = ($me['role'] === 'passenger' && (int)$ride['passenger_id'] === (int)$me['id'])
         || ($me['role'] === 'driver' && (int)$ride['driver_id'] === (int)$me['id']);
    if (!$mine) return null;

    // INSERT IGNORE + unique ride_id = safe even if both sides open the chat at the same moment.
    db()->prepare("INSERT IGNORE INTO chat_conversations (type, passenger_id, driver_id, ride_id) VALUES ('ride', ?, ?, ?)")
        ->execute([$ride['passenger_id'], $ride['driver_id'], $rideId]);
    $s = db()->prepare(chat_select_sql() . ' WHERE c.ride_id = ?');
    $s->execute([$rideId]);
    $c = $s->fetch();
    return $c && chat_can_access($c, $me) ? $c : null;
}

/** The passenger's support conversation (created on first use). */
function chat_support_for(int $passengerId): array
{
    db()->prepare("INSERT IGNORE INTO chat_conversations (type, passenger_id) VALUES ('support', ?)")->execute([$passengerId]);
    $s = db()->prepare(chat_select_sql() . " WHERE c.type = 'support' AND c.passenger_id = ?");
    $s->execute([$passengerId]);
    return $s->fetch();
}

/* ---------------------------------------------------------------------------
 * Messages
 * ------------------------------------------------------------------------- */

/** Own messages can be edited for this long after sending. */
const CHAT_EDIT_MINUTES = 15;

/** Base query for messages: sender name (admins), and the message each one replies to. */
function chat_message_sql(): string
{
    return "SELECT m.*, a.name AS admin_name,
                   q.body AS reply_body, q.sender_role AS reply_role, q.sender_id AS reply_sender_id, q.deleted_at AS reply_deleted, qa.name AS reply_admin_name
            FROM chat_messages m
            LEFT JOIN admins a ON m.sender_role = 'admin' AND a.id = m.sender_id
            LEFT JOIN chat_messages q ON q.id = m.reply_to_id
            LEFT JOIN admins qa ON q.sender_role = 'admin' AND qa.id = q.sender_id";
}

/** Messages after $afterId (0 = from the start), oldest first. */
function chat_messages(int $convId, int $afterId = 0, int $limit = 500): array
{
    $s = db()->prepare(chat_message_sql() . " WHERE m.conversation_id = ? AND m.id > ? ORDER BY m.id ASC LIMIT $limit");
    $s->execute([$convId, $afterId]);
    return $s->fetchAll();
}

/** One message of a conversation, or null. */
function chat_message_get(int $convId, int $id): ?array
{
    $s = db()->prepare(chat_message_sql() . ' WHERE m.conversation_id = ? AND m.id = ?');
    $s->execute([$convId, $id]);
    return $s->fetch() ?: null;
}

/** Messages (up to $maxId) edited or deleted after $since — so the other side sees the change. */
function chat_changed_since(int $convId, int $maxId, string $since): array
{
    $s = db()->prepare(chat_message_sql() . ' WHERE m.conversation_id = ? AND m.id <= ? AND (m.edited_at > ? OR m.deleted_at > ?) ORDER BY m.id');
    $s->execute([$convId, $maxId, $since, $since]);
    return $s->fetchAll();
}

/** The database clock (polling uses it to ask "what changed since …"). */
function chat_now(): string
{
    return (string)db()->query('SELECT NOW()')->fetchColumn();
}

/** Clean up and check a message. Returns [body, error]. */
function chat_clean_body(string $raw): array
{
    $body = trim(str_replace(["\r\n", "\r"], "\n", $raw));
    $body = preg_replace("/\n{3,}/", "\n\n", $body);           // at most one blank line in a row
    if ($body === '') return ['', 'Type a message first.'];
    if (mb_strlen($body) > CHAT_MAX_LENGTH) return ['', 'Messages can be up to ' . CHAT_MAX_LENGTH . ' characters. Split it into two messages.'];
    return [$body, null];
}

/**
 * Send a message (optionally replying to another message of the same conversation).
 * Marks everything up to it as read for the sender. A passenger writing to support re-opens a resolved conversation.
 * @return array the stored message row
 */
function chat_send(array $conv, array $me, string $body, ?int $replyTo = null): array
{
    $pdo = db();
    if ($replyTo) {
        $target = chat_message_get((int)$conv['id'], $replyTo);
        if (!$target || $target['deleted_at'] || $target['sender_role'] === 'bot') $replyTo = null;
    }
    $pdo->prepare('INSERT INTO chat_messages (conversation_id, sender_role, sender_id, body, reply_to_id) VALUES (?, ?, ?, ?, ?)')
        ->execute([$conv['id'], $me['role'], $me['id'], $body, $replyTo ?: null]);
    $msgId = (int)$pdo->lastInsertId();

    $col = $me['role'] . '_last_read';                    // whitelisted by role values
    $reopen = $conv['type'] === 'support' && $me['role'] === 'passenger' ? ", status = 'open'" : '';
    $pdo->prepare("UPDATE chat_conversations SET last_message_at = NOW(), $col = ? $reopen WHERE id = ?")
        ->execute([$msgId, $conv['id']]);

    return chat_message_get((int)$conv['id'], $msgId);
}

/** Post a Crab Assistant message (support chats). 'closed' also marks the conversation resolved. */
function chat_bot_post(array $conv, string $body, string $kind, array $options): array
{
    $pdo = db();
    $pdo->prepare("INSERT INTO chat_messages (conversation_id, sender_role, sender_id, body, options, bot_kind) VALUES (?, 'bot', 0, ?, ?, ?)")
        ->execute([$conv['id'], $body, $options ? json_encode(array_values($options), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null, $kind]);
    $id = (int)$pdo->lastInsertId();
    // The passenger sees it straight away, so it doesn't count as unread for them
    $pdo->prepare("UPDATE chat_conversations SET last_message_at = NOW(), passenger_last_read = GREATEST(passenger_last_read, ?)"
        . ($kind === 'closed' ? ", status = 'resolved'" : '') . " WHERE id = ?")->execute([$id, $conv['id']]);
    return chat_message_get((int)$conv['id'], $id);
}

/** Can I edit / delete this message? Only my own, not deleted; editing only for CHAT_EDIT_MINUTES. */
function chat_can_edit(array $m, array $me): bool
{
    return chat_can_delete($m, $me) && strtotime($m['created_at']) >= time() - CHAT_EDIT_MINUTES * 60;
}
function chat_can_delete(array $m, array $me): bool
{
    return $m['sender_role'] === $me['role'] && (int)$m['sender_id'] === (int)$me['id'] && !$m['deleted_at'];
}

/** Edit my message. @return array{0: ?array, 1: ?string} [updated row, error] */
function chat_edit(array $conv, array $me, int $id, string $raw): array
{
    $m = chat_message_get((int)$conv['id'], $id);
    if (!$m || !chat_can_delete($m, $me)) return [null, 'You can only edit your own messages.'];
    if (!chat_can_edit($m, $me)) return [null, 'Messages can only be edited for ' . CHAT_EDIT_MINUTES . ' minutes after sending.'];
    [$body, $err] = chat_clean_body($raw);
    if ($err) return [null, $err];
    if ($body !== $m['body']) {
        db()->prepare('UPDATE chat_messages SET body = ?, edited_at = NOW() WHERE id = ?')->execute([$body, $id]);
    }
    return [chat_message_get((int)$conv['id'], $id), null];
}

/** Delete my message (the row stays so replies still make sense; the text is hidden). */
function chat_delete(array $conv, array $me, int $id): array
{
    $m = chat_message_get((int)$conv['id'], $id);
    if (!$m || !chat_can_delete($m, $me)) return [null, 'You can only delete your own messages.'];
    db()->prepare('UPDATE chat_messages SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
    return [chat_message_get((int)$conv['id'], $id), null];
}

/** Mark messages up to $lastId as read by me (never moves backwards). */
function chat_mark_read(array $conv, array $me, int $lastId): void
{
    if (!in_array($me['role'], ['passenger', 'driver', 'admin'], true) || $lastId <= 0) return;
    $col = $me['role'] . '_last_read';
    db()->prepare("UPDATE chat_conversations SET $col = GREATEST($col, ?) WHERE id = ?")->execute([$lastId, $conv['id']]);
}

/** The other side's read pointer — used to show "Seen" under my last message. */
function chat_other_read(array $conv, array $me): int
{
    if ($me['role'] === 'passenger') return (int)($conv['type'] === 'support' ? $conv['admin_last_read'] : $conv['driver_last_read']);
    return (int)$conv['passenger_last_read'];
}

/* ---------------------------------------------------------------------------
 * Inboxes and unread counts
 * ------------------------------------------------------------------------- */

/** Total unread messages for the sidebar badge. */
function chat_unread_total(array $me): int
{
    $sql = [
        'passenger' => "SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id
                        WHERE c.passenger_id = ? AND m.sender_role <> 'passenger' AND m.id > c.passenger_last_read",
        'driver'    => "SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id
                        WHERE c.type = 'ride' AND c.driver_id = ? AND m.sender_role <> 'driver' AND m.id > c.driver_last_read",
        'admin'     => "SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id
                        WHERE c.type = 'support' AND m.sender_role = 'passenger' AND m.id > c.admin_last_read",
    ][$me['role']];
    $s = db()->prepare($sql);
    $s->execute($me['role'] === 'admin' ? [] : [$me['id']]);   // admins share one support inbox
    return (int)$s->fetchColumn();
}

/**
 * Conversation list for an inbox, newest activity first, with last message + unread count.
 * $filter (admin only): 'open' | 'resolved' | 'all'
 */
function chat_inbox(array $me, string $filter = 'all', string $search = ''): array
{
    $role = $me['role'];
    $readCol = "c.{$role}_last_read";
    $where = [];
    $params = [];
    if ($role === 'passenger') { $where[] = 'c.passenger_id = ?'; $params[] = $me['id']; }
    if ($role === 'driver')    { $where[] = "c.type = 'ride' AND c.driver_id = ?"; $params[] = $me['id']; }
    if ($role === 'admin') {
        $where[] = "c.type = 'support'";
        if (in_array($filter, ['open', 'resolved'], true)) { $where[] = 'c.status = ?'; $params[] = $filter; }
    }
    if ($search !== '') {
        $where[] = '(p.name LIKE ? OR p.email LIKE ? OR p.phone LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    // Only list conversations that actually have messages (opening a chat doesn't clutter the inbox).
    $where[] = 'c.last_message_at IS NOT NULL';

    $s = db()->prepare(chat_select_sql() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY c.last_message_at DESC LIMIT 200');
    $s->execute($params);
    $rows = $s->fetchAll();
    if (!$rows) return [];

    // Last message + unread count per conversation (one query each, batched by id list).
    $ids = array_column($rows, 'id');
    $in = implode(',', array_map('intval', $ids));
    $last = db()->query("
        SELECT m.conversation_id, m.body, m.sender_role, m.created_at, m.deleted_at
        FROM chat_messages m
        JOIN (SELECT conversation_id, MAX(id) AS mid FROM chat_messages WHERE conversation_id IN ($in) GROUP BY conversation_id) t
          ON t.mid = m.id
    ")->fetchAll(PDO::FETCH_UNIQUE);
    $mineRole = $role === 'admin' ? "m.sender_role = 'passenger'" : "m.sender_role <> " . db()->quote($role);
    $unread = db()->query("
        SELECT c.id, COUNT(m.id) FROM chat_conversations c
        JOIN chat_messages m ON m.conversation_id = c.id AND m.id > $readCol AND $mineRole
        WHERE c.id IN ($in) GROUP BY c.id
    ")->fetchAll(PDO::FETCH_KEY_PAIR);

    foreach ($rows as &$r) {
        $r['last_body']   = !empty($last[$r['id']]['deleted_at']) ? 'Message deleted' : ($last[$r['id']]['body'] ?? '');
        $r['last_sender'] = $last[$r['id']]['sender_role'] ?? '';
        $r['unread']      = (int)($unread[$r['id']] ?? 0);
    }
    return $rows;
}

/* ---------------------------------------------------------------------------
 * Display helpers
 * ------------------------------------------------------------------------- */

/** Who I'm talking to: [name, photo, subtitle]. */
function chat_counterpart(array $conv, array $me): array
{
    if ($me['role'] === 'passenger') {
        if ($conv['type'] === 'support') return ['Crab Support', null, 'We usually reply within a few minutes'];
        return [$conv['driver_name'] ?? 'Driver', $conv['driver_photo'], trim(($conv['vehicle_color'] ?? '') . ' ' . ($conv['vehicle_model'] ?? '')) . ' · ' . ($conv['plate_no'] ?? '')];
    }
    return [$conv['passenger_name'], $conv['passenger_photo'], $conv['type'] === 'ride' ? 'Passenger' : $conv['passenger_email']];
}

/** Short trip label, e.g. "Trip #159 · KL Sentral → Bangsar South". */
function chat_ride_label(array $conv): string
{
    if (!$conv['ride_id']) return '';
    return 'Trip #' . (int)$conv['ride_id'] . ' · ' . $conv['pickup_address'] . ' → ' . $conv['dropoff_address'];
}

/** "10:32 AM" today, "Yesterday 10:32 AM", otherwise "3 Nov, 10:32 AM". */
function chat_time(string $dt): string
{
    $ts = strtotime($dt);
    if (date('Y-m-d', $ts) === date('Y-m-d')) return date('g:i A', $ts);
    if (date('Y-m-d', $ts) === date('Y-m-d', strtotime('-1 day'))) return 'Yesterday ' . date('g:i A', $ts);
    return date('j M, g:i A', $ts);
}

/** Label shown above a message from someone else. */
function chat_sender_label(array $m, array $conv): string
{
    switch ($m['sender_role']) {
        case 'bot':       return CHAT_BOT_NAME;
        case 'admin':     return 'Crab Support' . (!empty($m['admin_name']) ? ' · ' . strtok($m['admin_name'], ' ') : '');
        case 'driver':    return $conv['driver_name'] ?? 'Driver';
        default:          return $conv['passenger_name'];
    }
}

/** A short one-line preview of a message body. */
function chat_snippet(string $body, int $width = 90): string
{
    return mb_strimwidth(preg_replace('/\s+/', ' ', trim($body)), 0, $width, '…');
}

/**
 * One message as HTML (used for the first render AND for messages added by polling / sending,
 * so there is one renderer). Everything user-written is escaped here.
 * $isLast: the newest message of the conversation — only then are the assistant's buttons active.
 */
function chat_message_html(array $m, array $conv, array $me, string $pageUrl, bool $isLast = false): string
{
    $mine = $m['sender_role'] === $me['role'];
    $deleted = (bool)$m['deleted_at'];
    $isBot = $m['sender_role'] === 'bot';
    $canReply = !$deleted && !$isBot;
    $canEdit = chat_can_edit($m, $me);
    $canDelete = chat_can_delete($m, $me);
    $label = $mine ? 'You' : chat_sender_label($m, $conv);

    $attrs = ' id="msg-' . (int)$m['id'] . '" data-id="' . (int)$m['id'] . '" data-sender="' . e($label) . '"'
        . ' data-snippet="' . e($deleted ? '' : chat_snippet($m['body'], 70)) . '"'
        . ($canReply ? ' data-can-reply' : '') . ($canDelete ? ' data-can-delete' : '')
        . ($canEdit ? ' data-can-edit data-body="' . e($m['body']) . '" data-edit-until="' . (strtotime($m['created_at']) + CHAT_EDIT_MINUTES * 60) . '"' : '');

    $h = '<div class="msg ' . ($mine ? 'mine' : 'theirs') . ' role-' . e($m['sender_role']) . ($deleted ? ' deleted' : '') . '"' . $attrs . '>';
    if (!$mine) {
        $h .= '<span class="msg-sender">' . ($isBot ? '<span class="bot-badge">' . crab_logo(14) . '</span>' : '') . e($label)
            . ($isBot ? ' <em class="msg-bot-tag">automated</em>' : '') . '</span>';
    }

    // The quoted message this one replies to
    $quote = '';
    if ($m['reply_to_id'] && !$deleted) {
        $who = $m['reply_role'] === $me['role'] && (int)$m['reply_sender_id'] === (int)$me['id'] ? 'You'
             : chat_sender_label(['sender_role' => $m['reply_role'], 'admin_name' => $m['reply_admin_name']], $conv);
        $quote = '<a class="msg-quote" href="#msg-' . (int)$m['reply_to_id'] . '" data-jump="' . (int)$m['reply_to_id'] . '">'
            . '<strong>' . e($who) . '</strong><span>' . e($m['reply_deleted'] ? 'Message deleted' : chat_snippet((string)$m['reply_body'])) . '</span></a>';
    }
    $text = $deleted
        ? '<span class="msg-deleted-text">' . icon('x', 13) . ' ' . ($mine ? 'You deleted this message' : 'This message was deleted') . '</span>'
        : e($m['body']);                         // line breaks kept by CSS (white-space: pre-wrap)
    $menu = $canReply || $canEdit || $canDelete
        ? '<button type="button" class="msg-more" data-msg-menu aria-label="Message options" aria-haspopup="menu">' . icon('more', 16) . '</button>' : '';
    $h .= '<div class="msg-line"><div class="msg-bubble">' . $quote . $text . '</div>' . $menu . '</div>';

    // The assistant's buttons
    $options = $isBot && !$deleted ? (json_decode((string)$m['options'], true) ?: []) : [];
    if ($options) {
        $active = $isLast && $me['role'] === 'passenger';
        $h .= '<div class="msg-options' . ($active ? '' : ' used') . '">';
        foreach ($options as $o) {
            if ($active) {
                $h .= '<form method="post" action="' . e(url($pageUrl) . '?c=' . (int)$conv['id']) . '" data-chat-option>'
                    . csrf_field() . '<input type="hidden" name="action" value="send"><input type="hidden" name="c" value="' . (int)$conv['id'] . '">'
                    . '<input type="hidden" name="topic" value="' . e($o['key']) . '"><input type="hidden" name="body" value="' . e($o['message']) . '">'
                    . '<button type="submit" class="chat-topic" title="' . e($o['message']) . '">' . e($o['label']) . icon('arrow', 14) . '</button></form>';
            } else {
                $h .= '<span class="chat-topic" aria-disabled="true">' . e($o['label']) . '</span>';
            }
        }
        $h .= '</div>';
    }

    $h .= '<span class="msg-time">' . e(chat_time($m['created_at'])) . ($m['edited_at'] && !$deleted ? ' · edited' : '') . '</span>';
    return $h . '</div>';
}

/** [id, html] pairs for the JSON API. */
function chat_messages_payload(array $rows, array $conv, array $me, string $pageUrl, int $latestId): array
{
    return array_map(fn($m) => ['id' => (int)$m['id'], 'html' => chat_message_html($m, $conv, $me, $pageUrl, (int)$m['id'] === $latestId)], $rows);
}

/** The newest message id of a conversation. */
function chat_latest_id(int $convId): int
{
    $s = db()->prepare('SELECT COALESCE(MAX(id), 0) FROM chat_messages WHERE conversation_id = ?');
    $s->execute([$convId]);
    return (int)$s->fetchColumn();
}

/**
 * Handle the AJAX side of a chat page. Call at the top of a page after loading $conv.
 * Exits with JSON when the request is an AJAX one; otherwise redirects back (no-JS forms).
 *  - GET  ?c=ID&poll=1&after=LASTID&since=TIME → new messages, edited/deleted ones, the other side's read pointer
 *  - POST action=send   body, [reply_to], [topic]  → the message (+ the assistant's reply in support chats)
 *  - POST action=edit   id, body                    → the edited message
 *  - POST action=delete id                          → the deleted message
 */
function chat_handle_request(?array $conv, array $me, string $pageUrl): void
{
    $isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    $json = function (array $data, int $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode($data);
        exit;
    };
    $back = fn() => redirect($pageUrl . (str_contains($pageUrl, '?') ? '&' : '?') . 'c=' . (int)$conv['id'] . '#bottom');

    if (isset($_GET['poll'])) {
        if (!$conv) $json(['error' => 'Conversation not found.'], 404);
        $after = max(0, (int)($_GET['after'] ?? 0));
        $since = preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', (string)($_GET['since'] ?? '')) ? $_GET['since'] : chat_now();
        $now = chat_now();
        $msgs = chat_messages((int)$conv['id'], $after);
        $latest = chat_latest_id((int)$conv['id']);
        if ($msgs) chat_mark_read($conv, $me, (int)end($msgs)['id']);
        $fresh = chat_find((int)$conv['id'], $me);  // re-read pointers/status
        $json([
            'messages'  => chat_messages_payload($msgs, $conv, $me, $pageUrl, $latest),
            'changed'   => chat_messages_payload(chat_changed_since((int)$conv['id'], $after, $since), $conv, $me, $pageUrl, $latest),
            'otherRead' => chat_other_read($fresh, $me),
            'status'    => $fresh['status'],
            'now'       => $now,
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($_POST['action'] ?? '', ['send', 'edit', 'delete'], true)) return;
    verify_csrf();
    if (!$conv) {
        if ($isAjax) $json(['error' => 'Conversation not found.'], 404);
        flash('error', 'That conversation was not found.');
        redirect($pageUrl);
    }
    $action = $_POST['action'];

    if ($action === 'send') {
        [$body, $err] = chat_clean_body((string)($_POST['body'] ?? ''));
        if ($err) {
            if ($isAjax) $json(['error' => $err], 422);
            flash('error', $err);
            $back();
        }
        $statusBefore = $conv['status'];
        $m = chat_send($conv, $me, $body, (int)($_POST['reply_to'] ?? 0) ?: null);
        $bot = null;
        if ($conv['type'] === 'support' && $me['role'] === 'passenger') {
            $topic = isset($_POST['topic']) && preg_match('/^[a-z-]{2,20}$/', (string)$_POST['topic']) ? (string)$_POST['topic'] : null;
            if ($reply = chat_bot_decide($conv, $m, $statusBefore, $topic)) $bot = chat_bot_post($conv, ...$reply);
        }
        if ($isAjax) {
            $latest = $bot ? (int)$bot['id'] : (int)$m['id'];
            $json(['messages' => chat_messages_payload([$m], $conv, $me, $pageUrl, $latest),
                   'bot'      => $bot ? chat_messages_payload([$bot], $conv, $me, $pageUrl, $latest) : []]);
        }
        $back();
    }

    $id = (int)($_POST['id'] ?? 0);
    [$row, $err] = $action === 'edit' ? chat_edit($conv, $me, $id, (string)($_POST['body'] ?? '')) : chat_delete($conv, $me, $id);
    if ($err) {
        if ($isAjax) $json(['error' => $err], 422);
        flash('error', $err);
        $back();
    }
    if ($isAjax) $json(['message' => chat_messages_payload([$row], $conv, $me, $pageUrl, chat_latest_id((int)$conv['id']))[0]]);
    $back();
}

/**
 * Render the conversation pane (header + messages + composer).
 * $pageUrl is the page's own path (e.g. 'passenger/messages.php'); $headerExtra is extra HTML for the header (buttons).
 */
function chat_render(array $conv, array $me, string $pageUrl, string $headerExtra = '', string $prefill = ''): string
{
    $msgs = chat_messages((int)$conv['id']);
    if ($msgs) chat_mark_read($conv, $me, (int)end($msgs)['id']);
    [$name, $photo, $sub] = chat_counterpart($conv, $me);
    $otherRead = chat_other_read($conv, $me);
    // "Seen" only makes sense under my message when it's the latest one in the conversation.
    $last = $msgs ? end($msgs) : null;
    $myLastId = $last && $last['sender_role'] === $me['role'] ? (int)$last['id'] : 0;
    $support = $conv['type'] === 'support' && $me['role'] === 'passenger';

    $avatar = $support ? '<span class="avatar support-avatar">' . crab_logo(22) . '</span>' : avatar($name, $photo);
    if ($support) $sub = CHAT_BOT_NAME . ' replies instantly · agents within a few minutes';

    $h = '<section class="chat" data-chat data-conv="' . (int)$conv['id'] . '" data-me="' . e($me['role']) . '"'
        . ' data-poll="' . e(url($pageUrl) . '?c=' . (int)$conv['id'] . '&poll=1') . '"'
        . ' data-send="' . e(url($pageUrl) . '?c=' . (int)$conv['id']) . '" data-last="' . ($last ? (int)$last['id'] : 0) . '"'
        . ' data-since="' . e(chat_now()) . '" data-other-read="' . $otherRead . '" data-bot="' . ($support ? '1' : '0') . '">';

    // Header
    $h .= '<header class="chat-head">'
        . '<a class="icon-btn chat-back" href="' . e(url($pageUrl)) . '" aria-label="Back to conversations">' . icon('arrow', 18) . '</a>'
        . $avatar
        . '<div class="chat-who"><strong>' . e($name) . '</strong><small class="muted">' . e($sub) . '</small>'
        . ($conv['ride_id'] ? '<small class="muted chat-trip">' . e(chat_ride_label($conv)) . '</small>' : '')
        . '</div>' . $headerExtra . '</header>';

    // Messages
    $h .= '<div class="chat-log" data-chat-log role="log" aria-live="polite" aria-label="Messages">';
    if (!$msgs) {
        $h .= '<p class="chat-empty muted" data-chat-empty>' . ($conv['type'] === 'support'
            ? ($support ? 'Send us a message — ' . CHAT_BOT_NAME . ' will help you straight away, or pass you to our support team.'
                        : 'No messages yet.')
            : 'Say hello! Messages here go straight to ' . e($name) . '.') . '</p>';
    }
    foreach ($msgs as $m) $h .= chat_message_html($m, $conv, $me, $pageUrl, $m === $last);
    $h .= '<span class="msg-seen" data-seen' . ($myLastId && $otherRead >= $myLastId ? '' : ' hidden') . '>Seen</span>';
    $h .= '<span id="bottom"></span></div>';

    // Replying to / editing bar (JavaScript)
    $h .= '<div class="chat-compose-bar" data-compose-bar hidden><span class="chat-compose-icon" data-compose-icon></span>'
        . '<span class="chat-compose-what"><strong data-compose-label></strong><span data-compose-snippet></span></span>'
        . '<button type="button" class="icon-btn" data-compose-cancel aria-label="Cancel">' . icon('x', 16) . '</button></div>';

    // Composer (works without JS as a normal form post)
    $h .= '<form class="chat-compose" method="post" action="' . e(url($pageUrl) . '?c=' . (int)$conv['id']) . '" data-chat-form>'
        . csrf_field()
        . '<input type="hidden" name="action" value="send"><input type="hidden" name="c" value="' . (int)$conv['id'] . '">'
        . '<input type="hidden" name="reply_to" value="" data-reply-input>'
        . '<label class="sr-only" for="chat-body">Message</label>'
        . '<textarea id="chat-body" name="body" rows="1" maxlength="' . CHAT_MAX_LENGTH . '" placeholder="Type a message…" required data-chat-input>' . e($prefill) . '</textarea>'
        . '<button class="btn btn-primary chat-send" aria-label="Send" data-chat-submit>' . icon('arrow', 18) . '<span>Send</span></button>'
        . '</form><p class="chat-error" data-chat-error hidden></p>';

    return $h . '</section>';
}

/** One row in an inbox list. */
function chat_inbox_item(array $c, array $me, string $pageUrl, bool $active): string
{
    [$name, $photo, $sub] = chat_counterpart($c, $me);
    $avatar = $c['type'] === 'support' && $me['role'] === 'passenger'
        ? '<span class="avatar support-avatar">' . crab_logo(20) . '</span>'
        : avatar($name, $photo);
    $prefix = $c['last_sender'] === $me['role'] ? 'You: ' : ($c['last_sender'] === 'bot' ? CHAT_BOT_NAME . ': ' : '');
    $context = $c['ride_id'] ? 'Trip #' . (int)$c['ride_id'] . ' · ' . $c['dropoff_address'] : ($me['role'] === 'admin' ? 'Support' : '');
    return '<a class="inbox-item' . ($active ? ' active' : '') . ($c['unread'] ? ' unread' : '') . '" href="' . e(url($pageUrl) . '?c=' . (int)$c['id']) . '">'
        . $avatar
        . '<span class="inbox-text"><span class="inbox-top"><strong>' . e($name) . '</strong><small class="muted">' . e(time_ago($c['last_message_at'])) . '</small></span>'
        . ($context ? '<small class="muted inbox-context">' . e($context) . '</small>' : '')
        . '<span class="inbox-last">' . e($prefix . mb_strimwidth(preg_replace('/\s+/', ' ', $c['last_body']), 0, 80, '…')) . '</span></span>'
        . ($c['unread'] ? '<span class="nav-count" aria-label="' . $c['unread'] . ' unread">' . $c['unread'] . '</span>' : '')
        . ($me['role'] === 'admin' && $c['status'] === 'resolved' ? '<span class="badge badge-completed">Resolved</span>' : '')
        . '</a>';
}
