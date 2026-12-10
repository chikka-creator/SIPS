<?php

namespace App\Database\Connectors;

use Illuminate\Database\Connectors\PostgresConnector as BasePostgresConnector;

/**
 * Connector Postgres dengan dukungan parameter endpoint Neon.
 *
 * Runtime serverless (Vercel) memakai libpq lama yang tidak mengirim
 * SNI, sehingga Neon menolak koneksi pooled tanpa parameter
 * `options=endpoint=<endpoint-id>` pada DSN. Parameter ini tidak bisa
 * lewat query DB_URL karena Laravel mengharapkan config['options']
 * berupa array PDO options — karena itu ditambahkan di level DSN sini
 * dari config 'neon_endpoint' (env DB_NEON_ENDPOINT).
 */
class PostgresConnector extends BasePostgresConnector
{
    protected function getDsn(array $config)
    {
        $dsn = parent::getDsn($config);

        if (! empty($config['neon_endpoint'])) {
            $dsn .= ';options=endpoint='.$config['neon_endpoint'];
        }

        return $dsn;
    }
}
