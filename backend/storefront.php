<?php
declare(strict_types=1);
require_once __DIR__.'/appearance.php';
require_once __DIR__.'/seo.php';
const LIST_PATHS=['product'=>'mau-noi-that','article'=>'kien-thuc','service'=>'dich-vu','project'=>'du-an'];
function storefront(string $path,string $html,bool $dynamic):string {
    $html=customerPage($html);
    $settings=query("SELECT setting_key,setting_value FROM new_settings WHERE setting_key NOT LIKE 'auth:%' AND setting_key NOT LIKE 'ops:%'")->fetchAll(PDO::FETCH_KEY_PAIR);
    $company=array_column(json_decode(file_get_contents(SITE.'/assets/data/design21.json'),true),'fields','code')['company'];
    $replace=[];
    foreach(['address','phone','email','facebook','zalo'] as $key){
        if(!empty($settings[$key]) && $company[$key]!==$settings[$key]) $replace[h($company[$key])]=h($settings[$key]);
    }
    if(isset($replace[$company['phone']])) $replace['0373 837 537']=h($settings['phone']);
    if(!empty($settings['address']))$replace[urlencode($company['address'])]=urlencode($settings['address']);
    if(($settings['brand']??'')!=='Hoàng Gia Phát' && !empty($settings['brand'])) $replace['Hoàng Gia Phát']=h($settings['brand']);
    if($replace) $html=preg_replace_callback('~<script\b[^>]*>.*?</script>(*SKIP)(*F)|[^<]+~s',fn($m)=>strtr($m[0],$replace),$html);
    $rows=query('SELECT * FROM new_content ORDER BY sort_order,code')->fetchAll();
    $dirty=array_filter($rows,fn($r)=>$r['revision']>1 || $r['status']!=='published' || preg_match('/\d{8}$/',$r['code']) || $r['cover_id']);
    if($dynamic || $dirty || !empty($settings['featured'])){
        require_once __DIR__.'/publish.php';
        [$html,$current]=publishContent($html,$path,$rows,$settings,$dynamic);
    }
    $seo=$current??($path==='/'?$settings:[]);
    if (!empty($seo['seo_title'])) $html=preg_replace_callback('~<title>.*?</title>~s',fn()=>'<title>'.h($seo['seo_title']).'</title>',$html);
    if (!empty($seo['seo_description'])) $html=preg_replace_callback('~<meta name="description"[^>]*>~',fn()=>'<meta name="description" content="'.h($seo['seo_description']).'">',$html);
    if($path==='/' && !$dynamic){
        require_once __DIR__.'/home.php';
        $html=homeRender($html,$settings['home_title']??'');
    }
    if($path==='/du-an/' && !empty($settings['home_v1'])){
        require_once __DIR__.'/home.php';
        $html=syncFilms($html);
    }
    return pageHead(applyAppearance(aliasMarkup($html,$rows),$settings),$path,$rows,$settings);
}
