<?php
namespace COMMON__\ctrl;

use Base;
use COMMON__\svc\Stuff;
use COMMON__\svc\Watchdog;
use DateTime;
use ErrorException;


class WatchdogCliCtrl extends Ctrl
{
	

	public const array commands = [
		"global" =>		"php index.php watchdog global >> tmp/log/wd_global.log 2>&1",
		"uds" =>		"php index.php ws uds >> tmp/log/wd_uds.log 2>&1",
		"miniTicker" =>	"php index.php ws miniTicker >> tmp/log/wd_miniTicker.log 2>&1"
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
		
		if ($name === "global") { # run all WD
			foreach (array_keys(static::commands) as $name) {
				$command = static::commands [$name];
				$wd = new Watchdog ($name, $command);
				$wd->runCached();
			}
		}
		else {
			$command = static::commands [$name];
			$wd = new Watchdog ($name, $command);
			$wd->runCached();
		}
	}
	
	public static function watchdogKill (Base $f3, $url, $controler) : void
	{
		$name = $f3->get("PARAMS.name");
		if (empty (static::commands [$name])) {
			throw new ErrorException("wd name unknown: $name");
		}
		
		if ($name === "global") { # kill all WD
			foreach (array_keys(static::commands) as $name) {
				$wd = new Watchdog ($name);
				$wd->kill();
			}
		}
		else {
			$wd = new Watchdog ($name);
			$wd->kill();
		}
		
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
			foreach (array_keys(static::commands) as $name) {
				if ($name !== "global") {
					$command = static::commands [$name];
					$wd = new Watchdog ($name, $command);
					$wd->runCached();
				}
			}
			
			sleep (5);
		}
	}
	
}
