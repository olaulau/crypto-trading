<?php
namespace COMMON__\svc\crypto;

use Base;
use COMMON__\mdl\Kline;
use COMMON__\svc\BigOrmQuery;
use COMMON__\svc\binance\Binance;
use DateTime;
use DB\SQL;
use Throwable;


abstract class CandleSvc
{
	
	public final static $small_candle_size = "15m";


	public static function candle_calculate (string $symbol, string $start, string $end, string $small_candle_size, string $big_candle_size)
	{
		# start reading data
		echo "computing {$symbol} candles from {$small_candle_size} to {$big_candle_size} ... <br/>" . PHP_EOL;
		$candle_seconds = Binance::candles [$big_candle_size];

		$cpt_big_candle = 0;
		$start_time = microtime (true);
		$filter = ["symbol = ? AND candle_size = ? AND ? <= open_time AND open_time <= ?", $symbol, $small_candle_size, $start, $end];
		$options = ["order" => "open_time ASC"];
		$bq = new BigOrmQuery (Kline::class, $filter, $options);
		
		while ($kline_wrapper = $bq->next()) {
			if (empty ($big_candle)) { # first candle
				# clone first candle
				$big_candle = new Kline();
				$kline_casted = $kline_wrapper->cast();
				$kline_casted ["open_time"] = gmdate ('Y-m-d H:i:s', floor ($kline_casted ["open_time"]->getTimestamp())); // UTC
				$kline_casted ["close_time"] = gmdate ('Y-m-d H:i:s', floor ($kline_casted ["close_time"]->getTimestamp()));
				unset ($kline_casted ["_id"]);
				$big_candle->copyfrom ($kline_casted);
				$big_candle->candle_size = $big_candle_size;
			}
			else { # Nth candle
				$big_candle->aggregateWith ($kline_wrapper);

				$close_time = $kline_wrapper->close_time; /** @var DateTime $close_time */
				$close_ts = $close_time->getTimestamp();
				if ((($close_ts+1) % $candle_seconds) === 0) { //////////
					try {
						$big_candle->save();
					}
					catch (Throwable $t) {
						echo $t->getMessage() . " <br/>" . PHP_EOL;
					}
					$big_candle = null;
					$cpt_big_candle ++;
				}
			}
		}
		
		$end_time = microtime (true);
		$duration = ($end_time - $start_time) * 1000;
		$duration_txt = number_format ($duration, 2, ",", " ");
		$rate = $cpt_big_candle / $duration * 1000;
		$rate_txt = number_format ($rate, 2, ",", " ");
		echo "{$cpt_big_candle} rows in {$duration_txt} ms ({$rate_txt} / s) <br/>" . PHP_EOL;
		echo "<br/>" . PHP_EOL;
	}

	public static function candles_available (string $symbol, string $start, string $end) : array
	{
		$f3 = Base::instance();
		$db = $f3->get("db"); /** @var SQL $db */
		
		$sql = "
			SELECT	DISTINCT (candle_size)
			FROM	" . Kline::table . "
			WHERE	symbol = ?
			AND		open_time >= ?
			AND		close_time <= ?
		";
		$params = [$symbol, $start, $end];
		$data = $db->exec($sql, $params);
		$res = array_column($data, "candle_size");
		$res = array_intersect(array_keys(Binance::candles), $res); // sort $res by size ASC, like in Binance::candles
		return $res;
		
	}
	
}
