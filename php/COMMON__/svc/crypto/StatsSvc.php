<?php
namespace COMMON__\svc\crypto;

use Base;
use COMMON__\mdl\Stat;
use DB\SQL;


abstract class StatsSvc
{
	public final static $stats = [
		//TODO use index in code, and remove "name" property
		"SMA4" => [
			"type"		=> "SMA",
			"size"		=> 4,
			"name"		=> "SMA4",
		],
		"SMA10" => [
			"type"		=> "SMA",
			"size"		=> 10,
			"name"		=> "SMA10",
		],
		"SMA25" => [
			"type"		=> "SMA",
			"size"		=> 25,
			"name"		=> "SMA25",
		],
		"SMA100" => [
			"type"		=> "SMA",
			"size"		=> 100,
			"name"		=> "SMA100",
		],
	];
	
	public static function cleanup (string $symbol) : void
	{
		$f3 = Base::instance();
		$db = $f3->get("db"); /** @var SQL $db */
	
		$sql = "
			DELETE FROM " . Stat::table . "
			WHERE	symbol = ?
		";
		$params = [$symbol];
		$res = $db->exec ($sql, $params);
	}
	
}
