<?php
namespace COMMON__\ctrl;

use Base;
use COMMON__\svc\Stuff;
use COMMON__\svc\Watchdog;
use DateTime;
use ErrorException;


class WatchdogCliCtrl extends Ctrl
{
	

	private const array commands = [
		"global" =>		"php index.php watchdog global >> tmp/log/wd_global.log 2>&1",
		"uds" =>		"php index.php ws uds >> tmp/log/wd_uds.log 2>&1",
	];
	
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
		if (empty (static::commands [$name])) {
			throw new ErrorException("wd name unknown : $name");
		}
		
		$command = static::commands [$name];
		$wd = new Watchdog ($name, $command);
		$wd->runCached();
	}
	
	public static function watchdogKill (Base $f3, $url, $controler) : void
	{
		$name = $f3->get("PARAMS.name");
		if (empty (static::commands [$name])) {
			throw new ErrorException("wd name unknown: $name");
		}
		
		$command = static::commands [$name];
		$wd = new Watchdog ($name, $command);
		$wd->kill();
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
			
			#TODO do stuff
			echo "[" . (new DateTime)->format(Stuff::datetime_sql_format) . "] : loop" . PHP_EOL;

			$wd_uds = new Watchdog ("uds", static::commands ["uds"]);
			$wd_uds->runCached();
			
			#TODO add miniTicker
			
			sleep (5);
		}
	}
	
}
