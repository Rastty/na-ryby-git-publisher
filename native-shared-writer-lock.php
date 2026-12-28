<?php
/** Coordinated native publisher claim primitive. Review candidate; no hooks. */
if (!defined('ABSPATH')) { exit; }

final class NRY_Shared_Claim_V1 {
    const LOCK = 'nry_gp_auto_lock_v1';

    private static function allowed($name) {
        return $name===self::LOCK || $name==='nry_gp_auto_enabled_v1' || $name==='nry_navazce_v1_private_snapshot'
            || (is_string($name) && preg_match('/\Anry_reviewed_create_v1_(?:snapshot|receipt)_[a-f0-9]{64}\z/D',$name)===1);
    }
    private static function table() {
        global $wpdb;
        return is_object($wpdb) && isset($wpdb->options) && is_string($wpdb->options)
            && preg_match('/\A[A-Za-z0-9_]+\z/D',$wpdb->options)===1
            ? '`'.$wpdb->options.'`' : false;
    }
    // Never consult WordPress object-cache or option filters for claims.
    // null=absent; false=invalid/unavailable; string=one exact persisted row.
    private static function raw($name) {
        global $wpdb;
        $table=self::table();
        if (!$table || !self::allowed($name)) return false;
        $sql=$wpdb->prepare("SELECT option_name, option_value FROM $table WHERE option_name=%s LIMIT 2",$name);
        if (!is_string($sql)) return false;
        $rows=$wpdb->get_results($sql,ARRAY_A);
        if ($wpdb->last_error!=='' || !is_array($rows)) return false;
        if (count($rows)===0) return null;
        return count($rows)===1 && ($rows[0]['option_name']??null)===$name
            && is_string($rows[0]['option_value']??null) ? $rows[0]['option_value'] : false;
    }
    public static function absent($name) { return self::raw($name)===null; }
    public static function mode() {
        $raw=self::raw('nry_gp_auto_enabled_v1');
        if ($raw==='yes') return 'enabled';
        if ($raw===null || $raw==='no') return 'disabled';
        return 'unavailable';
    }
    public static function matches($name,$value) {
        return is_array($value) && self::raw($name)===serialize($value);
    }
    private static function unique_name_index() {
        global $wpdb;
        $table=self::table();
        if (!$table) return false;
        $rows=$wpdb->get_results("SHOW INDEX FROM $table",ARRAY_A);
        if ($wpdb->last_error!=='' || !is_array($rows)) return false;
        $groups=array();
        foreach ($rows as $row) {
            if (!is_string($row['Key_name']??null)) return false;
            $groups[$row['Key_name']][]=$row;
        }
        foreach ($groups as $rows) {
            if (count($rows)!==1) continue;
            $r=$rows[0];
            if ((string)($r['Non_unique']??'')==='0'
                && (string)($r['Seq_in_index']??'')==='1'
                && ($r['Column_name']??'')==='option_name'
                && array_key_exists('Sub_part',$r) && $r['Sub_part']===null) return true;
        }
        return false;
    }
    private static function invalidate($name) {
        // All our claims are non-autoloaded. Correctness never depends on cache.
        wp_cache_delete($name,'options');
        wp_cache_delete('notoptions','options');
    }
    private static function claim($name,$value) {
        global $wpdb;
        $table=self::table();
        if (!$table || !self::allowed($name) || !is_array($value)
            || !self::unique_name_index()) return false;
        $raw=serialize($value);
        if (strlen($raw)>4096) return false;
        // Plain INSERT intentionally has no UPDATE/REPLACE/IGNORE path. The
        // unique key is authoritative even when two workers both saw absence.
        // Suppress expected duplicate-key browser output; still inspect error/row count.
        $sql=$wpdb->prepare("INSERT INTO $table (option_name,option_value,autoload) VALUES (%s,%s,'no')",$name,$raw);
        if (!is_string($sql)) return false;
        $old=$wpdb->suppress_errors(true);
        try {
            $count=$wpdb->query($sql);
            $ok=$count===1 && $wpdb->last_error==='';
        } finally { $wpdb->suppress_errors($old); }
        if (!$ok) return false;
        self::invalidate($name);
        // Ambiguous/truncated/missing readback leaves the claim in place; no retries/delete.
        return self::raw($name)===$raw;
    }
    public static function claim_snapshot($name,$value) {
        if ($name!=='nry_navazce_v1_private_snapshot'
            && (!is_string($name)||preg_match('/\Anry_reviewed_create_v1_snapshot_[a-f0-9]{64}\z/D',$name)!==1)) return false;
        return self::claim($name,$value);
    }
    private static function valid_token($token) {
        return is_string($token) && preg_match('/\A[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\z/D',$token)===1;
    }
    private static function read_lock() {
        $raw=self::raw(self::LOCK);
        if ($raw===null) return array('state'=>'absent');
        // Validate exact PHP serialization without ever unserializing objects or arbitrary data.
        if (!is_string($raw) || preg_match('/\Aa:2:\{s:5:"token";s:36:"([a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12})";s:7:"expires";i:([1-9][0-9]{0,9});\}\z/D',$raw,$m)!==1)
            return array('state'=>'invalid_or_unavailable');
        return array('state'=>'held','token'=>$m[1],'expires'=>(int)$m[2],'raw'=>$raw);
    }
    public static function state() {
        $held=self::read_lock();
        if ($held['state']==='held') return $held['expires']>time()?'busy':'stale';
        return $held['state'];
    }
    public static function acquire() {
        $token=wp_generate_uuid4();
        if (!self::valid_token($token)) return false;
        return self::claim(self::LOCK,array('token'=>$token,'expires'=>time()+600)) ? $token : false;
    }
    public static function owns($token) {
        $held=self::read_lock();
        return self::valid_token($token) && $held['state']==='held'
            && hash_equals($held['token'],$token) && $held['expires']>time();
    }
    public static function release($token) {
        global $wpdb;
        $table=self::table();
        $held=self::read_lock();
        if (!$table || !self::valid_token($token) || $held['state']!=='held'
            || !hash_equals($held['token'],$token)) return false;
        // One statement, bytewise predicate. A replacement between SELECT and
        // DELETE is not removed. Only the exact original owner may release,
        // even after expiry; no other writer ever steals/resets a stale lock.
        $sql=$wpdb->prepare("DELETE FROM $table WHERE option_name=%s AND BINARY option_name=BINARY %s AND BINARY option_value=BINARY %s LIMIT 1",self::LOCK,self::LOCK,$held['raw']);
        if (!is_string($sql)) return false;
        $count=$wpdb->query($sql);
        if ($count!==1 || $wpdb->last_error!=='') return false;
        self::invalidate(self::LOCK);
        return true;
    }
}
