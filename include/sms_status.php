<?php

if(!defined('ABSPATH'))
{
	$folder = str_replace("/wp-content/plugins/mf_sms/include", "/", dirname(__FILE__));

	require_once($folder."wp-load.php");
}

include_once("classes.php");

$remote_server_ip = apply_filters('get_current_visitor_ip', "");

$service = check_var('service', 'char', true, 'cellsynt');

$arr_ips = [];

switch($service)
{
	default:
	case 'cellsynt':
		$tracking_id = check_var('trackingid', 'char');
		$status = check_var('status', 'char');

		for($i = 64; $i <= 71; $i++)
		{
			$arr_ips[] = "83.138.162.".$i;
		}

		for($i = 144; $i <= 151; $i++)
		{
			$arr_ips[] = "159.135.143.".$i;
		}
	break;

	case 'pixie':
		$raw = file_get_contents('php://input');
		$arr_json = json_decode($raw, true);

		$tracking_id = $arr_json['id']; // smsId
		$status = strtolower($arr_json['outgoingStatus']['code']);

		$arr_ips[] = "34.140.202.119";
	break;
}

if(!in_array($remote_server_ip, $arr_ips))
{
	do_log("Wrong IP: ".$service.", ".$remote_server_ip.", ".$tracking_id.", ".$status);

	header("Status: 503 Unknown IP-address");
}

else if($tracking_id == '' || $status == '')
{
	$raw = file_get_contents('php://input');
	$arr_json = json_decode($raw, true);

	do_log("No trackingIDs or status attached (".var_export($_REQUEST, true).", ".var_export($arr_json, true).")");

	header("Status: 400 Bad Request");
}

else
{
	$obj_sms = new mf_sms();

	$post_id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM ".$wpdb->posts." LEFT JOIN ".$wpdb->postmeta." ON ".$wpdb->posts.".ID = ".$wpdb->postmeta.".post_id WHERE post_type = %s AND (post_excerpt LIKE %s OR (meta_key = %s AND meta_value LIKE %s)) LIMIT 0, 1", $obj_sms->post_type, "%".$tracking_id."%", $obj_sms->meta_prefix.'trackingids', "%".$tracking_id."%"));

	if($post_id > 0)
	{
		$wpdb->query($wpdb->prepare("UPDATE ".$wpdb->posts." SET post_status = %s AND post_password = '' WHERE ID = '%d'", $status, $post_id));

		if($wpdb->rows_affected == 1)
		{
			header("Status: 200 OK");
		}

		else
		{
			do_log("No trackingIDs were updated (".var_export($_REQUEST, true).", ".$wpdb->last_query.")");

			header("Status: 500 Internal Server Error");
		}
	}

	/*else
	{
		$wpdb->get_results($wpdb->prepare("SELECT ID FROM ".$wpdb->posts." WHERE post_type = %s AND post_date > DATE_SUB(NOW(), INTERVAL 10 DAY) LIMIT 0, 1", $obj_sms->post_type));

		if($wpdb->num_rows > 0)
		{
			do_log("There were trackingIDs that matched (".var_export($_REQUEST, true)." + ".$tracking_id." + ".$status.", ".$wpdb->last_query.")");

			header("Status: 500 Internal Server Error");
		}
	}*/
}