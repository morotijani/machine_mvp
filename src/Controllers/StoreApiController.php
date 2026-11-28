<?php
namespace App\Controllers;

use App\Config\Database;
use App\Models\Item;
use App\Models\Setting;
use PDO;

/**
 * Public Read-Only Storefront API for Online Store Integration
 * Safely exposes ONLY public catalog fields (id, name, category, sku, unit, price,
 * quantity, stock status, type, image URL, and bundle components) — NEVER cost_price,
 * customer data, sales, or finance records.
 */
class StoreApiController
{
    private function sendCorsAndJsonHeaders()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Accept');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }

    private function buildImageUrl($imagePath)
    {
        if (empty($imagePath)) {
            return null;
        }
        $clean = ltrim(str_replace('\\', '/', $imagePath), '/');
        if (preg_match('#^https?://#i', $clean)) {
            return $clean;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = defined('BASE_URL') ? BASE_URL : '/machine_mvp';
        return $scheme . '://' . $host . $base . '/public/' . $clean;
    }

    /**
     * GET /api/store/items
     * Supports: ?search=, ?category=, ?in_stock=1, ?sort=name|price_asc|price_desc|stock|newest, ?page=1, ?limit=60
     */
    public function items()
    {
        $this->sendCorsAndJsonHeaders();

        try {
            $pdo = Database::getInstance();
            $itemModel = new Item($pdo);

            $search = isset($_GET['search']) ? trim((string)$_GET['search']) : '';
            $category = isset($_GET['category']) ? trim((string)$_GET['category']) : '';
            $inStockOnly = isset($_GET['in_stock']) && ($_GET['in_stock'] === '1' || $_GET['in_stock'] === 'true');
            $sort = isset($_GET['sort']) ? strtolower(trim((string)$_GET['sort'])) : 'newest';
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(200, max(1, (int)($_GET['limit'] ?? 100)));
            $offset = ($page - 1) * $limit;

            // Fetch store metadata from settings (safe public fields only)
            $storeMeta = [
                'company_name' => 'Farhan Mining & Machine Supply',
                'company_phone' => '+233 55 400 1608',
                'company_address' => 'Odumase-Konongo, Ghana',
                'currency' => 'GHS'
            ];
            try {
                $settingModel = new Setting($pdo);
                $settings = $settingModel->get();
                if ($settings) {
                    if (!empty($settings['company_name'])) $storeMeta['company_name'] = $settings['company_name'];
                    if (!empty($settings['company_phone'])) $storeMeta['company_phone'] = $settings['company_phone'];
                    if (!empty($settings['company_address'])) $storeMeta['company_address'] = $settings['company_address'];
                }
            } catch (\Exception $e) {
                // Keep defaults
            }

            // Build WHERE clause
            $where = ['is_deleted = 0'];
            $params = [];

            if ($search !== '') {
                $where[] = '(name LIKE :s1 OR sku LIKE :s2 OR category LIKE :s3)';
                $params[':s1'] = '%' . $search . '%';
                $params[':s2'] = '%' . $search . '%';
                $params[':s3'] = '%' . $search . '%';
            }

            if ($category !== '' && strtolower($category) !== 'all') {
                $where[] = 'LOWER(TRIM(COALESCE(category, ""))) = LOWER(:cat)';
                $params[':cat'] = $category;
            }

            if ($inStockOnly) {
                $where[] = 'quantity > 0';
            }

            $whereSql = implode(' AND ', $where);

            // Sort mapping
            switch ($sort) {
                case 'price_asc':
                    $orderSql = 'price ASC, TRIM(name) ASC';
                    break;
                case 'price_desc':
                    $orderSql = 'price DESC, TRIM(name) ASC';
                    break;
                case 'name':
                    $orderSql = 'TRIM(name) ASC';
                    break;
                case 'stock':
                    $orderSql = 'quantity DESC, TRIM(name) ASC';
                    break;
                default:
                    // Prioritize in-stock items first, then newest
                    $orderSql = 'CASE WHEN quantity > 0 THEN 0 ELSE 1 END ASC, created_at DESC, id DESC';
                    break;
            }

            // Total count matching filter
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE $whereSql");
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v);
            }
            $countStmt->execute();
            $totalFiltered = (int)$countStmt->fetchColumn();

            // Fetch public catalog columns ONLY (excludes cost_price, created_by, sync_status)
            $sql = "
                SELECT id, name, type, category, sku, unit, price, quantity, image_path, updated_at
                FROM items
                WHERE $whereSql
                ORDER BY $orderSql
                LIMIT :limit OFFSET :offset
            ";
            $stmt = $pdo->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Format items and attach bundle breakdown if item is a bundle
            $items = [];
            foreach ($rows as $row) {
                $qty = (int)$row['quantity'];
                $stockStatus = $qty <= 0 ? 'out_of_stock' : ($qty <= 5 ? 'low_stock' : 'in_stock');

                $bundleComponents = [];
                if (($row['type'] ?? 'single') === 'bundle') {
                    try {
                        $comps = $itemModel->getBundleComponents((int)$row['id']);
                        foreach ($comps as $c) {
                            $bundleComponents[] = [
                                'name' => $c['name'],
                                'sku' => $c['sku'],
                                'quantity' => (int)$c['quantity']
                            ];
                        }
                    } catch (\Exception $e) {
                        // Ignore if bundle relation unavailable
                    }
                }

                $items[] = [
                    'id' => (int)$row['id'],
                    'name' => trim((string)$row['name']),
                    'type' => $row['type'] ?? 'single',
                    'category' => !empty($row['category']) ? trim((string)$row['category']) : 'General Mining',
                    'sku' => $row['sku'] ?? '',
                    'unit' => !empty($row['unit']) ? trim((string)$row['unit']) : 'pcs',
                    'price' => round((float)$row['price'], 2),
                    'quantity' => $qty,
                    'stock_status' => $stockStatus,
                    'image_url' => $this->buildImageUrl($row['image_path'] ?? null),
                    'bundle_components' => $bundleComponents,
                    'updated_at' => $row['updated_at'] ?? null
                ];
            }

            // Categories summary across all active non-deleted items
            $catStmt = $pdo->query("
                SELECT
                    COALESCE(NULLIF(TRIM(category), ''), 'General Mining') AS name,
                    COUNT(*) AS count,
                    SUM(CASE WHEN quantity > 0 THEN 1 ELSE 0 END) AS in_stock_count
                FROM items
                WHERE is_deleted = 0
                GROUP BY COALESCE(NULLIF(TRIM(category), ''), 'General Mining')
                ORDER BY count DESC, name ASC
            ");
            $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC);

            // Global catalog counts
            $summaryStmt = $pdo->query("
                SELECT
                    COUNT(*) AS total_items,
                    SUM(CASE WHEN quantity > 0 THEN 1 ELSE 0 END) AS in_stock_items,
                    SUM(CASE WHEN quantity > 0 AND quantity <= 5 THEN 1 ELSE 0 END) AS low_stock_items
                FROM items
                WHERE is_deleted = 0
            ");
            $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                'status' => 'success',
                'store' => $storeMeta,
                'summary' => [
                    'total_items' => (int)($summary['total_items'] ?? 0),
                    'in_stock_items' => (int)($summary['in_stock_items'] ?? 0),
                    'low_stock_items' => (int)($summary['low_stock_items'] ?? 0),
                    'filtered_items' => $totalFiltered
                ],
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total_pages' => (int)ceil($totalFiltered / $limit)
                ],
                'categories' => array_map(function ($c) {
                    return [
                        'name' => $c['name'],
                        'count' => (int)$c['count'],
                        'in_stock_count' => (int)$c['in_stock_count']
                    ];
                }, $categories),
                'items' => $items,
                'synced_at' => date('c')
            ], JSON_UNESCAPED_SLASHES);
            exit;

        } catch (\Exception $e) {
            http_response_code(500);
            echo json_encode([
                'status' => 'error',
                'message' => 'Unable to load store inventory at this moment.'
            ]);
            exit;
        }
    }
}
