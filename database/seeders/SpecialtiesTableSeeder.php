<?php

namespace Database\Seeders;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Database\Seeder;

class SpecialtiesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $specialties = [
            'Neurologia',
            'Quirurgica',
            'Pediatra',
            'Cardologia',
            'Urologia',
            'Medicina Forense',
            'Dermatologia'

        ];
        foreach($specialties as $specialtyName){

            $specialty = Specialty::firstOrCreate(['name' => $specialtyName]);

            // Medicos ficticios solo fuera de produccion (no crear cuentas sin dueno real).
            if (app()->environment(['local', 'testing'])) {
                $specialty->users()->saveMany(
                    User::factory(4)->state(['role' => 'doctor'])->make()
                );
            }
        }
    }
}
