<?php

namespace App\Support;

class PencarianPanduan
{
    public static function istilah(string $query): array
    {
        $terms = [$query];
        $lower = mb_strtolower($query);
        $aliases = [
            'pecah' => 'pemecahan', 'split' => 'pemecahan', 'balik nama' => 'peralihan',
            'legalisir' => 'legalisasi', 'legalizer' => 'legalisasi', 'waris' => 'waris',
            'buat pt' => 'pendirian pt', 'bikin pt' => 'pendirian pt',
            'buat cv' => 'pendirian cv', 'bikin cv' => 'pendirian cv',
            'pranikah' => 'perkawinan', 'pra nikah' => 'perkawinan',
            'apostil' => 'apostille', 'roya' => 'roya', 'sertifikat hilang' => 'penggantian sertipikat',
        ];
        foreach ($aliases as $word => $term) {
            if (str_contains($lower, $word)) {
                $terms[] = $term;
            }
        }

        return array_values(array_unique(array_filter($terms)));
    }
}
