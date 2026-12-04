<?php
/**
 * Tournament helpers for the Foundation Control Center.
 * Tournaments are stored in the WordPress options table (option_name = ggani_tournaments)
 * so they persist on the live (Render + TiDB) site, and are rendered into the
 * Programs page between <!--GX-TOURN-START--> and <!--GX-TOURN-END--> markers.
 */

function ggani_default_tournaments() {
    return [
        [
            'id' => 1, 'city' => 'Lagos, Nigeria', 'name' => 'Annual Tennis Tournament',
            'status' => 'coming_soon', 'date' => '', 'venue' => '',
            'desc' => 'Our flagship tournament in Lagos brings together young players for competition, development, and exposure. Through the tournament, we seek to encourage young athletes to pursue their potential while fostering discipline, confidence, and a love for tennis.',
            'button_text' => '', 'button_url' => '',
            'image' => 'http://localhost/Ggani_Foundation/wp-content/uploads/design/lagos.jpg',
        ],
        [
            'id' => 2, 'city' => 'Abuja, Nigeria', 'name' => 'Annual Tennis Tournament',
            'status' => 'coming_soon', 'date' => '', 'venue' => '',
            'desc' => 'Our annual tournament in Abuja provides young athletes with opportunities to compete, build experience, strengthen their skills, and engage with the tennis community. We are committed to creating meaningful opportunities for the next generation of players.',
            'button_text' => '', 'button_url' => '',
            'image' => 'http://localhost/Ggani_Foundation/wp-content/uploads/design/abuja.jpg',
        ],
    ];
}

function ggani_get_tournaments($pdo) {
    try {
        $st = $pdo->prepare("SELECT option_value FROM eom_options WHERE option_name = 'ggani_tournaments'");
        $st->execute();
        $raw = $st->fetchColumn();
        if ($raw) {
            $arr = json_decode($raw, true);
            if (is_array($arr)) return $arr;
        }
    } catch (Exception $e) {}
    return ggani_default_tournaments();
}

function ggani_save_tournaments($pdo, $items) {
    $json = json_encode(array_values($items), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $st = $pdo->prepare("SELECT COUNT(*) FROM eom_options WHERE option_name = 'ggani_tournaments'");
    $st->execute();
    if ((int)$st->fetchColumn() > 0) {
        $up = $pdo->prepare("UPDATE eom_options SET option_value = ? WHERE option_name = 'ggani_tournaments'");
        $up->execute([$json]);
    } else {
        $in = $pdo->prepare("INSERT INTO eom_options (option_name, option_value, autoload) VALUES ('ggani_tournaments', ?, 'no')");
        $in->execute([$json]);
    }
}

function ggani_status_labels() {
    return [
        'coming_soon' => 'Coming Soon',
        'open'        => 'Registration Open',
        'closed'      => 'Registration Closed',
        'completed'   => 'Completed',
    ];
}

function ggani_tournament_cards_html($items) {
    $labels = ggani_status_labels();
    $html = '<!--GX-TOURN-START--><div class="gx-wrap gx-ev" id="tournaments">' . "\n";
    if (!$items) {
        $html .= '<div class="gx-evc"><div class="bd"><h3>Tournaments</h3><p>Tournament information will be announced soon. Please check back or contact us for updates.</p><span class="ob">Tournament Details Coming Soon &rarr;</span></div></div>' . "\n";
    }
    $i = 0;
    foreach ($items as $t) {
        $status = $t['status'] ?? 'coming_soon';
        $city   = htmlspecialchars($t['city'] ?? '');
        $name   = htmlspecialchars($t['name'] ?? 'Annual Tennis Tournament');
        $desc   = nl2br(htmlspecialchars($t['desc'] ?? ''));
        $date   = trim($t['date'] ?? '');
        $venue  = trim($t['venue'] ?? '');
        $img    = htmlspecialchars($t['image'] ?? '');
        $url    = trim($t['button_url'] ?? '');
        $btn    = trim($t['button_text'] ?? '');
        $alt    = ($i % 2 === 1) ? ' ab' : '';

        $meta = '';
        if ($status !== 'coming_soon') {
            $meta .= '<span class="gx-evpill gx-ev-' . htmlspecialchars($status) . '">' . htmlspecialchars($labels[$status] ?? $status) . '</span>';
        }
        if ($date !== '')  $meta .= '<span class="gx-evm">&#128197; ' . htmlspecialchars($date) . '</span>';
        if ($venue !== '') $meta .= '<span class="gx-evm">&#127934; ' . htmlspecialchars($venue) . '</span>';
        if ($meta !== '') $meta = '<div class="gx-evmeta">' . $meta . '</div>';

        if ($status === 'coming_soon') {
            $action = '<span class="ob">' . htmlspecialchars($btn ?: 'Tournament Details Coming Soon') . ' &rarr;</span>';
        } else {
            $defaults = ['open' => 'Register Now', 'closed' => 'Registration Closed', 'completed' => 'View Results'];
            $text = htmlspecialchars($btn ?: ($defaults[$status] ?? 'Learn More'));
            if ($url !== '' && $status !== 'closed') {
                $action = '<a class="ob" href="' . htmlspecialchars($url) . '">' . $text . ' &rarr;</a>';
            } else {
                $action = '<span class="ob">' . $text . '</span>';
            }
        }

        $phStyle = $img !== '' ? ' style="background-image:url(' . $img . ')"' : '';
        $html .= '<div class="gx-evc' . $alt . '"><div class="ph"' . $phStyle . '></div><div class="bd"><h3>' . $city . '</h3><span class="sub">' . $name . '</span>' . $meta . '<p>' . $desc . '</p>' . $action . '</div></div>' . "\n";
        $i++;
    }
    $html .= '</div><!--GX-TOURN-END-->';
    return $html;
}

function ggani_sync_tournaments_page($pdo, $items) {
    $st = $pdo->prepare("SELECT ID, post_content FROM eom_posts WHERE post_name = 'programs' AND post_type = 'page'");
    $st->execute();
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return false;
    $content = $row['post_content'];
    $cards = ggani_tournament_cards_html($items);
    if (strpos($content, '<!--GX-TOURN-START-->') !== false) {
        $content = preg_replace('/<!--GX-TOURN-START-->.*?<!--GX-TOURN-END-->/s', str_replace(['\\', '$'], ['\\\\', '\\$'], $cards), $content, 1);
    } else {
        return false;
    }
    $up = $pdo->prepare("UPDATE eom_posts SET post_content = ? WHERE ID = ?");
    $up->execute([$content, $row['ID']]);
    return true;
}
