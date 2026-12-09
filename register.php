<?php
session_start();
include 'db.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $passwordConfirm = trim($_POST['password_confirm'] ?? '');

    if ($username === '' || $password === '' || $passwordConfirm === '') {
        $errors[] = 'All fields are required.';
    } elseif (!filter_var($username, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } elseif ($password !== $passwordConfirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE username = ?');
        $check->bind_param('s', $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errors[] = 'Email already registered.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user';
            $insert = $conn->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
            $insert->bind_param('sss', $username, $passwordHash, $role);
            if ($insert->execute()) {
                $success = true;
            } else {
                $errors[] = 'Registration failed; try again later.';
            }
            $insert->close();
        }
        $check->close();
    }
}

$redirect = isset($_GET['redirect']) ? htmlspecialchars($_GET['redirect'], ENT_QUOTES) : 'index.php';
$addToCartId = filter_var(
    $_POST['add_to_cart_id'] ?? $_GET['add_to_cart_id'] ?? 0,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
) ?: 0;

$pageTitle = 'Create Account — WOW Shop';
$activeNav = 'register';
include 'header.php';
?>

<main class="page-content">
    <div class="auth-wrapper">
        <section class="auth-card">
            <div class="auth-header">
                <h1>Create an account</h1>
                <p>Join WOW Shop for faster checkout and order tracking.</p>
            </div>

            <?php if ($success): ?>
                <div class="toast success" role="status">
                    <span>Account created! <a href="login.php<?= $addToCartId > 0 ? '?add_to_cart_id=' . $addToCartId : ''; ?>">Sign in now →</a></span>
                </div>
            <?php elseif (!empty($errors)): ?>
                <?php foreach ($errors as $error): ?>
                    <div class="toast error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES); ?></div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="post" action="register.php" class="manage-form">
                <?php if ($addToCartId > 0): ?>
                    <input type="hidden" name="add_to_cart_id" value="<?= $addToCartId; ?>">
                <?php endif; ?>

                <div>
                    <label for="reg-email">Email Address</label>
                    <input type="email" id="reg-email" name="username" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES); ?>" required>
                </div>

                <div>
                    <label for="reg-pass">Password</label>
                    <div class="password-field">
                        <input type="password" id="reg-pass" name="password" placeholder="Create a password" required>
                        <button type="button" class="password-toggle" onclick="const p=document.getElementById('reg-pass'); const show=p.type==='password'; p.type=show?'text':'password'; this.textContent=show?'Hide':'Show';">Show</button>
                    </div>
                </div>

                <div>
                    <label for="reg-pass-confirm">Confirm Password</label>
                    <input type="password" id="reg-pass-confirm" name="password_confirm" placeholder="Re-enter your password" required>
                </div>

                <input type="hidden" name="redirect" value="<?= $redirect; ?>">
                <button type="submit" class="btn btn-primary btn-lg btn-block">Create Account</button>
            </form>

            <p class="auth-footer">
                Already have an account?
                <a href="login.php<?= $addToCartId > 0 ? '?add_to_cart_id=' . $addToCartId : ''; ?>">Sign in</a>
            </p>
        </section>
    </div>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
