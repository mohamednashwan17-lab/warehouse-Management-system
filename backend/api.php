<?php
session_start();
header('Content-Type: application/json');

$db_file = __DIR__ . '/database/anchorflow.sqlite';
$dir = dirname($db_file);
if (!file_exists($dir)) {
    mkdir($dir, 0777, true);
}

try {
    $db = new PDO("sqlite:" . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Auto Database Generation using isolated schema
    $schema_file = __DIR__ . '/schema.sql';
    if (file_exists($schema_file)) {
        $db->exec(file_get_contents($schema_file));
    }
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => "Database connection failed"]);
    exit;
}

$action = $_GET['action'] ?? '';

// Check Login state helper
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

if ($action === 'check_auth') {
    if (is_logged_in()) {
        echo json_encode(["status" => "success", "username" => $_SESSION['username'], "logged_in" => true]);
    } else {
        echo json_encode(["status" => "success", "logged_in" => false]);
    }
    exit;
}

if ($action === 'login') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if (!empty($email) && !empty($password)) {
        $stmt = $db->prepare("SELECT id, username, password FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            echo json_encode(["status" => "success", "message" => "Logged in"]);
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid email or password"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Please fill in all fields"]);
    }
    exit;
}

if ($action === 'signup') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!empty($username) && !empty($email) && !empty($password)) {
        if (strlen($password) < 6) {
            echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters"]);
        } else {
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$email, $username]);
            if ($stmt->fetch()) {
                echo json_encode(["status" => "error", "message" => "Username or Email already exists"]);
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                if ($stmt->execute([$username, $email, $hashed_password])) {
                    echo json_encode(["status" => "success", "message" => "Account created successfully"]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Registration error"]);
                }
            }
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Please fill in all fields"]);
    }
    exit;
}

if ($action === 'logout') {
    session_unset();
    session_destroy();
    echo json_encode(["status" => "success"]);
    exit;
}

// Protected Routes Past Here
if (!is_logged_in()) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if ($action === 'dashboard_stats') {
    $stmt = $db->query("SELECT SUM(quantity) as total_items, SUM(quantity * price) as total_value FROM inventory");
    $inv = $stmt->fetch();
    $stmt = $db->query("SELECT COUNT(*) as total_shipments FROM shipments");
    $ship = $stmt->fetch();
    $stmt = $db->query("SELECT COUNT(*) as pending_shipments FROM shipments WHERE status = 'Pending'");
    $pend = $stmt->fetch();
    
    echo json_encode([
        "status" => "success",
        "total_items" => (int)$inv['total_items'],
        "total_value" => (float)$inv['total_value'],
        "total_shipments" => (int)$ship['total_shipments'],
        "pending_shipments" => (int)$pend['pending_shipments'],
        "username" => $_SESSION['username']
    ]);
    exit;
}

// INVENTORY CRUD
if ($action === 'get_inventory') {
    $stmt = $db->query("SELECT * FROM inventory ORDER BY created_at DESC");
    echo json_encode(["status" => "success", "data" => $stmt->fetchAll()]);
    exit;
}
if ($action === 'add_item') {
    try {
        $stmt = $db->prepare("INSERT INTO inventory (name, sku, category, quantity, price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['name'], $_POST['sku'], $_POST['category'], $_POST['quantity'], $_POST['price']]);
        echo json_encode(["status" => "success"]);
    } catch (PDOException $e) { echo json_encode(["status" => "error", "message" => "SKU exists"]); }
    exit;
}
if ($action === 'edit_item') {
    try {
        $stmt = $db->prepare("UPDATE inventory SET name=?, sku=?, category=?, quantity=?, price=? WHERE id=?");
        $stmt->execute([$_POST['name'], $_POST['sku'], $_POST['category'], $_POST['quantity'], $_POST['price'], $_POST['id']]);
        echo json_encode(["status" => "success"]);
    } catch (PDOException $e) { echo json_encode(["status" => "error", "message" => "Error updating"]); }
    exit;
}
if ($action === 'delete_item') {
    $stmt = $db->prepare("DELETE FROM inventory WHERE id = ?");
    $stmt->execute([$_POST['id']]);
    echo json_encode(["status" => "success"]);
    exit;
}

// SHIPMENTS CRUD
if ($action === 'get_shipments') {
    $stmt = $db->query("SELECT * FROM shipments ORDER BY created_at DESC");
    echo json_encode(["status" => "success", "data" => $stmt->fetchAll()]);
    exit;
}
if ($action === 'add_shipment') {
    try {
        $stmt = $db->prepare("INSERT INTO shipments (tracking_number, origin, destination, status, cost) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['tracking_number'], $_POST['origin'], $_POST['destination'], $_POST['status'], $_POST['cost']]);
        echo json_encode(["status" => "success"]);
    } catch (PDOException $e) { echo json_encode(["status" => "error", "message" => "Tracking exists"]); }
    exit;
}
if ($action === 'edit_shipment') {
    try {
        $stmt = $db->prepare("UPDATE shipments SET tracking_number=?, origin=?, destination=?, status=?, cost=? WHERE id=?");
        $stmt->execute([$_POST['tracking_number'], $_POST['origin'], $_POST['destination'], $_POST['status'], $_POST['cost'], $_POST['id']]);
        echo json_encode(["status" => "success"]);
    } catch (PDOException $e) { echo json_encode(["status" => "error", "message" => "Error updating"]); }
    exit;
}
if ($action === 'delete_shipment') {
    $stmt = $db->prepare("DELETE FROM shipments WHERE id = ?");
    $stmt->execute([$_POST['id']]);
    echo json_encode(["status" => "success"]);
    exit;
}

// SETTINGS
if ($action === 'get_settings') {
    $stmt = $db->prepare("SELECT username, email, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    echo json_encode(["status" => "success", "data" => $stmt->fetch()]);
    exit;
}
if ($action === 'update_settings') {
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    try {
        $stmt = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
        $stmt->execute([$email, $_SESSION['user_id']]);
        if (!empty($new_password)) {
            if (strlen($new_password) < 6) {
                echo json_encode(["status" => "error", "message" => "Password < 6 chars"]); exit;
            }
            $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([password_hash($new_password, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        }
        echo json_encode(["status" => "success"]);
    } catch (PDOException $e) { echo json_encode(["status" => "error", "message" => "Email in use"]); }
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid endpoint"]);
