<?php
$title = "New Pro Forma Invoice";
ob_start();
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3">
            <h1 class="h2">New Pro Forma Invoice</h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <a href="<?= BASE_URL ?>/proformas" class="btn btn-sm btn-outline-secondary rounded-pill">View Previous Pro Formas
                    >></a>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Item Selection -->
            <div class="col-md-7">
                <div class="card shadow-sm mb-3">
                    <!-- Removed Local Search Header -->
                    <div class="card-body p-0" style="max-height: 500px; overflow-y: auto;">
                        <div class="list-group list-group-flush" id="itemList">
                            <?php foreach ($items as $item): ?>
                                <button type="button"
                                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center item-row"
                                    data-id="<?= $item['id'] ?>" data-name="<?= e($item['name']) ?>"
                                    data-price="<?= $item['price'] ?>" data-stock="<?= $item['quantity'] ?>"
                                    data-type="<?= e($item['type'] ?? 'standard') ?>">
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($item['image_path'])): ?>
                                            <img src="<?= BASE_URL ?>/<?php echo $item['image_path']; ?>" alt="Item"
                                                class="rounded me-3" style="width: 40px; height: 40px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="rounded me-3 bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center text-secondary small"
                                                style="width: 40px; height: 40px;">
                                                <?php if (($item['type'] ?? '') === 'bundle'): ?>
                                                    <span class="material-symbols-outlined" style="font-size: 20px;">inventory_2</span>
                                                <?php else: ?>
                                                    Img
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="fw-bold d-flex align-items-center gap-1 flex-wrap">
                                                <span><?= e($item['name']) ?></span>
                                                <?php if (($item['type'] ?? '') === 'bundle'): ?>
                                                    <span class="badge" style="background: #fef7e0; color: #b06000; border: 1px solid #fce8b2; font-size: 10px; font-weight: 600; border-radius: 8px; padding: 2px 6px;">Bundle</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted"><?= e($item['sku']) ?> | Stock:
                                                <?= $item['quantity'] ?></small>
                                        </div>
                                    </div>
                                    <span
                                        class="badge bg-primary rounded-pill">₵<?php echo number_format($item['price'], 2); ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Cart -->
            <div class="col-md-5">
                <div class="card border-0 shadow-sm" style="border-radius: 28px;">
                    <div class="card-body p-4">
                        <h4 class="mb-4" style="font-size: 24px; color: #1f1f1f; font-weight: 400;">Current Order</h4>
                        <div class="mb-4">
                            <label
                                class="form-label d-flex justify-content-between text-muted fw-bold small text-uppercase">
                                Select Customer
                                <span class="text-primary" style="font-size: 0.7rem;">(Optional for walk-in)</span>
                            </label>
                            <div class="input-group shadow-sm rounded-pill overflow-hidden border">
                                <select id="customerSelect" class="form-select border-0 bg-light py-2 px-3"
                                    style="box-shadow: none;">
                                    <option value="">-- Walk-in Customer --</option>
                                    <?php foreach ($customers as $cx): ?>
                                        <option value="<?= $cx['id'] ?>"><?= e($cx['name'] . ' (' . $cx['phone'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary px-3 fw-medium border-0" type="button"
                                    data-bs-toggle="modal" data-bs-target="#quickAddCustomerModal"
                                    title="Quick Add Customer">
                                    <span class="material-symbols-outlined align-middle"
                                        style="font-size: 18px;">person_add</span>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div
                                class="input-group shadow-sm rounded-pill overflow-hidden border border-primary border-2">
                                <span class="input-group-text bg-primary text-white border-0 px-3">
                                    <span class="material-symbols-outlined fs-5 align-middle">barcode_scanner</span>
                                </span>
                                <input type="text" id="barcodeInput" class="form-control py-2 border-0 fw-medium"
                                    placeholder="SCAN BARCODE HERE..." autofocus style="box-shadow: none;">
                            </div>
                            <div class="text-center mt-2">
                                <small class="text-muted" style="font-size: 0.75rem;">Scanner will auto-add item to
                                    cart.</small>
                            </div>
                        </div>

                        <div class="table-responsive mb-4 rounded-3 border"
                            style="max-height: 280px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="ps-3 border-bottom-0">Item</th>
                                        <th style="width: 80px;" class="border-bottom-0">Qty</th>
                                        <th class="text-end border-bottom-0">Total</th>
                                        <th class="border-bottom-0"></th>
                                    </tr>
                                </thead>
                                <tbody id="cartTableBody" class="border-top-0">
                                    <!-- JS will populate -->
                                </tbody>
                            </table>
                        </div>

                        <div class="p-3 bg-light rounded-4 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted fw-bold">Total Order:</span>
                                <span class="fw-bold fs-3 text-primary" id="cartTotal">₵0.00</span>
                            </div>
                            <div class="d-none">
                                <!-- Removed amount paid for proformas -->
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-muted fw-bold small text-uppercase">Notes (Optional)</label>
                            <textarea id="proformaNotes" class="form-control rounded-4 bg-light border-0 px-3 py-2" rows="2" style="box-shadow: none;" placeholder="Add any special conditions, delivery notes, etc..."></textarea>
                        </div>
                        <div class="d-grid mt-2">
                            <button id="btnCompleteSale" class="btn btn-primary btn-lg rounded-pill fw-medium"
                                style="padding: 12px 24px;">
                                Generate Pro Forma Invoice
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>


<!-- Quick Add Customer Modal -->
<div class="modal fade material-modal" id="quickAddCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4 class="modal-title-custom mb-0">Quick Add Customer</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="quickAddCustomerForm">
                    <div class="mb-3">
                        <label class="form-label text-muted fw-bold small text-uppercase">Name</label>
                        <input type="text" id="new_cx_name" class="form-control rounded-pill bg-light border-0 px-3 py-2" style="box-shadow: none;" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted fw-bold small text-uppercase">Phone</label>
                        <input type="text" id="new_cx_phone" class="form-control rounded-pill bg-light border-0 px-3 py-2" style="box-shadow: none;">
                    </div>
                    <div class="mb-4">
                        <label class="form-label text-muted fw-bold small text-uppercase">Address</label>
                        <textarea id="new_cx_address" class="form-control rounded-4 bg-light border-0 px-3 py-2" rows="2" style="box-shadow: none;"></textarea>
                    </div>
                </form>
                <div class="d-flex justify-content-end align-items-center gap-2 mt-4">
                    <button type="button" class="btn btn-link btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="saveNewCustomerBtn" class="btn btn-ok">Add & Select</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Material Design Modal Styles -->
<style>
    .material-modal .modal-content {
        border-radius: 28px;
    }

    .material-modal .modal-title-custom {
        font-size: 24px;
        color: #1f1f1f;
        font-weight: 400;
        margin-bottom: 16px;
    }

    .material-modal .modal-text {
        font-size: 14px;
        color: #444746;
        line-height: 1.5;
        margin-bottom: 32px;
    }

    .material-modal .btn-cancel {
        color: #0b57d0;
        font-weight: 500;
        text-decoration: none;
        padding: 10px 16px;
        border-radius: 20px;
    }

    .material-modal .btn-cancel:hover {
        background-color: #f6f8fb;
    }

    .material-modal .btn-ok {
        background-color: #0b57d0;
        color: #fff;
        font-weight: 500;
        border-radius: 20px;
        padding: 10px 24px;
        border: none;
        transition: background-color 0.2s;
    }

    .material-modal .btn-ok:hover {
        background-color: #0842a0;
        color: #fff;
    }
</style>

<!-- Out of Stock Modal -->
<div class="modal fade material-modal" id="outOfStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body p-4">
                <h4 class="modal-title-custom">Out of stock</h4>
                <p class="modal-text" id="outOfStockModalText">This item currently has no available stock. Please choose another item.</p>
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-ok" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Max Stock Modal -->
<div class="modal fade material-modal" id="maxStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body p-4">
                <h4 class="modal-title-custom">Max stock reached</h4>
                <p class="modal-text" id="maxStockModalText">You cannot add more of this item to the cart.</p>
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-ok" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Empty Cart Modal -->
<div class="modal fade material-modal" id="emptyCartModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body p-4">
                <h4 class="modal-title-custom">Cart is empty</h4>
                <p class="modal-text">Cannot generate an empty pro forma invoice. Please add items to the cart.</p>
                <div class="d-flex justify-content-end">
                    <button type="button" class="btn btn-ok" data-bs-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Walk-in Confirm Modal -->
<div class="modal fade material-modal" id="walkInConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-body p-4">
                <h4 class="modal-title-custom">Proceed as Walk-in?</h4>
                <p class="modal-text">No customer is selected. Are you sure you want to proceed with this sale as a
                    Walk-in customer?</p>
                <div class="d-flex justify-content-end align-items-center gap-2">
                    <button type="button" class="btn btn-link btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="confirmWalkInBtn" class="btn btn-ok">OK</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Customize / Unpack Bundle Modal -->
<div class="modal fade material-modal" id="bundleCustomizeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom px-4 py-3" style="background: #f8f9fa; border-radius: 28px 28px 0 0;">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="material-symbols-outlined text-warning">inventory_2</span>
                        <h5 class="mb-0 fw-medium" id="bundleModalTitle" style="color: #1f1f1f;">Bundle Options</h5>
                    </div>
                    <small class="text-muted" id="bundleModalSubtitle">Uncheck any items the customer does not want — the bundle recipe will not be modified.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Full Pre-Packed Bundle Quick Action -->
                <div id="bundleFullPackBox" class="p-3 mb-3 rounded-4 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: #e8f0fe; border: 1px solid #d2e3fc;">
                    <div>
                        <div class="fw-medium text-primary" style="font-size: 14px;">Quote Full Bundle</div>
                        <div class="text-muted" style="font-size: 12px;" id="bundleFullPackMeta">Pre-packed stock: 0 • Full Bundle Price: ₵0.00</div>
                    </div>
                    <button type="button" class="btn btn-ok" id="btnAddFullBundle" style="padding: 8px 18px; font-size: 13px;">
                        Add Full Bundle
                    </button>
                </div>

                <!-- Customize Individual Components -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="position-relative flex-grow-1" style="min-width: 200px;">
                        <span class="material-symbols-outlined position-absolute text-muted" style="left: 12px; top: 50%; transform: translateY(-50%); font-size: 18px;">search</span>
                        <input type="text" id="bundleCompSearch" class="form-control bg-light border-0 w-100" placeholder="Search component to uncheck or adjust..." style="padding: 8px 12px 8px 38px; border-radius: 20px; box-shadow: none;">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btnSelectAllBundleComps">Select All</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" id="btnUncheckAllBundleComps">Uncheck All</button>
                    </div>
                </div>

                <div class="rounded-3 border" style="max-height: 360px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0" style="font-size: 14px;">
                        <thead class="sticky-top bg-light">
                            <tr>
                                <th style="width: 42px;" class="text-center">Pick</th>
                                <th>Component Item</th>
                                <th style="width: 95px;" class="text-center">Qty</th>
                                <th style="width: 110px;" class="text-center">Stock</th>
                                <th style="width: 110px;" class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody id="bundleComponentsBody">
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: #f8f9fa; border-radius: 0 0 28px 28px;">
                <div>
                    <div class="text-muted" style="font-size: 12px;" id="bundleSelectedCount">0 of 0 items selected</div>
                    <div class="fw-bold text-primary" style="font-size: 18px;" id="bundleSelectedTotal">₵0.00</div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-link btn-cancel" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-ok" id="btnAddSelectedComponents" style="background-color: #137333;">
                        Add Selected Items to Cart
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const CSRF_TOKEN = '<?= csrf_token() ?>';
    const items = <?php echo json_encode($items); ?>;
    const bundleComponentsMap = <?php echo json_encode($bundleComponentsMap ?? []); ?>;
    const cart = [];
    let activeBundle = null;

    // GLOBAL SEARCH INTEGRATION
    const globalSearch = document.getElementById('globalSearch');
    if (globalSearch) {
        globalSearch.focus(); // Focus on load
        globalSearch.addEventListener('input', function (e) {
            const term = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.item-row');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (text.includes(term)) {
                    row.classList.remove('d-none');
                    row.classList.add('d-flex');
                } else {
                    row.classList.remove('d-flex');
                    row.classList.add('d-none');
                }
            });
        });
    }
    // End Global Search Integration

    /* Old event listener was here */
    /*
    document.getElementById('itemSearch').addEventListener('input', function(e) {
        ...
    });
    */

    // Barcode Scanner Logic
    const barcodeInput = document.getElementById('barcodeInput');
    if (barcodeInput) {
        barcodeInput.addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                const sku = e.target.value.trim();
                if (sku) {
                    findAndAddItemBySku(sku);
                }
                e.target.value = ''; // Clear for next scan
            }
        });

        // Auto-focus barcode input when clicking anywhere outside of other inputs
        document.addEventListener('click', function (e) {
            if (document.querySelector('.modal.show')) return;
            if (!['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON', 'A', 'LABEL'].includes(e.target.tagName)) {
                barcodeInput.focus();
            }
        });
    }

    function findAndAddItemBySku(sku) {
        // Show a small loader or feedback if needed
        fetch('<?= BASE_URL ?>/api/items/find-by-sku?sku=' + encodeURIComponent(sku))
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const item = data.item;
                    if (item.type === 'bundle' && bundleComponentsMap[item.id]) {
                        openBundleCustomizeModal(item.id, item.name, parseFloat(item.price), parseFloat(item.quantity));
                    } else {
                        addItemToCart(item.id, item.name, parseFloat(item.price), parseFloat(item.quantity));
                    }

                    // Optional: Play a "beep" sound or show success toast
                    console.log('Added via barcode:', item.name);
                } else {
                    alert('Item not found for SKU: ' + sku);
                }
            })
            .catch(err => {
                console.error('Barcode error:', err);
                alert('Error scanning barcode');
            });
    }

    function addItemToCart(id, name, price, stock, qtyToAdd = 1, suppressStockWarning = false) {
        if (!suppressStockWarning && stock <= 0) {
            document.getElementById('outOfStockModalText').textContent = 'Warning: ' + name + ' is currently out of stock. It will still be added to the quote.';
            const oosModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('outOfStockModal'));
            oosModal.show();
        }

        const existing = cart.find(i => i.id == id); // Loose equal for ID types
        if (existing) {
            if (!suppressStockWarning && existing.quantity + qtyToAdd > stock && stock > 0) {
                document.getElementById('maxStockModalText').textContent = 'Warning: You are quoting more than the available stock (' + stock + ') for ' + name + '.';
                const msModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('maxStockModal'));
                msModal.show();
            }
            existing.quantity += qtyToAdd;
        } else {
            cart.push({ id, name, price, quantity: qtyToAdd, max: stock });
        }
        renderCart();
    }

    function escapeHtmlProforma(str) {
        const div = document.createElement('div');
        div.textContent = str ?? '';
        return div.innerHTML;
    }

    function updateBundleModalSummary() {
        const rows = document.querySelectorAll('#bundleComponentsBody tr.bundle-comp-row');
        let selectedCount = 0;
        let totalCount = rows.length;
        let selectedTotal = 0;

        rows.forEach(row => {
            const cb = row.querySelector('.bundle-comp-check');
            const qtyInput = row.querySelector('.bundle-comp-qty');
            const subtotalCell = row.querySelector('.bundle-comp-subtotal');
            const price = parseFloat(row.dataset.price) || 0;

            let qty = parseInt(qtyInput.value) || 1;
            if (qty < 1) qty = 1;
            qtyInput.value = qty;

            const lineTotal = price * qty;
            subtotalCell.textContent = '₵' + lineTotal.toFixed(2);

            if (cb && cb.checked) {
                selectedCount++;
                selectedTotal += lineTotal;
                row.classList.remove('table-light', 'text-muted');
            } else {
                row.classList.add('table-light', 'text-muted');
            }
        });

        document.getElementById('bundleSelectedCount').textContent = `${selectedCount} of ${totalCount} items selected`;
        document.getElementById('bundleSelectedTotal').textContent = '₵' + selectedTotal.toFixed(2);
        document.getElementById('btnAddSelectedComponents').disabled = (selectedCount === 0);
    }

    function openBundleCustomizeModal(bundleId, bundleName, bundlePrice, bundleStock) {
        activeBundle = { id: bundleId, name: bundleName, price: bundlePrice, stock: bundleStock };
        const components = bundleComponentsMap[bundleId] || [];

        document.getElementById('bundleModalTitle').textContent = bundleName;
        document.getElementById('bundleCompSearch').value = '';

        const fullPackBox = document.getElementById('bundleFullPackBox');
        const fullPackMeta = document.getElementById('bundleFullPackMeta');

        if (bundleStock > 0) {
            fullPackBox.style.background = '#e8f0fe';
            fullPackBox.style.borderColor = '#d2e3fc';
            fullPackMeta.textContent = `Pre-packed stock: ${bundleStock} • Full Bundle Price: ₵${bundlePrice.toFixed(2)}`;
        } else {
            fullPackBox.style.background = '#f8f9fa';
            fullPackBox.style.borderColor = '#e3e3e3';
            fullPackMeta.textContent = `Pre-packed stock is 0 (can still quote full bundle) • Full Bundle Price: ₵${bundlePrice.toFixed(2)}`;
        }

        const tbody = document.getElementById('bundleComponentsBody');
        tbody.innerHTML = '';

        if (components.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">No components found for this bundle.</td></tr>';
        } else {
            components.forEach(comp => {
                const defaultQty = Math.max(1, parseInt(comp.bundle_qty) || 1);
                let stockBadge = `<span class="badge bg-success-subtle text-success border border-success-subtle">${comp.stock} avail</span>`;
                if (comp.stock <= 0) {
                    stockBadge = `<span class="badge bg-danger-subtle text-danger border border-danger-subtle">Out of stock</span>`;
                } else if (comp.stock < defaultQty) {
                    stockBadge = `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">${comp.stock} / ${defaultQty}</span>`;
                }

                const tr = document.createElement('tr');
                tr.className = 'bundle-comp-row';
                tr.dataset.id = comp.id;
                tr.dataset.name = comp.name;
                tr.dataset.price = comp.price;
                tr.dataset.stock = comp.stock;
                tr.dataset.search = (comp.name + ' ' + (comp.sku || '')).toLowerCase();

                tr.innerHTML = `
                    <td class="text-center">
                        <input type="checkbox" class="form-check-input bundle-comp-check" checked style="cursor: pointer; width: 18px; height: 18px;">
                    </td>
                    <td>
                        <div class="fw-medium">${escapeHtmlProforma(comp.name)}</div>
                        <div class="text-muted" style="font-size: 11px;">${escapeHtmlProforma(comp.sku || '')} • ₵${comp.price.toFixed(2)} each</div>
                    </td>
                    <td class="text-center">
                        <input type="number" class="form-control form-control-sm text-center bundle-comp-qty" min="1" value="${defaultQty}" style="width: 70px; margin: 0 auto;">
                    </td>
                    <td class="text-center">${stockBadge}</td>
                    <td class="text-end fw-medium bundle-comp-subtotal">₵${(comp.price * defaultQty).toFixed(2)}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        updateBundleModalSummary();
        const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('bundleCustomizeModal'));
        modal.show();
    }

    document.getElementById('bundleComponentsBody').addEventListener('change', function (e) {
        if (e.target.classList.contains('bundle-comp-check') || e.target.classList.contains('bundle-comp-qty')) {
            updateBundleModalSummary();
        }
    });

    document.getElementById('bundleCompSearch').addEventListener('input', function (e) {
        const term = e.target.value.toLowerCase().trim();
        document.querySelectorAll('#bundleComponentsBody tr.bundle-comp-row').forEach(row => {
            row.style.display = (!term || row.dataset.search.includes(term)) ? '' : 'none';
        });
    });

    document.getElementById('btnSelectAllBundleComps').addEventListener('click', function () {
        document.querySelectorAll('#bundleComponentsBody tr.bundle-comp-row').forEach(row => {
            if (row.style.display !== 'none') {
                const cb = row.querySelector('.bundle-comp-check');
                if (cb) cb.checked = true;
            }
        });
        updateBundleModalSummary();
    });

    document.getElementById('btnUncheckAllBundleComps').addEventListener('click', function () {
        document.querySelectorAll('#bundleComponentsBody tr.bundle-comp-row').forEach(row => {
            if (row.style.display !== 'none') {
                const cb = row.querySelector('.bundle-comp-check');
                if (cb) cb.checked = false;
            }
        });
        updateBundleModalSummary();
    });

    document.getElementById('btnAddFullBundle').addEventListener('click', function () {
        if (!activeBundle) return;
        const modal = bootstrap.Modal.getInstance(document.getElementById('bundleCustomizeModal'));
        if (modal) modal.hide();
        addItemToCart(activeBundle.id, activeBundle.name, activeBundle.price, activeBundle.stock, 1);
    });

    document.getElementById('btnAddSelectedComponents').addEventListener('click', function () {
        const rows = document.querySelectorAll('#bundleComponentsBody tr.bundle-comp-row');
        let addedAny = false;

        rows.forEach(row => {
            const cb = row.querySelector('.bundle-comp-check');
            if (!cb || !cb.checked) return;

            const id = row.dataset.id;
            const name = row.dataset.name;
            const price = parseFloat(row.dataset.price);
            const stock = parseInt(row.dataset.stock);
            const qty = Math.max(1, parseInt(row.querySelector('.bundle-comp-qty').value) || 1);

            addItemToCart(id, name, price, stock, qty, true);
            addedAny = true;
        });

        if (addedAny) {
            renderCart();
        }
        const modal = bootstrap.Modal.getInstance(document.getElementById('bundleCustomizeModal'));
        if (modal) modal.hide();
    });

    // Refactor list click to use the same addItemToCart function (or open bundle modal)
    document.getElementById('itemList').addEventListener('click', function (e) {
        const btn = e.target.closest('.item-row');
        if (!btn) return;

        const id = btn.dataset.id;
        const name = btn.dataset.name;
        const price = parseFloat(btn.dataset.price);
        const stock = parseFloat(btn.dataset.stock);
        const type = btn.dataset.type || 'standard';

        if (type === 'bundle' && bundleComponentsMap[id]) {
            openBundleCustomizeModal(id, name, price, stock);
            return;
        }

        addItemToCart(id, name, price, stock);
    });

    function renderCart() {
        const tbody = document.getElementById('cartTableBody');
        tbody.innerHTML = '';
        let total = 0;

        cart.forEach((item, index) => {
            const lineTotal = item.price * item.quantity;
            total += lineTotal;

            const tr = document.createElement('tr');
            tr.innerHTML = `
            <td><small>${item.name}</small></td>
            <td><input type="number" class="form-control form-control-sm qty-input" min="1" value="${item.quantity}" data-index="${index}"></td>
            <td class="text-end">₵${lineTotal.toFixed(2)}</td>
            <td class="text-end"><button class="btn btn-sm btn-link text-danger remove-btn" data-index="${index}">&times;</button></td>
        `;
            tbody.appendChild(tr);
        });

        document.getElementById('cartTotal').textContent = '₵' + total.toFixed(2);
    }

    document.getElementById('cartTableBody').addEventListener('change', (e) => {
        if (e.target.classList.contains('qty-input')) {
            const idx = e.target.dataset.index;
            let val = parseInt(e.target.value);
            if (val < 1) val = 1;
            if (cart[idx].max > 0 && val > cart[idx].max) {
                document.getElementById('maxStockModalText').textContent = 'Warning: You are quoting more than the available stock (' + cart[idx].max + ') for ' + cart[idx].name + '.';
                const msModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('maxStockModal'));
                msModal.show();
            }
            cart[idx].quantity = val;
            renderCart();
        }
    });

    document.getElementById('cartTableBody').addEventListener('click', (e) => {
        if (e.target.classList.contains('remove-btn')) {
            const idx = e.target.dataset.index;
            cart.splice(idx, 1);
            renderCart();
        }
    });

    function submitSalePayload() {
        const btn = document.getElementById('btnCompleteSale');
        const customerId = document.getElementById('customerSelect').value;
        const total = parseFloat(document.getElementById('cartTotal').textContent.replace('₵', ''));
        const notes = document.getElementById('proformaNotes').value;
        const originalText = btn.innerHTML;

        // Disable button to prevent duplicate clicks
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';
        
        const data = {
            customer_id: customerId || null,
            items: cart.map(i => ({ item_id: i.id, quantity: i.quantity, price: i.price })),
            total: total,
            notes: notes
        };

        fetch('<?= BASE_URL ?>/proformas/store', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                window.location.href = result.redirect;
            } else {
                alert('Error: ' + result.message);
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }

    document.getElementById('btnCompleteSale').addEventListener('click', function () {
        if (cart.length === 0) {
            const emptyModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('emptyCartModal'));
            emptyModal.show();
            return;
        }

        const customerId = document.getElementById('customerSelect').value;
        if (!customerId) {
            const walkInModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('walkInConfirmModal'));
            walkInModal.show();
            return;
        }

        submitSalePayload();
    });

    document.getElementById('confirmWalkInBtn').addEventListener('click', function () {
        const walkInModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('walkInConfirmModal'));
        walkInModal.hide();
        submitSalePayload();
    });

    // Quick Add Customer Logic
    document.getElementById('saveNewCustomerBtn').addEventListener('click', function () {
        const name = document.getElementById('new_cx_name').value;
        const phone = document.getElementById('new_cx_phone').value;
        const address = document.getElementById('new_cx_address').value;

        if (!name.trim()) {
            alert('Customer Name is required');
            return;
        }

        fetch('<?= BASE_URL ?>/customers/create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ name, phone, address })
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    // Add to dropdown
                    const select = document.getElementById('customerSelect');
                    const option = document.createElement('option');
                    option.value = data.customer.id;
                    option.text = data.customer.name + ' (' + data.customer.phone + ')';
                    select.add(option);

                    // Select it
                    select.value = data.customer.id;

                    // Close modal & Reset form
                    document.getElementById('quickAddCustomerForm').reset();
                    const modalEl = document.getElementById('quickAddCustomerModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    modal.hide();

                    // Notify
                    // alert('Customer added and selected!');
                    // Notify
                    // alert('Customer added and selected!');
                } else {
                    alert(data.message || 'Error adding customer');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Error communicating with server');
            });
    });
</script>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>