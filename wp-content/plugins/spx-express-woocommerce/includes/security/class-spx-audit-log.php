<?php
defined( 'ABSPATH' ) || exit;

final class SPX_Audit_Log {
	public static function record( string $action, string $entity_type, $entity_id = '', array $context = array(), string $source = 'system' ): string {
		global $wpdb; $correlation = function_exists( 'wp_generate_uuid4' ) ? wp_generate_uuid4() : uniqid( 'spx-', true );
		$safe = self::redact( $context );
		$wpdb->insert( $wpdb->prefix . 'spx_audit_log', array( 'actor_id'=>function_exists('get_current_user_id')?get_current_user_id():0, 'source'=>substr(sanitize_key($source),0,24), 'action'=>substr(sanitize_key($action),0,64), 'entity_type'=>substr(sanitize_key($entity_type),0,32), 'entity_id'=>substr(sanitize_text_field((string)$entity_id),0,64), 'correlation_id'=>$correlation, 'context_json'=>wp_json_encode($safe,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES), 'created_at'=>gmdate('Y-m-d H:i:s') ), array('%d','%s','%s','%s','%s','%s','%s','%s') );
		return $correlation;
	}

	public static function redact( array $context ): array {
		$out=array(); foreach($context as$key=>$value){$k=strtolower((string)$key); if(preg_match('/secret|token|signature|authorization|password|check.sign|raw.body/',$k)){$out[$key]='[REDACTED]';continue;} if(is_array($value)){$out[$key]=self::redact($value);} elseif(is_scalar($value)||null===$value){$out[$key]=is_string($value)?SPX_Logger::redact(substr($value,0,500)):$value;}} return$out;
	}
}
