;(function(){
  var key = 'restaurant_cart_v1';
  function load(){
    try { return JSON.parse(localStorage.getItem(key)||'[]'); } catch(e){ return [] }
  }
  function save(items){ localStorage.setItem(key, JSON.stringify(items)); }
  function uniqueKey(item){
    var base = item.base_variant? item.base_variant.id : '0';
    var add = (item.additional_variants||[]).map(function(v){return v.id}).sort().join('-');
    return item.id+':'+base+':'+add;
  }
  function recalc(){
    var items = load();
    var total = 0;
    items.forEach(function(it){
      var delta = 0;
      if (it.base_variant) delta += parseFloat(it.base_variant.delta||0);
      (it.additional_variants||[]).forEach(function(v){ delta += parseFloat(v.delta||0); });
      total += (parseFloat(it.base_price)+delta) * it.quantity;
    });
    return {items: items, total: total};
  }
  function render(){
    var r = recalc();
    var items = r.items;
    var total = r.total;
    var badge = document.getElementById('cartBadge');
    if (badge) badge.textContent = items.length;
    var counts = {};
    items.forEach(function(it){ counts[it.id] = (counts[it.id]||0) + it.quantity; });
    Object.keys(counts).forEach(function(id){ var el = document.getElementById('inCart-'+id); if (el) el.textContent = 'In Cart: '+counts[id]; });
    var list = document.getElementById('cartItems');
    if (!list) return;
    list.innerHTML='';
    items.forEach(function(it, idx){
      var delta = 0;
      if (it.base_variant) delta += parseFloat(it.base_variant.delta||0);
      (it.additional_variants||[]).forEach(function(v){ delta += parseFloat(v.delta||0); });
      var unit = parseFloat(it.base_price)+delta;
      var line = unit * it.quantity;
      var wrap = document.createElement('div');
      wrap.className = 'cart-item';
      var left = document.createElement('div');
      left.innerHTML = '<strong>'+it.name+'</strong><br>'+(it.base_variant? it.base_variant.label : '')+' '+(it.additional_variants&&it.additional_variants.length? it.additional_variants.map(function(v){return v.label}).join(', ') : '');
      var right = document.createElement('div');
      var qtyInput = document.createElement('input');
      qtyInput.type='number'; qtyInput.min='1'; qtyInput.value=it.quantity; qtyInput.style.width='60px'; qtyInput.onchange=function(){ updateQuantity(idx, parseInt(qtyInput.value||'1')); };
      var rm = document.createElement('button'); rm.className='btn btn-xs btn-danger'; rm.textContent='Remove'; rm.onclick=function(){ remove(idx); };
      right.innerHTML = 'Rp '+Math.round(line).toLocaleString('id-ID');
      right.appendChild(document.createElement('br'));
      right.appendChild(qtyInput);
      right.appendChild(document.createTextNode(' '));
      right.appendChild(rm);
      wrap.appendChild(left);
      wrap.appendChild(right);
      list.appendChild(wrap);
    });
    var totalEl = document.getElementById('cartTotal');
    if (totalEl) totalEl.textContent = 'Total: Rp '+Math.round(total).toLocaleString('id-ID');
  }
  function add(item){
    var items = load();
    var keyu = uniqueKey(item);
    var found = items.findIndex(function(it){ return uniqueKey(it)===keyu; });
    if (found>=0) { items[found].quantity += item.quantity; }
    else { items.push(item); }
    save(items);
    render();
  }
  function updateQuantity(idx, qty){
    var items = load();
    if (items[idx]) { items[idx].quantity = Math.max(1, qty||1); save(items); render(); }
  }
  function remove(idx){
    var items = load();
    items.splice(idx,1); save(items); render();
  }
  function clear(){ save([]); render(); }
  function get(){ return load(); }
  function total(){ return recalc().total; }
  window.Cart = { add: add, get: get, total: total, render: render, clear: clear };
  document.addEventListener('DOMContentLoaded', render);
})();
