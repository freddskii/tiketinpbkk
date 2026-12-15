<?php

namespace App\Services;

use Closure;
use Throwable;

/**
 * Runs $work inside a database transaction and rolls back on any failure.
 * CodeIgniter does not throw on a failed query inside a transaction unless transException is on.
 */
final class Tx
{
    public static function run(Closure $work): mixed
    {
        $db = db_connect();
        $db->transException(true);
        $db->transBegin();

        try {
            $result = $work($db);
            $db->transCommit();

            return $result;
        } catch (Throwable $e) {
            $db->transRollback();

            throw $e;
        } finally {
            $db->transException(false);
        }
    }
}
