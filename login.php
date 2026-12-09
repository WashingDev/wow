<?php
session_start();

$errors = [];
$addToCartId = filter_var(
    $_POST['add_to_cart_id'] ?? $_GET['add_to_cart_id'] ?? 0,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: 0;

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $errors[] = 'Email and password are required.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password_hash'])) {
                $_SESSION['user'] = $user['role'];
                $_SESSION['username'] = $user['username'];

                if ($addToCartId > 0) {
                    header('Location: Add_to_cart.php?id=' . $addToCartId);
                    exit();
                }

                $target = isset($_POST['redirect']) && trim($_POST['redirect']) !== '' ? $_POST['redirect'] : 'index.php';

                if ($user['role'] === 'admin') {
                    header('Location: admin.php');
                } else {
                    header('Location: ' . $target);
                }
                exit();
            }
        }

        $errors[] = 'Invalid email or password.';
        $stmt->close();
    }
}

$redirect = isset($_GET['redirect']) ? htmlspecialchars($_GET['redirect'], ENT_QUOTES) : 'index.php';
$pageTitle = 'Sign In — WOW Shop';
$activeNav = 'login';
include 'header.php';
?>

<main class="page-content">
    <div class="auth-wrapper">
        <section class="auth-card">
            <div class="auth-header">
                <h1>Welcome back</h1>
                <p>Sign in to manage your cart and complete orders faster.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <div class="toast error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($addToCartId > 0): ?>
                <div class="toast warning" role="status">Please sign in to add this product to your cart.</div>
            <?php endif; ?>

            <form method="post" action="login.php" class="manage-form">
                <?php if ($addToCartId > 0): ?>
                    <input type="hidden" name="add_to_cart_id" value="<?= $addToCartId; ?>">
                <?php endif; ?>

                <div>
                    <label for="username">Email Address</label>
                    <input type="email" id="username" name="username" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES); ?>" required>
                </div>

                <div>
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" onclick="const p=document.getElementById('password'); const show=p.type==='password'; p.type=show?'text':'password'; this.textContent=show?'Hide':'Show';">Show</button>
                    </div>
                </div>

                <input type="hidden" name="redirect" value="<?= $redirect; ?>">
                <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In</button>
            </form>

            <p class="auth-footer">
                Don't have an account?
                <a href="register.php?redirect=<?= urlencode($redirect); ?><?= $addToCartId > 0 ? '&amp;add_to_cart_id=' . $addToCartId : ''; ?>">Create one</a>
            </p>
        </section>
    </div>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
