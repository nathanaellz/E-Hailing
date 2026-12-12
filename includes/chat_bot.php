<?php
/**
 * Crab Assistant — the automatic first reply in a passenger's support chat.
 *
 * It is rule-based (no AI service): it reads the passenger's own trips, payments and wallet.
 *  1. The first message of a "session" (no assistant message yet, the last one 30+ minutes ago, or a
 *     resolved / closed chat) gets a greeting: "Hi Priya! What can I help you with?" + three options picked from
 *     the passenger's account (chat_support_topics).
 *  2. Tapping an option (or typing words like "refund", "lost", "cancelled") gets an answer built
 *     from their data, then "Did that help?" → "That helped, thanks!" closes the chat (resolved) or
 *     "Talk to an agent" hands it to a human.
 *  3. It replies to every message: anything it can't answer gets the options again plus "Talk to an agent";
 *     after a hand-off it confirms each new message. It only stays quiet while an agent is actively
 *     chatting (an admin replied in the last CHAT_BOT_SESSION_MINUTES minutes).
 *
 * Bot messages are chat_messages rows with sender_role 'bot', a bot_kind and their buttons in `options`.
 */

const CHAT_BOT_NAME = 'Crab Assistant';
const CHAT_BOT_SESSION_MINUTES = 30;   // a message after this much quiet starts a new session (new greeting)

/* ---------------------------------------------------------------------------
 * What the passenger might need help with
 * ------------------------------------------------------------------------- */

/**
 * Every topic that fits this passenger, most urgent first:
 * key => [prio, label, message, ride id|null, top-up id|null]. Keys: suspended, about, about-lost, about-fare,
 * live, topup, payfail, last, lost, refund, fare, cancelled, account, promo, wallet.
 */
function chat_support_candidates(int $passengerId, ?int $aboutRideId = null): array
{
    $pdo = db();
    $topics = [];
    $add = function (string $key, int $prio, string $label, string $message, ?int $ride = null, ?int $topup = null) use (&$topics) {
        if (!isset($topics[$key])) $topics[$key] = [$prio, $label, $message, $ride, $topup];
    };
    $trip = fn(array $r) => '#' . $r['id'] . ' on ' . date('j M', strtotime($r['requested_at'])) . ' (' . $r['pickup_address'] . ' → ' . $r['dropoff_address'] . ')';
    $rm = fn($v) => 'RM ' . number_format((float)$v, 2);
    $how = ['cash' => 'in cash', 'card' => 'by card', 'wallet' => 'with my CrabPay wallet'];
    $rideSql = "SELECT r.*, pay.amount AS paid_amount, pay.method AS paid_method, pay.status AS pay_status
                FROM rides r LEFT JOIN payments pay ON pay.ride_id = r.id WHERE r.passenger_id = ?";

    $s = $pdo->prepare('SELECT status FROM passengers WHERE id = ?');
    $s->execute([$passengerId]);
    if ($s->fetchColumn() === 'suspended') {
        $add('suspended', 1, 'Why is my account suspended?', 'My Crab account has been suspended. Can you tell me why, and how I can use Crab again?');
    }

    if ($aboutRideId) {
        $s = $pdo->prepare("$rideSql AND r.id = ?");
        $s->execute([$passengerId, $aboutRideId]);
        if ($r = $s->fetch()) {
            $add('about', 2, 'Problem with trip #' . $r['id'], 'I had a problem with my trip ' . $trip($r) . '.', (int)$r['id']);
            if ($r['status'] === 'completed') {
                $add('about-lost', 3, 'I left something in the car', 'I think I left something in the car on my trip ' . $trip($r) . '. Can you help me get in touch with the driver?', (int)$r['id']);
                if ($r['paid_amount'] !== null) {
                    $add('about-fare', 3, 'Wrong fare on trip #' . $r['id'], 'I think I was charged the wrong amount for my trip ' . $trip($r) . '. I paid ' . $rm($r['paid_amount']) . ' ' . ($how[$r['paid_method']] ?? '') . '.', (int)$r['id']);
                }
            }
        }
    }

    $s = $pdo->prepare("$rideSql AND r.status IN ('requested','accepted','ongoing') ORDER BY r.id DESC LIMIT 1");
    $s->execute([$passengerId]);
    if ($r = $s->fetch()) {
        $add('live', 2, $r['status'] === 'requested' ? 'Still waiting for a driver' : 'Help with my current trip',
            ($r['status'] === 'requested' ? 'I\'m still waiting for a driver to accept my trip ' : 'I need help with my current trip ') . $trip($r) . '.', (int)$r['id']);
    }

    $s = $pdo->prepare("SELECT * FROM wallet_topups WHERE passenger_id = ? AND created_at >= NOW() - INTERVAL 14 DAY
                        AND (status IN ('failed','expired') OR (status = 'pending' AND created_at < NOW() - INTERVAL 15 MINUTE))
                        ORDER BY id DESC LIMIT 1");
    $s->execute([$passengerId]);
    if ($t = $s->fetch()) {
        $add('topup', 3, 'My wallet top-up didn\'t go through', 'My CrabPay wallet top-up of ' . $rm($t['amount']) . ' (reference ' . $t['reference'] . ') on '
            . date('j M', strtotime($t['created_at'])) . ' ' . ($t['status'] === 'pending' ? 'is still pending' : 'didn\'t go through') . '. Can you check it for me?', null, (int)$t['id']);
    }
    $s = $pdo->prepare("$rideSql AND pay.status = 'failed' AND r.requested_at >= NOW() - INTERVAL 30 DAY ORDER BY r.id DESC LIMIT 1");
    $s->execute([$passengerId]);
    if ($r = $s->fetch()) {
        $add('payfail', 3, 'A payment failed', 'The payment of ' . $rm($r['paid_amount']) . ' for my trip ' . $trip($r) . ' failed. What should I do?', (int)$r['id']);
    }

    $s = $pdo->prepare("$rideSql AND r.status = 'completed' AND r.completed_at >= NOW() - INTERVAL 30 DAY ORDER BY r.completed_at DESC LIMIT 1");
    $s->execute([$passengerId]);
    if ($r = $s->fetch()) {
        $add('last', 4, 'Problem with my last trip', 'I had a problem with my last trip, ' . $trip($r) . '.', (int)$r['id']);
        if (strtotime($r['completed_at']) >= strtotime('-7 days')) {
            $add('lost', 5, 'I left something in the car', 'I think I left something in the car on my trip ' . $trip($r) . '. Can you help me get in touch with the driver?', (int)$r['id']);
        }
        if ($r['pay_status'] === 'refunded') {
            $add('refund', 5, 'Question about my refund', 'I have a question about the refund for my trip ' . $trip($r) . '.', (int)$r['id']);
        } elseif ($r['paid_amount'] !== null) {
            $add('fare', 6, 'I was charged the wrong amount', 'I think I was charged the wrong amount for my trip ' . $trip($r) . '. I paid ' . $rm($r['paid_amount']) . ' ' . ($how[$r['paid_method']] ?? '') . '.', (int)$r['id']);
        }
    }

    $s = $pdo->prepare("$rideSql AND r.status = 'cancelled' AND r.cancelled_by IN ('driver','admin','system','emergency') AND r.cancelled_at >= NOW() - INTERVAL 14 DAY ORDER BY r.cancelled_at DESC LIMIT 1");
    $s->execute([$passengerId]);
    if ($r = $s->fetch()) {
        $add('cancelled', 5, 'Why was my trip cancelled?', 'My trip ' . $trip($r) . ' was cancelled. Can you tell me what happened?', (int)$r['id']);
    }

    $add('account', 8, 'Help with my account', 'I need help with my Crab account (signing in, my profile or my payment methods).');
    $add('promo', 9, 'Question about a promo code', 'I have a question about using a promo code.');
    $add('wallet', 10, 'Question about CrabPay wallet', 'I have a question about my CrabPay wallet.');

    uasort($topics, fn($a, $b) => $a[0] <=> $b[0]);
    if (isset($topics['about-lost'])) unset($topics['lost']);   // never two of the same kind
    if (isset($topics['about-fare'])) unset($topics['fare']);
    return $topics;
}

/** The three options offered in a greeting: [{key, label, message, ride, topup}]. */
function chat_support_topics(int $passengerId, ?int $aboutRideId = null): array
{
    $out = [];
    foreach (array_slice(chat_support_candidates($passengerId, $aboutRideId), 0, 3, true) as $key => $t) {
        $out[] = ['key' => $key, 'label' => $t[1], 'message' => $t[2], 'ride' => $t[3], 'topup' => $t[4]];
    }
    return $out;
}

/** "Did that help?" buttons under an answer. */
function chat_bot_feedback_options(): array
{
    return [
        ['key' => 'thanks', 'label' => 'That helped, thanks!', 'message' => 'That helped, thanks!'],
        ['key' => 'agent',  'label' => 'Talk to an agent',     'message' => 'I\'d like to talk to a support agent.'],
    ];
}

/* ---------------------------------------------------------------------------
 * Answers
 * ------------------------------------------------------------------------- */

/** Which topic a typed message is about (null if none): keyword matching. */
function chat_bot_detect_topic(string $text): ?string
{
    $t = mb_strtolower($text);
    $rules = [
        'suspended' => '/\b(suspend\w*|banned|blocked|can\'?t book)\b/',
        'lost'      => '/\b(lost|left (my|something|it|a|an|the)|forgot|forgotten|missing item)\b/',
        'refund'    => '/\brefund\w*\b/',
        'cancelled' => '/\bcancel+(ed|led|lation)?\b/',
        'topup'     => '/\b(top.?up|topup|reload)\b/',
        'payfail'   => '/\b(payment (failed|declined)|card (declined|failed))\b/',
        'fare'      => '/\b(charged|overcharg\w*|fare|too expensive|wrong amount|price)\b/',
        'promo'     => '/\b(promo\w*|voucher\w*|discount|coupon)\b/',
        'wallet'    => '/\b(wallet|crabpay|balance)\b/',
        'account'   => '/\b(password|log ?in|sign ?in|account|profile|email|phone number)\b/',
        'live'      => '/\b(where is my driver|driver (is )?late|waiting for (a|my) driver|no driver)\b/',
        'last'      => '/\b(driver|trip|ride|route)\b/',
    ];
    foreach ($rules as $key => $re) if (preg_match($re, $t)) return $key;
    return null;
}

/** Answer text for a topic, from the passenger's data. Returns [text, kind]: kind 'answer' (asks "did that help?"), 'ask' or 'handoff'. */
function chat_bot_answer(string $key, int $passengerId, ?int $rideId, ?int $topupId): array
{
    $pdo = db();
    $rm = fn($v) => 'RM ' . number_format((float)$v, 2);
    $when = fn($dt) => date('j M, g:i A', strtotime($dt));
    $ride = null;
    if (in_array($key, ['about', 'last', 'about-lost', 'lost', 'about-fare', 'fare', 'refund', 'cancelled', 'payfail', 'live'], true)) {
        // The trip the option was about, or (typed questions) the most relevant recent one
        $order = $key === 'cancelled' ? "r.status = 'cancelled' DESC, r.id DESC" : ($key === 'live' ? "r.status IN ('requested','accepted','ongoing') DESC, r.id DESC" : "r.status = 'completed' DESC, r.id DESC");
        $s = $pdo->prepare("SELECT r.*, d.name AS driver_name, d.vehicle_model, d.vehicle_color, d.plate_no,
                                   pay.amount AS paid_amount, pay.method AS paid_method, pay.status AS pay_status, pay.refunded_at
                            FROM rides r LEFT JOIN drivers d ON d.id = r.driver_id LEFT JOIN payments pay ON pay.ride_id = r.id
                            WHERE r.passenger_id = ?" . ($rideId ? ' AND r.id = ?' : '') . " ORDER BY $order LIMIT 1");
        $s->execute($rideId ? [$passengerId, $rideId] : [$passengerId]);
        $ride = $s->fetch() ?: null;
    }
    $how = ['cash' => 'in cash', 'card' => 'by card', 'wallet' => 'from your CrabPay wallet'];
    $car = fn($r) => trim($r['vehicle_color'] . ' ' . $r['vehicle_model']) . ', ' . $r['plate_no'];

    switch ($key) {
        case 'suspended':
            $s = $pdo->prepare('SELECT status, status_note FROM passengers WHERE id = ?');
            $s->execute([$passengerId]);
            $p = $s->fetch();
            if ($p['status'] !== 'suspended') return ['Good news: your account isn\'t suspended, so you can book rides as normal. If something still isn\'t working, tell me what you see and I\'ll pass it to our team.', 'ask'];
            return ['Your account was suspended' . ($p['status_note'] ? ' for this reason: "' . rtrim($p['status_note'], '. ') . '".' : '.')
                . ' Only our support team can review a suspension, so I\'ve passed this chat to them. An agent will reply here.', 'handoff'];

        case 'live':
            if (!$ride || !in_array($ride['status'], ['requested', 'accepted', 'ongoing'], true)) {
                return ['You don\'t have a trip in progress right now. If this is about an earlier trip, tell me the trip number and what happened.', 'ask'];
            }
            if ($ride['status'] === 'requested') {
                return ['Your trip #' . $ride['id'] . ' is still looking for a driver (requested ' . time_ago($ride['requested_at']) . '). Requests that nobody accepts within ' . REQUEST_TIMEOUT_MINUTES
                    . ' minutes are cancelled automatically, and you aren\'t charged. You can also cancel it yourself on the Book a ride page.', 'answer'];
            }
            if ($ride['status'] === 'accepted') {
                return [$ride['driver_name'] . ' (' . $car($ride) . ') has accepted trip #' . $ride['id'] . ' and is on the way to ' . $ride['pickup_address']
                    . '. You can message them from Messages, and cancel free of charge until you\'re picked up.', 'answer'];
            }
            return ['Your trip #' . $ride['id'] . ' to ' . $ride['dropoff_address'] . ' with ' . $ride['driver_name'] . ' (' . $car($ride) . ') is in progress.'
                . ' If you ever feel unsafe, press the red SOS button on the trip screen straight away. Otherwise, tell me what\'s wrong and an agent will help.', 'answer'];

        case 'about':
        case 'last':
            if (!$ride) return ['Sorry to hear that! Which trip was it, and what went wrong? Type it below and our team will look into it.', 'ask'];
            return ['Sorry to hear that! I\'ve found trip #' . $ride['id'] . ' (' . $ride['pickup_address'] . ' → ' . $ride['dropoff_address'] . ')'
                . ($ride['driver_name'] ? ' with ' . $ride['driver_name'] : '') . '. What went wrong — the route, the driver, the car, or something else? Type it below and an agent will look into it.', 'ask'];

        case 'about-lost':
        case 'lost':
            if (!$ride || !$ride['driver_name']) return ['Which trip did you leave it on? Tell me the trip number and what you lost, and our team will contact the driver.', 'ask'];
            return ['Trip #' . $ride['id'] . ' with ' . $ride['driver_name'] . ' (' . $car($ride) . ') ended ' . $when($ride['completed_at'] ?? $ride['requested_at']) . '.'
                . ' The quickest way to get it back is to message your driver: go to Messages → "Message a recent driver" → ' . $ride['driver_name']
                . '. If they don\'t reply within a day, tap "Talk to an agent" and we\'ll contact them for you.', 'answer'];

        case 'about-fare':
        case 'fare':
            if (!$ride || $ride['status'] !== 'completed') return ['Which trip was it? Tell me the trip number and how much you were charged, and an agent will check it.', 'ask'];
            $fare = trip_fare($ride['service_type'], (float)$ride['distance_km']);
            return ['Here\'s trip #' . $ride['id'] . ': base fare ' . $rm($fare['base']) . ' + ' . number_format((float)$ride['distance_km'], 1) . ' km × ' . $rm($fare['per_km'])
                . ' = ' . $rm($ride['fare']) . ((float)$ride['discount'] > 0 ? ', minus ' . $rm($ride['discount']) . ' promo (' . $ride['voucher_code'] . ')' : '')
                . '. You paid ' . $rm($ride['paid_amount'] ?? $ride['fare']) . ' ' . ($how[$ride['paid_method']] ?? '') . '.'
                . ' If that doesn\'t match what you were charged, tap "Talk to an agent" — any overcharge is refunded to your CrabPay wallet.', 'answer'];

        case 'refund':
            if (!$ride || $ride['pay_status'] !== 'refunded') return ['I can\'t see a refund on your recent trips. If you think you\'re owed one, tell me the trip number and an agent will check.', 'ask'];
            return ['The payment for trip #' . $ride['id'] . ' (' . $rm($ride['paid_amount']) . ') was refunded on ' . $when($ride['refunded_at']) . '.'
                . ($ride['paid_method'] === 'card' ? ' Card refunds can take 5–10 working days to show on your statement.' : ($ride['paid_method'] === 'wallet' ? ' It went straight back into your CrabPay wallet.' : '')), 'answer'];

        case 'cancelled':
            if (!$ride || $ride['status'] !== 'cancelled') return ['I can\'t see a cancelled trip recently. Tell me the trip number and an agent will look into it.', 'ask'];
            $by = ['driver' => 'by the driver', 'admin' => 'by Crab Support', 'system' => 'automatically, because no driver accepted it within ' . REQUEST_TIMEOUT_MINUTES . ' minutes', 'passenger' => 'by you', 'emergency' => 'because the emergency (SOS) button was pressed'][$ride['cancelled_by']] ?? '';
            return ['Trip #' . $ride['id'] . ' (' . $ride['pickup_address'] . ' → ' . $ride['dropoff_address'] . ') was cancelled on ' . $when($ride['cancelled_at']) . ', ' . $by . '.'
                . ' You weren\'t charged for it' . ($ride['paid_method'] === 'card' ? ' — any hold on your card is released' : '') . '.', 'answer'];

        case 'topup':
            $s = $pdo->prepare('SELECT * FROM wallet_topups WHERE passenger_id = ?' . ($topupId ? ' AND id = ?' : '') . ' ORDER BY id DESC LIMIT 1');
            $s->execute($topupId ? [$passengerId, $topupId] : [$passengerId]);
            $t = $s->fetch();
            if (!$t) return ['I can\'t find any wallet top-ups on your account. You can top up from the Wallet page with online banking, an e-wallet or a card.', 'answer'];
            $state = ['pending' => 'still waiting for confirmation from your bank', 'success' => 'successful — the money is in your wallet', 'failed' => 'failed',
                      'cancelled' => 'cancelled', 'expired' => 'expired before it was confirmed'][$t['status']] ?? $t['status'];
            return ['Your top-up ' . $t['reference'] . ' of ' . $rm($t['amount']) . ' via ' . $t['provider'] . ' on ' . $when($t['created_at']) . ' is ' . $state . '.'
                . ($t['status'] === 'success' ? '' : ' A top-up that doesn\'t go through is never added and no money is taken; if your bank shows a deduction, it\'s returned automatically within 3–5 working days. You can try again from the Wallet page.'), 'answer'];

        case 'payfail':
            if (!$ride) return ['Tell me which trip the payment was for and an agent will help you settle it.', 'ask'];
            return ['The ' . ($ride['paid_method'] === 'card' ? 'card' : 'wallet') . ' payment of ' . $rm($ride['paid_amount']) . ' for trip #' . $ride['id'] . ' didn\'t go through.'
                . ' This usually happens when a card is declined or the wallet balance is too low. Check your cards and balance on the Wallet page — an agent can help you settle this trip.', 'answer'];

        case 'account':
            return ['You can change your name, email, phone number and photo in Settings → Profile, and your password in Settings → Password. Payment cards are on the Wallet page.'
                . ' If you can\'t sign in, use the email you registered with — passwords are case-sensitive.', 'answer'];

        case 'promo':
            $codes = function_exists('vouchers_for_passenger') ? vouchers_for_passenger($passengerId) : [];
            $list = implode('; ', array_map(fn($v) => $v['code'] . ' (' . $v['title'] . ')', array_slice($codes, 0, 4)));
            return [($list ? 'Promo codes you can use right now: ' . $list . '.' : 'There are no promo codes available for you right now.')
                . ' Enter a code in the Promo code box when you book — the discount comes off your fare, and Crab pays it, not your driver.', 'answer'];

        case 'wallet':
            $s = $pdo->prepare('SELECT wallet_balance FROM passengers WHERE id = ?');
            $s->execute([$passengerId]);
            return ['Your CrabPay wallet balance is ' . $rm($s->fetchColumn()) . '. Top up from the Wallet page with online banking, an e-wallet or a card.'
                . ' When you pay with CrabPay, the fare is taken when your trip ends.', 'answer'];
    }
    return ['Thanks! I\'ve passed your message to our support team. An agent will reply here, usually within a few minutes.', 'handoff'];
}

/* ---------------------------------------------------------------------------
 * Deciding the reply
 * ------------------------------------------------------------------------- */

/**
 * After a passenger posts in their support chat: what (if anything) the assistant says.
 * $statusBefore: the conversation's status before this message (a message re-opens a resolved chat).
 * $topicKey: the option button they tapped, if any.
 * @return array|null [body, kind, options] or null to stay quiet
 */
function chat_bot_decide(array $conv, array $msg, string $statusBefore, ?string $topicKey): ?array
{
    $pdo = db();
    $convId = (int)$conv['id'];
    $pid = (int)$conv['passenger_id'];
    $first = strtok((string)$conv['passenger_name'], ' ');

    // The latest assistant message before this one
    $s = $pdo->prepare("SELECT * FROM chat_messages WHERE conversation_id = ? AND sender_role = 'bot' AND id < ? ORDER BY id DESC LIMIT 1");
    $s->execute([$convId, $msg['id']]);
    $lastBot = $s->fetch() ?: null;

    // A support agent is chatting right now (replied recently, after the assistant): let them talk
    $s = $pdo->prepare("SELECT COUNT(*) FROM chat_messages WHERE conversation_id = ? AND sender_role = 'admin' AND deleted_at IS NULL
                        AND id > ? AND id < ? AND created_at >= NOW() - INTERVAL " . CHAT_BOT_SESSION_MINUTES . " MINUTE");
    $s->execute([$convId, $lastBot ? $lastBot['id'] : 0, $msg['id']]);
    if ((int)$s->fetchColumn() > 0) return null;

    // New session: no assistant message yet, the last one was a while ago, or the chat was closed / resolved
    $newSession = !$lastBot || $statusBefore === 'resolved' || $lastBot['bot_kind'] === 'closed'
        || strtotime($lastBot['created_at']) < time() - CHAT_BOT_SESSION_MINUTES * 60;
    if ($newSession) {
        // Mentioned a trip ("About my trip #175 …")? Its topics come first.
        $about = preg_match('/#(\d+)/', $msg['body'], $m) ? (int)$m[1] : null;
        // They already said what they need? Answer it straight away.
        if ($topicKey === null && ($key = chat_bot_detect_topic($msg['body'])) && !preg_match('/^\W*(hi|hello|hey|helo|hai)\b\W*$/i', $msg['body'])) {
            $c = chat_support_candidates($pid, $about);
            $hit = $c['about-' . $key] ?? $c[$key] ?? null;
            [$text, $kind, $opts] = chat_bot_answer_reply($key, $pid, $hit[3] ?? $about, $hit[4] ?? null);
            return ['Hi ' . $first . '! I\'m ' . CHAT_BOT_NAME . '. ' . $text, $kind, $opts];
        }
        return ['Hi ' . $first . '! I\'m ' . CHAT_BOT_NAME . '. What can I help you with?', 'greeting', chat_support_topics($pid, $about)];
    }

    // A button they tapped (it must be one the assistant actually offered)
    $offered = [];
    foreach (json_decode((string)$lastBot['options'], true) ?: [] as $o) $offered[$o['key']] = $o;
    if ($topicKey !== null && isset($offered[$topicKey])) {
        switch ($topicKey) {
            case 'thanks':
                return ['Glad I could help, ' . $first . '! I\'ll close this chat now — just send a message whenever you need anything else.', 'closed', []];
            case 'agent':
                return ['Sure! I\'ve passed this chat to our support team. An agent will reply here, usually within a few minutes. You can keep adding details below.', 'handoff', chat_bot_menu_option()];
            case 'menu':
                return ['Sure! What can I help you with?', 'greeting', chat_support_topics($pid)];
        }
        $o = $offered[$topicKey];
        return chat_bot_answer_reply($topicKey, $pid, $o['ride'] ?? null, $o['topup'] ?? null);
    }

    // Typed text: answer it if we recognise the topic
    if ($key = chat_bot_detect_topic($msg['body'])) {
        $c = chat_support_candidates($pid);
        $hit = $c[$key] ?? $c['about-' . $key] ?? null;
        return chat_bot_answer_reply($key, $pid, $hit[3] ?? null, $hit[4] ?? null);
    }
    // Already waiting for an agent: confirm we've got it
    if ($lastBot['bot_kind'] === 'handoff') {
        return ['Got it, ' . $first . ' — I\'ve added that to your request. An agent will reply here soon.', 'handoff', chat_bot_menu_option()];
    }
    // Not understood: show the options again, with a person as the way out
    return ['Sorry, I didn\'t quite get that. Here\'s what I can help with — or talk to one of our agents:', 'greeting',
            array_merge(chat_support_topics($pid), [['key' => 'agent', 'label' => 'Talk to an agent', 'message' => 'I\'d like to talk to a support agent.']])];
}

/** "Show me the options again" button (after a hand-off). */
function chat_bot_menu_option(): array
{
    return [['key' => 'menu', 'label' => 'Show me the options again', 'message' => 'Can you show me the options again?']];
}

/** An answer as a bot reply: answers end with "Did that help?" buttons. */
function chat_bot_answer_reply(string $key, int $pid, ?int $ride, ?int $topup): array
{
    [$text, $kind] = chat_bot_answer($key, $pid, $ride, $topup);
    if ($kind === 'answer') return [$text . "\n\nDid that help?", 'answer', chat_bot_feedback_options()];
    return [$text, $kind, []];
}
