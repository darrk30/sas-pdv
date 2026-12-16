<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class CodigoBarrasService
{
    public function generarUnico(): string
    {
        for ($intento = 0; $intento < 30; $intento++) {
            $codigo = $this->generar13Digitos();
            if ($this->esUnico($codigo)) {
                return $codigo;
            }
        }

        throw new \RuntimeException('No se pudo generar un código de barras único después de 30 intentos.');
    }

    private function generar13Digitos(): string
    {
        $doce = '';
        for ($i = 0; $i < 12; $i++) {
            $doce .= random_int(0, 9);
        }

        return $doce . $this->digitoControl($doce);
    }

    private function digitoControl(string $doce): string
    {
        $suma = 0;
        for ($i = 0; $i < 12; $i++) {
            $suma += (int) $doce[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (string) ((10 - ($suma % 10)) % 10);
    }

    private function esUnico(string $codigo): bool
    {
        return ! DB::table('productos')->where('codigo_barras', $codigo)->exists()
            && ! DB::table('variantes')->where('codigo_barras', $codigo)->exists();
    }
}
