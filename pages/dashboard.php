<?php
require_once("../includes/auth.php");
require_once("../includes/db.php");

requireLogin();

$username = currentUser();
$user_id  = $_SESSION['user_id'];

// ── CREATE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['content'])) {
    $content  = trim($_POST['content']);
    $location = trim($_POST['location'] ?? '');
    $image_path = null;

    if (!empty($_FILES['image']['name'])) {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $mime    = mime_content_type($_FILES['image']['tmp_name']);

        if (in_array($mime, $allowed)) {
            $ext        = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename   = uniqid('post_', true) . '.' . $ext;
            $upload_dir = "../assets/uploads/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $filename)) {
                $image_path = $filename;
            }
        }
    }

    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO posts (user_id, content, image, location) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $content, $image_path, $location);
        $stmt->execute();
    }

    header("Location: dashboard.php");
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

    header("Location: dashboard.php");
    exit();
}

// ── ADD COMMENT ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_content'])) {
    $post_id = (int)$_POST['comment_post_id'];
    $content = trim($_POST['comment_content']);

    if (!empty($content)) {
        $stmt = $conn->prepare("INSERT INTO comments (post_id, user_id, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $post_id, $user_id, $content);
        $stmt->execute();
    }

    header("Location: dashboard.php");
    exit();
}

// ── DELETE POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_post_id'])) {
    $post_id = (int)$_POST['delete_post_id'];

    $stmt = $conn->prepare("SELECT image FROM posts WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $post_id, $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if ($row) {
        if ($row['image']) @unlink("../assets/uploads/" . $row['image']);
        $del = $conn->prepare("DELETE FROM posts WHERE id = ? AND user_id = ?");
        $del->bind_param("ii", $post_id, $user_id);
        $del->execute();
    }

    header("Location: dashboard.php");
    exit();
}

// ── CHECK IF USER FOLLOWS ANYONE ─────────────────────────────
$follows_check = $conn->prepare("SELECT COUNT(*) AS cnt FROM follows WHERE follower_id = ?");
$follows_check->bind_param("i", $user_id);
$follows_check->execute();
$follows_count = $follows_check->get_result()->fetch_assoc()['cnt'];

// ── FETCH POSTS ───────────────────────────────────────────────
// If user follows nobody → show all posts
// If user follows someone → show own + followed posts
if ($follows_count === 0) {
    $sql = "
        SELECT
            posts.id, posts.content, posts.image, posts.location, posts.created_at,
            users.username, users.id AS author_id, users.profile_image,
            (SELECT COUNT(*) FROM likes WHERE post_id = posts.id) AS like_count,
            (SELECT COUNT(*) FROM likes WHERE post_id = posts.id AND user_id = ?) AS user_liked
        FROM posts
        JOIN users ON posts.user_id = users.id
        ORDER BY posts.created_at DESC
        LIMIT 20
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $feed_mode = 'explore';
} else {
    $sql = "
        SELECT
            posts.id, posts.content, posts.image, posts.location, posts.created_at,
            users.username, users.id AS author_id, users.profile_image,
            (SELECT COUNT(*) FROM likes WHERE post_id = posts.id) AS like_count,
            (SELECT COUNT(*) FROM likes WHERE post_id = posts.id AND user_id = ?) AS user_liked
        FROM posts
        JOIN users ON posts.user_id = users.id
        WHERE posts.user_id = ?
           OR posts.user_id IN (SELECT following_id FROM follows WHERE follower_id = ?)
        ORDER BY posts.created_at DESC
        LIMIT 20
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $user_id, $user_id, $user_id);
    $feed_mode = 'following';
}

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
    <title>Home</title>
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
        <span class="welcome-label">Good to see you,</span>
        <span class="welcome-name"><?php echo htmlspecialchars($username); ?></span>
    </div>

    <?php if ($feed_mode === 'explore'): ?>
        <div class="feed-notice">
            You're seeing everyone's posts. <a href="explore.php">Follow people</a> to build your personal feed.
        </div>
    <?php endif; ?>

    <!-- CREATE POST -->
    <form method="POST" enctype="multipart/form-data" class="post-form">
        <textarea name="content" placeholder="Where did you go today? Share your view..." required></textarea>
        <div class="post-form-meta">
            <div class="post-form-fields">
                <label class="upload-btn" for="image-upload">
                    📷 Add photo
                    <input id="image-upload" type="file" name="image" accept="image/*">
                </label>
                <input type="text" name="location" placeholder="📍 Add location (e.g. Cape Town, SA)" class="location-input">
            </div>
            <button type="submit">Share it</button>
        </div>
        <div class="image-preview-wrap" id="preview-wrap" style="display:none;">
            <img id="image-preview" src="" alt="Preview">
            <button type="button" class="remove-preview" id="remove-img">✕</button>
        </div>
    </form>

    <!-- POSTS -->
    <div class="posts">

        <?php if ($posts->num_rows === 0): ?>
            <div class="empty-state">
                <div class="empty-icon">🌄</div>
                <h3>No posts yet</h3>
                <p>Be the first to share your view, or <a href="explore.php">explore</a> to find people to follow.</p>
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

                    <?php if ($row['author_id'] == $user_id): ?>
                        <form method="POST" class="delete-form">
                            <input type="hidden" name="delete_post_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" class="delete-btn" onclick="return confirm('Delete this post?')">✕</button>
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

const fileInput = document.getElementById('image-upload');
const previewWrap = document.getElementById('preview-wrap');
const previewImg = document.getElementById('image-preview');
const removeBtn = document.getElementById('remove-img');

fileInput.addEventListener('change', function () {
    if (this.files && this.files[0]) {
        previewImg.src = URL.createObjectURL(this.files[0]);
        previewWrap.style.display = 'block';
    }
});

removeBtn.addEventListener('click', function () {
    fileInput.value = '';
    previewImg.src = '';
    previewWrap.style.display = 'none';
});
</script>

</body>
</html>