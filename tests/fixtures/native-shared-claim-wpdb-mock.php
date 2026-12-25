<?php
/** Standalone SQL contract fixture; never packaged as a WordPress runtime module. */
if (!defined('ARRAY_A')) define('ARRAY_A','ARRAY_A');
function wp_cache_delete($key,$group) { return true; }
final class NativeSharedClaimTestDB {
    public $options='wp_options';
    public $last_error='';
    private $args=array();
    private $suppressed=false;
    public function prepare($sql,...$args) { $this->args=$args; return $sql; }
    public function suppress_errors($value) {
        $old=$this->suppressed; $this->suppressed=$value; return $old;
    }
    public function get_results($sql,$type) {
        $this->last_error='';
        if ($sql==='SHOW INDEX FROM `wp_options`')
            return array(array('Key_name'=>'option_name','Non_unique'=>'0',
                'Seq_in_index'=>'1','Column_name'=>'option_name','Sub_part'=>null));
        if ($sql!=='SELECT option_name, option_value FROM `wp_options` WHERE option_name=%s LIMIT 2'
            || count($this->args)!==1) throw new RuntimeException('unexpected read SQL');
        $key=$this->args[0];
        if (!array_key_exists($key,$GLOBALS['options'])) return array();
        $value=$GLOBALS['options'][$key];
        return array(array('option_name'=>$key,'option_value'=>is_array($value)?serialize($value):$value));
    }
    public function query($sql) {
        $this->last_error='';
        if ($sql==="INSERT INTO `wp_options` (option_name,option_value,autoload) VALUES (%s,%s,'no')"
            && count($this->args)===2) {
            [$key,$bytes]=$this->args;
            if (array_key_exists($key,$GLOBALS['options'])) {
                $this->last_error='synthetic duplicate key'; return false;
            }
            $value=unserialize($bytes,array('allowed_classes'=>false));
            if (!is_array($value) || serialize($value)!==$bytes) throw new RuntimeException('noncanonical fixture value');
            $GLOBALS['options'][$key]=$value; return 1;
        }
        if ($sql==='DELETE FROM `wp_options` WHERE option_name=%s AND BINARY option_name=BINARY %s AND BINARY option_value=BINARY %s LIMIT 1'
            && count($this->args)===3) {
            [$key,$exactKey,$bytes]=$this->args;
            if ($key!==$exactKey || !array_key_exists($key,$GLOBALS['options'])
                || serialize($GLOBALS['options'][$key])!==$bytes) return 0;
            unset($GLOBALS['options'][$key]); return 1;
        }
        throw new RuntimeException('unexpected write SQL');
    }
}
$GLOBALS['wpdb']=new NativeSharedClaimTestDB();
