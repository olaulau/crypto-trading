<?php
namespace COMMON__\ctrl;

use Base;
use COMMON__\svc\Stuff;
use COMMON__\svc\Watchdog;
use DateTime;
use ErrorException;


class WatchdogCliCtrl extends Ctrl
{
	
	public static function beforeRoute ()
	{
		parent::beforeRoute();
	}


	public static function afterRoute ()
	{
		parent::afterRoute();
	}
	
	
	public static function watchdogRun (Base $f3, $url, $controler) : void
	{
		$name = $f3->get("PARAMS.name");
		if (empty (WatchDog::get_commands_array() [$name])) {
			throw new ErrorException("wd name unknown : $name");
		}
		
		Watchdog::run_cached_from_name($name);
	}
	
	public static function watchdogKill (Base $f3, $url, $controler) : void
	{
		$name = $f3->get("PARAMS.name");
		if (empty (WatchDog::get_commands_array() [$name])) {
			throw new ErrorException("wd name unknown: $name");
		}
		
		Watchdog::kill_from_name($name);
	}
	
	public static function watchdogGlobal (Base $f3, $url, $controler) : void
	{
		CliCtrl::prepareCli ();
		echo "[" . (new DateTime)->format(Stuff::datetime_sql_format) . "] : watchdogGlobal ()" . PHP_EOL;
		
		# while true loop
		$wd_global = new Watchdog ("global");
		while (1 === 1) {
			# store last update into db
			$wd_global->markAsUpdated ();
			echo "[" . (new DateTime)->format(Stuff::datetime_sql_format) . "] : loop" . PHP_EOL;
			
			# check all (non global) WD
			foreach (array_keys(WatchDog::get_commands_array()) as $name) {
				if ($name !== "global") {
					$command = WatchDog::get_commands_array() [$name];
					$wd = new Watchdog ($name, $command);
					$wd->runCached();
				}
			}
			
			sleep (5);
		}
	}
	
}
