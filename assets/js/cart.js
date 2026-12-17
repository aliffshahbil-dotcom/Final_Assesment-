// Shopping cart AJAX interactions (Fetch API) and quantity validation

const MAX_QTY_PER_PRODUCT = 10;

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

function escapeText(text) {
    const el = document.createElement('div');
    el.textContent = String(text ?? '');
    return el.innerHTML;
}

function setNavbarCartCount(count) {
    const badge = document.getElementById('navCartCount');
    if (badge) {
        badge.textContent = String(Math.max(0, parseInt(count, 10) || 0));
    }
}

// Client-side validation (server always checks again in PHP)
function checkQuantity(rawValue, stock, maxOrderable) {
    const value = String(rawValue ?? '').trim();

    if (value === '') {
        return { ok: false, error: 'Quantity cannot be empty.' };
    }
    if (/^[+-]?\d*\.\d+$/.test(value)) {
        return { ok: false, error: 'Quantity must be a whole number (decimals are not allowed).' };
    }
    if (/^-\d+$/.test(value)) {
        return { ok: false, error: 'Quantity cannot be negative. Minimum is 1.' };
    }
    if (/^0+$/.test(value)) {
        return { ok: false, error: 'Quantity must be at least 1. Click Remove to delete an item.' };
    }
    if (!/^[1-9]\d*$/.test(value)) {
        return { ok: false, error: 'Quantity must be a positive whole number.' };
    }

    const qty = parseInt(value, 10);
    const availableStock = parseInt(stock, 10);
    const maxAllowed = parseInt(maxOrderable, 10);

    if (!isNaN(availableStock) && availableStock <= 0) {
        return { ok: false, error: 'This product is out of stock.' };
    }
    if (!isNaN(availableStock) && qty > availableStock && availableStock <= MAX_QTY_PER_PRODUCT) {
        return { ok: false, error: `Cannot order ${qty} unit(s). Only ${availableStock} unit(s) available in stock.` };
    }
    if (qty > MAX_QTY_PER_PRODUCT) {
        return { ok: false, error: `Maximum ${MAX_QTY_PER_PRODUCT} units per product allowed per order.` };
    }
    if (!isNaN(maxAllowed) && qty > maxAllowed) {
        return { ok: false, error: `Maximum orderable quantity is ${maxAllowed} unit(s).` };
    }

    return { ok: true, value: qty };
}

async function postCartAction(payload) {
    const token = getCsrfToken();
    const res = await fetch('api/cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': token
        },
        body: JSON.stringify({ ...payload, csrf_token: token })
    });

    return await res.json();
}

document.addEventListener('DOMContentLoaded', () => {
    // 1. Cart page controls (cart.php)
    const cartApp = document.getElementById('cartApp');
    if (cartApp) {
        const alertBox = document.getElementById('cartAlert');
        const cartContent = document.getElementById('cartContent');
        const emptyState = document.getElementById('cartEmptyState');
        const itemsList = document.getElementById('cartItemsList');
        const headerSummary = document.getElementById('cartHeaderSummary');
        const subtotalEl = document.getElementById('summarySubtotal');
        const deliveryEl = document.getElementById('summaryDelivery');
        const deliveryNoteEl = document.getElementById('summaryDeliveryNote');
        const totalEl = document.getElementById('summaryTotal');
        const totalUnitsEl = document.getElementById('summaryTotalUnits');
        const shippingBox = document.getElementById('freeShippingBox');
        const shippingText = document.getElementById('freeShippingText');
        const shippingBar = document.getElementById('freeShippingProgress');
        const issueNotice = document.getElementById('checkoutIssueNotice');
        const checkoutBtn = document.getElementById('proceedCheckoutBtn');
        const clearBtn = document.getElementById('clearCartBtn');

        function showMessage(type, text) {
            if (!alertBox) return;
            if (!text) {
                alertBox.className = 'alert d-none';
                alertBox.textContent = '';
                return;
            }
            alertBox.className = `alert alert-${type} alert-dismissible fade show`;
            alertBox.innerHTML =
                `<span>${escapeText(text)}</span>` +
                '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        }

        function setRowLoading(row, isLoading) {
            row.classList.toggle('is-updating', isLoading);
            row.querySelectorAll('button, input').forEach((el) => {
                el.disabled = isLoading;
            });
        }

        // Update the page using the server-calculated JSON response
        function renderCartState(cart) {
            if (!cart) return;

            setNavbarCartCount(cart.total_units);

            if (headerSummary) {
                headerSummary.textContent = cart.total_units === 0
                    ? 'Your cart is currently empty'
                    : `${cart.total_units} item(s) across ${cart.item_lines} product(s)`;
            }

            if (!cart.items || cart.items.length === 0) {
                cartContent.classList.add('d-none');
                emptyState.classList.remove('d-none');
                if (clearBtn) clearBtn.classList.add('d-none');
                return;
            }

            cartContent.classList.remove('d-none');
            emptyState.classList.add('d-none');
            if (clearBtn) clearBtn.classList.remove('d-none');

            const itemLookup = {};
            cart.items.forEach((item) => {
                itemLookup[String(item.product_id)] = item;
            });

            itemsList.querySelectorAll('.cart-item-row').forEach((row) => {
                const item = itemLookup[row.dataset.productId];
                if (!item) {
                    row.remove();
                    return;
                }

                row.dataset.stock = String(item.stock);
                row.dataset.maxOrderable = String(item.max_orderable);
                row.classList.toggle('has-issue', Boolean(item.issue));

                const priceEl = row.querySelector('.item-unit-price');
                const subEl = row.querySelector('.item-line-subtotal');
                const qtyInput = row.querySelector('.cart-qty-input');
                const decBtn = row.querySelector('.btn-qty-dec');
                const incBtn = row.querySelector('.btn-qty-inc');
                const badge = row.querySelector('.item-stock-badge');
                const issueEl = row.querySelector('.item-issue-msg');

                if (priceEl) priceEl.textContent = `RM ${item.unit_price_formatted}`;
                if (subEl) subEl.textContent = `RM ${item.line_subtotal_formatted}`;

                if (qtyInput) {
                    qtyInput.value = String(item.quantity);
                    qtyInput.dataset.currentQty = String(item.quantity);
                    qtyInput.classList.remove('is-invalid');
                }
                if (decBtn) decBtn.disabled = !item.is_available || item.quantity <= 1;
                if (incBtn) incBtn.disabled = !item.is_available || item.quantity >= item.max_orderable;

                if (badge) {
                    if (item.is_available) {
                        badge.className = 'badge text-bg-light border text-dark item-stock-badge';
                        badge.textContent = `In stock: ${item.stock} (Max ${item.max_orderable})`;
                    } else {
                        badge.className = 'badge text-bg-danger item-stock-badge';
                        badge.textContent = 'Unavailable';
                    }
                }

                if (issueEl) {
                    issueEl.textContent = item.issue || '';
                    issueEl.classList.toggle('d-none', !item.issue);
                }
            });

            totalUnitsEl.textContent = String(cart.total_units);
            subtotalEl.textContent = `RM ${cart.subtotal_formatted}`;
            deliveryEl.textContent = cart.free_delivery_qualified
                ? 'FREE (RM 0.00)'
                : `RM ${cart.delivery_fee_formatted}`;
            deliveryNoteEl.textContent = cart.free_delivery_qualified
                ? 'Free delivery applied (Orders RM 200+)'
                : 'Standard RM 10.00 delivery fee';
            totalEl.textContent = `RM ${cart.grand_total_formatted}`;

            const threshold = Number(cart.free_delivery_threshold || 200);
            const pct = Math.min(100, Math.max(0, (Number(cart.subtotal || 0) / threshold) * 100));
            shippingBar.style.width = `${pct.toFixed(1)}%`;

            if (cart.free_delivery_qualified) {
                shippingBox.classList.add('is-free');
                shippingText.innerHTML = '<strong>Free Delivery Unlocked!</strong> Your order qualifies for free shipping.';
            } else {
                shippingBox.classList.remove('is-free');
                shippingText.innerHTML = `Add <strong>RM ${escapeText(cart.amount_to_free_delivery_formatted)}</strong> more for <strong>FREE delivery</strong> (RM 200.00 min).`;
            }

            issueNotice.classList.toggle('d-none', !cart.has_issues);
            if (cart.can_checkout) {
                checkoutBtn.classList.remove('disabled');
                checkoutBtn.removeAttribute('aria-disabled');
                checkoutBtn.setAttribute('href', 'cart_action.php?action=checkout');
            } else {
                checkoutBtn.classList.add('disabled');
                checkoutBtn.setAttribute('aria-disabled', 'true');
                checkoutBtn.setAttribute('href', '#');
            }
        }

        async function updateQty(row, newQty) {
            if (!row || row.classList.contains('is-updating')) return;

            const qtyInput = row.querySelector('.cart-qty-input');
            const prevQty = qtyInput ? qtyInput.dataset.currentQty : '1';
            const check = checkQuantity(newQty, row.dataset.stock, row.dataset.maxOrderable);

            if (!check.ok) {
                if (qtyInput) {
                    qtyInput.classList.add('is-invalid');
                    qtyInput.value = prevQty;
                }
                showMessage('danger', check.error);
                return;
            }

            setRowLoading(row, true);
            showMessage(null, '');

            try {
                const data = await postCartAction({
                    action: 'update',
                    product_id: Number(row.dataset.productId),
                    quantity: check.value
                });

                if (data.cart) renderCartState(data.cart);
                if (data.ok) {
                    showMessage('success', data.message || 'Cart updated.');
                } else {
                    if (qtyInput) qtyInput.classList.add('is-invalid');
                    showMessage('danger', data.error || 'Could not update quantity.');
                }
            } catch (err) {
                if (qtyInput) qtyInput.value = prevQty;
                showMessage('danger', 'Failed to contact server. Please try again.');
            } finally {
                setRowLoading(row, false);
                const curr = qtyInput ? parseInt(qtyInput.dataset.currentQty || '1', 10) : 1;
                const maxOrd = parseInt(row.dataset.maxOrderable || '0', 10);
                const decBtn = row.querySelector('.btn-qty-dec');
                const incBtn = row.querySelector('.btn-qty-inc');
                if (decBtn) decBtn.disabled = maxOrd <= 0 || curr <= 1;
                if (incBtn) incBtn.disabled = maxOrd <= 0 || curr >= maxOrd;
            }
        }

        async function removeItem(row) {
            setRowLoading(row, true);
            showMessage(null, '');

            try {
                const data = await postCartAction({
                    action: 'remove',
                    product_id: Number(row.dataset.productId)
                });
                if (data.cart) renderCartState(data.cart);
                if (data.ok) {
                    showMessage('success', data.message || 'Item removed.');
                } else {
                    setRowLoading(row, false);
                    showMessage('danger', data.error || 'Could not remove item.');
                }
            } catch (err) {
                setRowLoading(row, false);
                showMessage('danger', 'Failed to contact server.');
            }
        }

        itemsList.addEventListener('click', (e) => {
            const decBtn = e.target.closest('.btn-qty-dec');
            if (decBtn) {
                const row = decBtn.closest('.cart-item-row');
                const input = row.querySelector('.cart-qty-input');
                updateQty(row, parseInt(input.dataset.currentQty || input.value, 10) - 1);
                return;
            }

            const incBtn = e.target.closest('.btn-qty-inc');
            if (incBtn) {
                const row = incBtn.closest('.cart-item-row');
                const input = row.querySelector('.cart-qty-input');
                updateQty(row, parseInt(input.dataset.currentQty || input.value, 10) + 1);
            }
        });

        itemsList.addEventListener('submit', (e) => {
            const updateForm = e.target.closest('.cart-update-form');
            if (updateForm) {
                e.preventDefault();
                const row = updateForm.closest('.cart-item-row');
                const input = row.querySelector('.cart-qty-input');
                updateQty(row, input ? input.value : '');
                return;
            }

            const removeForm = e.target.closest('.cart-remove-form');
            if (removeForm) {
                e.preventDefault();
                removeItem(removeForm.closest('.cart-item-row'));
            }
        });

        itemsList.addEventListener('input', (e) => {
            const input = e.target.closest('.cart-qty-input');
            if (input) input.classList.remove('is-invalid');
        });

        if (clearBtn) {
            clearBtn.closest('form').addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!confirm('Remove all items from your cart?')) return;

                clearBtn.disabled = true;
                try {
                    const data = await postCartAction({ action: 'clear' });
                    if (data.cart) renderCartState(data.cart);
                    showMessage(data.ok ? 'success' : 'danger', data.ok ? data.message : data.error);
                } catch (err) {
                    showMessage('danger', 'Failed to clear cart.');
                } finally {
                    clearBtn.disabled = false;
                }
            });
        }
    }

    // 2. Product detail page Add-to-Cart AJAX (product.php)
    const addForm = document.getElementById('addToCartForm');
    if (addForm) {
        const feedback = document.getElementById('addToCartFeedback');
        const qtyInput = addForm.querySelector('input[name="quantity"]');
        const submitBtn = addForm.querySelector('button[type="submit"]');

        addForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const productId = addForm.querySelector('input[name="product_id"]').value;
            const check = checkQuantity(qtyInput.value, addForm.dataset.stock, addForm.dataset.maxOrderable);

            if (!check.ok) {
                qtyInput.classList.add('is-invalid');
                feedback.className = 'alert alert-danger mt-3 mb-0 py-2 px-3 small';
                feedback.textContent = check.error;
                return;
            }

            qtyInput.classList.remove('is-invalid');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Adding...';

            try {
                const data = await postCartAction({
                    action: 'add',
                    product_id: Number(productId),
                    quantity: check.value
                });

                if (data.cart) setNavbarCartCount(data.cart.total_units);

                if (data.ok) {
                    feedback.className = 'alert alert-success mt-3 mb-0 py-2 px-3 small';
                    feedback.innerHTML = `${escapeText(data.message)} <a href="cart.php" class="alert-link ms-1">View Cart &rarr;</a>`;
                } else {
                    qtyInput.classList.add('is-invalid');
                    feedback.className = 'alert alert-danger mt-3 mb-0 py-2 px-3 small';
                    feedback.textContent = data.error || 'Could not add product to cart.';
                }
            } catch (err) {
                feedback.className = 'alert alert-danger mt-3 mb-0 py-2 px-3 small';
                feedback.textContent = 'Unable to contact server. Please try again.';
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Add to Cart';
            }
        });
    }
});
