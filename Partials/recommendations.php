<?php
require_once __DIR__.'/forum_helpers.php';
try {
    $response = forumRequest(['type'=>'recommendations','username'=>$_SESSION['login_name']]);
    $games = $response['games'] ?? null;
} catch (Throwable $e) {
    $games = null;
}
?>
<section aria-labelledby="picks">
    <h2 id="picks">Recommended for you</h2>
    <?php if (!is_array($games)): ?>
        <p>Recommendations are temporarily unavailable.</p>
    <?php elseif (!$games): ?>
        <p>No new games to suggest yet.</p>
    <?php else: ?>
        <ul>
        <?php foreach ($games as $game): ?>
            <li>
                <a href="game.php?id=<?= (int)$game['igdb_id'] ?>"><?= forumEscape($game['name']) ?></a>
                <small><?= $game['score'] > 0 ? 'Popular with players who share your interests' : 'Explore the catalog' ?></small>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
