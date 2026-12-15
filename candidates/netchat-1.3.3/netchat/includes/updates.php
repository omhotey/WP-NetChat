<?php
/** Offer compatible stable GitHub releases through the WordPress updater. */
if (!defined('ABSPATH')) exit;

function netchat_github_update_candidate($release,$installed) {
 if(!is_array($release)||($release['draft']??null)!==false||($release['prerelease']??null)!==false||!is_string($release['tag_name']??null)||!preg_match('/^v(1\.3\.(?:0|[1-9][0-9]*))$/D',$release['tag_name'],$m)||!is_string($installed)||!preg_match('/^1\.3\.(?:0|[1-9][0-9]*)$/D',$installed)||version_compare($installed,'1.3.3','<')||version_compare($m[1],$installed,'<=')||!is_array($release['assets']??null))return false;
 $name='netchat-wp-'.$m[1].'.zip';$expected='https://github.com/omhotey/WP-NetChat/releases/download/'.$release['tag_name'].'/'.$name;$found=0;
 foreach($release['assets'] as $asset)if(is_array($asset)&&($asset['name']??null)===$name&&($asset['browser_download_url']??null)===$expected&&($asset['state']??null)==='uploaded')$found++;
 if($found!==1)return false;
 return (object)array('slug'=>'netchat','plugin'=>plugin_basename(NETCHAT_FILE),'new_version'=>$m[1],'url'=>'https://github.com/omhotey/WP-NetChat/releases/tag/'.$release['tag_name'],'package'=>$expected,'requires'=>'5.0','requires_php'=>'7.2');
}

function netchat_github_check_updates($transient) {
 $plugin=plugin_basename(NETCHAT_FILE);
 if(!is_object($transient)||empty($transient->checked)||!is_array($transient->checked)||!isset($transient->checked[$plugin]))return $transient;
 $installed=(string)$transient->checked[$plugin];
 if(!preg_match('/^1\.3\.(?:0|[1-9][0-9]*)$/D',$installed)||version_compare($installed,'1.3.3','<'))return $transient;
 // WordPress versions before 5.8 do not honor Update URI; do not offer a different plugin with the same slug.
 if(isset($transient->response[$plugin]))unset($transient->response[$plugin]);
 $response=wp_remote_get('https://api.github.com/repos/omhotey/WP-NetChat/releases/latest',array('timeout'=>5,'redirection'=>0,'headers'=>array('Accept'=>'application/vnd.github+json','User-Agent'=>'NetChat-WordPress-updater')));
 if(is_wp_error($response)||wp_remote_retrieve_response_code($response)!==200)return $transient;
 $release=json_decode(wp_remote_retrieve_body($response),true);$candidate=netchat_github_update_candidate($release,$installed);
 if(!$candidate)return $transient;
 if(!isset($transient->response)||!is_array($transient->response))$transient->response=array();
 $transient->response[$plugin]=$candidate;if(isset($transient->no_update[$plugin]))unset($transient->no_update[$plugin]);
 return $transient;
}
add_filter('pre_set_site_transient_update_plugins','netchat_github_check_updates');
