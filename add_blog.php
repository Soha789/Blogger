<?php
// ---------- Simple file storage ----------
$DATA_DIR = __DIR__ . "/data";
$DATA_FILE = $DATA_DIR . "/blogs.json";
if (!is_dir($DATA_DIR)) { @mkdir($DATA_DIR, 0777, true); }
if (!file_exists($DATA_FILE)) { file_put_contents($DATA_FILE, json_encode([])); }
$posts = json_decode(file_get_contents($DATA_FILE), true) ?: [];

function h($s){ return htmlspecialchars($s ?? "", ENT_QUOTES, 'UTF-8'); }
function uid(){ return bin2hex(random_bytes(6)); }
$CATEGORIES = ["Technology","Lifestyle","Business","Travel"];

$action = $_GET['action'] ?? 'create';
$id = $_GET['id'] ?? null;

// ---------- Delete ----------
if ($action==='delete' && $id){
  $new = [];
  foreach($posts as $p){ if($p['id']!==$id) $new[]=$p; }
  file_put_contents($DATA_FILE, json_encode($new, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
  // JS redirect to home
  echo "<script>alert('Post deleted'); location.href='index.php';</script>";
  exit;
}

// ---------- Save (create/update) ----------
if (isset($_POST['save_post'])) {
  $title = trim($_POST['title'] ?? "");
  $author = trim($_POST['author'] ?? "");
  $category = $_POST['category'] ?? $CATEGORIES[0];
  $content_html = $_POST['content_html'] ?? "";
  $excerpt = trim($_POST['excerpt'] ?? "");

  if ($title==="" || $author==="" || $content_html==="") {
    echo "<script>alert('Title, Author, and Content are required.'); history.back();</script>";
    exit;
  }
  if($excerpt===""){
    $plain = trim(strip_tags($content_html));
    $excerpt = mb_substr($plain, 0, 140) . (mb_strlen($plain)>140 ? '…' : '');
  }

  // Reload latest to reduce conflicts
  $latest = json_decode(file_get_contents($DATA_FILE), true) ?: [];

  if ($_POST['mode']==='edit' && !empty($_POST['id'])){
    $pid = $_POST['id'];
    foreach($latest as &$p){
      if ($p['id']===$pid){
        $p['title']=$title;
        $p['author']=$author;
        $p['category']=$category;
        $p['content_html']=$content_html;
        $p['excerpt']=$excerpt;
        $p['updated_at']=time();
        break;
      }
    }
    file_put_contents($DATA_FILE, json_encode($latest, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    echo "<script>alert('Post updated'); location.href='index.php?post=".rawurlencode($pid)."';</script>";
    exit;
  } else {
    $pid = uid();
    $latest[] = [
      "id"=>$pid,
      "title"=>$title,
      "author"=>$author,
      "category"=>$category,
      "content_html"=>$content_html,
      "excerpt"=>$excerpt,
      "created_at"=>time(),
      "updated_at"=>time(),
      "comments"=>[]
    ];
    file_put_contents($DATA_FILE, json_encode($latest, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
    echo "<script>alert('Post created'); location.href='index.php?post=".rawurlencode($pid)."';</script>";
    exit;
  }
}

// ---------- Load post for edit ----------
$editing = null;
if ($action==='edit' && $id){
  foreach($posts as $p){ if($p['id']===$id){ $editing=$p; break; } }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= $editing ? 'Edit Post' : 'New Post' ?> — Mini Blogger</title>
<style>
  :root{
    --bg:#0f1221; --card:#151936; --ink:#e8e9ff; --muted:#a7abff;
    --accent:#6c7bff; --accent2:#42e3d9; --chip:#202551; --danger:#ff6b6b;
    --shadow: 0 10px 24px rgba(0,0,0,.35), 0 6px 12px rgba(0,0,0,.22);
    --radius: 18px;
  }
  *{ box-sizing:border-box }
  body{
    margin:0; font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    background: radial-gradient(1200px 600px at 10% -10%, #1c2150, transparent),
                radial-gradient(1000px 600px at 110% -10%, #1b2d2b, transparent),
                var(--bg);
    color: var(--ink);
  }
  a{ color: var(--accent2); text-decoration:none }
  a:hover{ text-decoration:underline }
  .container{ max-width:1000px; margin:0 auto; padding:24px }
  header{ display:flex; align-items:center; justify-content:space-between; padding:12px 0 8px }
  .brand{ display:flex; align-items:center; gap:12px; font-weight:800; font-size:22px }
  .dot{ width:10px; height:10px; border-radius:50%; background:linear-gradient(135deg, var(--accent), var(--accent2)); box-shadow:0 0 16px var(--accent2);}
  .btn{
    background:linear-gradient(135deg, var(--accent), var(--accent2));
    color:#0a0c1a; font-weight:700; padding:10px 14px; border-radius:12px; border:none; cursor:pointer;
    box-shadow: var(--shadow);
  }
  .btn.secondary{ background:#202551; color:var(--ink); border:1px solid #2a316a; box-shadow:none }
  .card{ background:linear-gradient(180deg, rgba(255,255,255,.02), rgba(255,255,255,.005)) , var(--card);
         border:1px solid #232962; border-radius: var(--radius); box-shadow: var(--shadow); }
  .shell{ padding:18px }
  .grid{ display:grid; grid-template-columns: 1fr; gap:16px }
  .field{ display:grid; gap:8px }
  .field label{ color:#cfd2ff; font-size:14px }
  .field input,.field select,.field textarea{
    padding:10px 12px; border-radius:12px; border:1px solid #2a316a; background:#0c1130; color:var(--ink); outline:none;
  }
  .toolbar{ display:flex; gap:8px; flex-wrap:wrap; background:#0d1340; border:1px solid #2a316a; padding:8px; border-radius:12px }
  .tbtn{ background:#141a44; border:1px solid #2a316a; color:#e8e9ff; padding:6px 10px; border-radius:10px; cursor:pointer; font-size:12px }
  #editor{
    min-height:260px; padding:14px; border-radius:12px; border:1px solid #2a316a; background:#0c1130; line-height:1.7;
  }
  .actions{ display:flex; gap:10px; flex-wrap:wrap }
  .muted{ color:var(--muted) }
</style>
</head>
<body>
  <div class="container">
    <header>
      <div class="brand"><span class="dot"></span> <?= $editing ? 'Edit Post' : 'Create New Post' ?></div>
      <div class="actions">
        <a href="index.php" class="btn secondary">← Back to Home</a>
      </div>
    </header>

    <div class="card shell">
      <form method="post" onsubmit="return beforeSubmit()" class="grid">
        <input type="hidden" name="save_post" value="1" />
        <input type="hidden" name="mode" value="<?= $editing ? 'edit' : 'create' ?>" />
        <?php if($editing): ?><input type="hidden" name="id" value="<?=h($editing['id'])?>"><?php endif; ?>
        <input type="hidden" id="content_html" name="content_html" />

        <div class="field">
          <label>Title *</label>
          <input required name="title" value="<?=h($editing['title'] ?? '')?>" placeholder="Enter blog title">
        </div>

        <div class="field">
          <label>Author *</label>
          <input required name="author" value="<?=h($editing['author'] ?? '')?>" placeholder="Your name">
        </div>

        <div class="field">
          <label>Category</label>
          <select name="category">
            <?php foreach($CATEGORIES as $c): $sel = (($editing['category'] ?? '')===$c)?'selected':''; ?>
              <option <?=$sel?>><?=h($c)?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label>Excerpt (optional — auto if empty)</label>
          <input name="excerpt" value="<?=h($editing['excerpt'] ?? '')?>" placeholder="Short summary shown on cards">
        </div>

        <div class="field">
          <label>Content *</label>
          <div class="toolbar">
            <button type="button" class="tbtn" onclick="cmd('bold')"><b>B</b></button>
            <button type="button" class="tbtn" onclick="cmd('italic')"><i>I</i></button>
            <button type="button" class="tbtn" onclick="cmd('underline')"><u>U</u></button>
            <button type="button" class="tbtn" onclick="cmdBlock('h2')">H2</button>
            <button type="button" class="tbtn" onclick="cmdBlock('h3')">H3</button>
            <button type="button" class="tbtn" onclick="cmd('insertUnorderedList')">• List</button>
            <button type="button" class="tbtn" onclick="insertLink()">Link</button>
            <button type="button" class="tbtn" onclick="insertDivider()">Divider</button>
          </div>
          <div id="editor" contenteditable="true"><?= $editing ? $editing['content_html'] : '<p>Start writing your amazing post…</p>' ?></div>
          <div class="muted">Tip: Paste images as URLs using the Link button (for a quick start). You can also type HTML in code view if you like (Ctrl+Shift+I in many browsers opens inspector for quick tweaks).</div>
        </div>

        <div class="actions">
          <button class="btn" type="submit"><?= $editing ? 'Save Changes' : 'Publish Post' ?></button>
          <?php if($editing): ?>
            <a class="btn secondary" href="index.php?post=<?=h($editing['id'])?>">Preview</a>
            <a class="btn" style="background:linear-gradient(135deg, var(--danger), #ff9a9a); color:white"
               href="add_blog.php?action=delete&id=<?=h($editing['id'])?>" onclick="return confirm('Delete this post?');">Delete</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

<script>
  // Simple Rich Text Editor using document.execCommand (works widely)
  function cmd(action){ document.execCommand(action, false, null); }
  function cmdBlock(tag){
    document.execCommand('formatBlock', false, tag);
  }
  function insertLink(){
    const url = prompt('Enter URL (https://...)');
    if(!url) return;
    document.execCommand('createLink', false, url);
  }
  function insertDivider(){
    const div = document.createElement('hr');
    div.style.border = '0'; div.style.height='1px'; div.style.background='linear-gradient(90deg, transparent, #2a316a, transparent)';
    const sel = getSelection();
    if(!sel.rangeCount) return;
    const range = sel.getRangeAt(0);
    range.collapse(false);
    range.insertNode(div);
  }
  function beforeSubmit(){
    // Move editor HTML into hidden field
    document.getElementById('content_html').value = document.getElementById('editor').innerHTML.trim();
    if(!document.getElementById('content_html').value){
      alert('Please write some content.');
      return false;
    }
    return true;
  }
</script>
</body>
</html>
