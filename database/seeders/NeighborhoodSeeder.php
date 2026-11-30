<?php

namespace Database\Seeders;

use App\Models\Neighborhood;
use Illuminate\Database\Seeder;

/**
 * 300 zones rectangulaires ILLUSTRATIVES autour de Ngaoundéré.
 * Elles servent aux tests spatiaux et statistiques, pas de limites administratives officielles.
 * GeoJSON : [longitude, latitude].
 */
class NeighborhoodSeeder extends Seeder
{
    public function run(): void
    {
        // Retire les 9 anciennes zones générées par la première version du seeder.
        foreach (Neighborhood::whereIn('_id', ['NBH01','NBH02','NBH03','NBH04','NBH05','NBH06','NBH07','NBH08','NBH09'])->get() as $oldZone) {
            if (str_starts_with((string) $oldZone->name, 'Zone ')) {
                $oldZone->delete();
            }
        }

        [$centerLat, $centerLng] = config('mototaxi.map.center');
        $rows = 15;
        $cols = 20;
        $step = 0.008; // environ 0,89 km en latitude

        for ($i = 0; $i < $rows * $cols; $i++) {
            $row = intdiv($i, $cols);
            $col = $i % $cols;
            $code = 'NBH' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);

            $south = $centerLat + (($row - ($rows - 1) / 2) * $step) - $step / 2;
            $north = $south + $step;
            $west = $centerLng + (($col - ($cols - 1) / 2) * $step) - $step / 2;
            $east = $west + $step;

            $polygon = [
                'type' => 'Polygon',
                'coordinates' => [[
                    [$west, $south], [$east, $south], [$east, $north],
                    [$west, $north], [$west, $south],
                ]],
            ];

            $hood = Neighborhood::find($code) ?? new Neighborhood();
            $hood->_id = $code;
            $hood->name = 'Zone de démonstration ' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $hood->city = 'Ngaoundéré';
            $hood->polygon = $polygon;
            $hood->save();
        }

        $this->command?->info('300 zones géographiques de démonstration sont prêtes.');
    }
}
