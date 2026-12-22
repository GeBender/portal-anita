<?php

class ListFiles
{
    public $url;
    
    public function __construct ($url) {
        $this->url = $url;
    }
    
    public function getImages($address) {
        return $this->get($address, ['jpg', 'jpeg', 'gif', 'png']);
    }

    public function get($address, $fileTypes) {
        $contents = @file_get_contents($this->url . $address);
        preg_match_all( '/<a[^>]*href=[\"|\'](.*)[\"|\']/Ui', $contents, $out, PREG_PATTERN_ORDER);

        $files = [];
        foreach ($out[1] as $k=>$v){
            $parts = explode('.', $v);
            $extention = (is_array($parts)) ? array_pop($parts) : $parts;
            
            if (in_array($extention, $fileTypes)) {
                $files[] = $v;
            }
        }
        return $files;
    }
}