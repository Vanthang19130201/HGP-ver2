<?php
declare(strict_types=1);
// Keep single uploads byte-compatible with existing private WebP downloads.
// Multiple uploads use an internal count and fixed-width lengths in the same BLOB.
function packPlanImages(array $images):string {
    if(count($images)===1)return $images[0];
    if(count($images)<2||count($images)>3)throw new DomainException();
    $bytes='HGP'.count($images);
    foreach($images as $image)$bytes.=pack('N',strlen($image)).$image;
    return $bytes;
}
function unpackPlanImages(string $bytes):array {
    if(str_starts_with($bytes,'RIFF'))return [$bytes];
    if(!in_array(substr($bytes,0,4),['HGP2','HGP3'],true))return [];
    $offset=4;
    $images=[];
    while(count($images)<(int)$bytes[3]){
        if(strlen($bytes)<$offset+4)return [];
        $size=unpack('N',$bytes,$offset)[1];
        $offset+=4;
        if($size>4194304||strlen($bytes)<$offset+$size||substr($bytes,$offset,4)!=='RIFF')return [];
        $images[]=substr($bytes,$offset,$size);
        $offset+=$size;
    }
    return $offset===strlen($bytes)?$images:[];
}
