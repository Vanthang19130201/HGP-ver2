<?php
declare(strict_types=1);
require_once __DIR__.'/sync.php';
const KINDS=['product'=>'Mẫu nội thất','service'=>'Dịch vụ','project'=>'Dự án',
    'reference'=>'Tư liệu công trình','article'=>'Bài viết','faq'=>'Câu hỏi thường gặp'];

function customerPage(string $html):string {
    $html=strtr($html,[
        '<html '=>'<html data-local-contact ' , 
        'Chuẩn bị nội dung tư vấn trên thiết bị. Website chưa gửi hoặc tiếp nhận yêu cầu.'=>'Chia sẻ nhu cầu và chọn thời gian thuận tiện để được tư vấn.',
        'hoặc chuẩn bị nội dung bên dưới.'=>'hoặc gửi yêu cầu bên dưới.',
        'Biểu mẫu chỉ hoạt động trên thiết bị và chưa gửi thông tin đến Hoàng Gia Phát.'=>'Bản thử nghiệm chỉ gửi đến trang quản trị trên máy này.',
        '<p class="meta">Thông tin này chỉ ở trong bộ nhớ trang, không được lưu khi tải lại.</p>'=>'<label for="contact-time">Giờ liên hệ mong muốn (tùy chọn)</label><input type="text" id="contact-time" name="preferred" autocomplete="off" maxlength="100" placeholder="Ví dụ 14–16 giờ thứ Bảy">',
        'Tôi hiểu nội dung chỉ được chuẩn bị trên thiết bị, chưa được gửi tới Hoàng Gia Phát.'=>'Tôi đồng ý gửi thông tin liên hệ và nhu cầu đã chọn để được tư vấn.',
        'Kiểm tra nội dung →'=>'Gửi yêu cầu tư vấn',
        '</div><section data-contact-confirm hidden>'=>'<label hidden aria-hidden="true">Website<input type="text" tabindex="-1" name="website" autocomplete="off"></label><details class="contact-plan" id="survey"><summary>Đề nghị lịch khảo sát</summary><p class="meta">Chọn từ ngày mai theo giờ Việt Nam. Lịch chỉ được xác nhận khi nhân viên liên hệ.</p><label for="survey-date">Ngày mong muốn</label><input type="date" id="survey-date"><label for="survey-time">Buổi</label><select id="survey-time"><option value="">Chọn buổi</option><option>Sáng</option><option>Chiều</option></select><label for="survey-area">Khu vực khảo sát</label><input id="survey-area" maxlength="120" placeholder="Phường, tỉnh hoặc thành phố" autocomplete="off"><button type="button" class="text-link" id="survey-clear">Bỏ lịch khảo sát</button></details><details class="contact-plan"><summary>Đính kèm ảnh mặt bằng (tùy chọn)</summary><label for="contact-plan">Tối đa 3 ảnh JPG, PNG hoặc WebP, mỗi ảnh tối đa 4 MB</label><input type="file" multiple id="contact-plan" accept="image/jpeg,image/png,image/webp"><p class="meta">Chỉ gửi phần mặt bằng cần tư vấn. Hãy che thông tin riêng tư trước khi gửi.</p></details></div><section data-contact-confirm hidden>',
        'Bạn có thể gọi điện hoặc tự mở ứng dụng email để trao đổi.'=>'Bạn cũng có thể trao đổi trực tiếp qua điện thoại hoặc Zalo.',
        '<button class="pill" data-contact-restart>Soạn lại'=>'<a class="pill" href="https://zalo.me/0977931899">Zalo</a><button class="pill" data-contact-restart>Gửi yêu cầu khác',
        'Họ tên, điện thoại và nội dung tư vấn chỉ ở trong bộ nhớ của trang. Không gửi lên máy chủ, không lưu vào bộ nhớ trình duyệt, đường dẫn hay nhật ký. Tải lại trang sẽ xóa nội dung này.'=>'Khi xác nhận gửi, thông tin liên hệ và nhu cầu được lưu trong cơ sở dữ liệu cục bộ để quản trị viên và nhân viên tư vấn xử lý. Chỉ dùng thông tin giả để thử nghiệm.',
    ]);
    if(defined('HGP_HOSTED'))$html=strtr($html,[
        'data-local-contact'=>'data-local-contact data-hosted-contact',
        'Bản thử nghiệm chỉ gửi đến trang quản trị trên máy này.'=>'Thông tin của bạn sẽ được gửi đến bộ phận tư vấn Hoàng Gia Phát.',
        'cơ sở dữ liệu cục bộ để quản trị viên và nhân viên tư vấn xử lý. Chỉ dùng thông tin giả để thử nghiệm.'=>'hệ thống của Hoàng Gia Phát để nhân viên tiếp nhận và tư vấn.',
    ]);
    $changes=array_filter(query("SELECT code,title,body,kind,status,metadata FROM new_content WHERE revision>1 AND status='published'")->fetchAll(PDO::FETCH_UNIQUE),'isReleased');
    return renderChanges($html,$changes);
}

function articleSections(string $body):array {
    $lines=preg_split('/\R/u',$body,-1,PREG_SPLIT_NO_EMPTY);
    $sections=[];
    foreach (array_chunk($lines,2) as $pair) {
        $sections[]=['heading'=>$pair[0],'text'=>$pair[1]??''];
    }
    return $sections;
}

function renderChanges(string $html,array $changes):string {
    if (!$changes) return $html;
    $original=json_decode(file_get_contents(SITE.'/assets/data/design21.json'),true,512,JSON_THROW_ON_ERROR);
    $html=syncTerms($html,$changes,array_column($original,null,'code'));
    $map=[];
    foreach ($original as $record) {
        $code=$record['code'];
        $row=$changes[$code]??null;
        if (!$row) continue;
        if(in_array($record['kind'],['category','item','wood'],true))continue;
        $map[h($record['title'])]=h($row['title']);
        if ($record['kind']==='article') {
            $first=h($record['fields']['sections'][0]['heading']);
            if (!str_contains($html,'class="article-section" tabindex="-1"><h2>'.$first.'</h2>')) continue;
            $toc=$copy='';
            preg_match('~<a href="([^"]+#muc-)1">~',$html,$href);
            foreach (articleSections($row['body']) as $j=>$section) {
                $num=$j+1;
                $heading=h($section['heading']);
                $toc.='<a href="'.$href[1].$num.'"><span>'.sprintf('%02d',$num).'</span>'.$heading.'</a>';
                $copy.='<section id="muc-'.$num.'" class="article-section" tabindex="-1"><h2>'.$heading.'</h2><p>'.h($section['text']).'</p></section>';
            }
            $html=preg_replace_callback('~(<nav class="article-toc"[^>]*><p>.*?</p>).*?</nav>~s',fn($m)=>$m[1].$toc.'</nav>',$html);
            $html=preg_replace_callback('~(<article class="prose article-copy">).*?(?=<aside class="article-checklist")~s',fn($m)=>$m[1].$copy,$html);
        } elseif ($record['kind']!=='project' || str_contains($html,'service-'.$code.'"')) {
            $old=h($record['body']);
            $paragraphs=array_map('h',preg_split('/\R+/u',$row['body'],-1,PREG_SPLIT_NO_EMPTY));
            if ($old!=='') {
                $map['<p>'.$old.'</p>']='<p>'.implode('</p><p>',$paragraphs).'</p>';
                $map[$old]=implode('<br>',$paragraphs);
            }
        }
    }
    // JSON blocks use their own encoding. Keep the original slugs and sample IDs.
    $parts=preg_split('~(<script\b[^>]*>.*?</script>)~s',$html,-1,PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i=>$block) {
        if ($i%2===0) {
            $parts[$i]=strtr($block,$map);
            continue;
        }
        if (!preg_match('~^(<script id="(design21-data|hgp-data)"[^>]*>)(.*)</script>$~s',$block,$match)) continue;
        $data=json_decode($match[3],true,512,JSON_THROW_ON_ERROR);
        if ($match[2]==='hgp-data') {
            foreach ($data['samples'] as &$sample) {
                if (isset($changes[$sample['code']])) $sample['name']=$changes[$sample['code']]['title'];
            }
        } else {
            foreach ($data as &$record) {
                $row=$changes[$record['code']]??null;
                if (!$row) continue;
                $record['title']=$row['title'];
                $record['body']=$row['body'];
            }
        }
        $parts[$i]=$match[1].json_encode($data,JSON_HEX_TAG|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).'</script>';
    }
    return implode('',$parts);
}
