<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant E-Commerce</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="//unpkg.com/alpinejs" defer></script>
    <style>
        html { scroll-behavior: smooth; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-gray-50" x-data="cartManager()">

    <!-- Navigation Bar -->
    <nav class="bg-white shadow-md sticky top-0 z-50">
        <div class="container mx-auto px-6 py-3 flex justify-between items-center">
            <a href="#" class="text-2xl font-bold text-gray-800">Restaurant</a>
            <div class="hidden md:flex items-center space-x-6">
                <a href="#home" class="text-gray-600 hover:text-blue-500">Home</a>
                <a href="#menu" class="text-gray-600 hover:text-blue-500">Menu & Ordering</a>
                <a href="#testimonials" class="text-gray-600 hover:text-blue-500">Testimonials</a>
                <a href="#about" class="text-gray-600 hover:text-blue-500">About</a>
                <a href="#contact" class="text-gray-600 hover:text-blue-500">Contact</a>
                <a href="/track_order.php" class="text-gray-600 hover:text-blue-500 font-semibold">Track Order</a>
            </div>
            <div @click="cartOpen = true" class="relative cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                <span x-show="totalUniqueItems() > 0" x-cloak class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center" x-text="totalUniqueItems()"></span>
            </div>
        </div>
    </nav>

    <!-- Sections (omitted for brevity, they remain the same) -->

    <!-- Checkout Modal -->
    <div x-show="checkoutOpen" x-cloak class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
        <form @submit.prevent="submitCheckout" id="checkoutForm" class="bg-white rounded-lg shadow-xl w-full max-w-lg max-h-screen overflow-y-auto">
            <div class="p-6">
                <h3 class="text-2xl font-bold text-gray-800">Checkout</h3>

                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-gray-700 font-semibold" for="name">Name <span class="text-red-500">*</span></label>
                        <input type="text" id="name" name="name" class="w-full border rounded p-2 mt-1" required>
                    </div>
                    <div>
                        <label class="block text-gray-700 font-semibold" for="whatsapp">WhatsApp Number <span class="text-red-500">*</span></label>
                        <input type="text" id="whatsapp" name="whatsapp" class="w-full border rounded p-2 mt-1" required>
                    </div>
                    <div>
                        <label class="block text-gray-700 font-semibold" for="email">Email</label>
                        <input type="email" id="email" name="email" class="w-full border rounded p-2 mt-1">
                    </div>
                    <hr>
                    <p class="font-semibold">Delivery Address</p>
                    <div>
                        <label class="block text-gray-700" for="address_street">Street Name</label>
                        <input type="text" id="address_street" name="address_street" class="w-full border rounded p-2 mt-1">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <input type="text" name="address_number" placeholder="House/Building No." class="border rounded p-2">
                        <input type="text" name="address_floor" placeholder="Floor" class="border rounded p-2">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <input type="text" name="address_kecamatan" placeholder="Kecamatan" class="border rounded p-2">
                        <input type="text" name="address_kelurahan" placeholder="Kelurahan" class="border rounded p-2">
                    </div>
                    <hr>
                    <div>
                        <label class="block text-gray-700 font-semibold">Payment Method</label>
                        <div class="mt-2 space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="payment_method" value="bank_transfer" x-model="paymentMethod" class="form-radio">
                                <span class="ml-2">Bank Transfer (BCA 889 517 0298 a/n Rudy Juniardy)</span>
                            </label>
                            <label class="flex items-center" x-show="isCodAllowed()">
                                <input type="radio" name="payment_method" value="cod" x-model="paymentMethod" class="form-radio">
                                <span class="ml-2">Cash on Delivery (COD)</span>
                            </label>
                        </div>
                    </div>
                    <div x-show="paymentMethod === 'bank_transfer'">
                        <label class="block text-gray-700 font-semibold" for="payment_proof">Proof of Payment <span class="text-red-500">*</span></label>
                        <input type="file" id="payment_proof" name="payment_proof" class="w-full border rounded p-2 mt-1" :required="paymentMethod === 'bank_transfer'">
                    </div>
                </div>
            </div>
            <div class="bg-gray-100 p-4 flex justify-end space-x-4">
                <button type="button" @click="checkoutOpen = false" class="bg-gray-300 text-gray-800 py-2 px-4 rounded hover:bg-gray-400">Cancel</button>
                <button type="submit" class="bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600" :class="{ 'opacity-50 cursor-not-allowed': isSubmitting }">
                    <span x-show="!isSubmitting">Process Order</span>
                    <span x-show="isSubmitting">Processing...</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Other components like Cart Sidebar remain here... -->

<script>
function cartManager() {
    return {
        // ... (all previous properties remain)
        checkoutOpen: false,
        paymentMethod: 'bank_transfer',
        isSubmitting: false,

        // ... (all previous methods remain)

        checkout() {
            this.cartOpen = false;
            this.checkoutOpen = true;
        },

        isCodAllowed() {
            // COD is allowed if total order is less than Rp 50.000
            return this.calculateTotal() < 50000;
        },

        submitCheckout() {
            this.isSubmitting = true;
            const form = document.getElementById('checkoutForm');
            const formData = new FormData(form);

            // Add cart data to the form
            formData.append('cart_payload', JSON.stringify(this.cart));

            fetch('/checkout.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    // If the server response is not OK, throw an error to be caught by the catch block
                    return response.text().then(text => { throw new Error(text || 'Checkout failed') });
                }
                return response.text();
            })
            .then(text => {
                // The checkout.php script will perform a redirect, so this part might not be reached
                // if the submission is successful. We look for the redirect URL.
                const redirectUrl = new URL(response.url);
                if (redirectUrl.pathname.includes('success.php')) {
                    window.location.href = response.url;
                }
            })
            .catch(error => {
                console.error('Checkout error:', error);
                alert('An error occurred during checkout. Please check the console for details.');
                this.isSubmitting = false;
            });
        },

        // ... (other helper functions like formatCurrency)
    }
}
</script>

</body>
</html>
