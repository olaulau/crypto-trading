<?php
namespace COMMON__\svc;

use Base;
use COMMON__\mdl\KeyValue;
use COMMON__\svc\Process;
use COMMON__\svc\Stuff;
use DateTime;
use DateTimeInterface;


class Watchdog
{
	
	public function __construct (private string $name, private string $command="", private int $cache_ttl=60)
	{
		
	}
	
	
	public function pidCacheKey () : string
	{
		return "watchdog__{$this->name}__pid";
	}
	
	
	public function lastUpdate_cache_key () : string
	{
		return "watchdog__{$this->name}__lastUpdate";
	}



	public function isRunning () : bool
	{
		# query DB to check last update
		$last_update = KeyValue::getValue ($this->lastUpdate_cache_key());
		if (!empty ($last_update)) {
			$last_update_dt = DateTime::createFromFormat (Stuff::datetime_sql_format, $last_update);
		}
		if (empty ($last_update_dt) || (time() - $last_update_dt->getTimestamp()) > $this->cache_ttl) {
			return false;
		}

		# check if we have a PID
		$pid = KeyValue::getValue ($this->pidCacheKey());
		if (empty ($pid)) {
			return false;
		}
		
		# check if the PID is still running
		$p = new Process;
		$p->setPid ($pid);
		if ($p->status() === false) {
			return false;
		}

		return true;
	}
	
	
	public function runCached () : void
	{
		if ($this->isRunning () === false) {
			@$this->kill (); # may be hanged
			$this->launch ();
		}
	}


	public function kill () : void
	{
		echo "[" . (new DateTime)->format (Stuff::datetime_sql_format) . "] : watchdog {$this->name} kill ()" . PHP_EOL;
		
		# check if we have a PID
		$pid = KeyValue::getValue($this->pidCacheKey());
		if (empty($pid)) {
			echo "[" . (new DateTime)->format (Stuff::datetime_sql_format) . "] : no pid in DB" . PHP_EOL;
			return;
		}
		
		# kill the PID
		$p = new Process ();
		$p->setPid ($pid);
		$res = $p->stop();
		echo "[" . (new DateTime)->format (Stuff::datetime_sql_format) . "] : killed : " . PHP_EOL;
		var_dump($res);
		
		# remove the PID
		KeyValue::clearValue ($this->pidCacheKey());
	}


	private function launch () : void
	{
		echo "[" . (new DateTime)->format (Stuff::datetime_sql_format) . "] : watchdog {$this->name} launch ()" . PHP_EOL;
		
		# launch the script
		$p = new Process ($this->command);
		
		# store its pid into db
		$pid = $p->getPid ();
		KeyValue::setValue ($this->pidCacheKey(), $pid);
	}
	
	
	public function markAsUpdated () : void
	{
		KeyValue::setValue($this->lastUpdate_cache_key(), (new DateTime)->format(Stuff::datetime_sql_format));
	}


	public function getLastUpdate () : ?DateTimeInterface
	{
		$last_update = KeyValue::getValue ($this->lastUpdate_cache_key());
		if (!empty ($last_update)) {
			$last_update_dt = DateTime::createFromFormat (Stuff::datetime_sql_format, $last_update);
			return $last_update_dt;
		}
		else {
			return null;
		}
	}
	
	
	public static function get_commands_array () : array
	{
		$f3 = Base::instance();
		return [
			"global"	=>	[
				"command"	=>	"php index.php " . $f3->alias("watchdogGlobal") . " >> tmp/log/wd_global.log 2>&1",
				"cache_ttl"	=>	60,
			],
			"uds"		=>	[
				"command"	=> 	"php index.php " . $f3->alias("wsUds") . " >> tmp/log/wd_uds.log 2>&1",
				"cache_ttl"	=>	60,
			],
			"miniTicker"=>	[
				"command"	=> 	"php index.php " . $f3->alias("wsMiniTicker") . " >> tmp/log/wd_miniTicker.log 2>&1",
				"cache_ttl"	=>	10,
			],
			"purgeKline1s"=>	[
				"command"	=> 	"php index.php " . $f3->alias("purgeKline1s") . " >> tmp/log/wd_purgeKline1s.log 2>&1",
				"cache_ttl"	=>	2*60,
			],
		];
	}
	
	
	public static function run_cached_from_name ($name) : void
	{
		$wds = WatchDog::get_commands_array();
		if ($name === "global") { # run all WD
			foreach (array_keys($wds) as $name) {
				$command = $wds [$name] ["command"];
				$wd = new Watchdog ($name, $command);
				$wd->runCached();
			}
		}
		else {
			$wd = new Watchdog ($name, $wds [$name] ["command"], $wds [$name] ["cache_ttl"]);
			$wd->runCached();
		}
	}
	
	
	public static function kill_from_name ($name) : void
	{
		if ($name === "global") { # run all WD
			foreach (array_keys(WatchDog::get_commands_array()) as $name) {
				$wd = new Watchdog ($name);
				$wd->kill();
			}
		}
		else {
			$wd = new Watchdog ($name);
			$wd->kill();
		}
	}

}
