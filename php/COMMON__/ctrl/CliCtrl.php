<?php
namespace COMMON__\ctrl;

use Base;
use Cache;
use COMMON__\mdl\Kline;
use COMMON__\svc\binance\BinanceWsAPI;
use COMMON__\svc\Stuff;
use COMMON__\svc\Watchdog;
use DateInterval;
use DateTime;
use DB\SQL;


class CliCtrl extends Ctrl
{
	
	public static function beforeRoute () : void
	{
		parent::beforeRoute();
	}


	public static function afterRoute () : void
	{
		parent::afterRoute();
	}
	
	
	public static function prepareCli () : void
	{
		# ignore deprecated
		error_reporting (E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

		# empty buffers
		while (ob_get_level () > 0) {
			ob_end_flush ();
		}
		
		# long run
		set_time_limit(0);
		
		# get exception instead of errors
		set_error_handler(function ($severity, $message, $file, $line) {
			if (!(error_reporting() & $severity)) {
				return false;
			}
			throw new \ErrorException($message, 0, $severity, $file, $line);
		});
	}


	public static function test (Base $f3, $url, $controler) : void
	{
		BinanceWsAPI::userDataStream ();
		
		die("end");
	}


	public static function miniTicker (Base $f3, $url, $controler) : void
	{
		static::prepareCli (); #TODO refacto into beforeRoute ? make an abstract class ?
		BinanceWsAPI::miniTicker ();
	}
	
	
	public static function ticker24h (Base $f3, $url, $controler) : void
	{
		static::prepareCli ();
		$symbol = $f3->get("PARAMS.symbol");
		if (empty($symbol)) {
			die("empty symbol param");
		}
		
		BinanceWsAPI::ticker24h($symbol);
	}
	
	
	public static function bookTicker (Base $f3, $url, $controler) : void
	{
		static::prepareCli ();
		$symbol = $f3->get("PARAMS.symbol");
		if (empty ($symbol)) {
			die ("empty symbol param");
		}
		
		BinanceWsAPI::bookTicker ($symbol);
	}
	
	
	public static function userDataStream (Base $f3, $url, $controler) : void
	{
		static::prepareCli ();
		BinanceWsAPI::userDataStream ();
	}
	
	/*
	public static function cron (Base $f3, $url, $controler) : void
	{
		echo "[" . (new DateTime)->format(Stuff::datetime_sql_format) . "] : cron controller" . PHP_EOL;
		static::cronMinutely ();
	}

	private static function cronMinutely () : void
	{
		$cache = Cache::instance();
		$cache_class = "CliCtrl";
		$cache_function = __FUNCTION__;
		$cache_key = "{$cache_class}__{$cache_function}";
		$cache_ttl = 60;
		
		if ($cache->exists($cache_key) === false) {
			echo "[" . (new DateTime)->format(Stuff::datetime_sql_format) . "] : cron minutely" . PHP_EOL;
			$cache->set($cache_key, true, $cache_ttl);
		}
	}
	*/

	public static function purgeKline1s (Base $f3, $url, $controler) : void
	{
		static::prepareCli ();
		$f3 = Base::instance();
		$db = $f3->get("db"); /** @var SQL $db */
		$wd = new Watchdog ("purgeKline1s");
		
		while (1 === 1) {
			$wd->markAsUpdated();
			echo "[" . (new DateTime)->format(Stuff::datetime_sql_format) . "] : purgeKline1s" . PHP_EOL;
			
			$sql = "
				DELETE FROM " . Kline::table . "
				WHERE candle_size = ?
				AND open_time < ?
			";
			$params = [
				"1s",
				(new DateTime)->sub(new DateInterval("PT1H"))->format(Stuff::datetime_sql_format) ,
			];
			$db->exec($sql, $params);
			
			sleep (60);
		}
	}
	
}
