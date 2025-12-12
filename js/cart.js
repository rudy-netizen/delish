// Simple Cart implementation
(function() {
    window.Cart = {
        _items: [],

        init: function() {
            var storedCart = localStorage.getItem('cart');
            if (storedCart) {
                this._items = JSON.parse(storedCart);
            }
            this.render();
        },

        add: function(item) {
            // Check if item with same base and variants already exists
            var existingItem = this._items.find(function(i) {
                return i.id === item.id &&
                       (i.base_variant ? i.base_variant.id : null) === (item.base_variant ? item.base_variant.id : null) &&
                       JSON.stringify(i.additional_variants) === JSON.stringify(item.additional_variants);
            });

            if (existingItem) {
                existingItem.quantity += item.quantity;
            } else {
                this._items.push(item);
            }

            this.save();
            this.render();
        },

        remove: function(index) {
            this._items.splice(index, 1);
            this.save();
            this.render();
        },

        updateQuantity: function(index, quantity) {
            if (quantity > 0) {
                this._items[index].quantity = quantity;
            } else {
                this.remove(index);
            }
            this.save();
            this.render();
        },

        get: function() {
            return this._items;
        },

        total: function() {
            return this._items.reduce(function(sum, item) {
                var itemTotal = item.base_price;
                if (item.base_variant) {
                    itemTotal += item.base_variant.delta;
                }
                item.additional_variants.forEach(function(v) {
                    itemTotal += v.delta;
                });
                return sum + (itemTotal * item.quantity);
            }, 0);
        },

        save: function() {
            localStorage.setItem('cart', JSON.stringify(this._items));
        },

        render: function() {
            var cartItemsContainer = $('#cartItems');
            cartItemsContainer.empty();
            var total = 0;

            this._items.forEach(function(item, index) {
                var itemTotal = item.base_price;
                var details = item.name;

                if (item.base_variant) {
                    itemTotal += item.base_variant.delta;
                    details += ' (' + item.base_variant.label + ')';
                }

                item.additional_variants.forEach(function(v) {
                    itemTotal += v.delta;
                });

                var lineTotal = itemTotal * item.quantity;
                total += lineTotal;

                var itemElement = $(
                    '<div class="cart-item">' +
                        '<div>' +
                            '<strong>' + details + '</strong><br>' +
                            '<small>' + item.quantity + ' x ' + formatCurrency(itemTotal) + '</small>' +
                        '</div>' +
                        '<div>' +
                            '<span>' + formatCurrency(lineTotal) + '</span>' +
                            '<button class="btn btn-xs btn-danger" onclick="Cart.remove(' + index + ')">&times;</button>' +
                        '</div>' +
                    '</div>'
                );
                cartItemsContainer.append(itemElement);
            });

            $('#cartTotal').html('<strong>Total: ' + formatCurrency(total) + '</strong>');
            $('#cartBadge').text(this._items.length);

            // Update in-cart labels on the main page
            $('.label-info[id^="inCart-"]').text('In Cart: 0'); // Reset all
            this._items.forEach(function(item) {
                var inCartLabel = $('#inCart-' + item.id);
                var currentQty = parseInt(inCartLabel.text().replace('In Cart: ', '')) || 0;
                inCartLabel.text('In Cart: ' + (currentQty + item.quantity));
            });
        }
    };

    function formatCurrency(amount) {
        return 'Rp ' + parseFloat(amount).toFixed(0).replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
    }

    window.formatCurrency = formatCurrency;
    window.Cart.init();

})();
