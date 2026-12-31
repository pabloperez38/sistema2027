<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RespaldoController extends Controller
{
    public function descargar(Request $request): StreamedResponse
    {
        $tenant = tenant();
        abort_unless($tenant, 404);

        $tenantId = (string) $tenant->getTenantKey();
        $connection = DB::connection('tenant');
        $databaseName = (string) $connection->getDatabaseName();

        $expectedDatabaseName = config('tenancy.database.prefix')
            . $tenantId
            . config('tenancy.database.suffix');

        abort_unless(
            $databaseName !== ''
                && hash_equals((string) $expectedDatabaseName, $databaseName),
            403,
            'No se pudo verificar la base de datos de este comercio.'
        );

        abort_unless(
            in_array($connection->getDriverName(), ['mysql', 'mariadb'], true),
            503,
            'La descarga de respaldos está disponible para bases MySQL/MariaDB.'
        );

        $pdo = $connection->getPdo();
        $tables = $pdo->query('SHOW FULL TABLES')->fetchAll(\PDO::FETCH_NUM);
        $tableNames = [];

        foreach ($tables as $table) {
            if (($table[1] ?? null) === 'BASE TABLE') {
                $tableNames[] = (string) $table[0];
            }
        }

        $filename = 'ventanexo-respaldo-'
            . preg_replace('/[^a-zA-Z0-9_-]/', '-', $tenantId)
            . '-' . now()->format('Y-m-d_H-i-s') . '.sql';

        return response()->streamDownload(function () use ($pdo, $tableNames, $databaseName) {
            $write = static function (string $line): void {
                echo $line . "\n";
                if (function_exists('ob_flush')) {
                    @ob_flush();
                }
                flush();
            };

            $write('-- Respaldo de VentaNexo');
            $write('-- Base de datos: ' . $databaseName);
            $write('-- Generado: ' . now()->toDateTimeString());
            $write('SET NAMES utf8mb4;');
            $write('SET FOREIGN_KEY_CHECKS=0;');
            $write('');

            foreach ($tableNames as $tableName) {
                $quotedTable = chr(96) . str_replace(chr(96), chr(96) . chr(96), $tableName) . chr(96);
                $createStatement = $pdo->query('SHOW CREATE TABLE ' . $quotedTable)
                    ->fetch(\PDO::FETCH_NUM);

                if (!$createStatement || !isset($createStatement[1])) {
                    throw new \RuntimeException('No se pudo leer la estructura de la tabla ' . $tableName);
                }

                $write('-- Estructura de ' . $tableName);
                $write('DROP TABLE IF EXISTS ' . $quotedTable . ';');
                $write($createStatement[1] . ';');
                $write('');

                $statement = $pdo->query('SELECT * FROM ' . $quotedTable);

                while ($row = $statement->fetch(\PDO::FETCH_NUM)) {
                    $values = [];

                    foreach ($row as $value) {
                        if ($value === null) {
                            $values[] = 'NULL';
                            continue;
                        }

                        $quotedValue = $pdo->quote((string) $value);
                        if ($quotedValue === false) {
                            throw new \RuntimeException('No se pudo codificar un valor de la tabla ' . $tableName);
                        }

                        $values[] = $quotedValue;
                    }

                    $write(
                        'INSERT INTO ' . $quotedTable
                        . ' VALUES (' . implode(', ', $values) . ');'
                    );
                }

                $write('');
            }

            $write('SET FOREIGN_KEY_CHECKS=1;');
            $write('-- Fin del respaldo.');
        }, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
