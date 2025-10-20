<?php
// ---------- Simple file storage ----------
$DATA_DIR = __DIR__ . "/data";
$DATA_FILE = $DATA_DIR . "/blogs.json";
if (!is_dir($DATA_DIR)) { @mkdir($DATA_DIR, 0777, true); }
if (!file_exists($DATA_FILE)) { file_put_contents($DATA_FILE, json_encode([])); }
$posts = json_decode(file_get_contents($DATA_FILE), true) ?: [];

// Helpers
function h($s){ return htmlspecialchars($s ?? "", ENT_QUOTES, 'UTF-8'); }
function ago($ts){
  $diff = time()-$ts; if($diff<60) return $diff."s ago";
  if($diff<3600) return floor($diff/60)."m ago";
  if($diff<86400) return floor($diff/3600)."h ago";
  return date("M d, Y", $ts);
}
function findPost($posts,$id){
  foreach($posts as $p){ if($p['id']===$id) return $p; }
  return null;
}

// Routing: home or single post
$viewId = isset($_GET['post']) ? $_GET['post'] : null;
$currentPost = $viewId ? findPost($posts, $viewId) : null;

// Handle comment submit (no PHP redirect; we’ll JS-redirect below)
if (isset($_POST['comment_post_id'])) {
  $pid = $_POST['comment_post_id'];
  $name = trim($_POST['comment_name'] ?? "Anonymous");
  $text = trim($_POST['comment_text'] ?? "");
  if ($text !== "") {
    // reload latest file to avoid race conditions
    $latest = json_decode(file_get_contents($DATA_FILE), true) ?: [];
    foreach ($latest as &$p) {
      if ($p['id'] === $pid) {
        if (!isset($p['comments'])) $p['comments'] = [];
        $p['comments'][] = [
          "name" => $name,
          "text" => $text,
          "time" => time()
        ];
        break;
      }
    }
    file_put_contents($DATA_FILE, json_encode($latest, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    // JS redirect back to the same post
    echo "<script>location.href='index.php?post=".rawurlencode($pid)."#comments';</script>";
    exit;
  } else {
    echo "<script>alert('Please write a comment.');history.back();</script>";
    exit;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Blogger-Style Mini Platform</title>
<style>
  :root{
    --bg:#0f1221; --card:#151936; --ink:#e8e9ff; --muted:#a7abff;
    --accent:#6c7bff; --accent2:#42e3d9; --chip:#202551; --danger:#ff6b6b; --ok:#2ee59d;
    --shadow: 0 10px 24px rgba(0,0,0,.35), 0 6px 12px rgba(0,0,0,.22);
    --radius: 18px;
  }
  *{box-sizing:border-box}
  body{
    margin:0; font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    background: radial-gradient(1200px 600px at 10% -10%, #1c2150, transparent),
                radial-gradient(1000px 600px at 110% -10%, #1b2d2b, transparent),
                var(--bg);
    color: var(--ink);
  }
  a{ color: var(--accent2); text-decoration:none }
  a:hover{ text-decoration:underline }
  .container{ max-width:1100px; margin:0 auto; padding:24px }
  header{
    display:flex; flex-wrap:wrap; gap:16px; align-items:center; justify-content:space-between;
    padding:16px 0 8px 0;
  }
  .brand{
    display:flex; align-items:center; gap:12px; font-weight:800; letter-spacing:.3px; font-size:22px;
  }
  .brand .dot{ width:10px; height:10px; border-radius:50%; background:linear-gradient(135deg, var(--accent), var(--accent2)); box-shadow:0 0 16px var(--accent2);}
  .actions{ display:flex; gap:10px; flex-wrap:wrap }
  .btn{
    background:linear-gradient(135deg, var(--accent), var(--accent2));
    color:#0a0c1a; font-weight:700; padding:10px 14px; border-radius:12px; border:none; cursor:pointer;
    box-shadow: var(--shadow); transform: translateY(0); transition:.2s ease;
  }
  .btn:hover{ transform: translateY(-2px) scale(1.02) }
  .btn.secondary{
    background: var(--chip); color:var(--ink); box-shadow:none; border:1px solid #2a316a;
  }
  .pill{
    display:inline-flex; align-items:center; gap:8px; background:var(--chip); padding:6px 10px; border-radius:999px; border:1px solid #2a316a; color:var(--muted); font-size:12px; letter-spacing:.2px;
  }
  .grid{
    display:grid; gap:18px; grid-template-columns: 1.3fr .7fr;
  }
  @media (max-width: 900px){ .grid{ grid-template-columns: 1fr } }
  .card{
    background:linear-gradient(180deg, rgba(255,255,255,.02), rgba(255,255,255,.005)) , var(--card);
    border:1px solid #232962; border-radius: var(--radius); box-shadow: var(--shadow);
  }
  .shell{ padding:18px }
  .searchbar{
    display:flex; gap:10px; background:#0f1434; border:1px solid #2a316a; padding:10px; border-radius:12px;
  }
  .searchbar input{
    flex:1; padding:10px 12px; border-radius:10px; border:1px solid #2a316a; background:#0c1130; color:var(--ink);
    outline:none;
  }
  .chips{ display:flex; flex-wrap:wrap; gap:8px; margin-top:10px }
  .post-list{ display:grid; grid-template-columns: repeat(2, 1fr); gap:16px; margin-top:16px }
  @media (max-width: 750px){ .post-list{ grid-template-columns: 1fr } }
  .post{
    display:flex; flex-direction:column; gap:10px; padding:16px; border-radius:16px; background:#0e1335; border:1px solid #242b64;
  }
  .post h3{ margin:0; font-size:20px; line-height:1.25 }
  .meta{ color:var(--muted); font-size:12px; display:flex; gap:12px; flex-wrap:wrap }
  .excerpt{ color:#dfe1ff; opacity:.9; line-height:1.5 }
  .card .title{ font-weight:800; font-size:18px }
  .sidebar .section + .section{ margin-top:16px }
  .category{
    display:inline-block; padding:6px 10px; background:#10174a; border:1px solid #28306b; border-radius:999px; color:#c9ccff; font-size:12px; letter-spacing:.2px
  }
  .toolbar{ display:flex; gap:8px; flex-wrap:wrap }
  .smallbtn{
    background:#141a44; border:1px solid #2a316a; color:var(--ink); padding:6px 10px; border-radius:10px; cursor:pointer; font-size:12px;
  }
  .row-actions{ display:flex; gap:8px; flex-wrap:wrap; margin-top:6px }
  .row-actions a, .row-actions button{
    background:#1a2052; border:1px solid #2a316a; padding:6px 10px; border-radius:10px; color:#cfd2ff; font-size:12px; text-decoration:none; cursor:pointer;
  }
  .row-actions .danger{ border-color:#5a2030; background:#33131d; color:#ffb3b3 }
  /* Single Post */
  .single h1{ margin:0 0 10px 0; font-size:32px }
  .content{ line-height:1.8; color:#e9eaff; }
  .content h2,.content h3{ margin:16px 0 8px }
  .content img, .content video{ max-width:100%; border-radius:12px; border:1px solid #2a316a }
  .content a{ color:#75f2ea }
  .comments .item{ background:#0c1130; border:1px solid #232962; border-radius:12px; padding:12px }
  .muted{ color:var(--muted) }
  .hr{ height:1px; background:linear-gradient(90deg, transparent, #2a316a, transparent); margin:16px 0 }
  footer{ margin:28px 0 10px; text-align:center; color:#98a0ff66; font-size:12px }
</style>
</head>
<body>
  <div class="container">
    <header>
      <div class="brand"><span class="dot"></span> Mini Blogger <span class="pill">Blogger.com Inspired</span></div>
      <div class="actions">
        <a class="btn" href="add_blog.php">+ New Post</a>
        <a class="btn secondary" href="index.php">Home</a>
      </div>
    </header>

    <?php if($currentPost): ?>
      <!-- ========== SINGLE POST VIEW ========== -->
      <div class="grid">
        <div class="card shell single">
          <div class="pill"><?=h($currentPost['category'])?></div>
          <h1><?=h($currentPost['title'])?></h1>
          <div class="meta">
            <span>By <strong><?=h($currentPost['author'])?></strong></span>
            <span>•</span>
            <span class="muted"><?=ago($currentPost['created_at'])?></span>
          </div>
          <div class="hr"></div>
          <div class="content"><?= $currentPost['content_html'] ?></div>

          <div class="hr"></div>
          <h3>Related posts</h3>
          <div class="post-list">
            <?php
              $count=0;
              foreach($posts as $p){
                if ($p['id']!==$currentPost['id'] && $p['category']===$currentPost['category']){
                  echo '<div class="post">';
                  echo '<a class="title" href="index.php?post='.h($p['id']).'">'.h($p['title']).'</a>';
                  echo '<div class="meta"><span>'.h($p['author']).'</span><span>•</span><span>'.ago($p['created_at']).'</span></div>';
                  echo '<div class="excerpt">'.h($p['excerpt']).'</div>';
                  echo '</div>';
                  $count++;
                  if ($count>=3) break;
                }
              }
              if ($count===0){ echo '<div class="muted">No related posts yet.</div>'; }
            ?>
          </div>

          <div class="hr"></div>
          <h3 id="comments">Comments</h3>
          <div class="comments" style="display:flex; flex-direction:column; gap:10px">
            <?php if(!empty($currentPost['comments'])): foreach(array_reverse($currentPost['comments']) as $c): ?>
              <div class="item">
                <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap">
                  <strong><?=h($c['name'])?></strong>
                  <span class="muted" style="font-size:12px"><?=ago($c['time'])?></span>
                </div>
                <div style="margin-top:6px"><?=nl2br(h($c['text']))?></div>
              </div>
            <?php endforeach; else: ?>
              <div class="muted">Be the first to comment.</div>
            <?php endif; ?>
          </div>

          <form method="post" style="margin-top:12px; display:grid; gap:10px">
            <input type="hidden" name="comment_post_id" value="<?=h($currentPost['id'])?>">
            <input name="comment_name" placeholder="Your name (optional)" style="padding:10px; border-radius:10px; border:1px solid #2a316a; background:#0c1130; color:var(--ink)">
            <textarea required name="comment_text" rows="3" placeholder="Write a comment..." style="padding:10px; border-radius:10px; border:1px solid #2a316a; background:#0c1130; color:var(--ink)"></textarea>
            <button class="btn" type="submit">Post Comment</button>
          </form>
        </div>

        <aside class="sidebar">
          <div class="card shell section">
            <div class="title">Post Info</div>
            <div class="hr"></div>
            <div class="muted">Published: <?=date("M d, Y H:i", $currentPost['created_at'])?></div>
            <div class="muted">Category: <?=h($currentPost['category'])?></div>
            <div class="muted">Author: <?=h($currentPost['author'])?></div>
            <div class="hr"></div>
            <div class="row-actions">
              <a href="add_blog.php?action=edit&id=<?=h($currentPost['id'])?>">✏️ Edit</a>
              <a class="danger" href="add_blog.php?action=delete&id=<?=h($currentPost['id'])?>" onclick="return confirm('Delete this post?');">🗑️ Delete</a>
            </div>
          </div>
          <div class="card shell section">
            <div class="title">Create</div>
            <div class="hr"></div>
            <a class="btn" href="add_blog.php">+ New Post</a>
          </div>
        </aside>
      </div>

    <?php else: ?>
      <!-- ========== HOMEPAGE ========== -->
      <div class="grid">
        <div class="card shell">
          <div class="searchbar">
            <input id="searchInput" placeholder="Search by title, author, or category..." oninput="filterPosts()" />
            <span class="pill">Latest</span>
          </div>
          <div class="chips">
            <button class="smallbtn" onclick="setCategory('All')">All</button>
            <button class="smallbtn" onclick="setCategory('Technology')">Technology</button>
            <button class="smallbtn" onclick="setCategory('Lifestyle')">Lifestyle</button>
            <button class="smallbtn" onclick="setCategory('Business')">Business</button>
            <button class="smallbtn" onclick="setCategory('Travel')">Travel</button>
          </div>

          <div class="post-list" id="postList">
            <?php
              // Sort by newest
              usort($posts, fn($a,$b)=> ($b['created_at']??0) <=> ($a['created_at']??0));
              foreach($posts as $p):
            ?>
              <div class="post" data-title="<?=h(mb_strtolower($p['title']))?>" data-author="<?=h(mb_strtolower($p['author']))?>" data-cat="<?=h(mb_strtolower($p['category']))?>">
                <a class="title" href="index.php?post=<?=h($p['id'])?>"><?=h($p['title'])?></a>
                <div class="meta">
                  <span class="category"><?=h($p['category'])?></span>
                  <span>•</span>
                  <span><?=h($p['author'])?></span>
                  <span>•</span>
                  <span class="muted"><?=ago($p['created_at'])?></span>
                </div>
                <div class="excerpt"><?=h($p['excerpt'])?></div>
                <div class="row-actions">
                  <a href="add_blog.php?action=edit&id=<?=h($p['id'])?>">✏️ Edit</a>
                  <a class="danger" href="add_blog.php?action=delete&id=<?=h($p['id'])?>" onclick="return confirm('Delete this post?');">🗑️ Delete</a>
                </div>
              </div>
            <?php endforeach; if (count($posts)===0): ?>
              <div class="muted">No posts yet. Click “New Post” to create your first blog!</div>
            <?php endif; ?>
          </div>
        </div>

        <aside class="sidebar">
          <div class="card shell section">
            <div class="title">Categories</div>
            <div class="hr"></div>
            <div style="display:flex; gap:8px; flex-wrap:wrap">
              <a class="category" href="#" onclick="setCategory('All');return false;">All</a>
              <a class="category" href="#" onclick="setCategory('Technology');return false;">Technology</a>
              <a class="category" href="#" onclick="setCategory('Lifestyle');return false;">Lifestyle</a>
              <a class="category" href="#" onclick="setCategory('Business');return false;">Business</a>
              <a class="category" href="#" onclick="setCategory('Travel');return false;">Travel</a>
            </div>
          </div>
          <div class="card shell section">
            <div class="title">Write</div>
            <div class="hr"></div>
            <a class="btn" href="add_blog.php">+ New Post</a>
          </div>
        </aside>
      </div>
    <?php endif; ?>

    <footer>Made with 💙 — internal CSS & JS, JS redirects only.</footer>
  </div>

<script>
  // ======= Homepage search & category filter =======
  let activeCategory = 'all';
  function setCategory(cat){
    activeCategory = (cat||'all').toLowerCase();
    document.getElementById('searchInput').value = '';
    filterPosts();
  }
  function filterPosts(){
    const q = (document.getElementById('searchInput').value || '').toLowerCase();
    const list = document.querySelectorAll('#postList .post');
    list.forEach(card=>{
      const title = card.dataset.title, author = card.dataset.author, cat = card.dataset.cat;
      const matchQ = !q || title.includes(q) || author.includes(q) || cat.includes(q);
      const matchCat = (activeCategory==='all') || (cat===activeCategory.toLowerCase());
      card.style.display = (matchQ && matchCat) ? '' : 'none';
    });
  }
</script>
</body>
</html>
