<?php
/** "Views" source: users_clicks rows of the post (is_single_post=1 for single posts, 0 for groups). */
function mp_post_views(?PDO $pdo, int $postId, bool $single): int
{
    if (!$pdo || $postId <= 0) { return 0; }
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM users_clicks WHERE post_id = ? AND is_single_post = ? AND click_type = 'View Post'");
        $st->execute([$postId, $single ? 1 : 0]);
        return (int)$st->fetchColumn();
    } catch (\Throwable $e) { return 0; }
}
