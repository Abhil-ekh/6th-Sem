<?php
session_start();
$con = mysqli_connect("localhost", "root", "", "shop");
if (!$con) die("Database connection failed");

$products = [
    "KZ Castor" => 2800,
    "Cozoy D1" => 5100,
    "Truthear Pure" => 15000
];

$images = [
    "KZ Castor" => "images/kz.jpg",
    "Cozoy D1" => "images/cozoy.jpg",
    "Truthear Pure" => "images/truthear.jpg"
];

if (isset($_POST['add']))
    $_SESSION['cart'][] = $_POST['product'];

if (isset($_POST['clear']))
    unset($_SESSION['cart']);

if (isset($_POST['logout'])) {
    unset($_SESSION['user']);
    $_SESSION['msg'] = ["Logged out successfully!", "ok"];
}

/* SIGN UP */
if (isset($_POST['signup'])) {
    $n = $_POST['name'];
    $e = $_POST['email'];
    $p = password_hash($_POST['pass'], PASSWORD_DEFAULT);

    $check = mysqli_query($con, "SELECT * FROM users WHERE email='$e'");

    if (mysqli_num_rows($check)) {
        $_SESSION['msg'] = ["Email already registered!", "err"];
    } else {
        mysqli_query($con,
            "INSERT INTO users(name,email,password)
             VALUES('$n','$e','$p')"
        );
        $_SESSION['user'] = mysqli_insert_id($con);
        $_SESSION['msg'] = ["Signup successful!", "ok"];
    }
}

/* LOGIN */
if (isset($_POST['login'])) {
    $e = $_POST['email'];
    $p = $_POST['pass'];

    $res = mysqli_query($con, "SELECT * FROM users WHERE email='$e'");
    $user = mysqli_fetch_assoc($res);

    if ($user && password_verify($p, $user['password'])) {
        $_SESSION['user'] = $user['id'];
        $_SESSION['msg'] = ["Login successful!", "ok"];
    } else {
        $_SESSION['msg'] = ["Invalid email or password!", "err"];
    }
}

/* CHECKOUT */
if (isset($_POST['checkout'])) {
    if (!isset($_SESSION['user'])) {
        $_SESSION['login_popup'] = true;
    } else {
        $uid = $_SESSION['user'];

        foreach ($_SESSION['cart'] as $item) {
            mysqli_query($con,
                "INSERT INTO orders(user_id,product,price)
                 VALUES($uid,'$item',$products[$item])"
            );
        }

        unset($_SESSION['cart']);
        $_SESSION['msg'] = ["Order placed successfully!", "ok"];
    }
}

if ($_POST) {
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);

$login_popup = $_SESSION['login_popup'] ?? false;
unset($_SESSION['login_popup']);

$cart = $_SESSION['cart'] ?? [];
$qty = array_count_values($cart);
$total = 0;

foreach ($cart as $item)
    $total += $products[$item];

$user = null;
$orders = [];

if (isset($_SESSION['user'])) {
    $uid = $_SESSION['user'];
    $r = mysqli_query($con, "SELECT * FROM users WHERE id=$uid");
    $user = mysqli_fetch_assoc($r);

    $r = mysqli_query($con,
        "SELECT product,price FROM orders
         WHERE user_id=$uid ORDER BY id DESC"
    );

    while ($o = mysqli_fetch_assoc($r))
        $orders[] = $o;
}
?>

<html>
<head>
<title>Shop</title>
<style>
* { box-sizing:border-box; }

body {
    font-family:Arial;
    background:#f2f2f2;
    max-width:900px;
    margin:20px auto;
    padding:15px;
}

.top {
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:white;
    padding:12px 15px;
    border-radius:10px;
}

.top button { margin-left:5px; }

.grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(160px,1fr));
    gap:15px;
}

.card,.box,.cart {
    background:white;
    padding:15px;
    border-radius:10px;
    margin-top:15px;
}

.card { text-align:center; }

img { width:100%; }

button {
    background:green;
    color:white;
    padding:8px 14px;
    border:0;
    border-radius:5px;
    cursor:pointer;
}

input {
    width:100%;
    padding:8px;
    margin:5px 0;
}

.ok { color:green; }
.err { color:red; }

.cart-head {
    background:#4a6cf7;
    color:white;
    padding:12px;
    display:flex;
    justify-content:space-between;
}

.badge {
    background:white;
    color:blue;
    padding:3px 10px;
    border-radius:20px;
}

.row,.foot {
    display:flex;
    justify-content:space-between;
    padding:10px;
    border-bottom:1px solid #ddd;
}

.total {
    color:green;
    font-weight:bold;
}

.clear { background:red; }
.empty { text-align:center; padding:15px; color:gray; }

.modal {
    position:fixed;
    inset:0;
    background:#0008;
    display:flex;
    align-items:center;
    justify-content:center;
}

.modal-box {
    background:white;
    width:330px;
    padding:20px;
    border-radius:10px;
}

.close {
    float:right;
    background:red;
}

.order {
    padding:8px;
    border-bottom:1px solid #ddd;
}
</style>
</head>

<body>

<div class="top">
    <b>🛍️ Shop IEMs</b>

    <?php if ($user) { ?>
        <span>Hi, <?= htmlspecialchars($user['name']) ?></span>
        <form method="post">
            <button name="logout">Logout</button>
        </form>
    <?php } else { ?>
        <div>
            <button onclick="show('login')">Sign In</button>
            <button onclick="show('signup')">Sign Up</button>
        </div>
    <?php } ?>
</div>

<?php if ($msg) echo "<h3 class='$msg[1]'>$msg[0]</h3>"; ?>

<h2>Products</h2>

<div class="grid">
<?php foreach ($products as $name => $price) { ?>
    <form method="post" class="card">
        <img src="<?= $images[$name] ?>">
        <h4><?= $name ?></h4>
        <p>Rs. <?= $price ?></p>
        <input type="hidden" name="product" value="<?= $name ?>">
        <button name="add">Add to Cart</button>
    </form>
<?php } ?>
</div>

<div class="cart">
    <div class="cart-head">
        <b>🛒 Your Cart</b>
        <span class="badge"><?= count($cart) ?></span>
    </div>

    <?php if (!$cart) echo "<div class='empty'>Your cart is empty</div>"; ?>

    <?php foreach ($qty as $item => $q) { ?>
        <div class="row">
            <span><?= $item ?> × <?= $q ?></span>
            <span>Rs. <?= $products[$item] * $q ?></span>
        </div>
    <?php } ?>

    <?php if ($cart) { ?>
        <div class="foot">
            <span class="total">Total: Rs. <?= $total ?></span>
            <form method="post">
                <button name="clear" class="clear">Clear Cart</button>
            </form>
        </div>

        <form method="post" class="box">
            <button name="checkout">Checkout</button>
        </form>
    <?php } ?>
</div>

<?php if ($user && $orders) { ?>
<div class="box">
    <h3>📦 Orders Placed</h3>

    <?php foreach ($orders as $o) { ?>
        <div class="order">
            <?= $o['product'] ?> - Rs. <?= $o['price'] ?>
        </div>
    <?php } ?>
</div>
<?php } ?>

<!-- LOGIN / SIGNUP POPUP -->
<div class="modal" id="popup"
     style="display:<?= $login_popup ? 'flex' : 'none' ?>">

    <div class="modal-box">

        <button class="close" onclick="hide()">X</button>

        <div id="login">
            <h3>Sign In</h3>
            <form method="post">
                <input type="email" name="email"
                       placeholder="Email" required>
                <input type="password" name="pass"
                       placeholder="Password" required>
                <button name="login">Sign In</button>
            </form>
            <p>
                New user?
                <a href="#" onclick="show('signup')">Sign Up</a>
            </p>
        </div>

        <div id="signup" style="display:none">
            <h3>Sign Up</h3>
            <form method="post">
                <input type="text" name="name"
                       placeholder="Name" required>
                <input type="email" name="email"
                       placeholder="Email" required>
                <input type="password" name="pass"
                       placeholder="Password" required>
                <button name="signup">Sign Up</button>
            </form>
            <p>
                Already registered?
                <a href="#" onclick="show('login')">Sign In</a>
            </p>
        </div>

    </div>
</div>

<script>
function show(type) {
    document.getElementById("popup").style.display = "flex";
    document.getElementById("login").style.display =
        type == "login" ? "block" : "none";
    document.getElementById("signup").style.display =
        type == "signup" ? "block" : "none";
}

function hide() {
    document.getElementById("popup").style.display = "none";
}
</script>

</body>
</html>