<?php
/*
Plugin Name: Peter's Post Notes Notifications
Description: Custom plugin
Author: Faraz Ahmed
Author URI: http://farazthewebguy.com
Text Domain: ppn_notifications
*/

// block direct access
defined('ABSPATH') or die('No script kiddies please!');

add_action('admin_enqueue_scripts', 'ppn_notifications_admin_enqueue_scripts');
function ppn_notifications_admin_enqueue_scripts() {
	if (class_exists('ppnFunctionCollection')) {
		// CSS
		wp_enqueue_style('ppn_notifications-fancybox', plugin_dir_url( __FILE__ ).'assets/jquery.fancybox.min.css', array(), '1.0');
		
		// JS
		wp_enqueue_script('ppn_notifications-fancybox', plugin_dir_url( __FILE__ ).'assets/jquery.fancybox.min.js', array('jquery'));
	}
}

add_action('admin_footer', 'ppn_notifications_admin_footer');
function ppn_notifications_admin_footer() {
	if (class_exists('ppnFunctionCollection')) {
		global $current_user, $wpdb;
		
		$ppn_notifications_lastnote_time = (int)get_user_meta($current_user->ID, 'ppn_notifications_lastnote_time' , true);	
		date_default_timezone_set('America/Los_Angeles');
		$formatted_time = date('Y-m-d H:i:s', $ppn_notifications_lastnote_time);
		$username = '@'.$current_user->user_login;
		
		$wpdb_query = "SELECT * FROM {$wpdb->prefix}collabnotes WHERE notetime >= '$formatted_time' AND notecontent LIKE '%{$username}%' GROUP BY postid";
		$notes = $wpdb->get_results($wpdb_query);
		
		if ($notes) {
			$display_name = $current_user->display_name ;
			$posts = '';
			foreach ($notes as $note) {
				//echo get_permalink($note->postid);exit;
				$wpdb_query = "SELECT * FROM {$wpdb->prefix}collabnotes WHERE notetime >= '$formatted_time' AND notecontent LIKE '%{$username}%' AND postid = ".$note->postid.' ORDER BY notetime DESC';
				$collabnotes = $wpdb->get_results($wpdb_query);
				$notecontent = '<ul style="list-style: disc; padding-left: 20px;">';
				foreach ($collabnotes as $collabnote) {
					$notecontent .= '<li>'.str_replace(array("\n", "\r"), '', $collabnote->notecontent).'</li>';					
				}
				$notecontent .= '</ul>';
				$posts .= '<li><a href="'.get_edit_post_link($note->postid).'">'.get_the_title($note->postid).'</a>'.$notecontent.'</li>';
			}
			echo '<style>.fancybox-content { padding: 20px; }</style>';
			echo '<script>
				jQuery(document).ready(function() {
					jQuery.fancybox.open({
						src:\'<div class="message"><h1>Notifications Pending</h1><h2>Dear '.$display_name.',</h2><p>You have notifications pending on following posts:</p><ul>'.$posts.'</ul></div>\',
						type: \'inline\',
						opts: {clickSlide:false}
					});
				});
			</script>';
			
			update_user_meta($current_user->ID, 'ppn_notifications_lastnote_time', time());
		}
	}
}
// add dashboard widget
add_action('wp_dashboard_setup', 'ppn_notifications_dashboard_setup', 1);
  
function ppn_notifications_dashboard_setup() {	
 	if (class_exists('ppnFunctionCollection')) {
		wp_add_dashboard_widget('ppn_notifications_dashboard_widget', 'Post Notifications', 'ppn_notifications_dashboard_widget');
	}
}
 
function ppn_notifications_dashboard_widget() {
	global $current_user, $wpdb;
	$username = '@'.$current_user->user_login;
	$display_name = $current_user->display_name;
	$user_id = get_current_user_id();
	//$user_id = 12554;
	if ($user_id ==  12554) $username = '';
	
	$wpdb_query = "SELECT * FROM {$wpdb->prefix}collabnotes WHERE notecontent LIKE '%{$username}%' GROUP BY postid ORDER by postid DESC";
	$notes = $wpdb->get_results($wpdb_query);
	if ($notes) {
		$posts = '';
		foreach ($notes as $note) {
			//echo get_permalink($note->postid);exit;
			$wpdb_query = "SELECT * FROM {$wpdb->prefix}collabnotes WHERE notecontent LIKE '%{$username}%' AND postid = ".$note->postid.' ORDER BY notetime DESC';
			$collabnotes = $wpdb->get_results($wpdb_query);
			$notecontent = '<ul style="list-style: disc; padding-left: 20px; display: none;">';
			foreach ($collabnotes as $collabnote) {
				$notecontent .= '<li><span style="font-weight: 700;">'.date('M j, Y \a\t H:i', strtotime($collabnote->notetime)).'</span><br/>'.str_replace(array("\n", "\r"), '', $collabnote->notecontent).'</li>';					
			}
			$notecontent .= '</ul>';
			$posts .= '<li><a href="#" class="toggle-notes">'.(get_the_title($note->postid) ?: 'NOT FOUND' ).'</a>'.$notecontent.'</li>';
		}
	}
	
	echo '<p>Dear '.$display_name.', please click on the posts below to find all your post notifications:</p><ol>'.$posts.'</ol>';
	echo '<script>
			jQuery(document).ready(function() {
				jQuery(".toggle-notes").click(function() {
					jQuery(this).parent().children("ul").toggle();
					
					return false;
				});
			});
		  </script>';
}