<?php require_once __DIR__.'/admin-ui.php'; ?>
<!doctype html>
<html lang="vi"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?> · Hoàng Gia Phát</title>
<link rel="stylesheet" href="/admin/style.css"><link rel="stylesheet" href="/admin/studio.css?v=qa20"><script defer src="/admin/admin.js?v=qa20"></script>
</head><body>
<?php if (!$user): ?>
<main class="login">
<section class="login-photo"><div class="brand"><img src="/assets/images/hgp-mark.svg" width="42" height="36" alt=""> Hoàng Gia Phát</div>
<div><div class="eyebrow">Nội thất Hoàng Gia Phát</div><h2>Góc làm việc<br>của bạn</h2></div></section>
<?php if(isset($_GET['recover'])): ?>
<form method="post" action="/admin/?recover=1">
<h1>Đặt lại mật khẩu</h1>
<?=csrf()?><input type="hidden" name="action" value="recover">
<label>Tên đăng nhập<input name="username" autocomplete="username" required maxlength="64"></label>
<label>Mã khôi phục đã lưu<input name="recovery" type="password" autocomplete="off" required></label>
<label>Mã xác thực nếu đã bật<input name="otp" inputmode="numeric" autocomplete="one-time-code"></label>
<label>Mật khẩu mới, tối thiểu 12 ký tự<input name="new_password" type="password" autocomplete="new-password" required minlength="12"></label>
<label>Nhập lại mật khẩu<input name="confirm_password" type="password" autocomplete="new-password" required></label>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<button>Đặt lại và quay về đăng nhập</button><a href="/admin/">Quay lại</a>
</form></main>
<?php else: ?>
<form method="post" action="/admin/">
<div class="eyebrow">Quản trị website</div><h1>Đăng nhập</h1>
<?=csrf()?><input type="hidden" name="action" value="login">
<label>Tên đăng nhập<input name="username" autocomplete="username" required maxlength="64"></label>
<label>Mật khẩu<span class="reveal"><input name="password" type="password" autocomplete="current-password" required><button type="button" class="link" data-reveal hidden>Hiện</button></span></label>
<details><summary>Xác thực hai bước (nếu đã bật)</summary>
<label>Mã xác thực<input name="otp" inputmode="numeric" autocomplete="one-time-code"></label>
<label>Mất thiết bị? Nhập mã khôi phục để tắt xác thực<input name="recovery" type="password" autocomplete="off"></label></details>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<button>Đăng nhập <?=icon('arrow')?></button>
<a href="/admin/?recover=1">Quên mật khẩu?</a>
<a href="/">← Về website</a></form></main>
<?php endif ?>
<?php else: ?>
<?php
$profileName=$user['display_name']?:ROLES[$user['role']];
$groupLabel=match($page){'contacts','home'=>'Công việc','password','accounts','activity'=>'Hệ thống',default=>'Website'};
$leadPage=!$item && !$bin;
$kicker=['home'=>'Nội thất Hoàng Gia Phát','contacts'=>'Chăm sóc khách hàng','content'=>'Biên tập website','homepage'=>'Bố cục & hình ảnh','media'=>'Hình ảnh & video','settings'=>'Thương hiệu & vận hành','accounts'=>'Thành viên & phân quyền','password'=>'Bảo mật cá nhân','activity'=>'Lịch sử quản trị'];
?>
<div class="layout">
<aside id="sidebar">
<div class="brand"><img src="/assets/images/hgp-mark.svg" width="42" height="36" alt=""><span>Hoàng Gia Phát<small>Nội thất</small></span></div>
<nav aria-label="Quản trị">
<?php foreach (['Công việc'=>['home','contacts'],'Website'=>['homepage','content','media','settings'],'Hệ thống'=>['accounts','activity','password']] as $group=>$keys):
if (!array_intersect($keys,array_keys($pages))) continue; ?>
<div class="eyebrow"><?=$group?></div>
<?php foreach ($keys as $key): if (!isset($pages[$key])) continue; ?>
<a href="/admin/?page=<?=$key?>" <?=$page===$key?'aria-current="page"':''?>><?=icon($key).$pages[$key]?><?php if ($key==='contacts'): ?><span class="new-count" aria-label="<?=$newCount?> yêu cầu mới"><?=$newCount?></span><?php endif ?></a>
<?php endforeach; endforeach ?>
</nav><footer>
<a class="my-account" href="/admin/?page=password"><i class="monogram"><?=h(mb_strtoupper(mb_substr($profileName,0,1)))?></i><span><strong><?=h($profileName)?></strong><small><?=ROLES[$user['role']]?></small></span></a>
<form action="/admin/" method="post"><?=csrf()?><button class="link" name="action" value="logout" aria-label="Đăng xuất" title="Đăng xuất"><?=icon('exit')?></button></form></footer>
</aside>
<main class="workspace" data-section="<?=h($page)?>">
<header><button type="button" id="menu" aria-controls="sidebar" aria-expanded="false" hidden><?=icon('menu')?>Menu</button>
<span class="crumb"><?=icon($page)?> <?=h($groupLabel)?> <span> / </span> <b><?=h($pages[$page])?></b></span>
<span class="date"><?=icon('calendar')?><?=date('d/m/Y')?></span>
<?php if(isset($pages['contacts'])): ?>
<span class="request-alert" role="status" aria-atomic="true"><a href="/admin/?page=contacts" target="_blank" rel="noopener" title="Mở yêu cầu khách hàng trong thẻ mới" <?=$newCount?'':'hidden'?>><?=$newCount?> mới</a></span>
<?php endif ?>
<a href="/">Xem website <?=icon('external')?></a></header>
<section class="heading <?=$leadPage?'cover-heading':''?>"><div>
<?php if($leadPage): ?><div class="eyebrow"><?=h($kicker[$page]??$groupLabel)?></div><?php endif ?>
<h1><?=h($title)?></h1></div>
<?php if($page==='contacts' && !$item && $user['role']==='owner'): ?>
<a class="bin-link secondary" href="/admin/?page=contacts<?=$bin?'':'&amp;bin=1'?>"><?=$bin?'← Về danh sách':icon('bin').'Thùng rác <b>'.$binCount.'</b>'?></a>
<?php elseif ($item): ?><a class="secondary" href="<?=h($baseLink)?>">← Danh sách</a>
<?php elseif ($page==='content' && $mutable): ?><a class="primary" href="/admin/?page=content&amp;kind=<?=$kind?>&amp;new=1"><?=icon('plus')?>Thêm <?=mb_strtolower(ADMIN_KINDS[$kind])?></a>
<?php elseif ($page==='accounts'): ?><a class="primary" href="/admin/?page=accounts&amp;new=1"><?=icon('plus')?>Thêm tài khoản</a>
<?php elseif ($page==='home' && isset($pages['content'])): ?><a class="primary" href="/admin/?page=content&amp;new=1"><?=icon('plus')?>Thêm mẫu</a><?php endif ?>
</section>
<?php if(isset($pipeline)): ?>
<div class="pipeline" aria-label="Lọc theo trạng thái">
<?php foreach(['new'=>'inbox','working'=>'contacts','quoted'=>'content','won'=>'tick'] as $stage=>$symbol): ?>
<form method="post" action="/admin/?page=contacts">
<?=csrf()?><input type="hidden" name="action" value="search">
<button name="status" value="<?=$stage?>" aria-pressed="<?=post('status')===$stage?'true':'false'?>">
<i><?=icon($symbol)?></i><span><?=STATUS[$stage]?><b><?=$pipeline[$stage]??0?></b></span></button>
</form>
<?php endforeach ?>
</div>
<?php endif ?>
<?php if ($notice): ?><p role="status"><?=h($notice)?></p><?php endif ?>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<?php $sheet=!$item && in_array($page,['contacts','content','accounts','activity'],true); if($sheet): ?><div class="records"><?php endif ?>
<?php if (!$item && $page==='content'): ?>
<nav class="tabs" aria-label="Loại nội dung">
<?php foreach (array_intersect_key(ADMIN_KINDS,PREFIXES) as $key=>$label): ?>
<a href="/admin/?page=content&amp;kind=<?=$key?>" <?=$kind===$key&&!$all?'aria-current="page"':''?>><?=$label?></a>
<?php endforeach ?>
<label class="foundation"><span>Nền tảng</span><select data-nav aria-label="Nội dung nền tảng"><option value="">Chọn nhóm</option>
<?php foreach (array_diff_key(ADMIN_KINDS,PREFIXES) as $key=>$label): ?><option value="/admin/?page=content&amp;kind=<?=$key?>" <?=$key===$kind?'selected':''?>><?=$label?></option><?php endforeach ?>
</select></label></nav>
<?php if ($mutable): ?><nav class="states" aria-label="Tình trạng">
<?php foreach ([''=>'Tất cả']+STATES as $key=>$label): ?><a href="/admin/?page=content&amp;kind=<?=$kind?><?=$all?'&amp;all=1':''?>&amp;status=<?=$key?>" <?=$state===$key?'aria-current="page"':''?>><?=$label?></a><?php endforeach ?>
</nav><?php endif ?>
<?php elseif ($bin): ?><p class="bin-info">Khôi phục để xem lại đầy đủ thông tin, lịch sử tư vấn và báo giá. Các yêu cầu ở đây không bị xóa vĩnh viễn.</p>
<?php elseif (!$item && $page==='contacts'): ?><nav class="tabs" aria-label="Nhu cầu khách hàng">
<?php foreach (CONTACT_TABS as $key=>$label): ?><a href="/admin/?page=contacts&amp;category=<?=$key?>" <?=$category===$key?'aria-current="page"':''?>><?=$label?></a><?php endforeach ?></nav>
<?php if ($category==='care'): ?><small>Yêu cầu còn mở chưa có lịch xác nhận hoặc đã quá hẹn. Các lịch quá hạn được xếp trước.</small>
<?php elseif ($category==='appointments'): ?><small>Chỉ hiển thị lịch đã xác nhận. Giờ khách mong muốn nằm trong chi tiết nhu cầu.</small><?php endif ?>
<?php if (post('group')==='phone'): ?><small>Mỗi số hiện một yêu cầu đại diện. Mở chi tiết để xem các yêu cầu cùng số. CSV vẫn xuất từng yêu cầu phù hợp.</small><?php endif ?>
<?php elseif ($page==='media'): ?><nav class="tabs"><a href="/admin/?page=media" <?=$hidden?'':'aria-current="page"'?>>Đang hiển thị</a><a href="/admin/?page=media&amp;hidden=1" <?=$hidden?'aria-current="page"':''?>>Đã ẩn</a></nav>
<?php endif ?>
<?php if (!$item && in_array($page,$searchPages,true)): ?>
<form class="search" method="post" id="search"><?=csrf()?><input type="hidden" name="action" value="search">
<label class="query"><?=icon('search')?><input type="search" name="q" aria-label="Tìm kiếm" maxlength="100" value="<?=h($search)?>" placeholder="<?=$page==='contacts'?'Tên, điện thoại, nội dung…':'Tìm kiếm…'?>"></label>
<?php if($page==='contacts'):
$activeFilters=count(array_filter(array_keys($filters),static fn($key)=>post($key)!==''));
?>
<details class="contact-filters" <?=$activeFilters?'open':''?>>
<summary><?=icon('filters')?> Bộ lọc<?=$activeFilters?' · '.$activeFilters:''?></summary>
<div class="filter-fields">
<?php endif ?>
<?php foreach ($filters as $key=>[$label,$values]): ?><select aria-label="<?=$label?>" name="<?=$key?>"><?php options([''=>$label]+$values,post($key)); ?></select><?php endforeach ?>
<?php if($page==='contacts'): ?></div></details><?php endif ?>
<button class="secondary">Tìm kiếm</button><?php if ($page==='contacts'&&!$bin): ?><button name="export" value="csv"><?=icon('download')?>Xuất CSV</button><?php endif ?>
<?php if ($action==='search'): ?><a href="<?=h($baseLink)?>">Xóa lọc</a><?php endif ?></form>
<?php endif ?>
<?php if ($page==='contacts' && !$item && $category==='appointments')require __DIR__.'/crm-overview.php'; ?>
<?php if ($page==='home'): ?>
<div class="metrics"><?php foreach ($metrics as [$label,$total,$caption,$link,$symbol]): ?>
<a class="panel metric" href="/admin/?page=<?=h($link)?>"><span><i><?=icon($symbol)?></i><?=$label?></span><strong><?=$total?></strong><small><?=$caption?> ↗</small></a>
<?php endforeach ?></div>
<?php if (isset($overview)): ?>
<section class="panel contact-summary" aria-label="Hiệu quả tư vấn">
<header class="contact-today">
<a href="/admin/?page=contacts"><b><?=$overview['received_today']?></b> yêu cầu hôm nay</a>
<a href="/admin/?page=contacts&amp;category=appointments"><b><?=$overview['scheduled_today']?></b> lịch hẹn hôm nay</a>
<span><b><?=$overview['consulting']?></b> đang tư vấn</span>
</header>
<div><b>Tỷ lệ chốt</b><strong><?=$overview['rate']?></strong><small><?=$overview['won']?> đã chốt / <?=$overview['total']?> yêu cầu</small></div>
<a href="/admin/?page=contacts&amp;category=care"><b>Quá hạn</b><strong><?=$overview['overdue']?></strong><small><?=$overview['unscheduled']?> yêu cầu mở chưa hẹn ↗</small></a>
<div><b>Mẫu được quan tâm</b>
<?php if (!$overview['samples']): ?><small>Chưa có yêu cầu gắn với mẫu.</small><?php endif ?>
<?php foreach ($overview['samples'] as $sample): ?><span class="sample-rank"><?=h($sample['title'])?><b><?=$sample['hits']?></b></span><?php endforeach ?></div>
</section><?php require __DIR__.'/crm-overview.php';endif ?>
<div class="dashboard">
<?php if (isset($recentContacts)): ?><section class="panel"><h2>Yêu cầu gần đây</h2>
<?php if (!$recentContacts) emptyBox('Chưa có yêu cầu phù hợp.');
foreach ($recentContacts as $r): ?><a class="entry" href="<?=h(contactLink($r))?>"><span><?=CATEGORIES[$r['category']]?> #<?=$r['id']?><small><?=h($r['created_at'])?></small></span><?=badge($r['status'])?></a><?php endforeach ?></section>
<?php endif ?>
<?php if (isset($recentContent)): ?><section class="panel"><h2>Nội dung gần đây</h2>
<?php if (!$recentContent) emptyBox('Chưa có nội dung phù hợp.');
foreach ($recentContent as $r): ?><a class="entry" href="<?=h(editLink($r))?>"><span><?=h($r['title'])?><small><?=ADMIN_KINDS[$r['kind']]?> · <?=h($r['updated_at'])?></small></span><?=icon('arrow')?></a><?php endforeach ?></section><?php endif ?>
<?php if (isset($appointments)): ?><section class="panel schedule"><h2><?=icon('calendar')?> Lịch hẹn sắp tới</h2>
<?php if (!$appointments) emptyBox('Chưa có lịch hẹn sắp tới.');
foreach ($appointments as $r): ?><a class="entry" href="<?=h(contactLink($r))?>"><?=CATEGORIES[$r['category']]?> #<?=$r['id']?><b><?=h($r['appointment_at'])?></b></a><?php endforeach ?></section><?php endif ?>
</div>
<?php elseif ($page==='homepage'): require __DIR__.'/admin-home-view.php';
elseif ($item || in_array($page,['settings','password','media'],true)): require __DIR__.'/admin-forms.php';
if($page==='password'): require __DIR__.'/account-security-view.php'; endif;
else: require __DIR__.'/admin-list.php'; endif ?>
<?php if ($number>1 || count($rows)>20): ?><nav class="pagination">
<?php foreach ([$number-1=>'← Trang trước',$number+1=>'Trang sau →'] as $n=>$text):
if ($n<1 || ($n>$number && count($rows)<=20)) continue;
if ($action==='search'): ?><button class="secondary" form="search" name="n" value="<?=$n?>"><?=$text?></button>
<?php else: ?><a href="<?=h($baseLink)?>&amp;n=<?=$n?>"><?=$text?></a><?php endif; endforeach ?></nav><?php endif ?>
<?php if($sheet): ?></div><?php endif ?>
</main></div><?php endif ?></body></html>
