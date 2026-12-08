<?php
$title = "Edit Item";
ob_start();
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-4 pb-3 mb-3">
            <h1 class="h3" style="color: #1f1f1f; font-weight: 400;">Edit Item: <?= e($item['name']) ?></h1>
            <a href="<?= $backUrl ?>" class="btn btn-light d-flex align-items-center gap-2 text-decoration-none" style="border-radius: 20px; font-weight: 500;">
                <span class="material-symbols-outlined fs-6">arrow_back</span> Back
            </a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 16px; border: none; background-color: #fce8e6; color: #c5221f;">
                <span class="material-symbols-outlined align-middle me-2">error</span>
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <style>
            .google-card {
                background: #fff;
                border-radius: 28px;
                overflow: hidden;
                margin-bottom: 24px;
                border: none;
                box-shadow: none;
            }
            .google-row {
                display: flex;
                align-items: center;
                padding: 24px 32px;
                border-bottom: 1px solid #e3e3e3;
                transition: background-color 0.2s;
            }
            .google-row:last-child {
                border-bottom: none;
            }
            .google-row:focus-within {
                background-color: #f8f9fa;
            }
            .google-icon {
                color: #444746;
                margin-right: 24px;
                font-size: 24px;
            }
            .google-content {
                flex-grow: 1;
                display: flex;
                flex-direction: column;
            }
            .google-label {
                font-size: 16px;
                color: #1f1f1f;
                margin-bottom: 4px;
                font-weight: 500;
            }
            .google-input, .google-textarea, .google-select {
                border: none;
                outline: none;
                background: transparent;
                font-size: 15px;
                color: #5f6368;
                padding: 0;
                width: 100%;
            }
            .google-input:focus, .google-textarea:focus, .google-select:focus {
                color: #202124;
            }
            .google-textarea {
                resize: none;
                margin-top: 2px;
            }
            .btn-save {
                background-color: #0b57d0;
                color: #fff;
                border-radius: 24px;
                padding: 10px 24px;
                font-weight: 500;
                border: none;
                transition: background-color 0.2s;
            }
            .btn-save:hover {
                background-color: #0842a0;
            }
            .btn-cancel {
                color: #0b57d0;
                background-color: transparent;
                border-radius: 24px;
                padding: 10px 24px;
                font-weight: 500;
                border: none;
                transition: background-color 0.2s;
                text-decoration: none;
            }
            .btn-cancel:hover {
                background-color: #f8f9fa;
                color: #0b57d0;
            }
        </style>

        <form action="<?= BASE_URL ?>/items/edit?id=<?= $item['id'] ?>" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            
            <div class="google-card">
                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">inventory_2</span>
                    <div class="google-content">
                        <label class="google-label">Item Name</label>
                        <input type="text" name="name" class="google-input" value="<?= e($item['name']) ?>" required>
                    </div>
                </div>

                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">category</span>
                    <div class="google-content">
                        <label class="google-label">Category</label>
                        <input type="text" name="category" class="google-input" list="categories" value="<?= e($item['category']) ?>" required>
                        <datalist id="categories">
                            <option value="Spare parts">
                            <option value="Tools">
                            <option value="Mining">
                            <option value="Machine">
                        </datalist>
                    </div>
                </div>

                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">barcode</span>
                    <div class="google-content">
                        <label class="google-label">SKU / Code</label>
                        <input type="text" name="sku" class="google-input" value="<?= e($item['sku']) ?>">
                    </div>
                </div>
            </div>
            
            <div class="google-card">
                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">sell</span>
                    <div class="google-content">
                        <label class="google-label">Selling Price</label>
                        <input type="number" step="0.01" min="0" name="price" class="google-input" value="<?= e($item['price']) ?>" required>
                    </div>
                </div>

                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">payments</span>
                    <div class="google-content">
                        <label class="google-label">Cost Price</label>
                        <input type="number" step="0.01" min="0" name="cost_price" class="google-input" value="<?= e($item['cost_price']) ?>" required>
                    </div>
                </div>
            </div>

            <div class="google-card">
                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">format_list_numbered</span>
                    <div class="google-content">
                        <label class="google-label">Current Quantity</label>
                        <input type="number" name="quantity" class="google-input" value="<?= e($item['quantity']) ?>" required>
                    </div>
                </div>

                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">straighten</span>
                    <div class="google-content">
                        <label class="google-label">Unit</label>
                        <input type="text" name="unit" class="google-input" value="<?= e($item['unit']) ?>" placeholder="e.g. pcs, kg, box">
                    </div>
                </div>

                <div class="google-row">
                    <span class="material-symbols-outlined google-icon">location_on</span>
                    <div class="google-content">
                        <label class="google-label">Location</label>
                        <input type="text" name="location" class="google-input" value="<?= e($item['location']) ?>" required>
                    </div>
                </div>
            </div>

            <div class="google-card">
                <div class="google-row" style="align-items: flex-start;">
                    <span class="material-symbols-outlined google-icon" style="margin-top: 2px;">image</span>
                    <div class="google-content">
                        <label class="google-label">Item Image</label>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1 px-3 py-2" style="border-radius: 20px; font-weight: 500;" onclick="document.getElementById('imageCameraInput').click()">
                                <span class="material-symbols-outlined" style="font-size: 18px;">photo_camera</span>
                                Take Photo
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 px-3 py-2" style="border-radius: 20px; font-weight: 500;" onclick="document.getElementById('imageGalleryInput').click()">
                                <span class="material-symbols-outlined" style="font-size: 18px;">photo_library</span>
                                Choose from Gallery
                            </button>
                            <button type="button" id="clearImageBtn" class="btn btn-sm btn-outline-danger d-none align-items-center gap-1 px-3 py-2" style="border-radius: 20px; font-weight: 500;" onclick="clearSelectedImage()">
                                <span class="material-symbols-outlined" style="font-size: 18px;">close</span>
                                Clear New
                            </button>
                        </div>
                        <input type="file" id="imageCameraInput" class="d-none" accept="image/*" capture="environment" onchange="handleImageSelection(this, 'imageGalleryInput')">
                        <input type="file" id="imageGalleryInput" name="image" class="d-none" accept="image/*" onchange="handleImageSelection(this, 'imageCameraInput')">
                        <div id="selectedImageName" class="text-muted small mt-2" style="display: none;"></div>
                        <div class="mt-2 text-center" style="min-height: 100px;">
                            <?php if (!empty($item['image_path'])): ?>
                                <img id="imagePreview" src="<?= BASE_URL ?>/<?= $item['image_path'] ?>" data-original-src="<?= BASE_URL ?>/<?= $item['image_path'] ?>" alt="Preview" style="max-width: 220px; max-height: 220px; border-radius: 12px; margin-top: 12px; border: 1px solid #e3e3e3; object-fit: cover;">
                                <span id="noImageText" class="text-muted small" style="display: none;">No image uploaded</span>
                            <?php else: ?>
                                <img id="imagePreview" src="#" data-original-src="" alt="Preview" style="max-width: 220px; max-height: 220px; display: none; border-radius: 12px; margin-top: 12px; border: 1px solid #e3e3e3; object-fit: cover;">
                                <span id="noImageText" class="text-muted small">No image uploaded</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-end mb-5 gap-2">
                <a href="<?= $backUrl ?>" class="btn-cancel">Cancel</a>
                <button type="submit" class="btn-save">Update Item</button>
            </div>
        </form>

        <script>
        function handleImageSelection(activeInput, otherInputId) {
            if (activeInput.files && activeInput.files[0]) {
                var otherInput = document.getElementById(otherInputId);
                if (otherInput) {
                    otherInput.removeAttribute('name');
                    otherInput.value = '';
                }
                activeInput.setAttribute('name', 'image');

                var file = activeInput.files[0];
                var nameEl = document.getElementById('selectedImageName');
                if (nameEl) {
                    nameEl.textContent = 'New image ready: ' + file.name;
                    nameEl.style.display = 'block';
                }
                var clearBtn = document.getElementById('clearImageBtn');
                if (clearBtn) {
                    clearBtn.classList.remove('d-none');
                    clearBtn.classList.add('d-inline-flex');
                }

                var reader = new FileReader();
                reader.onload = function(e) {
                    var img = document.getElementById('imagePreview');
                    img.src = e.target.result;
                    img.style.display = 'inline-block';
                    var noText = document.getElementById('noImageText');
                    if (noText) noText.style.display = 'none';
                };
                reader.readAsDataURL(file);
            }
        }

        function clearSelectedImage() {
            var cam = document.getElementById('imageCameraInput');
            var gal = document.getElementById('imageGalleryInput');
            if (cam) { cam.value = ''; cam.removeAttribute('name'); }
            if (gal) { gal.value = ''; gal.setAttribute('name', 'image'); }

            var img = document.getElementById('imagePreview');
            var noText = document.getElementById('noImageText');
            var origSrc = img ? img.getAttribute('data-original-src') : '';
            if (origSrc) {
                img.src = origSrc;
                img.style.display = 'inline-block';
                if (noText) noText.style.display = 'none';
            } else if (img) {
                img.src = '#';
                img.style.display = 'none';
                if (noText) noText.style.display = 'inline';
            }

            var nameEl = document.getElementById('selectedImageName');
            if (nameEl) { nameEl.textContent = ''; nameEl.style.display = 'none'; }
            var clearBtn = document.getElementById('clearImageBtn');
            if (clearBtn) { clearBtn.classList.add('d-none'); clearBtn.classList.remove('d-inline-flex'); }
        }
        </script>
    </div>
</div>

<?php
$content = ob_get_clean();
require __DIR__ . '/../layouts/main.php';
?>
