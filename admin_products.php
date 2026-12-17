<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Adjust path if placing this file at the repository root instead of a subfolder
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/audit_helper.php';

// Temporary local dev guard; replace/align with Member 2's auth & Member 8's shared security helpers
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['role']    = 'admin';
    $_SESSION['name']    = 'Local Admin';
}

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Administrators only.');
}

// Fallback if config/database.php uses a different PDO variable name
$db = $pdo ?? ($conn ?? null);
if (!$db instanceof PDO) {
    http_response_code(500);
    exit('Database connection not available.');
}

$adminId  = (int) $_SESSION['user_id'];
$messages = [];
$errors   = [];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Invalid request token. Please refresh and try again.';
    } else {
        $action = $_POST['form_action'] ?? '';

        // 1. ADD CATEGORY
        if ($action === 'add_category') {
            $name = trim((string) ($_POST['category_name'] ?? ''));
            $desc = trim((string) ($_POST['category_description'] ?? ''));

            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
                $errors[] = 'Category name must be between 2 and 100 characters.';
            }

            if (empty($errors)) {
                $stmt = $db->prepare(
                    'INSERT INTO `categories` (`Category_Name`, `Description`) VALUES (:name, :desc)'
                );
                $stmt->execute([
                    ':name' => $name,
                    ':desc' => $desc !== '' ? $desc : null,
                ]);
                $newId = (int) $db->lastInsertId();
                logAudit($db, $adminId, 'ADD_CATEGORY', "Added category #{$newId}: {$name}");
                $messages[] = "Category \"{$name}\" added.";
            }
        }

        // 2. ADD PRODUCT
        if ($action === 'add_product') {
            $categoryId  = (int) ($_POST['category_id'] ?? 0);
            $productName = trim((string) ($_POST['product_name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $priceRaw    = trim((string) ($_POST['price'] ?? ''));
            $stockRaw    = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
            $reqAvail    = (string) ($_POST['availability'] ?? 'Available');

            if ($categoryId <= 0) {
                $errors[] = 'Please select a valid category.';
            }
            if (mb_strlen($productName) < 3 || mb_strlen($productName) > 100) {
                $errors[] = 'Product name must be 3 to 100 characters.';
            }
            if (mb_strlen($description) < 20 || mb_strlen($description) > 1000) {
                $errors[] = 'Product description must be 20 to 1,000 characters.';
            }
            if (!is_numeric($priceRaw) || (float) $priceRaw <= 0 || (float) $priceRaw > 99999.99) {
                $errors[] = 'Price must be greater than RM0.00 and up to RM99,999.99.';
            }
            if ($stockRaw === false || $stockRaw < 0 || $stockRaw > 9999) {
                $errors[] = 'Stock must be a whole number between 0 and 9,999.';
            }

            if (empty($errors)) {
                $dupStmt = $db->prepare(
                    'SELECT COUNT(*) FROM `products` WHERE `Category_ID` = :cid AND LOWER(`Product_Name`) = LOWER(:pname)'
                );
                $dupStmt->execute([':cid' => $categoryId, ':pname' => $productName]);
                if ((int) $dupStmt->fetchColumn() > 0) {
                    $errors[] = 'Product name already exists in this category.';
                }
            }

            $upload = handleProductImageUpload($_FILES['product_image'] ?? []);
            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            }

            if (empty($errors)) {
                $price = number_format((float) $priceRaw, 2, '.', '');
                $stock = (int) $stockRaw;
                $avail = resolveAvailability($stock, $reqAvail);

                $ins = $db->prepare(
                    'INSERT INTO `products`
                        (`Category_ID`, `Product_Name`, `Description`, `Price`, `Stock`, `Image`, `Availability`)
                     VALUES
                        (:cid, :pname, :desc, :price, :stock, :img, :avail)'
                );
                $ins->execute([
                    ':cid'   => $categoryId,
                    ':pname' => $productName,
                    ':desc'  => $description,
                    ':price' => $price,
                    ':stock' => $stock,
                    ':img'   => $upload['filename'],
                    ':avail' => $avail,
                ]);
                $newProdId = (int) $db->lastInsertId();
                logAudit(
                    $db,
                    $adminId,
                    'ADD_PRODUCT',
                    "Created product #{$newProdId} ({$productName}) | Price: RM{$price} | Stock: {$stock} | Status: {$avail}"
                );
                $messages[] = "Product \"{$productName}\" created.";
            }
        }

        // 3. EDIT PRODUCT
        if ($action === 'edit_product') {
            $productId   = (int) ($_POST['product_id'] ?? 0);
            $categoryId  = (int) ($_POST['category_id'] ?? 0);
            $productName = trim((string) ($_POST['product_name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $priceRaw    = trim((string) ($_POST['price'] ?? ''));
            $stockRaw    = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
            $reqAvail    = (string) ($_POST['availability'] ?? 'Available');

            $curStmt = $db->prepare('SELECT * FROM `products` WHERE `Product_ID` = :id');
            $curStmt->execute([':id' => $productId]);
            $current = $curStmt->fetch();

            if (!$current) {
                $errors[] = 'Product not found.';
            }
            if (mb_strlen($productName) < 3 || mb_strlen($productName) > 100) {
                $errors[] = 'Product name must be 3 to 100 characters.';
            }
            if (mb_strlen($description) < 20 || mb_strlen($description) > 1000) {
                $errors[] = 'Product description must be 20 to 1,000 characters.';
            }
            if (!is_numeric($priceRaw) || (float) $priceRaw <= 0 || (float) $priceRaw > 99999.99) {
                $errors[] = 'Price must be greater than RM0.00 and up to RM99,999.99.';
            }
            if ($stockRaw === false || $stockRaw < 0 || $stockRaw > 9999) {
                $errors[] = 'Stock must be a whole number between 0 and 9,999.';
            }

            $upload = handleProductImageUpload($_FILES['product_image'] ?? []);
            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            }

            if (empty($errors) && $current) {
                $newPrice = number_format((float) $priceRaw, 2, '.', '');
                $newStock = (int) $stockRaw;
                $newAvail = resolveAvailability($newStock, $reqAvail);
                $newImage = $upload['filename'] ?? $current['Image'];

                $upd = $db->prepare(
                    'UPDATE `products`
                     SET `Category_ID` = :cid,
                         `Product_Name` = :pname,
                         `Description` = :desc,
                         `Price` = :price,
                         `Stock` = :stock,
                         `Image` = :img,
                         `Availability` = :avail
                     WHERE `Product_ID` = :id'
                );
                $upd->execute([
                    ':cid'   => $categoryId,
                    ':pname' => $productName,
                    ':desc'  => $description,
                    ':price' => $newPrice,
                    ':stock' => $newStock,
                    ':img'   => $newImage,
                    ':avail' => $newAvail,
                    ':id'    => $productId,
                ]);

                $changes = [];
                if ((string) $current['Price'] !== $newPrice) {
                    $changes[] = "Price: RM{$current['Price']} -> RM{$newPrice}";
                }
                if ((int) $current['Stock'] !== $newStock) {
                    $changes[] = "Stock: {$current['Stock']} -> {$newStock}";
                }
                if ((string) $current['Availability'] !== $newAvail) {
                    $changes[] = "Availability: {$current['Availability']} -> {$newAvail}";
                }
                if ($changes || $current['Product_Name'] !== $productName) {
                    $detail = "Updated product #{$productId} ({$productName})";
                    if ($changes) {
                        $detail .= ' | ' . implode(', ', $changes);
                    }
                    logAudit($db, $adminId, 'UPDATE_PRODUCT', $detail);
                }

                $messages[] = "Product #{$productId} updated.";
            }
        }

        // 4. DEACTIVATE PRODUCT (Business Rule #4)
        if ($action === 'deactivate_product') {
            $productId = (int) ($_POST['product_id'] ?? 0);

            $orderCheck = $db->prepare('SELECT COUNT(*) FROM `orders_item` WHERE `Product_ID` = :pid');
            $orderCheck->execute([':pid' => $productId]);
            $hasOrders = (int) $orderCheck->fetchColumn() > 0;

            $upd = $db->prepare('UPDATE `products` SET `Availability` = \'Unavailable\' WHERE `Product_ID` = :pid');
            $upd->execute([':pid' => $productId]);

            $note = $hasOrders
                ? "Product #{$productId} has past orders, so it was set to Unavailable instead of deleted."
                : "Product #{$productId} marked as Unavailable.";

            logAudit($db, $adminId, 'DEACTIVATE_PRODUCT', $note);
            $messages[] = $note;
        }
    }
}

$categories = $db->query('SELECT * FROM `categories` ORDER BY `Category_Name` ASC')->fetchAll();

$products = $db->query(
    'SELECT p.*, c.`Category_Name`
     FROM `products` p
     JOIN `categories` c ON p.`Category_ID` = c.`Category_ID`
     ORDER BY p.`Product_ID` DESC'
)->fetchAll();

$memberSearch = trim((string) ($_GET['member_q'] ?? ''));
if ($memberSearch !== '') {
    $mStmt = $db->prepare(
        'SELECT `User_ID`, `Full_name`, `Email`, `Contact_Number`, `City`, `State`, `Role`
         FROM `user`
         WHERE `Full_name` LIKE :q OR `Email` LIKE :q OR `City` LIKE :q
         ORDER BY `User_ID` DESC'
    );
    $mStmt->execute([':q' => '%' . $memberSearch . '%']);
    $members = $mStmt->fetchAll();
} else {
    $members = $db->query(
        'SELECT `User_ID`, `Full_name`, `Email`, `Contact_Number`, `City`, `State`, `Role`
         FROM `user`
         ORDER BY `User_ID` DESC'
    )->fetchAll();
}

$auditLogs = $db->query(
    'SELECT a.*, u.`Full_name` AS `Admin_Name`
     FROM `audit_logs` a
     LEFT JOIN `user` u ON a.`User_ID` = u.`User_ID`
     ORDER BY a.`Created_At` DESC, a.`Log_ID` DESC
     LIMIT 50'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NadiSarawak — Admin Catalog & Audit Log</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <h1 class="mb-3">NadiSarawak Admin — Catalog, Members & Audit Log</h1>

  <?php foreach ($messages as $msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endforeach; ?>

  <?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endforeach; ?>

  <div class="row g-4 mb-4">
    <div class="col-md-5">
      <div class="card p-3">
        <h2 class="h5">Add Category</h2>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="form_action" value="add_category">
          <div class="mb-2">
            <label class="form-label">Category Name</label>
            <input type="text" name="category_name" class="form-control" required maxlength="100">
          </div>
          <div class="mb-2">
            <label class="form-label">Description</label>
            <textarea name="category_description" class="form-control" rows="2"></textarea>
          </div>
          <button type="submit" class="btn btn-primary btn-sm">Save Category</button>
        </form>
      </div>
    </div>

    <div class="col-md-7">
      <div class="card p-3">
        <h2 class="h5">Add Sarawak Craft Product</h2>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="form_action" value="add_product">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label">Category</label>
              <select name="category_id" class="form-select" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['Category_ID'] ?>">
                    <?= htmlspecialchars((string) $cat['Category_Name'], ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Product Name (3–100 chars)</label>
              <input type="text" name="product_name" class="form-control" required minlength="3" maxlength="100">
            </div>
            <div class="col-md-4">
              <label class="form-label">Price (RM)</label>
              <input type="number" name="price" class="form-control" step="0.01" min="0.01" max="99999.99" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Stock (0–9,999)</label>
              <input type="number" name="stock" class="form-control" step="1" min="0" max="9999" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">Availability</label>
              <select name="availability" class="form-select">
                <option value="Available">Available</option>
                <option value="Unavailable">Unavailable</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Description (20–1,000 chars)</label>
              <textarea name="description" class="form-control" rows="2" required minlength="20" maxlength="1000"></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">Image (JPG, PNG, WebP — max 2 MB)</label>
              <input type="file" name="product_image" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
            </div>
          </div>
          <button type="submit" class="btn btn-success btn-sm mt-3">Add Product</button>
        </form>
      </div>
    </div>
  </div>

  <div class="card p-3 mb-4">
    <h2 class="h5">Products</h2>
    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle">
        <thead>
          <tr>
            <th>ID</th>
            <th>Product</th>
            <th>Category</th>
            <th>Price (RM)</th>
            <th>Stock</th>
            <th>Availability</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><?= (int) $p['Product_ID'] ?></td>
            <td>
              <strong><?= htmlspecialchars((string) $p['Product_Name'], ENT_QUOTES, 'UTF-8') ?></strong><br>
              <small class="text-muted"><?= htmlspecialchars((string) $p['Description'], ENT_QUOTES, 'UTF-8') ?></small>
            </td>
            <td><?= htmlspecialchars((string) $p['Category_Name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= number_format((float) $p['Price'], 2) ?></td>
            <td><?= (int) $p['Stock'] ?></td>
            <td><?= htmlspecialchars((string) $p['Availability'], ENT_QUOTES, 'UTF-8') ?></td>
            <td>
              <form method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="form_action" value="deactivate_product">
                <input type="hidden" name="product_id" value="<?= (int) $p['Product_ID'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Set Unavailable</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card p-3 mb-4">
    <h2 class="h5">Registered Users / Members</h2>
    <form method="GET" class="row g-2 mb-3">
      <div class="col-md-6">
        <input type="text" name="member_q" class="form-control form-control-sm" placeholder="Filter by name, email, or city" value="<?= htmlspecialchars($memberSearch, ENT_QUOTES, 'UTF-8') ?>">
      </div>
      <div class="col-auto">
        <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
      </div>
    </form>
    <div class="table-responsive">
      <table class="table table-striped table-sm">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>City / State</th>
            <th>Role</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($members as $m): ?>
          <tr>
            <td><?= (int) $m['User_ID'] ?></td>
            <td><?= htmlspecialchars((string) $m['Full_name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $m['Email'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) ($m['Contact_Number'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) (($m['City'] ?? '') . ' ' . ($m['State'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $m['Role'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card p-3">
    <h2 class="h5">Audit Log</h2>
    <div class="table-responsive">
      <table class="table table-bordered table-sm">
        <thead>
          <tr>
            <th>Log ID</th>
            <th>Admin</th>
            <th>Action</th>
            <th>Description</th>
            <th>Timestamp</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($auditLogs as $log): ?>
          <tr>
            <td><?= (int) $log['Log_ID'] ?></td>
            <td><?= htmlspecialchars((string) ($log['Admin_Name'] ?? ('User #' . $log['User_ID'])), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $log['Action'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) ($log['Description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string) $log['Created_At'], ENT_QUOTES, 'UTF-8') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>