<?php
// Open on each TV:  tv.php?floor=1   tv.php?floor=2   tv.php?floor=3   (floor=0 or none = all floors)
require __DIR__ . '/config.php';
$floor = (int)($_GET['floor'] ?? 0);
if ($floor < 0 || $floor > TOTAL_FLOORS) $floor = 0;
$title = $floor ? "Floor $floor" : "All Floors";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>TV - <?= h($title) ?></title>
<style>
  html,body{margin:0;height:100%;background:#0b1020;color:#fff;font-family:Arial,Helvetica,sans-serif;overflow:hidden}
  .top{display:flex;justify-content:space-between;align-items:center;padding:20px 40px;background:#141b34}
  .top h1{margin:0;font-size:40px}
  .clock{font-size:36px;color:#a5b4fc}
  .grid{padding:24px 40px;display:flex;flex-wrap:wrap}
  .tile{width:23%;margin:1%;background:#1c2547;border-radius:18px;overflow:hidden;box-sizing:border-box}
  .tile .ph{width:100%;padding-top:100%;background-size:cover;background-position:center;background-color:#222}
  .tile .info{padding:12px 16px}
  .tile .nm{font-size:26px;font-weight:bold;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .tile .mt{font-size:20px;color:#a5b4fc;margin-top:4px}
  .empty{width:100%;text-align:center;font-size:36px;color:#64748b;margin-top:120px}
  /* new-entry popup */
  #pop{display:none;position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(5,8,20,.96);z-index:10;text-align:center}
  #pop .box{position:absolute;left:50%;top:50%;width:900px;margin-left:-450px;height:700px;margin-top:-350px}
  #pop .big{width:420px;height:420px;border-radius:50%;margin:0 auto;background-size:cover;background-position:center;border:10px solid #6366f1}
  #pop .wl{font-size:34px;color:#a5b4fc;margin-top:24px}
  #pop .pn{font-size:76px;font-weight:bold;margin-top:6px}
  #pop .pf{font-size:36px;color:#cbd5e1;margin-top:10px}
</style>
</head>
<body>
<div class="top">
  <h1>🏠 <?= h($title) ?> — Visitors</h1>
  <div class="clock" id="clock"></div>
</div>
<div class="grid" id="grid"><div class="empty">Waiting for visitors…</div></div>

<div id="pop"><div class="box">
  <div class="big" id="pPhoto"></div>
  <div class="wl">Visitor arrived</div>
  <div class="pn" id="pName"></div>
  <div class="pf" id="pInfo"></div>
</div></div>

<script>
// Written in plain ES5 so it also works on older webOS TV browsers.
var FLOOR = <?= (int)$floor ?>;
var lastId = null, queue = [], busy = false, recentEntries = [];

function get(url, cb){
  var x = new XMLHttpRequest();
  x.open('GET', url, true);
  x.onreadystatechange = function(){
    if (x.readyState === 4 && x.status === 200){
      try { cb(JSON.parse(x.responseText)); } catch(e){}
    }
  };
  x.send();
}
function el(tag, cls, text){
  var e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.appendChild(document.createTextNode(text));
  return e;
}
function render(entries){
  var g = document.getElementById('grid');
  g.innerHTML = '';
  if (!entries.length){ g.appendChild(el('div','empty','Waiting for visitors…')); return; }
  for (var i = 0; i < entries.length; i++){
    var d = entries[i];
    var t = el('div','tile');
    var ph = el('div','ph');
    ph.style.backgroundImage = "url('" + d.photo + "')";
    var info = el('div','info');
    info.appendChild(el('div','nm', d.name));
    info.appendChild(el('div','mt', 'Floor ' + d.floor + ' • ' + d.time + ' • ' + d.date));
    t.appendChild(ph); t.appendChild(info);
    g.appendChild(t);
  }
}
function showNext(){
  if (busy || !queue.length) return;
  busy = true;
  var d = queue.shift();
  document.getElementById('pPhoto').style.backgroundImage = "url('" + d.photo + "')";
  document.getElementById('pName').textContent = d.name;
  document.getElementById('pInfo').textContent = 'Visiting Floor ' + d.floor + '  •  ' + d.time + (d.purpose ? '  •  ' + d.purpose : '');
  document.getElementById('pop').style.display = 'block';
  setTimeout(function(){
    document.getElementById('pop').style.display = 'none';
    busy = false;
    setTimeout(showNext, 400);
  }, 9000);
}
function poll(){
  var initial = lastId === null;
  var url = 'api.php?floor=' + FLOOR + '&limit=' + (initial ? 8 : 30) + '&_=' + new Date().getTime();
  if (!initial) url += '&after=' + lastId;
  get(url, function(d){
    if (initial){
      recentEntries = d.entries;
      lastId = d.latest_id;
      render(recentEntries);
      return;
    }
    if (!d.entries.length) return;
    for (var i = 0; i < d.entries.length; i++){
      queue.push(d.entries[i]);
      recentEntries.unshift(d.entries[i]);
    }
    while (recentEntries.length > 8) recentEntries.pop();
    lastId = d.latest_id;
    render(recentEntries);
    showNext();
  });
}
function tick(){
  var n = new Date(), h = n.getHours(), m = n.getMinutes(), ap = h >= 12 ? 'PM' : 'AM';
  h = h % 12; if (h === 0) h = 12;
  document.getElementById('clock').textContent = h + ':' + (m < 10 ? '0' : '') + m + ' ' + ap;
}
tick(); setInterval(tick, 20000);
poll(); setInterval(poll, 4000);
// refresh page once an hour to keep the TV browser healthy
setTimeout(function(){ location.reload(); }, 3600000);
</script>
</body>
</html>
