<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/config.php';
$categoriesStmt = $pdo->query('SELECT * FROM categories WHERE active=1 ORDER BY name');
$categories = $categoriesStmt->fetchAll();
$itemsStmt = $pdo->query('SELECT i.*, (
  SELECT url FROM item_images img WHERE img.item_id=i.id ORDER BY is_primary DESC, id ASC LIMIT 1
) AS image_url FROM items i WHERE i.active=1 ORDER BY i.name');
$items = $itemsStmt->fetchAll();
$variantsBaseStmt = $pdo->query('SELECT * FROM base_variants');
$variantsAddStmt = $pdo->query('SELECT * FROM additional_variants WHERE active=1');
$baseVariantsByItem = [];
foreach ($variantsBaseStmt as $v) { $baseVariantsByItem[$v['item_id']][] = $v; }
$addVariantsByItem = [];
foreach ($variantsAddStmt as $v) { $addVariantsByItem[$v['item_id']][] = $v; }
$bannersStmt = $pdo->query('SELECT * FROM banners WHERE active=1 ORDER BY sort_order, id');
$banners = $bannersStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Restaurant Shop</title>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=Edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="css/bootstrap.min.css">
  <link rel="stylesheet" href="css/animate.min.css">
  <link rel="stylesheet" href="css/font-awesome.min.css">
  <link rel="stylesheet" href="css/flexslider.css">
  <link rel="stylesheet" href="css/style.css">
  <style>
    .cart-icon { position: relative; margin-left: 20px; cursor: pointer; }
    .cart-badge { position: absolute; top: -6px; right: -6px; background: #d9534f; color: #fff; border-radius: 10px; padding: 2px 6px; font-size: 12px; }
    .cart-sidebar { position: fixed; top:0; right:-420px; width: 380px; height:100%; background:#fff; box-shadow: -2px 0 10px rgba(0,0,0,0.2); z-index: 9999; transition: right .3s ease; overflow-y:auto; }
    .cart-sidebar.open { right:0; }
    .cart-header { padding: 15px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between; align-items:center; }
    .cart-items { padding: 10px 15px; }
    .cart-item { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #f2f2f2; }
    .cart-total { padding: 15px; border-top: 1px solid #eee; }
    .cart-actions { padding: 15px; }
    .modal .variant-group { margin-bottom: 10px; }
  </style>
</head>
<body id="top" data-spy="scroll" data-target=".navbar-collapse" data-offset="50">

<div class="preloader"><div class="sk-spinner sk-spinner-pulse"></div></div>

<section id="home" class="parallax-section">
  <div class="gradient-overlay"></div>
  <div class="container"><div class="row">
    <div class="col-md-offset-2 col-md-8 col-sm-12">
      <h1 class="wow fadeInUp" data-wow-delay="0.6s">Welcome</h1>
      <p class="wow fadeInUp" data-wow-delay="1.0s">Order your favorites with simple checkout.</p>
      <a href="#menu" class="wow fadeInUp btn btn-default hvr-bounce-to-top smoothScroll" data-wow-delay="1.3s">Browse Menu</a>
    </div>
  </div></div>
</section>

<div class="navbar navbar-default navbar-static-top" role="navigation">
  <div class="container">
    <div class="navbar-header">
      <button class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
        <span class="icon icon-bar"></span>
        <span class="icon icon-bar"></span>
        <span class="icon icon-bar"></span>
      </button>
      <a href="#" class="navbar-brand">Restaurant</a>
    </div>
    <div class="collapse navbar-collapse">
      <ul class="nav navbar-nav navbar-right">
        <li><a href="#top" class="smoothScroll">Home</a></li>
        <li><a href="#menu" class="smoothScroll">Menu & Ordering</a></li>
        <li><a href="#testimonials" class="smoothScroll">Testimonials</a></li>
        <li><a href="#about" class="smoothScroll">About</a></li>
        <li><a href="#contact" class="smoothScroll">Contact</a></li>
        <li><a href="track_order.php">Track Order</a></li>
        <li>
          <div id="cartButton" class="cart-icon">
            <i class="fa fa-shopping-cart"></i>
            <span id="cartBadge" class="cart-badge">0</span>
          </div>
        </li>
      </ul>
    </div>
  </div>
</div>

<section id="menu" class="parallax-section">
  <div class="container"><div class="row">
    <div class="col-md-offset-2 col-md-8 col-sm-offset-1 col-sm-10">
      <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
        <h2>Menu & Ordering</h2>
        <h4>Tap an item to customize and add</h4>
      </div>
    </div>
    <?php if (count($items) === 0): ?>
      <div class="col-md-12"><p>No menu items available.</p></div>
    <?php else: ?>
    <div class="col-md-12">
      <div class="row">
        <?php foreach ($items as $item): ?>
          <div class="col-sm-6 col-md-4 wow fadeInUp" data-wow-delay="0.2s">
            <div class="thumbnail">
              <img src="<?php echo htmlspecialchars($item['image_url'] ?: 'images/gallery-img1.jpg'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
              <div class="caption">
                <h3><?php echo htmlspecialchars($item['name']); ?></h3>
                <p><?php echo htmlspecialchars($item['description']); ?></p>
                <p><strong><?php echo formatCurrency((float)$item['base_price']); ?></strong> <span class="label label-info" id="inCart-<?php echo (int)$item['id']; ?>">In Cart: 0</span></p>
                <p>
                  <button class="btn btn-primary" data-toggle="modal" data-target="#itemModal" 
                    data-item='<?php echo json_encode([
                      'id' => $item['id'],
                      'name' => $item['name'],
                      'description' => $item['description'],
                      'base_price' => (float)$item['base_price'],
                      'image_url' => $item['image_url'],
                      'base_variants' => $baseVariantsByItem[$item['id']] ?? [],
                      'additional_variants' => $addVariantsByItem[$item['id']] ?? [],
                    ]); ?>'>Add to Cart</button>
                </p>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div></div>
</section>

<section id="testimonials" class="parallax-section">
  <div class="container"><div class="row">
    <div class="col-md-offset-2 col-md-8 col-sm-offset-1 col-sm-10">
      <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
        <h2>Testimonials</h2>
        <h4>What our customers say</h4>
      </div>
    </div>
    <div class="col-md-12">
      <div class="flexslider">
        <ul class="slides">
          <li><blockquote><p>Great taste and quick delivery.</p><footer>Customer A</footer></blockquote></li>
          <li><blockquote><p>Best steak in town.</p><footer>Customer B</footer></blockquote></li>
          <li><blockquote><p>Love the spicy options.</p><footer>Customer C</footer></blockquote></li>
        </ul>
      </div>
    </div>
  </div></div>
</section>

<section id="about" class="parallax-section">
  <div class="container"><div class="row">
    <div class="col-md-offset-2 col-md-8 col-sm-offset-1 col-sm-10">
      <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
        <h2>Our Story</h2>
        <h4>Crafted flavors and friendly service</h4>
      </div>
    </div>
    <div class="clearfix"></div>
    <div class="wow fadeInUp col-md-3 col-sm-5" data-wow-delay="0.3s">
      <img src="images/about-img.jpg" class="img-responsive" alt="About">
      <h3>Quality ingredients, perfected recipes.</h3>
    </div>
    <div class="wow fadeInUp col-md-5 col-sm-7" data-wow-delay="0.5s">
      <div class="flexslider">
        <ul class="slides">
          <?php if (count($banners)>0): ?>
            <?php foreach ($banners as $b): ?>
              <li><img src="<?php echo htmlspecialchars($b['image_url']); ?>" alt=""></li>
            <?php endforeach; ?>
          <?php else: ?>
            <li><img src="images/slide-img1.jpg" alt=""></li>
            <li><img src="images/slide-img2.jpg" alt=""></li>
            <li><img src="images/slide-img3.jpg" alt=""></li>
          <?php endif; ?>
        </ul>
      </div>
      <p>We serve classic favorites and seasonal specials, prepared fresh.</p>
    </div>
    <div class="wow fadeInUp col-md-4 col-sm-12" data-wow-delay="0.9s">
      <h2>Fine Dining</h2>
      <p>Experience comfort food elevated with premium ingredients.</p>
      <ul><li>Dine-in and delivery</li><li>Friendly staff</li><li>Consistent quality</li></ul>
    </div>
  </div></div>
</section>

<section id="contact" class="parallax-section">
  <div class="overlay"></div>
  <div class="container"><div class="row">
    <div class="col-md-offset-2 col-md-8 col-sm-offset-1 col-sm-10">
      <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
        <h2>Say hello</h2>
        <h4>We are ready to serve you</h4>
      </div>
      <div class="contact-form wow fadeInUp" data-wow-delay="0.7s">
        <form id="contact-form" method="post" action="#">
          <input name="name" type="text" class="form-control" placeholder="Your Name" required>
          <input name="email" type="email" class="form-control" placeholder="Your Email" required>
          <textarea name="message" class="form-control" placeholder="Message" rows="5" required></textarea>
          <input type="submit" class="form-control submit" value="SEND MESSAGE">
        </form>
      </div>
    </div>
  </div></div>
</section>

<footer>
  <div class="container"><div class="row">
    <div class="wow fadeInUp col-md-4 col-sm-4" data-wow-delay="1.3s">
      <h3>About</h3>
      <p>Delicious meals crafted with care.</p>
    </div>
    <div class="wow fadeInUp col-md-4 col-sm-4" data-wow-delay="1.6s">
      <h3>Contact</h3>
      <p>123 Street</p><p>010-020-0780</p><p>hello@company.com</p>
    </div>
    <div class="wow fadeInUp col-md-4 col-sm-4" data-wow-delay="1.9s">
      <h3>Opening Hours</h3>
      <strong>Mon - Fri</strong><p>11:00 - 22:00</p>
      <strong>Sat - Sun</strong><p>10:00 - 21:00</p>
    </div>
  </div></div>
</footer>

<div id="itemModal" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document"><div class="modal-content">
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
      <div class="variant-group">
        <label>Quantity</label>
        <input id="modalQuantity" type="number" class="form-control" min="1" value="1">
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      <button id="modalAddToCart" type="button" class="btn btn-primary">Add to Cart</button>
    </div>
  </div></div>
</div>

<div id="cartSidebar" class="cart-sidebar">
  <div class="cart-header"><strong>Cart</strong><button id="closeCart" class="btn btn-xs btn-default">Close</button></div>
  <div class="cart-items" id="cartItems"></div>
  <div class="cart-total"><div id="cartTotal"></div></div>
  <div class="cart-actions"><button id="checkoutButton" class="btn btn-success btn-block" data-toggle="modal" data-target="#checkoutModal">Checkout</button></div>
  </div>

<div id="checkoutModal" class="modal fade" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document"><div class="modal-content">
    <form id="checkoutForm" method="post" action="checkout_process.php" enctype="multipart/form-data">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title">Checkout</h4>
      </div>
      <div class="modal-body">
        <div class="form-group"><label>Name</label><input name="name" type="text" class="form-control" required></div>
        <div class="form-group"><label>Whatsapp Number</label><input name="whatsapp" type="text" class="form-control" required></div>
        <div class="form-group"><label>Email</label><input name="email" type="email" class="form-control"></div>
        <div class="form-group"><label>Street Name</label><input name="address_street" type="text" class="form-control"></div>
        <div class="form-group"><label>House/Building Number</label><input name="address_number" type="text" class="form-control"></div>
        <div class="form-group"><label>Floor</label><input name="address_floor" type="text" class="form-control"></div>
        <div class="form-group"><label>Kecamatan/Kelurahan</label><input name="address_kecamatan" type="text" class="form-control"><input name="address_kelurahan" type="text" class="form-control" style="margin-top:8px" placeholder="Kelurahan"></div>
        <div class="form-group"><label>Payment Method</label>
          <div class="radio"><label><input type="radio" name="payment_method" value="bank_transfer" checked> Bank Transfer</label></div>
          <div class="radio"><label><input type="radio" name="payment_method" value="cod" id="codOption"> COD (if total < Rp 50.000)</label></div>
        </div>
        <div id="proofUpload" class="form-group"><label>Upload Proof of Payment</label><input type="file" name="payment_proof" class="form-control" accept="image/*,application/pdf"></div>
        <input type="hidden" name="cart_payload" id="cartPayload">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
        <button id="processOrder" type="submit" class="btn btn-primary">Process Order</button>
      </div>
    </form>
  </div></div>
</div>

<section id="copyright"><div class="container"><div class="row">
  <div class="col-md-8 col-sm-8 col-xs-8"><p>&copy; Restaurant</p></div>
  <div class="col-md-4 col-sm-4 text-right"><a href="#top" class="fa fa-angle-up smoothScroll gototop"></a></div>
</div></div></section>

<script src="js/jquery.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/jquery.flexslider-min.js"></script>
<script src="js/jquery.parallax.js"></script>
<script src="js/smoothscroll.js"></script>
<script src="js/wow.min.js"></script>
<script src="js/custom.js"></script>
<script src="js/cart.js"></script>
<script>
  $('#cartButton').on('click', function(){ $('#cartSidebar').addClass('open'); });
  $('#closeCart').on('click', function(){ $('#cartSidebar').removeClass('open'); });
  $('#itemModal').on('show.bs.modal', function(e){
    var btn = $(e.relatedTarget);
    var data = btn.data('item');
    $('#modalItemName').text(data.name);
    $('#modalItemDesc').text(data.description || '');
    var baseSel = $('#modalBaseVariant');
    baseSel.empty();
    baseSel.append($('<option>').val('').text('Default'));
    (data.base_variants||[]).forEach(function(v){
      baseSel.append($('<option>').val(v.id).text(v.label + (parseFloat(v.price_delta||0)>0? ' (+'+parseFloat(v.price_delta).toFixed(0)+')':'')).attr('data-delta', v.price_delta));
    });
    var addWrap = $('#modalAddVariants');
    addWrap.empty();
    (data.additional_variants||[]).forEach(function(v){
      var cb = $('<div class="checkbox">').append($('<label>').append($('<input type="checkbox">').attr('value', v.id).attr('data-delta', v.price_delta)).append(' '+v.label + (parseFloat(v.price_delta||0)>0? ' (+'+parseFloat(v.price_delta).toFixed(0)+')':'')));
      addWrap.append(cb);
    });
    $('#modalAddToCart').off('click').on('click', function(){
      var qty = parseInt($('#modalQuantity').val()||'1');
      var baseId = $('#modalBaseVariant').val();
      var baseLabel = $('#modalBaseVariant option:selected').text();
      var baseDelta = parseFloat($('#modalBaseVariant option:selected').data('delta')||0);
      var addSelected = [];
      $('#modalAddVariants input[type=checkbox]:checked').each(function(){
        addSelected.push({id: $(this).val(), label: $(this).parent().text().trim(), delta: parseFloat($(this).data('delta')||0)});
      });
      window.Cart.add({
        id: data.id,
        name: data.name,
        base_price: parseFloat(data.base_price),
        quantity: qty,
        base_variant: baseId? {id: baseId, label: baseLabel, delta: baseDelta}: null,
        additional_variants: addSelected,
        image_url: data.image_url
      });
      $('#itemModal').modal('hide');
    });
  });
  $('#checkoutModal').on('show.bs.modal', function(){
    var cartPayload = JSON.stringify(window.Cart.get());
    $('#cartPayload').val(cartPayload);
    var total = window.Cart.total();
    var codAllowed = total < <?php echo (int)$COD_MAX_AMOUNT; ?>;
    $('#codOption').prop('disabled', !codAllowed);
    if (!codAllowed && $('#codOption').is(':checked')) {
      $('input[name=payment_method][value=bank_transfer]').prop('checked', true);
    }
    var bankSelected = $('input[name=payment_method]:checked').val()==='bank_transfer';
    $('#proofUpload').toggle(bankSelected && <?php echo $PROOF_REQUIRED ? 'true' : 'false'; ?>);
    $('input[name=payment_method]').on('change', function(){
      var bank = $(this).val()==='bank_transfer';
      $('#proofUpload').toggle(bank && <?php echo $PROOF_REQUIRED ? 'true' : 'false'; ?>);
    });
  });
</script>
</body>
</html>
