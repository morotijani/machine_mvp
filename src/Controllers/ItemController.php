<?php
namespace App\Controllers;

use App\Config\Database;
use App\Models\Item;
use App\Middleware\AuthMiddleware;

class ItemController
{

    public function index()
    {
        AuthMiddleware::requireLogin();
        $pdo = Database::getInstance();
        $itemModel = new Item($pdo);

        // Store current URL for persistence
        $_SESSION['last_items_url'] = $_SERVER['REQUEST_URI'];
        $_SESSION['item_referer'] = 'list';

        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $search = isset($_GET['search']) ? trim($_GET['search']) : null;
        $lowStock = isset($_GET['low_stock']) && $_GET['low_stock'] == 1;
        $sort = $_GET['sort'] ?? 'created_at';
        $order = $_GET['order'] ?? 'DESC';

        $limit = 10;

        // If print mode is requested, fetch all items matching criteria
        $isPrint = isset($_GET['print']);
        if ($isPrint) {
            $limit = 999999; // Effectively "all"
        }

        $offset = ($page - 1) * $limit;

        $items = $itemModel->getAll($limit, $offset, $search, $lowStock, $sort, $order);
        $totalItems = $itemModel->countAll($search, $lowStock);
        $totalPages = ceil($totalItems / $limit);

        require __DIR__ . '/../../views/items/index.php';
    }

    public function create()
    {
        AuthMiddleware::requireAdmin();
        $pdo = Database::getInstance();
        $itemModel = new Item($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $sku = trim($_POST['sku'] ?? '');

                if (!empty($sku)) {
                    // Validate manually entered SKU
                    if ($itemModel->isSkuExists($sku)) {
                        throw new \Exception("The SKU '$sku' is already in use by another item.");
                    }
                }
                else {
                    // Generate unique SKU automatically
                    $sku = $itemModel->generateUniqueSKU('SKU');
                }

                $data = [
                    'name' => $_POST['name'],
                    'category' => $_POST['category'],
                    'sku' => $sku,
                    'unit' => $_POST['unit'] ?: 'pcs',
                    'price' => $_POST['price'],
                    'cost_price' => $_POST['cost_price'],
                    'quantity' => $_POST['quantity'],
                    'location' => $_POST['location'],
                    'image_path' => null,
                    'created_by' => $_SESSION['user_id'],
                ];

                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . '/../../public/uploads/items/';
                    if (!is_dir($uploadDir))
                        mkdir($uploadDir, 0777, true);

                    $allowedMimeTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/gif' => 'gif',
                        'image/webp' => 'webp'
                    ];
                    $finfo = new \finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->file($_FILES['image']['tmp_name']);

                    if (isset($allowedMimeTypes[$mimeType])) {
                        $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                        if (empty($extension)) {
                            $extension = $allowedMimeTypes[$mimeType];
                        }
                        $filename = uniqid('item_') . '.' . $extension;
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                            $data['image_path'] = 'uploads/items/' . $filename;
                        }
                    }
                }

                $itemId = $itemModel->create($data);

                // Add Log
                $itemModel->addLog([
                    'item_id' => $itemId,
                    'user_id' => $_SESSION['user_id'],
                    'action' => 'created',
                    'details' => "Item '{$data['name']}' added to inventory.",
                    'new_quantity' => $data['quantity']
                ]);

                $returnUrl = $_SESSION['last_items_url'] ?? (BASE_URL . '/items');
                $returnUrl .= (strpos($returnUrl, '?') !== false ? '&' : '?') . 'success=' . urlencode('Item successfully added.');
                header('Location: ' . $returnUrl);
                exit;

            }
            catch (\Exception $e) {
                $error = $e->getMessage();
                require __DIR__ . '/../../views/items/create.php';
                return;
            }
        }

        require __DIR__ . '/../../views/items/create.php';
    }

    public function edit()
    {
        AuthMiddleware::requireAdmin();
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ' . BASE_URL . '/items');
            exit;
        }

        $pdo = Database::getInstance();
        $itemModel = new Item($pdo);
        $item = $itemModel->find($id);

        if (!$item) {
            header('Location: ' . BASE_URL . '/items');
            exit;
        }

        $backUrl = ($_SESSION['item_referer'] ?? 'list') === 'detail'
            ? BASE_URL . '/items/view?id=' . $id
            : ($_SESSION['last_items_url'] ?? (BASE_URL . '/items'));

        if ($item['type'] === 'bundle') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    $sku = trim($_POST['sku'] ?? '');
                    if (empty($sku)) {
                        $sku = $item['sku'];
                    }

                    if ($sku !== $item['sku'] && $itemModel->isSkuExists($sku, $id)) {
                        throw new \Exception("The SKU '$sku' is already in use by another item.");
                    }

                    $data = [
                        'name' => $_POST['name'],
                        'category' => $_POST['category'],
                        'sku' => $sku,
                        'price' => $_POST['price'],
                        'location' => $_POST['location'],
                        'quantity' => $_POST['quantity'],
                        'unit' => 'bundle'
                    ];

                    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                        if (!empty($item['image_path']) && file_exists(__DIR__ . '/../../public/' . $item['image_path'])) {
                            unlink(__DIR__ . '/../../public/' . $item['image_path']);
                        }
                        $uploadDir = __DIR__ . '/../../public/uploads/items/';
                        $filename = uniqid('item_') . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename);
                        $data['image_path'] = 'uploads/items/' . $filename;
                    }
                    else {
                        $data['image_path'] = $item['image_path'];
                    }

                    $mergedComponents = [];
                    if (isset($_POST['items']) && is_array($_POST['items'])) {
                        foreach ($_POST['items'] as $index => $itemId) {
                            $cid = (int)$itemId;
                            $qty = (int)($_POST['quantities'][$index] ?? 0);
                            if ($cid > 0 && $qty > 0) {
                                if (!isset($mergedComponents[$cid])) {
                                    $mergedComponents[$cid] = ['id' => $cid, 'quantity' => 0];
                                }
                                $mergedComponents[$cid]['quantity'] += $qty;
                            }
                        }
                    }
                    $newComponents = array_values($mergedComponents);

                    $oldQuantity = $item['quantity'];
                    $newQuantity = (int)$data['quantity'];

                    $itemModel->updateBundle($id, $data, $newComponents);

                    // Detect granular changes for logging
                    $changes = [];
                    $fieldsToTrack = [
                        'name' => 'Name',
                        'category' => 'Category',
                        'sku' => 'SKU',
                        'price' => 'Price',
                        'cost_price' => 'Cost Price',
                        'location' => 'Location'
                    ];

                    foreach ($fieldsToTrack as $field => $label) {
                        $oldVal = $item[$field];
                        $newVal = $data[$field];
                        if ($oldVal != $newVal) {
                            $changes[] = "$label: $oldVal -> $newVal";
                        }
                    }

                    $details = "";
                    $action = 'updated';

                    // Stock adjustment for bundle
                    if ($oldQuantity != $newQuantity) {
                        $action = 'stock_adjustment';
                        $diff = $newQuantity - $oldQuantity;
                        $details = ($diff > 0 ? "Bundle Stock Fixed: Added " : "Bundle Stock Fixed: Removed ") . abs($diff) . " units. (Previous: $oldQuantity, New: $newQuantity)";
                    }

                    if (!empty($changes)) {
                        $fieldChangeStr = "Bundle Metadata Updated: " . implode(", ", $changes);
                        $details = empty($details) ? $fieldChangeStr : $details . " | " . $fieldChangeStr;
                    }

                    if (!empty($details)) {
                        $itemModel->addLog([
                            'item_id' => $id,
                            'user_id' => $_SESSION['user_id'],
                            'action' => $action,
                            'details' => $details,
                            'old_quantity' => $oldQuantity,
                            'new_quantity' => $newQuantity
                        ]);
                    }

                    $backUrl .= (strpos($backUrl, '?') !== false ? '&' : '?') . 'success=' . urlencode('Bundle successfully updated.');
                    header('Location: ' . $backUrl);
                    exit;

                }
                catch (\Exception $e) {
                    $error = $e->getMessage();
                }
            }
            $components = $itemModel->getBundleComponents($id);
            $allItems = $itemModel->getAll(null, 0, null, false, 'name', 'ASC');
            require __DIR__ . '/../../views/items/edit_bundle.php';
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $sku = trim($_POST['sku'] ?? '');
                if (empty($sku)) {
                    $sku = $item['sku'];
                }

                if ($sku !== $item['sku'] && $itemModel->isSkuExists($sku, $id)) {
                    throw new \Exception("The SKU '$sku' is already in use by another item.");
                }

                $data = [
                    'name' => $_POST['name'],
                    'category' => $_POST['category'],
                    'sku' => $sku,
                    'unit' => $_POST['unit'] ?: 'pcs',
                    'price' => $_POST['price'],
                    'cost_price' => $_POST['cost_price'],
                    'quantity' => $_POST['quantity'],
                    'location' => $_POST['location'],
                ];

                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . '/../../public/uploads/items/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }

                    $filename = uniqid('item_') . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
                        $data['image_path'] = 'uploads/items/' . $filename;

                        // Delete old image only if new one uploaded successfully
                        if (!empty($item['image_path'])) {
                            $old = __DIR__ . '/../../public/' . $item['image_path'];
                            if (file_exists($old)) {
                                unlink($old);
                            }
                        }
                    } else {
                        $data['image_path'] = $item['image_path'];
                    }
                } else {
                    $data['image_path'] = $item['image_path'];
                }

                $oldQuantity = $item['quantity'];
                $newQuantity = (int)$_POST['quantity'];

                $itemModel->update($id, $data);

                // Detect granular changes for logging
                $changes = [];
                $fieldsToTrack = [
                    'name' => 'Name',
                    'category' => 'Category',
                    'sku' => 'SKU',
                    'price' => 'Selling Price',
                    'cost_price' => 'Cost Price',
                    'location' => 'Location',
                    'unit' => 'Unit'
                ];

                foreach ($fieldsToTrack as $field => $label) {
                    $oldVal = $item[$field];
                    $newVal = $data[$field];
                    if ($oldVal != $newVal) {
                        $changes[] = "$label: $oldVal -> $newVal";
                    }
                }

                $details = "";
                $action = 'updated';

                // Handle Stock Adjustment first
                if ($oldQuantity != $newQuantity) {
                    $action = 'stock_adjustment';
                    $diff = $newQuantity - $oldQuantity;
                    $details = ($diff > 0 ? "Manual Stock Addition: Added " : "Manual Stock Reduction: Removed ") . abs($diff) . " units. (Previous: $oldQuantity, New: $newQuantity)";
                }

                // Append other field changes
                if (!empty($changes)) {
                    $fieldChangeStr = "Fields updated: " . implode(", ", $changes);
                    $details = empty($details) ? $fieldChangeStr : $details . " | " . $fieldChangeStr;
                }

                if (!empty($details)) {
                    $itemModel->addLog([
                        'item_id' => $id,
                        'user_id' => $_SESSION['user_id'],
                        'action' => $action,
                        'details' => $details,
                        'old_quantity' => $oldQuantity,
                        'new_quantity' => $newQuantity
                    ]);
                }

                $itemModel->updateParentBundlePrices($id, $item['price'], $data['price']);
                $backUrl .= (strpos($backUrl, '?') !== false ? '&' : '?') . 'success=' . urlencode('Item successfully updated.');
                header('Location: ' . $backUrl);
                exit;

            }
            catch (\Exception $e) {
                $error = $e->getMessage();
            }
        }

        require __DIR__ . '/../../views/items/edit.php';
    }

    public function createBundle()
    {
        AuthMiddleware::requireAdmin();
        $pdo = Database::getInstance();
        $itemModel = new Item($pdo);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $sku = trim($_POST['sku'] ?? '');

                if (!empty($sku)) {
                    // Validate manually entered SKU
                    if ($itemModel->isSkuExists($sku)) {
                        throw new \Exception("The SKU '$sku' is already in use by another item.");
                    }
                }
                else {
                    // Generate unique SKU automatically
                    $sku = $itemModel->generateUniqueSKU('BND');
                }

                $data = [
                    'name' => $_POST['name'],
                    'category' => $_POST['category'],
                    'sku' => $sku,
                    'price' => $_POST['price'],
                    'quantity' => $_POST['quantity'],
                    'location' => $_POST['location'],
                    'unit' => 'bundle',
                    'created_by' => $_SESSION['user_id']
                ];

                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . '/../../public/uploads/items/';
                    if (!is_dir($uploadDir))
                        mkdir($uploadDir, 0777, true);
                    $fileName = uniqid() . '_' . basename($_FILES['image']['name']);
                    move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $fileName);
                    $data['image_path'] = 'uploads/items/' . $fileName;
                }

                $mergedComponents = [];
                if (isset($_POST['items']) && is_array($_POST['items'])) {
                    foreach ($_POST['items'] as $index => $itemId) {
                        $cid = (int)$itemId;
                        $qty = (int)($_POST['quantities'][$index] ?? 0);
                        if ($cid > 0 && $qty > 0) {
                            if (!isset($mergedComponents[$cid])) {
                                $mergedComponents[$cid] = ['id' => $cid, 'quantity' => 0];
                            }
                            $mergedComponents[$cid]['quantity'] += $qty;
                        }
                    }
                }
                $components = array_values($mergedComponents);

                if (empty($components))
                    throw new \Exception("A bundle must have at least one item.");

                $bundleId = $itemModel->createBundle($data, $components);

                // Add Log
                $itemModel->addLog([
                    'item_id' => $bundleId,
                    'user_id' => $_SESSION['user_id'],
                    'action' => 'created',
                    'details' => "Bundle '{$data['name']}' created with " . count($components) . " components.",
                    'new_quantity' => $data['quantity']
                ]);

                $returnUrl = $_SESSION['last_items_url'] ?? (BASE_URL . '/items');
                header('Location: ' . $returnUrl);
                exit;

            }
            catch (\Exception $e) {
                $error = $e->getMessage();
                $items = $itemModel->getAll(null, 0, null, false, 'name', 'ASC');
                require __DIR__ . '/../../views/items/create_bundle.php';
                return;
            }
        }

        $duplicateItem = null;
        $duplicateComponents = [];
        $duplicateSku = '';
        if (isset($_GET['duplicate_from'])) {
            $duplicateId = (int)$_GET['duplicate_from'];
            $duplicateItem = $itemModel->find($duplicateId);
            if ($duplicateItem && $duplicateItem['type'] === 'bundle') {
                $duplicateComponents = $itemModel->getBundleComponents($duplicateId);
                $duplicateSku = $itemModel->generateUniqueSKU('BND');
            }
        }

        $items = $itemModel->getAll(null, 0, null, false, 'name', 'ASC');
        require __DIR__ . '/../../views/items/create_bundle.php';
    }

    public function preview()
    {
        AuthMiddleware::requireLogin();
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ' . BASE_URL . '/items');
            exit;
        }

        $pdo = Database::getInstance();
        $itemModel = new Item($pdo);
        $item = $itemModel->find($id);

        if (!$item || $item['type'] !== 'bundle') {
            header('Location: ' . BASE_URL . '/items');
            exit;
        }

        $components = $itemModel->getBundleComponents($id);
        foreach ($components as &$comp) {
            $stmt = $pdo->prepare("SELECT price FROM items WHERE id = :id");
            $stmt->execute(['id' => $comp['child_item_id']]);
            $comp['selling_price'] = $stmt->fetchColumn();
        }
        unset($comp);

        $settingModel = new \App\Models\Setting($pdo);
        $settings = $settingModel->get();

        require __DIR__ . '/../../views/items/preview.php';
    }

    public function ungroupBundle()
    {
        AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $bundleId = $_POST['bundle_id'];
            $quantity = (int)$_POST['quantity'];

            if ($quantity < 1) {
                header('Location: ' . BASE_URL . '/items/edit?id=' . $bundleId . '&error=Invalid quantity');
                exit;
            }

            $pdo = Database::getInstance();
            $itemModel = new Item($pdo);

            try {
                $bundle = $itemModel->find($bundleId);
                $oldQty = $bundle ? (int)$bundle['quantity'] : null;

                $itemModel->disassembleBundle($bundleId, $quantity);

                // Add Log
                $itemModel->addLog([
                    'item_id' => $bundleId,
                    'user_id' => $_SESSION['user_id'],
                    'action' => 'stock_adjustment',
                    'details' => "Ungrouped $quantity units of this bundle. Components restored to stock.",
                    'old_quantity' => $oldQty,
                    'new_quantity' => $oldQty !== null ? ($oldQty - $quantity) : null
                ]);

                header('Location: ' . BASE_URL . '/items?success=Ungrouped successfully');
            }
            catch (\Exception $e) {
                header('Location: ' . BASE_URL . '/items/edit?id=' . $bundleId . '&error=' . urlencode($e->getMessage()));
            }
            exit;
        }
    }

    public function delete()
    {
        AuthMiddleware::requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'];
            $pdo = Database::getInstance();

            // Check if item is part of an active (non-deleted) bundle
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM item_bundles ib
                JOIN items p ON ib.parent_item_id = p.id
                WHERE ib.child_item_id = :id AND p.is_deleted = 0
            ");
            $stmt->execute(['id' => $id]);
            if ($stmt->fetchColumn() > 0) {
                header('Location: ' . BASE_URL . '/items?error=Cannot delete item. It is a component of one or more active bundles.');
                exit;
            }

            $itemModel = new \App\Models\Item($pdo);
            $item = $itemModel->find($id);

            // If deleting a bundle that currently holds packed stock, ungroup its components first so stock is not trapped in trash
            if ($item && $item['type'] === 'bundle' && (int)$item['quantity'] > 0) {
                $qtyToUngroup = (int)$item['quantity'];
                $itemModel->disassembleBundle($id, $qtyToUngroup);
                $itemModel->addLog([
                    'item_id' => $id,
                    'user_id' => $_SESSION['user_id'] ?? 1,
                    'action' => 'stock_adjustment',
                    'details' => "Auto-ungrouped {$qtyToUngroup} units prior to bundle deletion. Components restored to stock.",
                    'old_quantity' => $qtyToUngroup,
                    'new_quantity' => 0
                ]);
            }

            $itemModel->delete($id);
            $returnUrl = $_SESSION['last_items_url'] ?? (BASE_URL . '/items');
            header('Location: ' . $returnUrl . (strpos($returnUrl, '?') === false ? '?' : '&') . 'success=Item removed');
            exit;
        }
    }

    public function apiFindItemBySku()
    {
        header('Content-Type: application/json');
        AuthMiddleware::requireLogin();

        $sku = trim($_GET['sku'] ?? '');
        if (empty($sku)) {
            echo json_encode(['success' => false, 'message' => 'SKU is required']);
            exit;
        }

        $pdo = Database::getInstance();
        $itemModel = new Item($pdo);
        $item = $itemModel->findBySku($sku);

        if ($item) {
            echo json_encode(['success' => true, 'item' => $item]);
        }
        else {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
        }
        exit;
    }

    public function view()
    {
        AuthMiddleware::requireLogin();
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header('Location: ' . BASE_URL . '/items');
            exit;
        }

        $pdo = Database::getInstance();
        $itemModel = new Item($pdo);
        $item = $itemModel->find($id);

        if (!$item) {
            header('Location: ' . BASE_URL . '/items');
            exit;
        }

        $_SESSION['item_referer'] = 'detail';

        // Pagination for Sales History
        $salesLimit = 10;
        $salesPage = isset($_GET['sales_page']) ? (int)$_GET['sales_page'] : 1;
        if ($salesPage < 1) $salesPage = 1;
        $salesOffset = ($salesPage - 1) * $salesLimit;

        $totalSales = $itemModel->getSalesHistoryCount($id);
        $totalSalesPages = ceil($totalSales / $salesLimit);
        $salesHistory = $itemModel->getSalesHistoryPaginated($id, $salesLimit, $salesOffset);

        // Pagination for Activity Logs
        $logsLimit = 10;
        $logsPage = isset($_GET['logs_page']) ? (int)$_GET['logs_page'] : 1;
        if ($logsPage < 1) $logsPage = 1;
        $logsOffset = ($logsPage - 1) * $logsLimit;

        $totalLogs = $itemModel->getLogsCount($id);
        $totalLogsPages = ceil($totalLogs / $logsLimit);
        $activityLogs = $itemModel->getLogsPaginated($id, $logsLimit, $logsOffset);
        $parentBundles = $itemModel->getParentBundles($id);

        $components = [];
        if ($item['type'] === 'bundle') {
            $components = $itemModel->getBundleComponents($id);
            foreach ($components as &$comp) {
                $stmt = $pdo->prepare("SELECT price, sku FROM items WHERE id = :id");
                $stmt->execute(['id' => $comp['child_item_id']]);
                $child = $stmt->fetch();
                $comp['selling_price'] = $child['price'] ?? 0;
                $comp['child_sku'] = $child['sku'] ?? 'N/A';
            }
        }

        require __DIR__ . '/../../views/items/view.php';
    }
}
