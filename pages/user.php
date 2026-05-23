<?php
require_once("../includes/auth.php");
require_once("../includes/db.php");

requireLogin();

$user_id    = $_SESSION['user_id'];
$profile_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$profile_id) {
    header("Location: explore.php");
    exit();
}

// Redirect to own profile page
if ($profile_id === $user_id) {
    header("Location: profile.php");
    exit();
}

// ── FOLLOW / UNFOLLOW ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow_user_id'])) {
    $target_id = (int)$_POST['follow_user_id'];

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

    header("Location: user.php?id=" . $target_id);
    exit();
}

// ── GET PROFILE USER ─────────────────────────────────────────
$stmt = $conn->prepare("SELECT id, username, email, profile_image, created_at FROM users WHERE id = ?");
$stmt->bind_param("i", $profile_id);
$stmt->execute();
$profile_user = $stmt->get_result()->fetch_assoc();

if (!$profile_user) {
    header("Location: explore.php");
    exit();
}

// ── FOLLOW STATS ─────────────────────────────────────────────
$followers_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM follows WHERE following_id = ?");
$followers_stmt->bind_param("i", $profile_id);
$followers_stmt->execute();
$followers_count = $followers_stmt->get_result()->fetch_assoc()['cnt'];

$following_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM follows WHERE follower_id = ?");
$following_stmt->bind_param("i", $profile_id);
$following_stmt->execute();
$following_count = $following_stmt->get_result()->fetch_assoc()['cnt'];

$is_following_stmt = $conn->prepare("SELECT id FROM follows WHERE follower_id = ? AND following_id = ?");
$is_following_stmt->bind_param("ii", $user_id, $profile_id);
$is_following_stmt->execute();
$is_following = $is_following_stmt->get_result()->num_rows > 0;

// ── GET POSTS ────────────────────────────────────────────────
$postStmt = $conn->prepare("
    SELECT posts.id, posts.content, posts.image, posts.location, posts.created_at,
           (SELECT COUNT(*) FROM likes WHERE post_id = posts.id) AS like_count
    FROM posts
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$postStmt->bind_param("i", $profile_id);
$postStmt->execute();
$posts = $postStmt->get_result();
$post_count = $posts->num_rows;

$profile_img = $profile_user['profile_image'] ?? 'default-profile.png';
$is_default  = ($profile_img === 'default-profile.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($profile_user['username']); ?> — Outdoor</title>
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

    <div class="profile-card">

        <div class="profile-avatar-wrap">
            <?php if ($is_default): ?>
                <div class="profile-avatar-initial">
                    <?php echo strtoupper(substr($profile_user['username'], 0, 1)); ?>
                </div>
            <?php else: ?>
                <img class="profile-avatar-img" src="../uploads/<?php echo htmlspecialchars($profile_img); ?>" alt="Profile picture">
            <?php endif; ?>
        </div>

        <h1><?php echo htmlspecialchars($profile_user['username']); ?></h1>
        <small>Joined <?php echo date('F Y', strtotime($profile_user['created_at'])); ?></small>

        <div class="profile-stats">
            <div class="profile-stat">
                <strong><?php echo $post_count; ?></strong>
                <span>posts</span>
            </div>
            <div class="profile-stat">
                <strong><?php echo $followers_count; ?></strong>
                <span>followers</span>
            </div>
            <div class="profile-stat">
                <strong><?php echo $following_count; ?></strong>
                <span>following</span>
            </div>
        </div>

        <form method="POST" style="margin-top: 18px;">
            <input type="hidden" name="follow_user_id" value="<?php echo $profile_id; ?>">
            <button type="submit" class="follow-btn <?php echo $is_following ? 'following' : ''; ?>">
                <?php echo $is_following ? 'Following' : '+ Follow'; ?>
            </button>
        </form>

    </div>

    <h2 class="section-heading"><?php echo htmlspecialchars($profile_user['username']); ?>'s posts</h2>

    <?php if ($post_count === 0): ?>
        <div class="empty-state">
            <div class="empty-icon">🌄</div>
            <h3>No posts yet</h3>
            <p><?php echo htmlspecialchars($profile_user['username']); ?> hasn't shared anything yet.</p>
        </div>

    <?php else: ?>
    <div class="posts">
        <?php while($post = $posts->fetch_assoc()): ?>
            <div class="post-card">

                <div class="post-header">
                    <div class="post-avatar">
                        <?php if (!$is_default): ?>
                            <img src="../uploads/<?php echo htmlspecialchars($profile_img); ?>" alt="" class="post-avatar-img">
                        <?php else: ?>
                            <?php echo strtoupper(substr($profile_user['username'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="post-header-info">
                        <h3><?php echo htmlspecialchars($profile_user['username']); ?></h3>
                        <div class="post-meta">
                            <?php if ($post['location']): ?>
                                <span class="post-location">📍 <?php echo htmlspecialchars($post['location']); ?></span>
                            <?php endif; ?>
                            <small><?php echo date('M j, Y · g:ia', strtotime($post['created_at'])); ?></small>
                        </div>
                    </div>
                </div>

                <?php if ($post['image']): ?>
                    <div class="post-image-wrap">
                        <img src="../assets/uploads/<?php echo htmlspecialchars($post['image']); ?>" alt="Post image">
                    </div>
                <?php endif; ?>

                <p class="post-content"><?php echo htmlspecialchars($post['content']); ?></p>

                <div class="post-actions">
                    <div class="like-count-display">♥ <?php echo $post['like_count']; ?></div>
                </div>

            </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>

</div>

</body>
</html>