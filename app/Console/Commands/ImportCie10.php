<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SplFileObject;

class ImportCie10 extends Command
{
    protected $signature = 'cie10:import {file : Ruta del archivo CIE10.sql}';

    protected $description = 'Importa códigos y descripciones CIE-10 desde el volcado de datos';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (!is_file($path) || !is_readable($path)) {
            $this->error('No se puede leer el archivo indicado.');

            return self::FAILURE;
        }

        $pattern = <<<'REGEX'
~^\s*\(\d+,\s*'([A-Za-z0-9. ]+)',\s*'((?:[^'\\]|\\.|'')*)',\s*(?:'[^']*'|NULL),\s*(?:'[^']*'|NULL),\s*(?:'[^']*'|NULL)\)\s*[,;]?\s*$~u
REGEX;
        $rows = [];
        foreach (new SplFileObject($path) as $index => $line) {
            if (!is_string($line) || !preg_match('/^\s*\(\d+,/', $line)) {
                continue;
            }
            if (!preg_match($pattern, $line, $match)) {
                $this->error('Formato de fila no reconocido en la línea '.($index + 1).'.');

                return self::FAILURE;
            }
            $code = Str::upper($match[1]);
            $description = strtr($match[2], ["''" => "'", "\\'" => "'", '\\\"' => '"', '\\\\' => '\\', '\\n' => "\n", '\\r' => "\r", '\\t' => "\t"]);
            if (isset($rows[$code]) || Str::length($code) > 16 || trim($description) === '') {
                $this->error('Código duplicado o inválido en la línea '.($index + 1).'.');

                return self::FAILURE;
            }
            $rows[$code] = ['code' => $code, 'description' => $description];
        }
        if (!$rows) {
            $this->error('El archivo no contiene códigos CIE-10 reconocibles.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 400) as $chunk) {
                DB::table('cie10_codes')->upsert($chunk, ['code'], ['description']);
            }
        });
        $this->info(count($rows).' códigos CIE-10 importados.');

        return self::SUCCESS;
    }
}
