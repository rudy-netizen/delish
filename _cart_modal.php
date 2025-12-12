<!-- Item Detail Modal -->
<div id="itemModal" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modalItemName"></h4>
      </div>
      <div class="modal-body">
        <p id="modalItemDesc"></p>
        <div class="variant-group">
          <label>Portion/Base Variant</label>
          <select id="modalBaseVariant" class="form-control"></select>
        </div>
        <div class="variant-group">
          <label>Additional Options</label>
          <div id="modalAddVariants"></div>
        </div>
        <div class="form-group">
          <label>Quantity</label>
          <input id="modalQuantity" type="number" class="form-control" min="1" value="1">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
        <button id="modalAddToCart" type="button" class="btn btn-primary">Add to Cart</button>
      </div>
    </div>
  </div>
</div>

<!-- Cart Sidebar -->
<div id="cartSidebar" class="cart-sidebar">
  <div class="cart-header"><strong>Your Cart</strong><button id="closeCart" class="btn btn-xs btn-default">Close</button></div>
  <div class="cart-items" id="cartItems"></div>
  <div class="cart-total" id="cartTotal"></div>
  <div class="cart-actions">
    <button id="checkoutButton" class="btn btn-success btn-block" data-toggle="modal" data-target="#checkoutModal">Checkout</button>
  </div>
</div>

<!-- Checkout Modal -->
<div id="checkoutModal" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="checkoutForm" method="post" action="checkout_process.php" enctype="multipart/form-data">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
          <h4 class="modal-title">Checkout</h4>
        </div>
        <div class="modal-body">
          <div class="form-group"><label>Name*</label><input name="name" type="text" class="form-control" required></div>
          <div class="form-group"><label>Whatsapp Number*</label><input name="whatsapp" type="text" class="form-control" required></div>
          <div class="form-group"><label>Email</label><input name="email" type="email" class="form-control"></div>
          <div class="form-group"><label>Street Name</label><input name="address_street" type="text" class="form-control"></div>
          <div class="form-group"><label>House/Building Number</label><input name="address_number" type="text" class="form-control"></div>
          <div class="form-group"><label>Floor</label><input name="address_floor" type="text" class="form-control"></div>
          <div class="form-group">
            <label>Kecamatan/Kelurahan</label>
            <input name="address_kecamatan" type="text" class="form-control" placeholder="Kecamatan">
            <input name="address_kelurahan" type="text" class="form-control" style="margin-top:8px" placeholder="Kelurahan">
          </div>
          <div class="form-group"><label>Payment Method*</label>
            <?php foreach($payment_methods as $pm): ?>
                <div class="radio">
                    <label>
                        <input type="radio" name="payment_method" value="<?php echo htmlspecialchars($pm['name']); ?>"
                               data-proof-required="<?php echo $pm['proof_required']; ?>"
                               <?php echo $pm['name'] === 'Bank Transfer' ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($pm['name']); ?>
                    </label>
                    <?php if ($pm['name'] === 'Bank Transfer'): ?>
                        <p class="help-block"><?php echo getConfig('bank_transfer_info'); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
             <div class="radio">
                <label>
                    <input type="radio" name="payment_method" value="COD" id="codOption">
                    COD (Cash on Delivery)
                </label>
             </div>
          </div>
          <div id="proofUpload" class="form-group" style="display: none;">
            <label>Upload Proof of Payment*</label>
            <input type="file" name="payment_proof" id="paymentProof" class="form-control" accept="image/*,application/pdf">
          </div>
          <input type="hidden" name="cart_payload" id="cartPayload">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
          <button id="processOrder" type="submit" class="btn btn-primary">Process Order</button>
        </div>
      </form>
    </div>
  </div>
</div>
