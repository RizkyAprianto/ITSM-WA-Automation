<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;

final class WhatsAppTemplate
{
    private const LABELS = [
        'nama' => 'reported_name',
        'nip' => 'nip',
        'divisi/cabang' => 'reported_unit',
        'ip address' => 'ip_address',
        'hostname' => 'hostname',
        'keperluan' => 'keperluan',
        'file' => 'file',
    ];

    public function isRequest(string $body): bool
    {
        return preg_match('/^\s*REQUEST\s*$/mi', $body) === 1
            || preg_match('/^[ \t]*(Nama|NIP|Divisi\s*\/\s*Cabang|IP\s+Address|Hostname|Keperluan)[ \t]*:/mi', $body) === 1;
    }

    public function parse(string $body): ?array
    {
        if (str_contains($body, "\0")) {
            return null;
        }

        $fields = [];
        $current = null;

        foreach (preg_split('/\r\n|\r|\n/', trim($body)) as $index => $line) {
            $line = trim($line);
            if ($index === 0 && strcasecmp($line, 'REQUEST') === 0) {
                continue;
            }

            if (preg_match('/^([^:]+):\s*(.*)$/u', $line, $parts)) {
                $label = strtolower(trim(preg_replace('/\s+/', ' ', $parts[1])));
                $label = preg_replace('/\s*\/\s*/', '/', $label);
                $field = self::LABELS[$label] ?? null;

                if ($field !== null) {
                    if (array_key_exists($field, $fields)) {
                        return null;
                    }

                    $fields[$field] = $parts[2];
                    $current = $field;

                    continue;
                }
            }

            if ($current === 'keperluan') {
                $fields[$current] .= "\n".$line;
            } elseif ($line !== '') {
                return null;
            }
        }

        $fields = array_map('trim', $fields);
        $validator = Validator::make($fields, [
            'reported_name' => ['required', 'string', 'min:3', 'max:100'],
            'nip' => ['required', 'regex:/\A[0-9]{1,255}\z/'],
            'reported_unit' => ['required', 'string', 'max:255'],
            'ip_address' => ['required', 'ipv4'],
            'hostname' => ['required', 'max:63', 'regex:/\A[A-Za-z0-9-]+\z/'],
            'keperluan' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        return $validator->fails() ? null : $validator->validated();
    }
}
