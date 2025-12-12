<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

// Fetch all settings from the configurations table
$configs = [];
foreach ($pdo->query("SELECT * FROM configurations") as $row) {
    $configs[$row['key_name']] = $row['key_value'];
}
function getConfig($key, $default = '') {
    global $configs;
    return $configs[$key] ?? $default;
}

// Fetch dynamic content
$banners = $pdo->query('SELECT * FROM banners WHERE active=1 ORDER BY sort_order, id')->fetchAll();
$items = $pdo->query('SELECT i.*, (SELECT url FROM item_images img WHERE img.item_id=i.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image_url FROM items i WHERE i.active=1 ORDER BY i.name')->fetchAll();
$baseVariantsByItem = $pdo->query('SELECT * FROM base_variants')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
$addVariantsByItem = $pdo->query('SELECT * FROM additional_variants WHERE active=1')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
$testimonials = $pdo->query('SELECT * FROM testimonials WHERE is_active=1')->fetchAll();
$about_page = $pdo->query("SELECT * FROM pages WHERE slug = 'about-us' AND is_active = 1")->fetch();
$footer_sections = $pdo->query("SELECT * FROM footer_sections WHERE active = 1 ORDER BY sort_order")->fetchAll();
$payment_methods = $pdo->query("SELECT * FROM payment_methods WHERE active = 1")->fetchAll();
$contacts = $pdo->query("SELECT * FROM contacts")->fetchAll();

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

<!-- Navigation Bar -->
<div class="navbar navbar-default navbar-static-top" role="navigation">
  <div class="container">
    <div class="navbar-header">
      <button class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
        <span class="icon icon-bar"></span><span class="icon icon-bar"></span><span class="icon icon-bar"></span>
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
            <i class="fa fa-shopping-cart fa-lg"></i>
            <span id="cartBadge" class="cart-badge">0</span>
          </div>
        </li>
      </ul>
    </div>
  </div>
</div>

<!-- Homepage Banner -->
<section id="home" class="parallax-section">
    <div class="gradient-overlay"></div>
    <div class="container">
        <div class="row">
            <div class="col-md-offset-2 col-md-8 col-sm-12">
                <div class="flexslider">
                    <ul class="slides">
                        <?php foreach ($banners as $banner): ?>
                            <li>
                                <h1 class="wow fadeInUp" data-wow-delay="0.6s"><?php echo htmlspecialchars($banner['title']); ?></h1>
                                <p class="wow fadeInUp" data-wow-delay="1.0s"><?php echo htmlspecialchars($banner['subtitle']); ?></p>
                                <a href="#menu" class="wow fadeInUp btn btn-default hvr-bounce-to-top smoothScroll" data-wow-delay="1.3s">Browse Menu</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Menu & Ordering -->
<section id="menu" class="parallax-section">
  <div class="container">
    <div class="row">
      <div class="col-md-offset-2 col-md-8 col-sm-offset-1 col-sm-10 text-center">
        <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
          <h2>Menu & Ordering</h2>
          <h4>Tap an item to customize and add to your cart.</h4>
        </div>
      </div>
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
    </div>
  </div>
</section>

<!-- Testimonials -->
<?php if ($testimonials): ?>
<section id="testimonials" class="parallax-section">
  <div class="container">
    <div class="row">
      <div class="col-md-offset-2 col-md-8 col-sm-offset-1 col-sm-10 text-center">
        <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
          <h2>Testimonials</h2>
          <h4>What our customers say</h4>
        </div>
      </div>
      <div class="col-md-12">
        <div class="flexslider">
          <ul class="slides">
            <?php foreach ($testimonials as $t): ?>
              <li><blockquote><p><?php echo htmlspecialchars($t['quote']); ?></p><footer><?php echo htmlspecialchars($t['customer_name']); ?></footer></blockquote></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- About Us -->
<?php if ($about_page): ?>
<section id="about" class="parallax-section">
  <div class="container">
    <div class="row">
      <div class="col-md-offset-2 col-md-8 col-sm-offset-1 col-sm-10 text-center">
        <div class="wow fadeInUp section-title" data-wow-delay="0.3s">
          <h2><?php echo htmlspecialchars($about_page['title']); ?></h2>
        </div>
      </div>
      <div class="col-md-12">
        <div class="wow fadeInUp" data-wow-delay="0.5s">
          <?php echo nl2br(htmlspecialchars($about_page['content'])); ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Contact -->
<section id="contact" class="parallax-section">
    <div class="container">
        <div class="row">
            <div class="col-md-offset-2 col-md-8 col-sm-12 text-center">
                <h2 class="wow fadeInUp" data-wow-delay="0.4s">Contact Us</h2>
                <?php foreach ($contacts as $contact): ?>
                    <p class="wow fadeInUp" data-wow-delay="0.6s">
                        <strong><?php echo ucfirst($contact['type']); ?>:</strong> <?php echo htmlspecialchars($contact['value']); ?>
                    </p>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>


<!-- Footer -->
<footer>
  <div class="container">
    <div class="row">
      <?php foreach ($footer_sections as $section): ?>
          <div class="wow fadeInUp col-md-4 col-sm-4" data-wow-delay="1.3s">
              <h3><?php echo htmlspecialchars($section['title']); ?></h3>
              <p><?php echo nl2br(htmlspecialchars($section['content'])); ?></p>
          </div>
      <?php endforeach; ?>
    </div>
  </div>
</footer>

<!-- Modals and Cart -->
<?php include __DIR__ . '/_cart_modal.php'; ?>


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
  // Initialize FlexSlider for banners and testimonials
  $(window).load(function() {
    $('.flexslider').flexslider({
      animation: "slide",
      slideshow: true,
      controlNav: false,
    });
  });

  $('#cartButton').on('click', function(){ $('#cartSidebar').addClass('open'); });
  $('#closeCart').on('click', function(){ $('#cartSidebar').removeClass('open'); });

  $('#itemModal').on('show.bs.modal', function(e){
    var btn = $(e.relatedTarget);
    var data = btn.data('item');
    $('#modalItemName').text(data.name);
    $('#modalItemDesc').text(data.description || '');
    var baseSel = $('#modalBaseVariant');
    baseSel.empty();
    (data.base_variants[data.id] || []).forEach(function(v){
      baseSel.append($('<option>').val(v.id).text(v.label + (parseFloat(v.price_delta||0)>0? ' (+'+ formatCurrency(v.price_delta)+')':'')).attr('data-delta', v.price_delta));
    });
    var addWrap = $('#modalAddVariants');
    addWrap.empty();
    (data.additional_variants[data.id] || []).forEach(function(v){
      var cb = $('<div class="checkbox">').append($('<label>').append($('<input type="checkbox">').attr('value', v.id).attr('data-delta', v.price_delta)).append(' '+v.label + (parseFloat(v.price_delta||0)>0? ' (+'+formatCurrency(v.price_delta)+')':'')));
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
    var codAllowed = total < <?php echo (float)getConfig('cod_max_amount', 50000); ?>;
    $('#codOption').prop('disabled', !codAllowed);
    if (!codAllowed && $('#codOption').is(':checked')) {
      $('input[name=payment_method]').first().prop('checked', true);
    }

    // Payment method change logic
    function toggleProofUpload() {
        var selectedMethod = $('input[name=payment_method]:checked');
        var proofRequired = selectedMethod.data('proof-required') == 1;
        $('#proofUpload').toggle(proofRequired);
        $('#paymentProof').prop('required', proofRequired);
    }

    $('input[name=payment_method]').on('change', toggleProofUpload);
    toggleProofUpload(); // Initial check
  });
</script>
</body>
</html>
