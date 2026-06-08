<?php
/**
 * Staff · Orders · create.php
 *
 * Form tạo đơn cho khách walk-in tại quầy.
 *
 * @var \App\View\AppView $this
 * @var array<string, array<\App\Model\Entity\Product>> $productsByCategory
 */
$this->assign('title', 'Tạo đơn tại quầy');
?>

<section class="walkin-page">
    <div class="walkin-header">
        <div>
            <h1>☕ Tạo đơn tại quầy</h1>
            <p>Nhân viên đặt món hộ khách hàng walk-in</p>
        </div>
        <?= $this->Html->link('← Danh sách đơn', ['action' => 'index'], ['class' => 'btn-ghost']) ?>
    </div>

    <?= $this->Form->create(null, ['class' => 'walkin-form', 'id' => 'walkin-form']) ?>

    <div class="walkin-grid">
        <!-- LEFT: Product picker -->
        <div class="walkin-products">
            <div class="walkin-search-wrap">
                <input type="text" id="product-search" placeholder="🔍 Tìm món..." class="walkin-search">
            </div>

            <?php foreach ($productsByCategory as $category => $products): ?>
                <section class="walkin-category" data-category="<?= h($category) ?>">
                    <h3>📁 <?= h($category) ?></h3>
                    <div class="walkin-product-grid">
                        <?php foreach ($products as $product): ?>
                            <article
                                class="walkin-product-card"
                                data-id="<?= h($product->product_id) ?>"
                                data-name="<?= h($product->name) ?>"
                                data-price="<?= h($product->price) ?>">
                                <div class="walkin-product-img" style="background-image:url('<?= h($product->image) ?>');"></div>
                                <div class="walkin-product-info">
                                    <strong><?= h($product->name) ?></strong>
                                    <span class="walkin-price"><?= h(number_format((float)$product->price, 0, ',', '.')) ?>₫</span>
                                </div>
                                <button type="button" class="walkin-add-btn">+ Thêm</button>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <!-- RIGHT: Cart summary -->
        <aside class="walkin-cart">
            <div class="walkin-cart-sticky">
                <h2>🛒 Đơn hàng</h2>

                <div class="walkin-cart-items" id="cart-items">
                    <p class="walkin-empty" id="cart-empty">Chưa có món nào được chọn</p>
                </div>

                <div class="walkin-cart-total">
                    <span>Tổng cộng:</span>
                    <strong id="cart-total">0₫</strong>
                </div>

                <hr>

                <div class="walkin-customer">
                    <h3>👤 Khách hàng</h3>
                    <div class="form-row">
                        <label>Tên (tùy chọn)</label>
                        <input type="text" name="customer_name" placeholder="Khách lẻ" maxlength="80">
                    </div>
                    <div class="form-row">
                        <label>SĐT (tùy chọn)</label>
                        <input type="tel" name="customer_phone" placeholder="0901234567" maxlength="15">
                    </div>
                    <small>💡 Bỏ trống nếu khách không cung cấp</small>
                </div>

                <hr>

                <div class="walkin-payment">
                    <h3>💳 Thanh toán</h3>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="cash" checked>
                            <span>💵 Tiền mặt</span>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="transfer">
                            <span>📱 Chuyển khoản</span>
                        </label>
                    </div>
                    <label class="walkin-checkbox">
                        <input type="checkbox" name="mark_paid" value="1" checked>
                        <span>Đánh dấu đã thanh toán</span>
                    </label>
                </div>

                <button type="submit" class="walkin-submit" id="submit-btn" disabled>
                    ✅ Tạo đơn hàng
                </button>
            </div>
        </aside>
    </div>

    <!-- Hidden inputs for cart items will be inserted here by JS -->
    <div id="hidden-items"></div>

    <?= $this->Form->end() ?>
</section>

<style>
.walkin-page {
    padding: 16px;
    background: #f6f3ef;
    min-height: 100vh;
}
.walkin-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding: 0 8px;
}
.walkin-header h1 {
    margin: 0;
    font-size: 24px;
    color: #2b2118;
}
.walkin-header p {
    margin: 4px 0 0;
    color: #7a6a5b;
    font-size: 13px;
}
.btn-ghost {
    padding: 8px 16px;
    border: 1px solid #2b2118;
    color: #2b2118;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 600;
}
.btn-ghost:hover { background: #2b2118; color: #f5c97b; }

.walkin-grid {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 16px;
    align-items: start;
}

/* ===== PRODUCTS ===== */
.walkin-products {
    background: #fff;
    border-radius: 12px;
    padding: 16px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
}
.walkin-search-wrap { margin-bottom: 16px; }
.walkin-search {
    width: 100%;
    padding: 12px 16px;
    border: 1.5px solid #e8e0d4;
    border-radius: 10px;
    font-size: 14px;
    background: #faf6f0;
    box-sizing: border-box;
}
.walkin-search:focus {
    outline: none;
    border-color: #c8932e;
    background: #fff;
}

.walkin-category { margin-bottom: 24px; }
.walkin-category h3 {
    margin: 0 0 12px;
    font-size: 14px;
    color: #2b2118;
    padding-bottom: 8px;
    border-bottom: 1px solid #f0ebe4;
}
.walkin-product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 10px;
}
.walkin-product-card {
    background: #faf6f0;
    border: 1.5px solid transparent;
    border-radius: 10px;
    overflow: hidden;
    transition: all 0.2s;
    display: flex;
    flex-direction: column;
}
.walkin-product-card:hover {
    border-color: #f5c97b;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(245, 201, 123, 0.3);
}
.walkin-product-img {
    width: 100%;
    height: 90px;
    background-size: cover;
    background-position: center;
    background-color: #e8e2da;
}
.walkin-product-info {
    padding: 8px 10px;
    flex: 1;
}
.walkin-product-info strong {
    display: block;
    font-size: 13px;
    color: #2b2118;
    margin-bottom: 2px;
    line-height: 1.3;
}
.walkin-price {
    font-size: 13px;
    font-weight: 700;
    color: #c8932e;
}
.walkin-add-btn {
    background: #2b2118;
    color: #f5c97b;
    border: none;
    padding: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 13px;
    transition: all 0.2s;
}
.walkin-add-btn:hover { background: #f5c97b; color: #2b2118; }

/* ===== CART ===== */
.walkin-cart-sticky {
    background: #fff;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(43, 33, 24, 0.06);
    position: sticky;
    top: 16px;
}
.walkin-cart h2 {
    margin: 0 0 16px;
    font-size: 18px;
    color: #2b2118;
}
.walkin-cart-items {
    max-height: 320px;
    overflow-y: auto;
    margin-bottom: 12px;
}
.walkin-empty {
    text-align: center;
    color: #7a6a5b;
    padding: 20px;
    font-style: italic;
    margin: 0;
}

.cart-item {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 8px;
    align-items: center;
    padding: 8px 0;
    border-bottom: 1px dashed #f0ebe4;
}
.cart-item-info strong {
    display: block;
    font-size: 13px;
    color: #2b2118;
}
.cart-item-info small {
    color: #7a6a5b;
    font-size: 11px;
}
.cart-qty-wrap {
    display: flex;
    align-items: center;
    gap: 4px;
}
.cart-qty-btn {
    width: 26px;
    height: 26px;
    border: 1px solid #e8e0d4;
    background: #faf6f0;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 700;
    color: #2b2118;
}
.cart-qty-btn:hover { background: #f5c97b; }
.cart-qty {
    min-width: 24px;
    text-align: center;
    font-weight: 700;
}
.cart-remove {
    background: none;
    border: none;
    color: #c0392b;
    cursor: pointer;
    font-size: 16px;
}

.walkin-cart-total {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    font-size: 16px;
    border-top: 2px solid #f0ebe4;
}
.walkin-cart-total strong {
    color: #c8932e;
    font-size: 20px;
    font-weight: 800;
}

hr {
    border: none;
    border-top: 1px solid #f0ebe4;
    margin: 12px 0;
}

.walkin-customer h3,
.walkin-payment h3 {
    margin: 0 0 10px;
    font-size: 13px;
    color: #2b2118;
}
.form-row {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 8px;
}
.form-row label {
    font-size: 12px;
    color: #5a4d40;
    font-weight: 600;
}
.form-row input {
    padding: 8px 10px;
    border: 1.5px solid #e8e0d4;
    border-radius: 6px;
    font-size: 13px;
    background: #faf6f0;
}
.form-row input:focus {
    outline: none;
    border-color: #c8932e;
    background: #fff;
}
.walkin-customer small {
    display: block;
    font-size: 11px;
    color: #7a6a5b;
    margin-top: 4px;
}

.payment-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    margin-bottom: 8px;
}
.payment-option {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 10px;
    background: #faf6f0;
    border: 1.5px solid #e8e0d4;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
}
.payment-option input { margin: 0; }
.payment-option:has(input:checked) {
    background: #fff8e7;
    border-color: #c8932e;
}
.walkin-checkbox {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    color: #2b2118;
    cursor: pointer;
    margin-top: 4px;
}

.walkin-submit {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #2b2118 0%, #3b2c20 100%);
    color: #f5c97b;
    border: none;
    border-radius: 10px;
    font-weight: 700;
    font-size: 15px;
    cursor: pointer;
    margin-top: 16px;
    transition: all 0.2s;
}
.walkin-submit:hover:not(:disabled) {
    background: linear-gradient(135deg, #f5c97b 0%, #c8932e 100%);
    color: #2b2118;
    transform: translateY(-1px);
}
.walkin-submit:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

@media (max-width: 900px) {
    .walkin-grid { grid-template-columns: 1fr; }
    .walkin-cart-sticky { position: static; }
}
</style>

<script>
(function() {
    const cart = {};
    const cartItemsEl = document.getElementById('cart-items');
    const cartEmpty = document.getElementById('cart-empty');
    const cartTotalEl = document.getElementById('cart-total');
    const hiddenItemsEl = document.getElementById('hidden-items');
    const submitBtn = document.getElementById('submit-btn');
    const search = document.getElementById('product-search');

    // Search filter
    search.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        document.querySelectorAll('.walkin-product-card').forEach(card => {
            const name = card.dataset.name.toLowerCase();
            card.style.display = !q || name.includes(q) ? '' : 'none';
        });
        document.querySelectorAll('.walkin-category').forEach(cat => {
            const visible = cat.querySelectorAll('.walkin-product-card:not([style*="none"])').length;
            cat.style.display = visible > 0 ? '' : 'none';
        });
    });

    // Add to cart
    document.querySelectorAll('.walkin-add-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const card = this.closest('.walkin-product-card');
            const id = card.dataset.id;
            const name = card.dataset.name;
            const price = parseFloat(card.dataset.price);

            if (cart[id]) {
                cart[id].qty += 1;
            } else {
                cart[id] = { id, name, price, qty: 1 };
            }
            render();
        });
    });

    function render() {
        const ids = Object.keys(cart);
        cartItemsEl.innerHTML = '';
        hiddenItemsEl.innerHTML = '';

        if (ids.length === 0) {
            cartItemsEl.appendChild(cartEmpty);
            cartTotalEl.textContent = '0₫';
            submitBtn.disabled = true;
            return;
        }

        let total = 0;
        ids.forEach((id, idx) => {
            const item = cart[id];
            const subtotal = item.qty * item.price;
            total += subtotal;

            const row = document.createElement('div');
            row.className = 'cart-item';
            row.innerHTML = `
                <div class="cart-item-info">
                    <strong>${escapeHtml(item.name)}</strong>
                    <small>${formatVnd(item.price)}₫ × ${item.qty} = ${formatVnd(subtotal)}₫</small>
                </div>
                <div class="cart-qty-wrap">
                    <button type="button" class="cart-qty-btn" data-action="dec" data-id="${id}">−</button>
                    <span class="cart-qty">${item.qty}</span>
                    <button type="button" class="cart-qty-btn" data-action="inc" data-id="${id}">+</button>
                </div>
                <button type="button" class="cart-remove" data-action="remove" data-id="${id}" title="Xóa">×</button>
            `;
            cartItemsEl.appendChild(row);

            // Hidden inputs for POST
            hiddenItemsEl.innerHTML += `
                <input type="hidden" name="items[${idx}][product_id]" value="${id}">
                <input type="hidden" name="items[${idx}][quantity]" value="${item.qty}">
            `;
        });

        cartTotalEl.textContent = formatVnd(total) + '₫';
        submitBtn.disabled = false;

        cartItemsEl.querySelectorAll('button[data-action]').forEach(btn => {
            btn.addEventListener('click', handleCartAction);
        });
    }

    function handleCartAction(e) {
        const id = e.currentTarget.dataset.id;
        const action = e.currentTarget.dataset.action;
        if (!cart[id]) return;

        if (action === 'inc') cart[id].qty += 1;
        else if (action === 'dec') {
            cart[id].qty -= 1;
            if (cart[id].qty <= 0) delete cart[id];
        }
        else if (action === 'remove') delete cart[id];

        render();
    }

    function formatVnd(n) {
        return Math.round(n).toLocaleString('vi-VN');
    }
    function escapeHtml(s) {
        return s.replace(/[&<>"']/g, c => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }
})();
</script>
