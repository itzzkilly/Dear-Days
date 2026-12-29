<?php
declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

// Resolve the requested page and current session user before routing.
$page = (string) ($_GET['page'] ?? 'dashboard');
$user = current_user();

// Seed demo accounts only for local development.
$seedCount = db()->query('SELECT COUNT(*) AS c FROM users')->fetch_assoc()['c'];
if (APP_ENV !== 'production' && (int) $seedCount === 0) {
    $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
    $demoHash = password_hash('deardays123', PASSWORD_DEFAULT);
    db()->execute_query('INSERT INTO users (full_name,username,email,password_hash,role) VALUES (?,?,?,?,?)',
        ['Dear Days Admin','admin','admin@deardays.local',$adminHash,'admin']);
    db()->execute_query('INSERT INTO users (full_name,username,email,password_hash,role) VALUES (?,?,?,?,?)',
        ['Jamie Rivera','jamie','jamie@deardays.local',$demoHash,'user']);
    $demoId = db()->query("SELECT id FROM users WHERE username='jamie'")->fetch_assoc()['id'];
    db()->execute_query('INSERT INTO user_preferences (user_id) VALUES (?)', [$demoId]);
    db()->execute_query('INSERT INTO user_profiles (user_id,bio) VALUES (?,?)', [$demoId,'Collecting little moments, one day at a time.']);
    db()->execute_query("INSERT INTO journal_entries (user_id,entry_date,title,content,mood,tags,theme) VALUES (?,CURDATE(),'A soft little beginning','Today I made a little space for my thoughts. I am learning to slow down and notice the small joys.','happy','beginning, gratitude','sunny-meadow')", [$demoId]);
    db()->execute_query("INSERT INTO tasks (user_id,title,description,due_date,priority,category) VALUES (?,'Plan a slow Sunday','Make tea, open the windows, and pick a cozy playlist.',CURDATE(),'medium','Personal')", [$demoId]);
    db()->execute_query("INSERT INTO events (user_id,title,description,event_date,start_time,end_time,location,category,color) VALUES (?,'Coffee with Mia','A quiet catch-up at our favorite cafe.',CURDATE(),'10:30:00','11:30:00','The Garden Cafe','Social','#7d9b53')", [$demoId]);
}

if ($page === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    redirect('login');
}

// Authentication and POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if ($page === 'login') {
        $identity = trim((string) ($_POST['identity'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $found = db()->execute_query('SELECT * FROM users WHERE username=? OR email=? LIMIT 1', [$identity,$identity])->fetch_assoc();
        if (!$found || !password_verify($password, $found['password_hash'])) {
            flash('error','The username/email or password is incorrect.');
        } elseif (!(bool) $found['is_active']) {
            flash('error','This account is currently inactive.');
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $found['id'];
            flash('success','Welcome back, '.$found['full_name'].'!');
            redirect($found['role'] === 'admin' ? 'admin' : 'dashboard');
        }
    }

    if ($page === 'register') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if ($fullName === '' || text_length($fullName) > 120) flash('error','Please enter a full name of up to 120 characters.');
        elseif (!preg_match('/^[a-zA-Z0-9_]{3,60}$/',$username)) flash('error','Username must be 3–60 letters, numbers, or underscores.');
        elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) flash('error','Please enter a valid email address.');
        elseif (strlen($password)<8) flash('error','Password must contain at least 8 characters.');
        elseif (!hash_equals($password,$confirm)) flash('error','Passwords do not match.');
        else {
            $exists = db()->execute_query('SELECT id FROM users WHERE username=? OR email=?',[$username,$email])->fetch_assoc();
            if ($exists) flash('error','That username or email is already in use.');
            else {
                db()->execute_query('INSERT INTO users (full_name,username,email,password_hash) VALUES (?,?,?,?)',
                    [$fullName,$username,$email,password_hash($password,PASSWORD_DEFAULT)]);
                $newId = db()->insert_id;
                db()->execute_query('INSERT INTO user_preferences (user_id) VALUES (?)',[$newId]);
                db()->execute_query('INSERT INTO user_profiles (user_id) VALUES (?)',[$newId]);
                session_regenerate_id(true); $_SESSION['user_id']=$newId;
                flash('success','Your little space is ready!');
                redirect('dashboard');
            }
        }
    }

    if ($page === 'forgot') {
        $identity=trim((string) ($_POST['identity'] ?? ''));
        $found=db()->execute_query('SELECT id FROM users WHERE username=? OR email=?',[$identity,$identity])->fetch_assoc();
        db()->execute_query('INSERT INTO password_reset_requests (user_id,username_or_email) VALUES (?,?)',[$found['id'] ?? null,$identity]);
        flash('success','Your assistance request was submitted. An administrator will process it manually.');
    }

    if (in_array($page,['mood','journal','journal-edit','tasks','calendar','profile','customization','admin-reset'],true)) {
        $actingUser=require_user();
        if ($page==='mood') {
            $allowedMoods=['happy','calm','sad','tired','inspired'];
            $mood=(string)($_POST['mood'] ?? '');
            if (!in_array($mood,$allowedMoods,true)) {
                flash('error','Please choose a valid mood.');
                redirect('dashboard');
            }
            db()->execute_query('INSERT INTO mood_entries (user_id,mood_date,mood) VALUES (?,?,?) ON DUPLICATE KEY UPDATE mood=VALUES(mood)',
                [$actingUser['id'],date('Y-m-d'),$mood]); redirect('dashboard');
        }
        if ($page==='journal' && ($_POST['action'] ?? '')==='save') {
            $entryDate=(string)($_POST['entry_date'] ?? '');
            $title=trim((string)($_POST['title'] ?? ''));
            $allowedThemes=['sunny-meadow','pastel-dreams','vintage-diary','pink-blossom','blue-skies','matcha-moments','lavender-fields','midnight-thoughts','minimalist-notes'];
            $theme=(string)($_POST['theme'] ?? 'sunny-meadow');
            $mood=(string)($_POST['mood'] ?? '');
            $allowedMoods=['','happy','calm','sad','tired','inspired','grateful'];
            if (!in_array($mood,$allowedMoods,true)) $mood='';
            if (!valid_date($entryDate) || $title==='' || text_length($title)>180) {
                flash('error','Please add a valid date and journal title.');
                redirect('journal');
            }
            if (!in_array($theme,$allowedThemes,true)) $theme='sunny-meadow';
            $font=(string)($_POST['font_family'] ?? 'Nunito');
            $fontSize=(int)($_POST['font_size'] ?? 16);
            $background=(string)($_POST['background'] ?? '#fff8c9');
            $textColor=(string)($_POST['text_color'] ?? '#4b4358');
            if (!in_array($font,['Nunito','Caveat','Quicksand'],true)) $font='Nunito';
            $fontSize=max(12,min(24,$fontSize));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/',$background)) $background='#fff8c9';
            if (!preg_match('/^#[0-9a-fA-F]{6}$/',$textColor)) $textColor='#4b4358';
            db()->execute_query('INSERT INTO journal_entries (user_id,entry_date,title,content,mood,tags,theme,background,font_family,font_size,text_color) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$actingUser['id'],$entryDate,$title,(string)($_POST['content'] ?? ''),$mood,(string)($_POST['tags'] ?? ''),$theme,$background,$font,$fontSize,$textColor]);
            flash('success','Your journal entry was saved.'); redirect('journal');
        }
        if ($page==='journal-edit') {
            $entryDate=(string)($_POST['entry_date'] ?? '');
            $title=trim((string)($_POST['title'] ?? ''));
            $allowedThemes=['sunny-meadow','pastel-dreams','vintage-diary','pink-blossom','blue-skies','matcha-moments','lavender-fields','midnight-thoughts','minimalist-notes'];
            $theme=(string)($_POST['theme'] ?? 'sunny-meadow');
            if (!valid_date($entryDate) || $title==='' || text_length($title)>180) {
                flash('error','Please add a valid date and journal title.');
                redirect('journal');
            }
            if (!in_array($theme,$allowedThemes,true)) $theme='sunny-meadow';
            $mood=(string)($_POST['mood'] ?? '');
            $allowedMoods=['','happy','calm','sad','tired','inspired','grateful'];
            if (!in_array($mood,$allowedMoods,true)) $mood='';
            $font=(string)($_POST['font_family'] ?? 'Nunito');
            $fontSize=(int)($_POST['font_size'] ?? 16);
            $background=(string)($_POST['background'] ?? '#fff8c9');
            $textColor=(string)($_POST['text_color'] ?? '#4b4358');
            if (!in_array($font,['Nunito','Caveat','Quicksand'],true)) $font='Nunito';
            $fontSize=max(12,min(24,$fontSize));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/',$background)) $background='#fff8c9';
            if (!preg_match('/^#[0-9a-fA-F]{6}$/',$textColor)) $textColor='#4b4358';
            db()->execute_query('UPDATE journal_entries SET entry_date=?,title=?,content=?,mood=?,tags=?,theme=?,background=?,font_family=?,font_size=?,text_color=? WHERE id=? AND user_id=?',
                [$entryDate,$title,(string)($_POST['content'] ?? ''),$mood,(string)($_POST['tags'] ?? ''),$theme,$background,$font,$fontSize,$textColor,(int)($_POST['id'] ?? 0),$actingUser['id']]);
            flash('success','Your entry was updated.'); redirect('journal');
        }
        if ($page==='tasks') {
            $action=$_POST['action'] ?? '';
            if($action==='create') {
                $title=trim((string)($_POST['title'] ?? ''));
                $dueDate=(string)($_POST['due_date'] ?? '');
                $dueEndDate=(string)($_POST['due_end_date'] ?? '');
                $dueTime=(string)($_POST['due_time'] ?? '');
                $priority=(string)($_POST['priority'] ?? 'medium');
                if ($title==='' || text_length($title)>180 || ($dueDate!=='' && !valid_date($dueDate)) || ($dueEndDate!=='' && !valid_date($dueEndDate)) || ($dueDate!=='' && $dueEndDate!=='' && $dueEndDate<$dueDate) || !in_array($priority,['low','medium','high'],true)) {
                    flash('error','Please enter a valid task title, date, and priority.');
                    redirect('tasks');
                }
                $category=(string)($_POST['category'] ?? 'Personal');
                if ($category==='__custom') {
                    $category=trim((string)($_POST['custom_category'] ?? ''));
                }
                if ($category==='') $category='Personal';
                if (text_length($category)>60) $category=substr($category,0,60);
                $reminder=(int)($_POST['reminder_minutes'] ?? 30);
                if (!empty($_POST['custom_reminder']) && (string)$_POST['reminder_minutes'] === 'custom') {
                    $reminder=(int)$_POST['custom_reminder'];
                }
                $reminder=max(0,min(525600,$reminder));
                db()->execute_query('INSERT INTO tasks (user_id,title,description,due_date,due_end_date,due_time,priority,category,reminder_minutes) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$actingUser['id'],$title,(string)($_POST['description'] ?? ''),$dueDate ?: null,$dueEndDate ?: null,$dueTime ?: null,$priority,$category,$reminder]);
            }
            elseif($action==='toggle') db()->execute_query('UPDATE tasks SET is_completed=1-is_completed WHERE id=? AND user_id=?',[(int)$_POST['id'],$actingUser['id']]);
            elseif($action==='delete') db()->execute_query('DELETE FROM tasks WHERE id=? AND user_id=?',[(int)$_POST['id'],$actingUser['id']]);
            flash('success','Your tasks were updated.'); redirect('tasks');
        }
        if ($page==='calendar') {
            if(($_POST['action'] ?? '')==='create-event') {
                $eventDate=(string)($_POST['event_date'] ?? '');
                $endDate=(string)($_POST['end_date'] ?? '');
                $title=trim((string)($_POST['title'] ?? ''));
                $recurrence=(string)($_POST['recurrence'] ?? 'none');
                if ($title==='' || text_length($title)>180 || !valid_date($eventDate) || ($endDate!=='' && (!valid_date($endDate) || $endDate<$eventDate))) {
                    flash('error','Please enter an event title and valid date.');
                    redirect('calendar');
                }
                if (!in_array($recurrence,['none','weekly','monthly'],true)) $recurrence='none';
                $category=(string)($_POST['category'] ?? 'Personal');
                if ($category==='__custom') {
                    $category=trim((string)($_POST['custom_category'] ?? ''));
                }
                if ($category==='') $category='Personal';
                if (text_length($category)>60) $category=substr($category,0,60);
                $color=(string)($_POST['color'] ?? '#7d9b53');
                if (!preg_match('/^#[0-9a-fA-F]{6}$/',$color)) $color='#7d9b53';
                $reminder=(int)($_POST['reminder_minutes'] ?? 30);
                if (!empty($_POST['custom_reminder']) && (string)$_POST['reminder_minutes'] === 'custom') {
                    $reminder=(int)$_POST['custom_reminder'];
                }
                $reminder=max(0,min(525600,$reminder));
                db()->execute_query('INSERT INTO events (user_id,title,description,event_date,end_date,start_time,end_time,location,category,color,reminder_minutes,recurrence) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                    [$actingUser['id'],$title,(string)($_POST['description'] ?? ''),$eventDate,$endDate ?: null,(string)($_POST['start_time'] ?? '') ?: null,(string)($_POST['end_time'] ?? '') ?: null,(string)($_POST['location'] ?? ''),$category,$color,$reminder,$recurrence]);
                flash('success','A new event was added.');
            }
            redirect('calendar');
        }
        if ($page==='profile') {
            $fullName=trim((string)($_POST['full_name'] ?? ''));
            $username=trim((string)($_POST['username'] ?? ''));
            $email=strtolower(trim((string)($_POST['email'] ?? '')));
            $birthday=(string)($_POST['birthday'] ?? '');
            if ($fullName=== '' || text_length($fullName)>120) { flash('error','Please enter a valid full name.'); redirect('profile'); }
            if (!preg_match('/^[a-zA-Z0-9_]{3,60}$/',$username)) { flash('error','Username must be 3–60 letters, numbers, or underscores.'); redirect('profile'); }
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) { flash('error','Please enter a valid email address.'); redirect('profile'); }
            if ($birthday!=='' && !valid_date($birthday)) { flash('error','Please enter a valid birthday.'); redirect('profile'); }
            if (text_length((string)($_POST['bio'] ?? ''))>500) { flash('error','Your bio must be 500 characters or fewer.'); redirect('profile'); }
            $exists=db()->execute_query('SELECT id FROM users WHERE (username=? OR email=?) AND id<>? LIMIT 1',[$username,$email,$actingUser['id']])->fetch_assoc();
            if ($exists) { flash('error','That username or email is already in use.'); redirect('profile'); }
            db()->execute_query('UPDATE users SET full_name=?,username=?,email=? WHERE id=?',
                [$fullName,$username,$email,$actingUser['id']]);
            if(!empty($_POST['password'])) {
                if(strlen((string)$_POST['password'])<8){flash('error','Password must be at least 8 characters.');redirect('profile');}
                db()->execute_query('UPDATE users SET password_hash=?,temporary_password=0 WHERE id=?',[password_hash((string)$_POST['password'],PASSWORD_DEFAULT),$actingUser['id']]);
            }
            db()->execute_query('INSERT INTO user_profiles (user_id,bio,birthday) VALUES (?,?,?) ON DUPLICATE KEY UPDATE bio=VALUES(bio),birthday=VALUES(birthday)',
                [$actingUser['id'],(string)($_POST['bio'] ?? ''),$birthday ?: null]);
            flash('success','Profile updated.'); redirect('profile');
        }
        if ($page==='customization') {
            $allowedThemes=['sunny-meadow','pastel-dreams','vintage-diary','pink-blossom','blue-skies','matcha-moments','lavender-fields','midnight-thoughts','minimalist-notes'];
            $allowedModes=['light','dark'];
            $theme=(string)($_POST['theme'] ?? 'sunny-meadow');
            $mode=(string)($_POST['mode'] ?? 'light');
            $accent=(string)($_POST['accent'] ?? '#7d9b53');
            $background=(string)($_POST['background'] ?? '#fffbea');
            $font=(string)($_POST['font_family'] ?? 'Nunito');
            $fontSize=(int)($_POST['font_size'] ?? 16);
            if (!in_array($theme,$allowedThemes,true)) $theme='sunny-meadow';
            if (!in_array($mode,$allowedModes,true)) $mode='light';
            if (!preg_match('/^#[0-9a-fA-F]{6}$/',$accent)) $accent='#7d9b53';
            if (!preg_match('/^#[0-9a-fA-F]{6}$/',$background)) $background='#fffbea';
            if (!in_array($font,['Nunito','Caveat','Quicksand'],true)) $font='Nunito';
            $fontSize=max(12,min(22,$fontSize));
            db()->execute_query('INSERT INTO user_preferences (user_id,theme,mode,accent,background,font_family,font_size) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE theme=VALUES(theme),mode=VALUES(mode),accent=VALUES(accent),background=VALUES(background),font_family=VALUES(font_family),font_size=VALUES(font_size)',
                [$actingUser['id'],$theme,$mode,$accent,$background,$font,$fontSize]);
            flash('success','Your workspace has been refreshed.'); redirect('customization');
        }
        if ($page==='admin-reset') {
            require_admin();
            if(isset($_POST['resolve'])) db()->execute_query("UPDATE password_reset_requests SET status='resolved',resolved_at=CURRENT_TIMESTAMP WHERE id=?",[(int)$_POST['id']]);
            else {
                $status=(string)($_POST['status'] ?? 'pending');
                if (!in_array($status,['pending','processing'],true)) $status='pending';
                db()->execute_query('UPDATE password_reset_requests SET status=? WHERE id=?',[$status,(int)$_POST['id']]);
            }
            redirect('admin-resets');
        }
    }

    if ($page==='notifications') {
        require_user(); db()->execute_query('UPDATE notifications SET is_read=1 WHERE user_id=?',[$_SESSION['user_id']]); redirect('notifications');
    }
}

// Public authentication pages
$authPages=['login','register','forgot'];
if(in_array($page,$authPages,true)){
    $title=ucfirst($page); require __DIR__.'/includes/header.php';
    ?>
    <main class="auth-shell"><section class="auth-art"><div class="auth-doodle one">✿</div><div class="auth-doodle two">♡</div><div class="auth-copy"><span class="brand-mark large">D</span><h1>Dear Days</h1><p>A little diary for every day.</p></div></section>
    <section class="auth-card">
      <?php if($page==='login'): ?>
      <p class="eyebrow">Welcome back</p><h2>Good to see you again ♡</h2>
      <form method="post" class="stacked"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Username or email<input name="identity" required autocomplete="username"></label><label>Password<div class="password-wrap"><input type="password" name="password" required autocomplete="current-password"><button type="button" class="show-password">◉</button></div></label><label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label><button class="primary">Open my diary</button></form>
      <p class="auth-links"><a href="?page=forgot">Forgot password?</a> · <a href="?page=register">Create an account</a></p>
      <?php elseif($page==='register'): ?>
      <p class="eyebrow">Join Dear Days</p><h2>Create your little space ✿</h2>
      <form method="post" class="stacked"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Full name<input name="full_name" maxlength="120" required></label><label>Username<input name="username" required pattern="[a-zA-Z0-9_]{3,60}"></label><label>Email address<input type="email" name="email" required></label><label>Password<input type="password" name="password" minlength="8" required></label><label>Confirm password<input type="password" name="confirm_password" required></label><button class="primary">Create my account</button></form>
      <p class="auth-links">Already have an account? <a href="?page=login">Sign in</a></p>
      <?php else: ?>
      <p class="eyebrow">Password help</p><h2>We’ll help you find your way back</h2><p class="muted">Automated recovery is not available yet. Submit a request and an administrator will process it manually.</p>
      <form method="post" class="stacked"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Username or email<input name="identity" required></label><button class="primary">Request password assistance</button></form><p class="auth-links"><a href="?page=login">Back to login</a></p>
      <?php endif; ?>
    </section></main><?php require __DIR__.'/includes/footer.php'; exit;
}

if($page==='journal-delete'){
    $user=require_user();
    if(isset($_GET['id'])){db()->execute_query('DELETE FROM journal_entries WHERE id=? AND user_id=?',[(int)$_GET['id'],$user['id']]);flash('success','Journal entry deleted.');}
    redirect('journal');
}

$user=require_user();
require __DIR__.'/includes/header.php';

if(str_starts_with($page,'admin')){
    require_admin(); require __DIR__.'/includes/admin-sidebar.php'; echo '<main class="app-main admin-main">';
    if($page==='admin'||$page==='admin-dashboard'){
      $stats=['users'=>db()->query('SELECT COUNT(*) c FROM users')->fetch_assoc()['c'],'active'=>db()->query('SELECT COUNT(*) c FROM users WHERE is_active=1')->fetch_assoc()['c'],'inactive'=>db()->query('SELECT COUNT(*) c FROM users WHERE is_active=0')->fetch_assoc()['c'],'resets'=>db()->query("SELECT COUNT(*) c FROM password_reset_requests WHERE status!='resolved'")->fetch_assoc()['c']];
      $recent=db()->query('SELECT * FROM users ORDER BY created_at DESC LIMIT 8');
      ?><header class="page-header"><div><p class="eyebrow">Administration</p><h1>Administrator Dashboard</h1></div></header><section class="stats-grid"><article><span>♡</span><strong><?=$stats['users']?></strong><p>Registered users</p></article><article><span>✓</span><strong><?=$stats['active']?></strong><p>Active users</p></article><article><span>○</span><strong><?=$stats['inactive']?></strong><p>Inactive users</p></article><article><span>!</span><strong><?=$stats['resets']?></strong><p>Pending requests</p></article></section>
      <section class="panel"><h2>Recently registered</h2><div class="table-wrap"><table><thead><tr><th>User</th><th>Username</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead><tbody><?php while($row=$recent->fetch_assoc()){?><tr><td><?=e($row['full_name'])?><small><?=e($row['email'])?></small></td><td><?=e($row['username'])?></td><td><?=e($row['role'])?></td><td><span class="status <?=$row['is_active']?'green':'gray'?>"><?=$row['is_active']?'Active':'Inactive'?></span></td><td><?=date('M j, Y',strtotime($row['created_at']))?></td></tr><?php }?></tbody></table></div></section><?php
    }elseif($page==='admin-users'){
      $search=trim((string)($_GET['q']??'')); $rows=$search!==''?db()->execute_query('SELECT * FROM users WHERE full_name LIKE ? OR username LIKE ? OR email LIKE ? ORDER BY created_at DESC',['%'.$search.'%','%'.$search.'%','%'.$search.'%']):db()->query('SELECT * FROM users ORDER BY created_at DESC');
      ?><header class="page-header"><div><p class="eyebrow">Administration</p><h1>User Management</h1></div></header><form class="search-row"><input type="hidden" name="page" value="admin-users"><input name="q" value="<?=e($search)?>" placeholder="Search users..."><button class="secondary">Search</button></form><section class="panel"><div class="table-wrap"><table><thead><tr><th>User</th><th>Username</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead><tbody><?php while($row=$rows->fetch_assoc()){?><tr><td><?=e($row['full_name'])?><small><?=e($row['email'])?></small></td><td><?=e($row['username'])?></td><td><?=e($row['role'])?></td><td><span class="status <?=$row['is_active']?'green':'gray'?>"><?=$row['is_active']?'Active':'Inactive'?></span></td><td><?=date('M j, Y',strtotime($row['created_at']))?></td></tr><?php }?></tbody></table></div></section><?php
    }elseif($page==='admin-resets'){
      $requests=db()->query('SELECT r.*,u.full_name,u.username,u.email FROM password_reset_requests r LEFT JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC');
      ?><header class="page-header"><div><p class="eyebrow">Administration</p><h1>Password Reset Requests</h1></div></header><section class="panel"><div class="table-wrap"><table><thead><tr><th>Requester</th><th>Identity</th><th>Status</th><th>Requested</th><th>Action</th></tr></thead><tbody><?php while($row=$requests->fetch_assoc()){?><tr><td><?=e($row['full_name']?:'Unknown user')?><small><?=e($row['email']?:'')?></small></td><td><?=e($row['username_or_email'])?></td><td><span class="status <?=$row['status']==='pending'?'pink':($row['status']==='resolved'?'green':'yellow')?>"><?=e($row['status'])?></span></td><td><?=date('M j, Y g:i A',strtotime($row['created_at']))?></td><td><?php if($row['status']!=='resolved'){?><form method="post" action="?page=admin-reset" class="inline-form"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="id" value="<?=$row['id']?>"><select name="status"><option>pending</option><option>processing</option></select><button class="small">Update</button><button class="small secondary" name="resolve" value="1">Resolve</button></form><?php }?></td></tr><?php }?></tbody></table></div></section><?php
    }else{
      ?><header class="page-header"><div><p class="eyebrow">Account</p><h1>Admin Profile</h1></div></header><section class="profile-card"><div class="avatar"><?=strtoupper(substr($user['full_name'],0,1))?></div><h2><?=e($user['full_name'])?></h2><p><?=e($user['email'])?></p><span class="status pink">Administrator</span></section><?php
    }
    echo '</main>'; require __DIR__.'/includes/footer.php'; exit;
}

require __DIR__.'/includes/sidebar.php'; echo '<main class="app-main">';

if($page==='dashboard'){
  $today=date('Y-m-d'); $entries=db()->execute_query('SELECT * FROM journal_entries WHERE user_id=? ORDER BY entry_date DESC LIMIT 3',[$user['id']]); $tasks=db()->execute_query('SELECT * FROM tasks WHERE user_id=? AND is_completed=0 ORDER BY due_date ASC LIMIT 5',[$user['id']]); $events=db()->execute_query('SELECT * FROM events WHERE user_id=? AND event_date>=? ORDER BY event_date,start_time LIMIT 5',[$user['id'],$today]); $mood=db()->execute_query('SELECT * FROM mood_entries WHERE user_id=? AND mood_date=?',[$user['id'],$today])->fetch_assoc(); $total=(int)db()->execute_query('SELECT COUNT(*) c FROM tasks WHERE user_id=?',[$user['id']])->fetch_assoc()['c']; $done=(int)db()->execute_query('SELECT COUNT(*) c FROM tasks WHERE user_id=? AND is_completed=1',[$user['id']])->fetch_assoc()['c']; $progress=$total?(int)round($done/$total*100):0; $hour=(int)date('G'); $greeting=$hour<12?'Good morning':($hour<18?'Good afternoon':'Good evening');
  ?><header class="page-header dashboard-header"><div><p class="eyebrow"><?=date('l, F j')?></p><h1><?=$greeting?>, <?=e(explode(' ', $user['full_name'])[0])?>! <span class="sun">☀</span></h1></div><div class="header-actions"><a class="circle-button" href="?page=notifications">♡</a><a class="avatar" href="?page=profile"><?=strtoupper(substr($user['full_name'],0,1))?></a></div></header>
  <section class="dashboard-grid">
    <article class="hero-card"><div><p class="eyebrow">Today’s thought</p><h2>What deserves a little<br>space in your heart today?</h2><a class="primary" href="?page=journal">Write a journal entry ✎</a></div><div class="doodle"><span>☁</span><b>♡</b><i>✿</i></div></article>
    <article class="mood-card panel"><div class="panel-heading"><h2>How are you feeling?</h2><span>Today</span></div><form method="post" action="?page=mood" class="mood-row"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><?php foreach(['happy'=>'😊','calm'=>'😌','sad'=>'🥺','tired'=>'😴','inspired'=>'✨'] as $name=>$emoji){?><button name="mood" value="<?=$name?>" class="<?=($mood['mood']??'')==$name?'selected':''?>"><?=$emoji?></button><?php }?></form></article>
    <article class="panel tasks-card"><div class="panel-heading"><h2>Today’s little plans</h2><a href="?page=tasks">View all</a></div><?php if($tasks->num_rows){while($task=$tasks->fetch_assoc()){?><form method="post" action="?page=tasks" class="task-row"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$task['id']?>"><button class="task-check"></button><div><strong><?=e($task['title'])?></strong><small><?php if($task['due_date']){echo date('M j',strtotime($task['due_date']));if($task['due_end_date']&&$task['due_end_date']!==$task['due_date'])echo ' – '.date('M j',strtotime($task['due_end_date']));}else{echo 'No due date';}?> · <?=e($task['category'])?></small></div><span class="priority <?=e($task['priority'])?>"></span></form><?php }}else{?><div class="empty">Nothing planned—enjoy a little breathing room.</div><?php }?></article>
    <article class="panel calendar-card"><div class="panel-heading"><h2><?=date('F Y')?></h2><a href="?page=calendar">Open calendar</a></div><div class="mini-calendar"><?php foreach(['M','T','W','T','F','S','S'] as $wd)echo'<b>'.$wd.'</b>'; $dim=(int)date('t');$start=(int)date('N',strtotime(date('Y-m-01')));for($i=1;$i<$start;$i++)echo'<span></span>';for($d=1;$d<=$dim;$d++)echo'<span class="'.($d==(int)date('j')?'today':'').'">'.$d.'</span>';?></div></article>
    <article class="panel reflection-card"><div class="panel-heading"><h2>Your gentle progress</h2><span><?=$progress?>%</span></div><div class="progress-ring" style="--progress:<?=$progress?>"><strong><?=$done?></strong><small>of <?=$total?> tasks</small></div></article>
    <article class="panel memories-card"><div class="panel-heading"><h2>Recent memories</h2><a href="?page=journal">View journal</a></div><?php if($entries->num_rows){while($entry=$entries->fetch_assoc()){?><a class="memory-row" href="?page=journal&search=<?=urlencode($entry['title'])?>"><span class="memory-date"><strong><?=date('j',strtotime($entry['entry_date']))?></strong><small><?=date('M',strtotime($entry['entry_date']))?></small></span><div><strong><?=e($entry['title'])?></strong><p><?=e(truncate_text($entry['content'],72))?></p></div></a><?php }}else{?><div class="empty">Your first memory is waiting to be written.</div><?php }?></article>
  </section><?php
}

elseif($page==='journal'||$page==='journal-edit'){
  $edit=$page==='journal-edit'&&isset($_GET['id'])?db()->execute_query('SELECT * FROM journal_entries WHERE id=? AND user_id=?',[(int)$_GET['id'],$user['id']])->fetch_assoc():null;
  $search=trim((string)($_GET['search']??'')); $entries=$search!==''?db()->execute_query('SELECT * FROM journal_entries WHERE user_id=? AND (title LIKE ? OR content LIKE ?) ORDER BY entry_date DESC',[$user['id'],'%'.$search.'%','%'.$search.'%']):db()->execute_query('SELECT * FROM journal_entries WHERE user_id=? ORDER BY entry_date DESC',[$user['id']]);
  ?><header class="page-header"><div><p class="eyebrow">Your journal</p><h1>My Journal <span>✿</span></h1></div><button type="button" class="primary" data-open="journal-composer"><?=$edit?'Edit journal':'New journal entry +'?></button></header><div class="journal-toolbar"><form class="search-row"><input type="hidden" name="page" value="journal"><input name="search" value="<?=e($search)?>" placeholder="Search my journal..."><button class="secondary">Search</button></form></div>
  <section class="journal-grid"><?php if($entries->num_rows){while($entry=$entries->fetch_assoc()){
      $entryBackground=(string)$entry['background'];
      $entryTextColor=(string)$entry['text_color'];
      $entryFont=in_array($entry['font_family'],['Nunito','Caveat','Quicksand'],true)?$entry['font_family']:'Nunito';
      $entryFontSize=max(12,min(24,(int)$entry['font_size']));
      if(!preg_match('/^#[0-9a-fA-F]{6}$/',$entryBackground))$entryBackground='#fff8c9';
      if(!preg_match('/^#[0-9a-fA-F]{6}$/',$entryTextColor))$entryTextColor='#4b4358';
      ?><article class="journal-card" style="--entry-bg:<?=$entryBackground?>;--entry-text:<?=$entryTextColor?>;--entry-font:<?=$entryFont?>;--entry-size:<?=$entryFontSize?>px"><div class="journal-card-top"><span><?=date('M j',strtotime($entry['entry_date']))?></span></div><h2><?=e($entry['title'])?></h2><p><?=e(truncate_text($entry['content'],150))?></p><footer><span><?=e($entry['mood']?:'reflection')?></span><small>#<?=e(str_replace(',',' #',$entry['tags']))?></small></footer><nav class="journal-card-actions"><a class="secondary" href="?page=journal-view&id=<?=$entry['id']?>">View journal</a><a class="primary" href="?page=journal-edit&id=<?=$entry['id']?>">Edit journal</a><a class="journal-delete-link" href="?page=journal-delete&id=<?=$entry['id']?>" onclick="return confirm('Delete this journal entry?')">Delete</a></nav></article><?php }}else{?><div class="empty panel">No journal entries yet. Start writing in your journal.</div><?php }?></section>
  <dialog id="journal-composer" <?=$edit?'open':''?>><form method="post" action="?page=<?=$edit?'journal-edit':'journal'?>" class="composer"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="save"><?php if($edit){?><input type="hidden" name="id" value="<?=$edit['id']?>"><?php }?><div class="composer-heading"><div><p class="eyebrow">A fresh page</p><h2><?=$edit?'Edit journal entry':'Write in your journal'?></h2></div><button type="button" data-close="journal-composer">×</button></div><div class="composer-layout"><div class="composer-fields"><label>Journal date<input type="date" name="entry_date" value="<?=e($edit['entry_date']??date('Y-m-d'))?>" required></label><label>Title<input name="title" maxlength="180" value="<?=e($edit['title']??'')?>" required></label><label>Mood<select name="mood"><?php foreach(['','happy','calm','sad','tired','inspired','grateful'] as$m){?><option value="<?=$m?>" <?=($edit['mood']??'')==$m?'selected':''?>><?=ucfirst($m?:'Choose a mood')?></option><?php }?></select></label><label>Tags<input name="tags" value="<?=e($edit['tags']??'')?>"></label><label>Your thoughts<textarea name="content" rows="12"><?=e($edit['content']??'')?></textarea></label></div><aside class="style-panel"><h3>Decorate this journal</h3><label>Theme<select name="theme"><?php foreach(['sunny-meadow','pastel-dreams','vintage-diary','pink-blossom','blue-skies','matcha-moments','lavender-fields','midnight-thoughts','minimalist-notes'] as$t){?><option value="<?=$t?>" <?=($edit['theme']??'sunny-meadow')==$t?'selected':''?>><?=ucwords(str_replace('-',' ',$t))?></option><?php }?></select></label><label>Paper color<input type="color" name="background" value="<?=e($edit['background']??'#fff8c9')?>"></label><label>Text color<input type="color" name="text_color" value="<?=e($edit['text_color']??'#4b4358')?>"></label><label>Font<select name="font_family"><?php foreach(['Nunito','Caveat','Quicksand'] as $font){?><option <?=$font===($edit['font_family']??'Nunito')?'selected':''?>><?=$font?></option><?php }?></select></label><label>Size<input type="range" name="font_size" min="12" max="24" value="<?=e($edit['font_size']??16)?>"></label></aside></div><div class="composer-actions"><button type="button" class="secondary" data-close="journal-composer">Cancel</button><button class="primary"><?=$edit?'Save changes':'Save journal entry'?></button></div></form></dialog><?php
}

elseif($page==='journal-view'){
  $entry=db()->execute_query('SELECT * FROM journal_entries WHERE id=? AND user_id=?',[(int)($_GET['id']??0),$user['id']])->fetch_assoc();
  if(!$entry){flash('error','That journal entry could not be found.');redirect('journal');}
  $entryBackground=(string)$entry['background'];
  $entryTextColor=(string)$entry['text_color'];
  $entryFont=in_array($entry['font_family'],['Nunito','Caveat','Quicksand'],true)?$entry['font_family']:'Nunito';
  $entryFontSize=max(12,min(24,(int)$entry['font_size']));
  if(!preg_match('/^#[0-9a-fA-F]{6}$/',$entryBackground))$entryBackground='#fff8c9';
  if(!preg_match('/^#[0-9a-fA-F]{6}$/',$entryTextColor))$entryTextColor='#4b4358';
  ?><header class="page-header"><div><p class="eyebrow">Your journal</p><h1>Journal entry</h1></div><a class="secondary" href="?page=journal">Back to journal</a></header><article class="journal-detail" style="--entry-bg:<?=$entryBackground?>;--entry-text:<?=$entryTextColor?>;--entry-font:<?=$entryFont?>;--entry-size:<?=$entryFontSize?>px"><p class="eyebrow"><?=date('F j, Y',strtotime($entry['entry_date']))?></p><h2><?=e($entry['title'])?></h2><p class="journal-detail-content"><?=nl2br(e((string)$entry['content']))?></p><?php if($entry['tags']!==''){?><p class="journal-detail-tags"><?=e($entry['tags'])?></p><?php }?><div class="journal-card-actions"><a class="primary" href="?page=journal-edit&id=<?=$entry['id']?>">Edit journal</a></div></article><?php
}

elseif($page==='calendar-all'){
  $events=db()->execute_query('SELECT * FROM events WHERE user_id=? ORDER BY event_date,start_time',[$user['id']]);
  ?><header class="page-header"><div><p class="eyebrow">Every plan in one place</p><h1>All Events <span>✿</span></h1></div><div class="calendar-actions"><a class="secondary" href="?page=calendar">Month view</a><button type="button" class="primary" data-open="event-dialog">Add Event +</button></div></header><section class="all-events panel"><?php if($events->num_rows){while($event=$events->fetch_assoc()){$eventColor=(string)$event['color'];if(!preg_match('/^#[0-9a-fA-F]{6}$/',$eventColor))$eventColor='#7d9b53';?><article class="all-event" style="--event:<?=$eventColor?>"><div class="all-event-date"><strong><?=date('M j',strtotime($event['event_date']))?></strong><span><?php if($event['end_date']&&$event['end_date']!==$event['event_date']){?>through <?=date('M j, Y',strtotime($event['end_date']))?><?php }else{echo date('Y',strtotime($event['event_date']));}?></span></div><div class="all-event-info"><h2><?=e($event['title'])?></h2><p><?=e($event['category'])?><?php if($event['location']){?> · <?=e($event['location'])?><?php }?></p><?php if($event['description']){?><p><?=e($event['description'])?></p><?php }?></div><span class="all-event-time"><?=$event['start_time']?date('g:i A',strtotime($event['start_time'])):'All day'?><?php if($event['end_time']){?> – <?=date('g:i A',strtotime($event['end_time']))?><?php }?></span></article><?php }}else{?><p class="empty">No events yet. Add one to start filling your calendar.</p><?php }?></section><dialog id="event-dialog"><form method="post" action="?page=calendar" class="composer compact"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="create-event"><div class="composer-heading"><div><p class="eyebrow">Something to look forward to</p><h2>Create an event</h2></div><button type="button" data-close="event-dialog" aria-label="Close">×</button></div><div class="form-grid"><label>Event title<input name="title" maxlength="180" required></label><label>Start date<input type="date" name="event_date" value="<?=date('Y-m-d')?>" required></label><label>End date<input type="date" name="end_date" value="<?=date('Y-m-d')?>"></label><label>Start time<input type="time" name="start_time"></label><label>End time<input type="time" name="end_time"></label><label>Location<input name="location"></label><label>Category<select name="category" data-category-select="event"><option>Personal</option><option>Work</option><option>Social</option><option>Wellness</option><option value="__custom">Custom category...</option></select></label><label data-custom-category="event" hidden>Custom category<input name="custom_category" maxlength="60" placeholder="e.g. Family trip"></label><label>Event color<div class="color-swatches"><label><input type="radio" name="color" value="#d64d67" checked><span style="background:#d64d67"></span></label><label><input type="radio" name="color" value="#7d9b53"><span style="background:#7d9b53"></span></label><label><input type="radio" name="color" value="#4a90d9"><span style="background:#4a90d9"></span></label><label><input type="radio" name="color" value="#f0b44c"><span style="background:#f0b44c"></span></label><label><input type="radio" name="color" value="#9b72cf"><span style="background:#9b72cf"></span></label><label><input type="radio" name="color" value="#4bb0a6"><span style="background:#4bb0a6"></span></label><label><input type="radio" name="color" value="#df7a3d"><span style="background:#df7a3d"></span></label><label><input type="radio" name="color" value="#555b66"><span style="background:#555b66"></span></label></div></label><label>Reminder<select name="reminder_minutes" data-reminder-select="event"><option value="30">30 minutes before</option><option value="60">1 hour before</option><option value="1440">1 day before</option><option value="custom">Custom...</option></select></label><label data-custom-reminder="event" hidden>Custom reminder (minutes)<input type="number" name="custom_reminder" min="0" max="525600" value="30"></label><label>Repeats<select name="recurrence"><option value="none">Does not repeat</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></label><label class="wide">Description<textarea name="description" rows="4"></textarea></label></div><div class="composer-actions"><button type="button" class="secondary" data-close="event-dialog">Cancel</button><button type="submit" class="primary">Add event</button></div></form></dialog><?php
}

elseif($page==='calendar'){
  ?><div class="calendar-all-link"><a class="secondary" href="?page=calendar-all">View all events</a></div><?php
  $monthParam=(string)($_GET['month']??date('Y-m'));
  if (!valid_month($monthParam)) $monthParam=date('Y-m');
  $monthStart=date('Y-m-01',strtotime($monthParam.'-01')); $prev=date('Y-m',strtotime($monthStart.' -1 month')); $next=date('Y-m',strtotime($monthStart.' +1 month')); $events=db()->execute_query('SELECT * FROM events WHERE user_id=? AND (DATE_FORMAT(event_date,"%Y-%m")=? OR (end_date IS NOT NULL AND DATE_FORMAT(end_date,"%Y-%m")=?))',[$user['id'],$monthParam,$monthParam]); $byDay=[];while($ev=$events->fetch_assoc()){$start=max(strtotime($ev['event_date']),strtotime($monthStart));$end=min(strtotime($ev['end_date']?:$ev['event_date']),strtotime(date('Y-m-t',$start)));for($d=$start;$d<= $end;$d=strtotime('+1 day',$d))$byDay[(int)date('j',$d)][]=$ev;}
  ?><header class="page-header"><div><p class="eyebrow">Plan gently</p><h1>My Calendar <span>☾</span></h1></div><button type="button" class="primary" data-open="event-dialog">Add Event +</button></header><section class="calendar-panel panel"><div class="calendar-toolbar"><a href="?page=calendar&month=<?=$prev?>">‹</a><h2><?=date('F Y',strtotime($monthStart))?></h2><a href="?page=calendar&month=<?=$next?>">›</a></div><div class="full-calendar"><?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun']as$wd)echo'<b>'.$wd.'</b>'; $dim=(int)date('t',strtotime($monthStart));$start=(int)date('N',strtotime($monthStart));for($i=1;$i<$start;$i++)echo'<span class="blank"></span>';for($d=1;$d<=$dim;$d++){?><div class="calendar-day"><time><?=$d?></time><?php foreach(($byDay[$d]??[]) as $ev){?><button class="calendar-event" style="--event:<?=e($ev['color'])?>"><?=e($ev['title'])?></button><?php }?></div><?php }?></div></section>
  <dialog id="event-dialog"><form method="post" action="?page=calendar" class="composer compact"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="create-event"><div class="composer-heading"><div><p class="eyebrow">Something to look forward to</p><h2>Create an event</h2></div><button type="button" data-close="event-dialog" aria-label="Close">×</button></div><div class="form-grid"><label>Event title<input name="title" maxlength="180" required></label><label>Start date<input type="date" name="event_date" value="<?=date('Y-m-d')?>" required></label><label>End date<input type="date" name="end_date" value="<?=date('Y-m-d')?>"></label><label>Start time<input type="time" name="start_time"></label><label>End time<input type="time" name="end_time"></label><label>Location<input name="location"></label><label>Category<select name="category" data-category-select="event"><option>Personal</option><option>Work</option><option>Social</option><option>Wellness</option><option value="__custom">Custom category...</option></select></label><label data-custom-category="event" hidden>Custom category<input name="custom_category" maxlength="60" placeholder="e.g. Family trip"></label><label>Event color<div class="color-swatches"><label><input type="radio" name="color" value="#d64d67" checked><span style="background:#d64d67"></span></label><label><input type="radio" name="color" value="#7d9b53"><span style="background:#7d9b53"></span></label><label><input type="radio" name="color" value="#4a90d9"><span style="background:#4a90d9"></span></label><label><input type="radio" name="color" value="#f0b44c"><span style="background:#f0b44c"></span></label><label><input type="radio" name="color" value="#9b72cf"><span style="background:#9b72cf"></span></label><label><input type="radio" name="color" value="#4bb0a6"><span style="background:#4bb0a6"></span></label><label><input type="radio" name="color" value="#df7a3d"><span style="background:#df7a3d"></span></label><label><input type="radio" name="color" value="#555b66"><span style="background:#555b66"></span></label></div></label><label>Reminder<select name="reminder_minutes" data-reminder-select="event"><option value="30">30 minutes before</option><option value="60">1 hour before</option><option value="1440">1 day before</option><option value="custom">Custom...</option></select></label><label data-custom-reminder="event" hidden>Custom reminder (minutes)<input type="number" name="custom_reminder" min="0" max="525600" value="30"></label><label>Repeats<select name="recurrence"><option value="none">Does not repeat</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></label><label class="wide">Description<textarea name="description" rows="4"></textarea></label></div><div class="composer-actions"><button type="button" class="secondary" data-close="event-dialog">Cancel</button><button type="submit" class="primary">Add event</button></div></form></dialog><?php
}

elseif($page==='tasks'){
  $filter=$_GET['filter']??'pending'; $sql='SELECT * FROM tasks WHERE user_id=?';$params=[$user['id']];
  if($filter==='completed')$sql.=' AND is_completed=1';elseif($filter==='pending')$sql.=' AND is_completed=0';elseif($filter==='overdue')$sql.=" AND is_completed=0 AND COALESCE(due_end_date,due_date)<CURDATE()";
  $sql.=' ORDER BY due_date ASC';$tasks=db()->execute_query($sql,$params);
  ?><header class="page-header"><div><p class="eyebrow">Little steps</p><h1>My Tasks <span>✓</span></h1></div><button type="button" class="primary" data-open="task-dialog">New task +</button></header><div class="task-filters"><a class="<?=$filter==='pending'?'active':''?>" href="?page=tasks&filter=pending">Pending</a><a class="<?=$filter==='completed'?'active':''?>" href="?page=tasks&filter=completed">Completed</a><a class="<?=$filter==='overdue'?'active':''?>" href="?page=tasks&filter=overdue">Overdue</a></div><section class="task-list panel"><?php if($tasks->num_rows){while($task=$tasks->fetch_assoc()){?><div class="task-line <?=$task['is_completed']?'done':''?>"><form method="post" class="task-toggle"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$task['id']?>"><button><?=$task['is_completed']?'✓':''?></button></form><div class="task-info"><strong><?=e($task['title'])?></strong><p><?=e($task['description'])?></p><small><?php if($task['due_date']){echo date('M j, Y',strtotime($task['due_date']));if($task['due_end_date']&&$task['due_end_date']!==$task['due_date'])echo ' – '.date('M j, Y',strtotime($task['due_end_date']));}else{echo 'No due date';}?> · <?=e($task['category'])?></small></div><span class="priority-pill <?=e($task['priority'])?>"><?=ucfirst($task['priority'])?></span><form method="post" class="delete-task" onsubmit="return confirm('Delete this task?')"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$task['id']?>"><button>×</button></form></div><?php }}else{?><div class="empty">No tasks here. A clear page feels nice.</div><?php }?></section>
  <dialog id="task-dialog"><form method="post" action="?page=tasks" class="composer compact"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><input type="hidden" name="action" value="create"><div class="composer-heading"><div><p class="eyebrow">A small step</p><h2>Add a task</h2></div><button type="button" data-close="task-dialog" aria-label="Close">×</button></div><div class="form-grid"><label>Task title<input name="title" maxlength="180" required></label><label>Category<select name="category" data-category-select="task"><option>Personal</option><option>Work</option><option>Study</option><option>Wellness</option><option>Home</option><option value="__custom">Custom category...</option></select></label><label data-custom-category="task" hidden>Custom category<input name="custom_category" maxlength="60" placeholder="e.g. Side project"></label><label>Start/due date<input type="date" name="due_date"></label><label>End date<input type="date" name="due_end_date"></label><label>Due time<input type="time" name="due_time"></label><label>Priority<select name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option></select></label><label>Reminder<select name="reminder_minutes" data-reminder-select="task"><option value="30">30 minutes before</option><option value="60">1 hour before</option><option value="custom">Custom...</option></select></label><label data-custom-reminder="task" hidden>Custom reminder (minutes)<input type="number" name="custom_reminder" min="0" max="525600" value="30"></label><label class="wide">Description<textarea name="description" rows="4"></textarea></label></div><div class="composer-actions"><button type="button" class="secondary" data-close="task-dialog">Cancel</button><button type="submit" class="primary">Add task</button></div></form></dialog><?php
}

elseif($page==='notifications'){
  $notes=db()->execute_query('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC',[$user['id']]);if(!$notes->num_rows){db()->execute_query('INSERT INTO notifications (user_id,title,message) VALUES (?,?,?)',[$user['id'],'A gentle reminder','Take a moment to check in with yourself today.']);$notes=db()->execute_query('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC',[$user['id']]);}
  ?><header class="page-header"><div><p class="eyebrow">For your attention</p><h1>Notifications <span>♡</span></h1></div><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><button class="secondary">Mark all as read</button></form></header><section class="notification-list"><?php while($note=$notes->fetch_assoc()){?><div class="notification-row <?=$note['is_read']?'read':''?>"><span class="notification-icon">♡</span><div><strong><?=e($note['title'])?></strong><p><?=e($note['message'])?></p><small><?=date('M j, Y · g:i A',strtotime($note['created_at']))?></small></div><?php if(!$note['is_read']){?><i></i><?php }?></div><?php }?></section><?php
}

elseif($page==='customization'){
  $pref=db()->execute_query('SELECT * FROM user_preferences WHERE user_id=?',[$user['id']])->fetch_assoc();
  ?><header class="page-header"><div><p class="eyebrow">Make it yours</p><h1>Customization <span>✦</span></h1></div></header><form method="post" action="?page=customization" class="custom-layout"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><section class="custom-options panel"><h2>Appearance</h2><label>Mode</label><div class="mode-options"><label><input type="radio" name="mode" value="light" <?=$pref['mode']==='light'?'checked':''?>><span>☀ Light</span></label><label><input type="radio" name="mode" value="dark" <?=$pref['mode']==='dark'?'checked':''?>><span>☾ Dark</span></label></div><label>Accent color<input type="color" name="accent" value="<?=e($pref['accent'])?>"></label><label>Background color<input type="color" name="background" value="<?=e($pref['background'])?>"></label><label>Theme<select name="theme"><?php foreach(['sunny-meadow','pastel-dreams','vintage-diary','pink-blossom','blue-skies','matcha-moments','lavender-fields','midnight-thoughts','minimalist-notes']as$t){?><option value="<?=$t?>" <?=$pref['theme']===$t?'selected':''?>><?=ucwords(str_replace('-',' ',$t))?></option><?php }?></select></label><label>Font family<select name="font_family"><option <?=$pref['font_family']==='Nunito'?'selected':''?>>Nunito</option><option <?=$pref['font_family']==='Quicksand'?'selected':''?>>Quicksand</option><option <?=$pref['font_family']==='Caveat'?'selected':''?>>Caveat</option></select></label><label>Font size<input type="range" name="font_size" min="12" max="22" value="<?=e($pref['font_size'])?>"></label><button class="primary">Save my style</button></section><section class="preview-panel panel"><p class="eyebrow">Live preview</p><h2>Your cozy little workspace</h2><div class="preview-card"><span>✿</span><h3>A beautiful little moment</h3><p>The simplest pages often hold the sweetest memories.</p><button type="button">A soft button</button></div></section></form><?php
}

elseif($page==='profile'){
  $profile=db()->execute_query('SELECT * FROM user_profiles WHERE user_id=?',[$user['id']])->fetch_assoc()?:['bio'=>'','birthday'=>''];
  ?><header class="page-header"><div><p class="eyebrow">Your account</p><h1>My Profile <span>♡</span></h1></div></header><section class="profile-layout"><aside class="profile-summary panel"><div class="profile-avatar"><?=strtoupper(substr($user['full_name'],0,1))?></div><h2><?=e($user['full_name'])?></h2><p>@<?=e($user['username'])?></p><span>Member since <?=date('M Y',strtotime($user['created_at']))?></span></aside><form method="post" class="profile-form panel"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><h2>Personal details</h2><div class="form-grid">  <label>Full name<input name="full_name" maxlength="120" value="<?=e($user['full_name'])?>" required></label><label>Username<input name="username" value="<?=e($user['username'])?>" required></label><label>Email address<input type="email" name="email" value="<?=e($user['email'])?>" required></label><label>Birthday<input type="date" name="birthday" value="<?=e($profile['birthday'])?>"></label><label class="wide">Bio<textarea name="bio" rows="4"><?=e($profile['bio'])?></textarea></label></div><h2>Change password</h2><label>New password<input type="password" name="password" minlength="8" placeholder="Leave blank to keep current password"></label><button class="primary">Save profile</button></form></section><?php
}

else{?><header class="page-header"><div><p class="eyebrow">Dear Days</p><h1>Page not found</h1></div></header><section class="panel"><p>That little page wandered away.</p><a class="primary" href="?page=dashboard">Return home</a></section><?php }

echo '</main>';require __DIR__.'/includes/footer.php';
