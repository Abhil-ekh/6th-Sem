<?php
session_start();
$con = mysqli_connect("localhost", "root", "", "shop");
if (!$con) {
    die("Database connection failed: " . mysqli_connect_error());
}

$products = ["KZ Castor" => 2800, "Cozoy D1" => 5100, "Truthear Pure" => 15000];
$images = [
    "KZ Castor" => "images/kz.jpg",
    "Cozoy D1" => "images/cozoy.jpg",
    "Truthear Pure" => "images/truthear.jpg"
];
if (isset($_POST['add'])) $_SESSION['cart'][] = $_POST['product'];
if (isset($_POST['clear'])) unset($_SESSION['cart']);
if (isset($_POST['signup'])) {
    $n = $_POST['name'];
    $e = $_POST['email'];
    $res = mysqli_query($con, "SELECT * FROM users WHERE email='$e'");
    $user = mysqli_fetch_assoc($res);
    if ($user && !password_verify($_POST['pass'], $user['password'])) {
        $_SESSION['msg'] = ["Wrong password for this email!", "err"];
    } else {
        if ($user) {
            $uid = $user['id'];
        } else {
            $p = password_hash($_POST['pass'], PASSWORD_DEFAULT);
            mysqli_query($con, "INSERT INTO users(name,email,password) VALUES('$n','$e','$p')");
            $uid = mysqli_insert_id($con);
        }
        foreach ($_SESSION['cart'] as $item) {
            mysqli_query($con, "INSERT INTO orders(user_id,product,price) VALUES($uid,'$item',$products[$item])");
        }
        unset($_SESSION['cart']);
        $_SESSION['msg'] = ["Order placed successfully!", "ok"];
    }
}

// Redirect after submit so reloading won't resend the form
if ($_POST) { header("Location: " . $_SERVER['PHP_SELF']); exit; }
$msg = $_SESSION['msg'] ?? null;
unset($_SESSION['msg']);
$cart = $_SESSION['cart'] ?? [];
$qty = array_count_values($cart);
$total = 0;
foreach ($cart as $item) $total += $products[$item];
?>
<html><head><title>Shop</title><style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial;
    background: #f2f2f2;
    max-width: 900px;
    margin: 20px auto;
    padding: 15px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 15px;
}

.card, .box, .cart {
    background: white;
    padding: 15px;
    border-radius: 10px;
    margin-top: 15px;
}

.card {
    text-align: center;
}

img {
    width: 100%;
}

button {
    background: green;
    color: white;
    padding: 8px 14px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

input {
    width: 100%;
    padding: 8px;
    margin: 5px 0;
}

.ok { color: green; }
.err { color: red; }

.cart-head {
    background: #4a6cf7;
    color: white;
    padding: 12px;
    display: flex;
    justify-content: space-between;
}

.badge {
    background: white;
    color: blue;
    padding: 3px 10px;
    border-radius: 20px;
}

.row, .foot {
    display: flex;
    justify-content: space-between;
    padding: 10px;
    border-bottom: 1px solid #ddd;
}

.total {
    color: green;
    font-weight: bold;
}

.clear {
    background: red;
}

.empty {
    text-align: center;
    padding: 15px;
    color: gray;
}
</style>
</head><body>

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
  <div class="cart-head"><b>🛒 Your Cart</b><span class="badge"><?= count($cart) ?></span></div>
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
      <form method="post"><button name="clear" class="clear">Clear Cart</button></form>
    </div>
  <?php } ?>
</div>

<?php if ($cart) { ?>
  <form method="post" class="box">
    <h3>Sign Up / Login to Place Order</h3>
    <input type="text" name="name" placeholder="Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="password" name="pass" placeholder="Password" required>
    <button name="signup">Place Order</button>
  </form>
<?php } ?>
</body></html>
