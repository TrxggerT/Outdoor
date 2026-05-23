<?php
require_once(__DIR__ . "/../includes/auth.php");
require_once(__DIR__ . "/../includes/db.php");

requireLogin();

$user_id = $_SESSION['user_id'];

/**
 * PROFILE IMAGE UPLOAD
 */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    &&
    isset($_FILES['profile_image'])
) {
    $file      = $_FILES['profile_image'];
    $fileName  = time() . "_" . basename($file['name']);
    $target    = "../uploads/" . $fileName;
    $allowed   = ['jpg', 'jpeg', 'png', 'gif'];
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    if (in_array($extension, $allowed)) {
        if (move_uploaded_file($file['tmp_name'], $target)) {
            $update = $conn->prepare("
                UPDATE users SET profile_image = ? WHERE id = ?
            ");
            $update->bind_param("si", $fileName, $user_id);
            $update->execute();

            // Refresh page so new image shows
            header("Location: profile.php");
            exit();
        }
    }
}

/**
 * GET USER INFO
 */
$stmt = $conn->prepare("
    SELECT username, email, profile_image, created_at
    FROM users WHERE id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/**
 * FOLLOW STATS
 */
$followers_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM follows WHERE following_id = ?");
$followers_stmt->bind_param("i", $user_id);
$followers_stmt->execute();
$followers_count = $followers_stmt->get_result()->fetch_assoc()['cnt'];

$following_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM follows WHERE follower_id = ?");
$following_stmt->bind_param("i", $user_id);
$following_stmt->execute();
$following_count = $following_stmt->get_result()->fetch_assoc()['cnt'];

/**
 * GET USER POSTS (with image, location, like count)
 */
$postStmt = $conn->prepare("
    SELECT
        posts.id,
        posts.content,
        posts.image,
        posts.location,
        posts.created_at,
        (SELECT COUNT(*) FROM likes WHERE post_id = posts.id) AS like_count
    FROM posts
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$postStmt->bind_param("i", $user_id);
$postStmt->execute();
$posts = $postStmt->get_result();

$post_count = $posts->num_rows;

/**
 * DELETE POST
 */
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

    header("Location: profile.php");
    exit();
}

$profile_img = $user['profile_image'] ?? 'default-profile.png';
$is_default  = ($profile_img === 'default-profile.png');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['username']); ?> Profile</title>
    <link rel="icon" type="image/png" sizes="32x32" href="../assets/images/Outdoor_transparent.png">
    <link rel="icon" type="image/png" sizes="16x16" href="../assets/images/Outdoor_transparent.png">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav>
    <h2>Outdoor</h2>
    <div>
        <a href="dashboard.php">Home</a>
        <a href="profile.php">Profile</a>
        <a href="../auth/logout.php">Logout</a>
    </div>
</nav>

<div class="container">

    <!-- PROFILE CARD -->
    <div class="profile-card">

        <div class="profile-avatar-wrap">
            <?php if ($is_default): ?>
                <div class="profile-avatar-initial">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
            <?php else: ?>
                <img
                    class="profile-avatar-img"
                    src="../uploads/<?php echo htmlspecialchars($profile_img); ?>"
                    alt="Profile picture"
                >
            <?php endif; ?>

            <!-- Upload trigger -->
            <label class="avatar-upload-label" for="avatar-input" title="Change photo">
                ✏️
            </label>
        </div>

        <h1><?php echo htmlspecialchars($user['username']); ?></h1>
        <p><?php echo htmlspecialchars($user['email']); ?></p>
        <small>Joined <?php echo date('F Y', strtotime($user['created_at'])); ?></small>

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

        <!-- Hidden upload form, triggered by label -->
        <form
            action=""
            method="POST"
            enctype="multipart/form-data"
            id="avatar-form"
        >
            <input
                id="avatar-input"
                type="file"
                name="profile_image"
                accept="image/*"
                style="display:none;"
            >
        </form>

    </div>

    <!-- POSTS -->
    <h2 class="section-heading">Your posts</h2>

    <?php if ($post_count === 0): ?>
        <div class="empty-state">
            <div class="empty-icon">🌄</div>
            <h3>No posts yet</h3>
            <p>Head to the <a href="dashboard.php">feed</a> and share your first view.</p>
        </div>

    <?php else: ?>
    <div class="posts">
        <?php while($post = $posts->fetch_assoc()): ?>

            <div class="post-card">

                <div class="post-header">
                    <div class="post-avatar">
                        <?php if (!$is_default): ?>
                            <img
                                src="../uploads/<?php echo htmlspecialchars($profile_img); ?>"
                                alt=""
                                class="post-avatar-img"
                            >
                        <?php else: ?>
                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                        <?php endif; ?>
                    </div>
                    <div class="post-header-info">
                        <h3><?php echo htmlspecialchars($user['username']); ?></h3>
                        <div class="post-meta">
                            <?php if ($post['location']): ?>
                                <span class="post-location">📍 <?php echo htmlspecialchars($post['location']); ?></span>
                            <?php endif; ?>
                            <small><?php echo date('M j, Y · g:ia', strtotime($post['created_at'])); ?></small>
                        </div>
                    </div>

                    <form method="POST" class="delete-form">
                        <input type="hidden" name="delete_post_id" value="<?php echo $post['id']; ?>">
                        <button type="submit" class="delete-btn" onclick="return confirm('Delete this post?')">✕</button>
                    </form>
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

<script>
// Auto-submit form when file is chosen
document.getElementById('avatar-input').addEventListener('change', function () {
    if (this.files && this.files[0]) {
        document.getElementById('avatar-form').submit();
    }
});
</script>

</body>
</html>