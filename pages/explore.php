<?php
require_once("../includes/auth.php");
require_once("../includes/db.php");

requireLogin();

$user_id = $_SESSION['user_id'];

// ── FOLLOW / UNFOLLOW ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_user_id'])) {
    $target_id = (int)$_POST['follow_user_id'];

    if ($target_id !== $user_id) {
        $check = $conn->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
        $check->bind_param("ii", $user_id, $target_id);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $del = $conn->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
            $del->bind_param("ii", $user_id, $target_id);
            $del->execute();
        } else {
            $ins = $conn->prepare("INSERT INTO follows (follower_id, following_id) VALUES (?, ?)");
            $ins->bind_param("ii", $user_id, $target_id);
            $ins->execute();
        }
    }

    header("Location: explore.php");
    exit();
}

// ── LIKE / UNLIKE ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['like_post_id'])) {
    $post_id = (int)$_POST['like_post_id'];

    $owner = $conn->prepare("SELECT user_id FROM posts WHERE id = ?");
    $owner->bind_param("i", $post_id);
    $owner->execute();
    $owner_row = $owner->get_result()->fetch_assoc();

    if ($owner_row && $owner_row['user_id'] !== $user_id) {
        $check = $conn->prepare("SELECT id FROM likes WHERE user_id = ? AND post_id = ?");
        $check->bind_param("ii", $user_id, $post_id);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $del = $conn->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?");
            $del->bind_param("ii", $user_id, $post_id);
            $del->execute();
        } else {
            $ins = $conn->prepare("INSERT INTO likes (user_id, post_id) VALUES (?, ?)");
            $ins->bind_param("ii", $user_id, $post_id);
            $ins->execute();
        }
    }

    header("Location: explore.php");
    exit();
}

// ── FETCH ALL POSTS ──────────────────────────────────────────
$stmt = $conn->prepare("
    SELECT
        posts.id, posts.content, posts.image, posts.location, posts.created_at,
        users.username, users.id AS author_id, users.profile_image,
        (SELECT COUNT(*) FROM likes WHERE post_id = posts.id) AS like_count,
        (SELECT COUNT(*) FROM likes WHERE post_id = posts.id AND user_id = ?) AS user_liked,
        (SELECT COUNT(*) FROM follows WHERE follower_id = ? AND following_id = users.id) AS user_follows
    FROM posts
    JOIN users ON posts.user_id = users.id
    ORDER BY posts.created_at DESC
    LIMIT 50
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$posts = $stmt->get_result();

// ── FETCH COMMENTS ───────────────────────────────────────────
$all_comments = $conn->query("
    SELECT comments.*, users.username
    FROM comments
    JOIN users ON comments.user_id = users.id
    ORDER BY comments.created_at ASC
");
$comments_map = [];
while ($c = $all_comments->fetch_assoc()) {
    $comments_map[$c['post_id']][] = $c;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/Outdoor_transparent.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/Outdoor_transparent.png">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav>
    <h2>Outdoor</h2>
    <div>
        <a href="dashboard.php">Home</a>
        <a href="explore.php">Explore</a>
        <a href="profile.php">Profile</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<div class="container">

    <div class="welcome-bar">
        <span class="welcome-label">Explore</span>
        <span class="welcome-name">Discover the outdoors</span>
    </div>

    <div class="feed-notice">
        Find people to follow and build your personal feed.
    </div>

    <div class="posts">

        <?php if ($posts->num_rows === 0): ?>
            <div class="empty-state">
                <div class="empty-icon">🌍</div>
                <h3>Nothing out here yet</h3>
                <p>Be the first to <a href="dashboard.php">share something</a>.</p>
            </div>

        <?php else: ?>
        <?php while($row = $posts->fetch_assoc()): ?>

            <div class="post-card">

                <div class="post-header">
                    <a href="user.php?id=<?php echo $row['author_id']; ?>" class="post-avatar-link">
                        <div class="post-avatar">
                            <?php if ($row['profile_image'] && $row['profile_image'] !== 'default-profile.png'): ?>
                                <img src="../uploads/<?php echo htmlspecialchars($row['profile_image']); ?>" alt="" class="post-avatar-img">
                            <?php else: ?>
                                <?php echo strtoupper(substr($row['username'], 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                    </a>
                    <div class="post-header-info">
                        <h3>
                            <a href="user.php?id=<?php echo $row['author_id']; ?>" class="username-link">
                                <?php echo htmlspecialchars($row['username']); ?>
                            </a>
                        </h3>
                        <div class="post-meta">
                            <?php if ($row['location']): ?>
                                <span class="post-location">📍 <?php echo htmlspecialchars($row['location']); ?></span>
                            <?php endif; ?>
                            <small><?php echo date('M j, Y · g:ia', strtotime($row['created_at'])); ?></small>
                        </div>
                    </div>

                    <?php if ($row['author_id'] != $user_id): ?>
                        <form method="POST" class="follow-form">
                            <input type="hidden" name="follow_user_id" value="<?php echo $row['author_id']; ?>">
                            <button type="submit" class="follow-btn <?php echo $row['user_follows'] ? 'following' : ''; ?>">
                                <?php echo $row['user_follows'] ? 'Following' : '+ Follow'; ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if ($row['image']): ?>
                    <div class="post-image-wrap">
                        <img src="../assets/uploads/<?php echo htmlspecialchars($row['image']); ?>" alt="Post image">
                    </div>
                <?php endif; ?>

                <p class="post-content"><?php echo htmlspecialchars($row['content']); ?></p>

                <div class="post-actions">
                    <?php if ($row['author_id'] != $user_id): ?>
                        <form method="POST" class="like-form">
                            <input type="hidden" name="like_post_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" class="like-btn <?php echo $row['user_liked'] ? 'liked' : ''; ?>">
                                <?php echo $row['user_liked'] ? '♥' : '♡'; ?>
                                <span><?php echo $row['like_count']; ?></span>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="like-count-display">♥ <span><?php echo $row['like_count']; ?></span></div>
                    <?php endif; ?>

                    <button class="comment-toggle-btn" onclick="toggleComments(<?php echo $row['id']; ?>)">
                        💬 <?php echo count($comments_map[$row['id']] ?? []); ?>
                    </button>
                </div>

                <div class="comments-section" id="comments-<?php echo $row['id']; ?>" style="display:none;">
                    <?php if (!empty($comments_map[$row['id']])): ?>
                        <div class="comments-list">
                            <?php foreach ($comments_map[$row['id']] as $comment): ?>
                                <div class="comment">
                                    <span class="comment-author"><?php echo htmlspecialchars($comment['username']); ?></span>
                                    <span class="comment-text"><?php echo htmlspecialchars($comment['content']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <form method="POST" class="comment-form">
                        <input type="hidden" name="comment_post_id" value="<?php echo $row['id']; ?>">
                        <input type="text" name="comment_content" placeholder="Write a comment..." required>
                        <button type="submit">Post</button>
                    </form>
                </div>

            </div>

        <?php endwhile; ?>
        <?php endif; ?>

    </div>

</div>

<script>
function toggleComments(postId) {
    const section = document.getElementById('comments-' + postId);
    section.style.display = section.style.display === 'none' ? 'block' : 'none';
}
</script>

</body>
</html>