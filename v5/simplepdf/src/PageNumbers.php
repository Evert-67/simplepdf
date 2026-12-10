<?php
namespace CodePug\SimplePDF;

final class PageNumbers
{
    public static function defaults(): array
    {
        return ['mode'=>'auto','position'=>'bottom','align'=>'left','text'=>'Page {page} of {pages}','offset'=>8.5,'size'=>8];
    }
    public static function validate(array $input): array
    {
        $data = array_merge(self::defaults(), $input);
        foreach (['mode'=>['auto','on','off'],'position'=>['top','bottom'],'align'=>['left','center','right']] as $key=>$allowed) {
            if (!in_array($data[$key], $allowed, true)) throw new \InvalidArgumentException('Invalid page number ' . $key . '.');
        }
        if (!is_string($data['text']) || strlen($data['text'])>100 || !preg_match('//u',$data['text']) || preg_match('/[<>\x00-\x1F]/',$data['text']) || strpos($data['text'],'{page}')===false) throw new \InvalidArgumentException('Page number text must contain {page}, up to 100 bytes, without HTML.');
        foreach (['offset'=>[5,30],'size'=>[6,14]] as $key=>$range) {
            if (!is_scalar($data[$key]) || !is_numeric($data[$key]) || (float)$data[$key]<$range[0] || (float)$data[$key]>$range[1]) throw new \InvalidArgumentException('Invalid page number ' . $key . '.');
            $data[$key] = (float)$data[$key];
        }
        return array_intersect_key($data,self::defaults());
    }
}
